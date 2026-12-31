<?php

namespace App\Http\Controllers\Oidc\Concerns;

use App\Exceptions\DemoBoundaryException;
use App\Models\OAuthClient;
use App\Models\User;
use App\Services\Auth\LoginMethods;
use App\Services\Demo\DemoCapability;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

trait RendersAuthorizeScreens
{
    public function show(Request $request): View|RedirectResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);

        try {
            $validated = $this->authorization->validateAuthorizeRequest(
                $request->query(),
                $organization->id,
            );
        } catch (ValidationException $exception) {
            return $this->errorRedirect($request, $exception);
        }

        $this->storeAuthorizeContext($request, $organization->id);

        if ($request->session()->has('authzio_pending_email_verify')) {
            return view('auth.verify-email-otp', [
                'organization' => $organization,
                'client' => $validated['client'],
                'query' => $request->query(),
                'email' => $request->session()->get('authzio_pending_email'),
                ...$this->hostedLogin->apply($request, $validated['client']),
            ]);
        }

        if ($request->session()->has('authzio_pending_mfa')) {
            return view('auth.mfa-challenge', [
                'organization' => $organization,
                'client' => $validated['client'],
                'query' => $request->query(),
                ...$this->hostedLogin->apply($request, $validated['client']),
            ]);
        }

        if (Auth::check()) {
            /** @var User $authed */
            $authed = Auth::user();
            if ($authed->isDemo()) {
                Auth::logout();

                throw new DemoBoundaryException(DemoCapability::OAuthHosted);
            }

            return $this->ensureMfaThenComplete($request, $validated);
        }

        $methods = LoginMethods::forClient($validated['client']);
        $allowsSso = $this->entitlements->forOrganization($organization)['allows_sso'];

        $loginHint = $request->query('login_hint');
        if ($allowsSso && is_string($loginHint) && str_contains($loginHint, '@')) {
            $connection = $this->sso->findConnectionForEmail($organization, $loginHint);
            if ($connection !== null) {
                return redirect()->away('/oauth/sso/'.$connection->id.'/redirect?'.http_build_query($request->query()));
            }
        }

        return view('auth.authorize', [
            'organization' => $organization,
            'client' => $validated['client'],
            'query' => $request->query(),
            'scopes' => $validated['scopes'],
            'methods' => $methods,
            'socialProviders' => LoginMethods::availableSocialButtons($validated['client'], $organization),
            'ssoConnections' => $allowsSso ? $this->sso->availableButtons($organization) : [],
            'rpId' => $request->getHost(),
            ...$this->hostedLogin->apply($request, $validated['client']),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function authorizeQueryFromSession(Request $request): array
    {
        $query = $request->session()->get('authzio_authorize_query', []);

        return is_array($query) ? $query : [];
    }

    private function storeAuthorizeContext(Request $request, string $organizationId): void
    {
        $query = $request->query();
        if ($query === []) {
            $query = $request->except([
                'email', 'password', '_token', 'accept_legal', 'mode', 'code',
                'id', 'rawId', 'type', 'response',
            ]);
        }

        $request->session()->put('authzio_authorize_query', $query);
        $request->session()->put('authzio_organization_id', $organizationId);
    }

    private function errorRedirect(Request $request, ValidationException $exception): RedirectResponse
    {
        $redirectUri = (string) $request->query('redirect_uri', '');
        $state = $request->query('state');
        $clientId = (string) $request->query('client_id', '');

        // Never bounce errors to an unregistered redirect_uri (open redirect).
        $client = $clientId !== ''
            ? OAuthClient::query()->where('id', $clientId)->whereNull('revoked_at')->first()
            : null;
        $allowed = is_array($client?->redirect_uris) ? $client->redirect_uris : [];
        $redirectAllowed = $redirectUri !== ''
            && filter_var($redirectUri, FILTER_VALIDATE_URL) !== false
            && in_array($redirectUri, $allowed, true);

        if ($redirectAllowed) {
            return redirect()->away(
                $this->authorization->redirectWithError(
                    $redirectUri,
                    'invalid_request',
                    collect($exception->errors())->flatten()->first() ?? 'Invalid request',
                    is_string($state) ? $state : null,
                ),
            );
        }

        throw $exception;
    }
}
