<?php

namespace App\Http\Controllers\Oidc\Concerns;

use App\Enums\SocialProvider;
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

        return $this->sso->configureDriver($connection)->redirect();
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

        $driver = $this->sso->configureDriver($connection);
        $socialUser = $driver->user();

        $result = $this->sso->resolveOrCreateUser(
            $organization,
            $validated['client'],
            $connection,
            $socialUser,
        );

        $this->sso->login($result['user']);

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
