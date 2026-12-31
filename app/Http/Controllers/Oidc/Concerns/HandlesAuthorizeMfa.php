<?php

namespace App\Http\Controllers\Oidc\Concerns;

use App\Models\OAuthClient;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

trait HandlesAuthorizeMfa
{
    public function mfaForm(Request $request): View|RedirectResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);

        try {
            $validated = $this->authorization->validateAuthorizeRequest(
                $request->query() !== [] ? $request->query() : $this->authorizeQueryFromSession($request),
                $organization->id,
            );
        } catch (ValidationException $exception) {
            return $this->errorRedirect($request, $exception);
        }

        if (! Auth::check() || ! $request->session()->has('authzio_pending_mfa')) {
            return redirect()->route('oauth.authorize', $this->authorizeQueryFromSession($request));
        }

        return view('auth.mfa-challenge', [
            'organization' => $organization,
            'client' => $validated['client'],
            'query' => $request->query() !== [] ? $request->query() : $this->authorizeQueryFromSession($request),
            ...$this->hostedLogin->apply($request, $validated['client']),
        ]);
    }

    public function mfaVerify(Request $request): RedirectResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $context = $this->authorizeQueryFromSession($request);
        $validated = $this->authorization->validateAuthorizeRequest($context, $organization->id);

        if (! Auth::check() || ! $request->session()->has('authzio_pending_mfa')) {
            return redirect()->route('oauth.authorize', $context);
        }

        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        /** @var User $user */
        $user = Auth::user();

        if (! $this->mfa->verify($user, $data['code'])) {
            return back()->withErrors(['code' => 'Invalid authenticator or recovery code.']);
        }

        $request->session()->forget('authzio_pending_mfa');
        $request->session()->put('authzio_mfa_verified', true);

        return $this->finishAuthorize($request, $validated);
    }

    /**
     * @param  array{client: OAuthClient, scopes: list<string>, redirect_uri: string, state: string|null, nonce: string|null, code_challenge: string|null, code_challenge_method: string|null, response_mode: string}  $validated
     */
    private function ensureMfaThenComplete(Request $request, array $validated): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_if($user === null, 401);

        if (! $this->mfa->isGloballyEnabled()) {
            return $this->finishAuthorize($request, $validated);
        }

        if ($request->session()->get('authzio_mfa_verified') === true) {
            return $this->finishAuthorize($request, $validated);
        }

        $mfaRequiredByApp = (bool) ($validated['client']->resolvedSecurityPolicy()['mfa_required'] ?? false);

        if ($mfaRequiredByApp && ! $user->mfa_enabled) {
            Auth::logout();

            return redirect()->away(
                $this->authorization->redirectWithError(
                    $validated['redirect_uri'],
                    'access_denied',
                    'This application requires authenticator MFA. Enable it in your account settings, then try again.',
                    $validated['state'],
                ),
            );
        }

        if ($user->mfa_enabled) {
            $request->session()->put('authzio_pending_mfa', true);

            return redirect()->route('oauth.mfa', $this->authorizeQueryFromSession($request));
        }

        return $this->finishAuthorize($request, $validated);
    }
}
