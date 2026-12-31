<?php

namespace App\Http\Controllers\Oidc\Concerns;

use App\Enums\SocialProvider;
use App\Enums\WebhookEvent;
use App\Models\OrganizationSsoConnection;
use App\Services\Auth\LoginMethods;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;

trait HandlesAuthorizeSocialLogin
{
    public function socialRedirect(Request $request, string $provider): SymfonyRedirect
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $socialProvider = SocialProvider::from($provider);
        $context = $request->query();

        $validated = $this->authorization->validateAuthorizeRequest($context, $organization->id);
        $methods = LoginMethods::forClient($validated['client']);

        if (! ($methods[$socialProvider->value] ?? false)) {
            abort(404);
        }

        $this->storeAuthorizeContext($request, $organization->id);

        return $this->social->configureDriver($organization, $socialProvider)->redirect();
    }

    public function socialCallback(Request $request, string $provider): RedirectResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $socialProvider = SocialProvider::from($provider);
        $context = $this->authorizeQueryFromSession($request);

        $validated = $this->authorization->validateAuthorizeRequest($context, $organization->id);
        $methods = LoginMethods::forClient($validated['client']);

        $driver = $this->social->configureDriver($organization, $socialProvider);
        $socialUser = $driver->user();

        $result = $this->social->resolveOrCreateUser(
            $organization,
            $validated['client'],
            $socialProvider,
            $socialUser,
        );

        $this->social->login($result['user']);
        $this->webhooks->dispatch($organization, WebhookEvent::AuthLoginSucceeded->value, [
            'user_id' => $result['user']->uuid,
            'email' => $result['user']->email,
            'provider' => $provider,
        ]);

        return $this->afterIdentityResolved(
            $request,
            $validated,
            $result['user'],
            $methods,
            $result['email'],
            ! $result['needs_email_verification'],
        );
    }

    public function ssoRedirect(Request $request, OrganizationSsoConnection $connection): SymfonyRedirect
    {
        $organization = $this->issuerResolver->resolveOrganization($request);

        if ($connection->organization_id !== $organization->id || ! $connection->enabled) {
            abort(404);
        }

        $this->entitlements->assertSso($organization);

        $context = $request->query();
        $this->authorization->validateAuthorizeRequest($context, $organization->id);
        $this->storeAuthorizeContext($request, $organization->id);

        if ($connection->protocol === 'saml') {
            return redirect()->away($this->saml->buildAuthnRequestRedirect($connection, $this->saml->acsUrl($connection)));
        }

        return $this->sso->configureDriver($connection)->redirect();
    }

    public function ssoDiscover(Request $request): SymfonyRedirect
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $email = trim((string) $request->query('login_hint', $request->query('email', '')));
        if ($email === '' || ! str_contains($email, '@')) {
            abort(400, 'login_hint or email is required.');
        }

        $this->entitlements->assertSso($organization);
        $connection = $this->sso->findConnectionForEmail($organization, $email);
        abort_if($connection === null, 404, 'No SSO connection is configured for this email domain.');

        $query = $request->except(['login_hint', 'email']);
        $this->authorization->validateAuthorizeRequest($query, $organization->id);

        return redirect()->away('/oauth/sso/'.$connection->id.'/redirect?'.http_build_query($query));
    }

    public function ssoCallback(Request $request, OrganizationSsoConnection $connection): RedirectResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);

        if ($connection->organization_id !== $organization->id) {
            abort(404);
        }

        $this->entitlements->assertSso($organization);

        $context = $this->authorizeQueryFromSession($request);
        $validated = $this->authorization->validateAuthorizeRequest($context, $organization->id);
        $methods = LoginMethods::forClient($validated['client']);

        if ($connection->protocol === 'saml') {
            $socialUser = $this->saml->resolveAssertion($connection, (string) $request->input('SAMLResponse', ''));
        } else {
            $driver = $this->sso->configureDriver($connection);
            $socialUser = $driver->user();
        }

        $result = $this->sso->resolveOrCreateUser(
            $organization,
            $validated['client'],
            $connection,
            $socialUser,
        );

        $this->sso->login($result['user']);
        $this->webhooks->dispatch($organization, WebhookEvent::AuthSsoLogin->value, [
            'user_id' => $result['user']->uuid,
            'email' => $result['user']->email,
            'connection_id' => $connection->id,
            'protocol' => $connection->protocol,
        ]);

        return $this->afterIdentityResolved(
            $request,
            $validated,
            $result['user'],
            $methods,
            $result['email'],
            ! $result['needs_email_verification'],
        );
    }
}
