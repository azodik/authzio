<?php

namespace App\Http\Controllers\Oidc\Concerns;

use App\Models\OAuthClient;
use App\Models\OAuthConsent;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

trait HandlesAuthorizeConsent
{
    public function consentForm(Request $request): View|RedirectResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $context = $this->authorizeQueryFromSession($request);

        if ($context === []) {
            return redirect()->route('home');
        }

        try {
            $validated = $this->authorization->validateAuthorizeRequest($context, $organization->id);
        } catch (ValidationException $exception) {
            return $this->errorRedirect($request, $exception);
        }

        if (! Auth::check()) {
            return redirect()->route('oauth.authorize', $context);
        }

        /** @var User $user */
        $user = Auth::user();

        return view('auth.consent', [
            'organization' => $organization,
            'client' => $validated['client'],
            'query' => $context,
            'scopes' => $validated['scopes'],
            'user' => $user,
            ...$this->hostedLogin->apply($request, $validated['client']),
        ]);
    }

    public function consentSubmit(Request $request): RedirectResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $context = $this->authorizeQueryFromSession($request);
        $validated = $this->authorization->validateAuthorizeRequest($context, $organization->id);

        if (! Auth::check()) {
            return redirect()->route('oauth.authorize', $context);
        }

        /** @var User $user */
        $user = Auth::user();

        if ((string) $request->input('decision', '') !== 'approve') {
            return redirect()->away(
                $this->authorization->redirectWithError(
                    $validated['redirect_uri'],
                    'access_denied',
                    'The resource owner denied the request.',
                    $validated['state'],
                ),
            );
        }

        OAuthConsent::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'client_id' => $validated['client']->id,
            ],
            [
                'scopes' => $validated['scopes'],
                'granted_at' => now(),
            ],
        );

        return $this->complete($request, $validated);
    }

    /**
     * @param  array{client: OAuthClient, scopes: list<string>, redirect_uri: string, state: string|null, nonce: string|null, code_challenge: string|null, code_challenge_method: string|null, response_mode: string}  $validated
     */
    private function finishAuthorize(Request $request, array $validated): RedirectResponse
    {
        if ($this->consentRequired($request, $validated)) {
            return redirect()->route('oauth.consent', $this->authorizeQueryFromSession($request));
        }

        return $this->complete($request, $validated);
    }

    /**
     * @param  array{client: OAuthClient, scopes: list<string>, redirect_uri: string, state: string|null, nonce: string|null, code_challenge: string|null, code_challenge_method: string|null, response_mode: string}  $validated
     */
    private function consentRequired(Request $request, array $validated): bool
    {
        $client = $validated['client'];
        $context = $this->authorizeQueryFromSession($request);
        $prompt = (string) ($context['prompt'] ?? $request->query('prompt', ''));

        if ($prompt === 'consent') {
            return true;
        }

        if ($client->is_first_party || ! $client->require_consent) {
            return false;
        }

        $consent = OAuthConsent::query()
            ->where('user_id', Auth::id())
            ->where('client_id', $client->id)
            ->first();

        if ($consent === null) {
            return true;
        }

        return array_diff($validated['scopes'], $consent->scopes ?? []) !== [];
    }
}
