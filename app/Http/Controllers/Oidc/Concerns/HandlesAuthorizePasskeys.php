<?php

namespace App\Http\Controllers\Oidc\Concerns;

use App\Services\Auth\LoginMethods;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

trait HandlesAuthorizePasskeys
{
    public function passkeyOptions(Request $request): JsonResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $context = array_merge($this->authorizeQueryFromSession($request), $request->all());
        $validated = $this->authorization->validateAuthorizeRequest(
            array_filter($context, fn ($value, $key) => ! in_array($key, ['email', 'mode'], true), ARRAY_FILTER_USE_BOTH),
            $organization->id,
        );

        if (! LoginMethods::forClient($validated['client'])['passkey']) {
            return response()->json(['message' => 'Passkeys disabled.'], 422);
        }

        $email = $request->string('email')->toString() ?: null;

        return response()->json($this->passkeys->authenticationOptions($request->getHost(), $email));
    }

    public function passkeyVerify(Request $request): RedirectResponse|JsonResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $context = $this->authorizeQueryFromSession($request);
        $validated = $this->authorization->validateAuthorizeRequest($context, $organization->id);
        $methods = LoginMethods::forClient($validated['client']);

        if (! $methods['passkey']) {
            return response()->json(['message' => 'Passkeys disabled.'], 422);
        }

        $credential = $request->validate([
            'id' => ['required', 'string'],
            'rawId' => ['required', 'string'],
            'type' => ['required', 'string'],
            'response' => ['required', 'array'],
            'response.clientDataJSON' => ['required', 'string'],
            'response.authenticatorData' => ['required', 'string'],
            'response.signature' => ['required', 'string'],
        ]);

        $user = $this->passkeys->authenticate($credential, $request->getHost());

        if ($request->expectsJson()) {
            $redirect = $this->afterIdentityResolved(
                $request,
                $validated,
                $user,
                $methods,
                $user->email,
                $user->email_verified_at !== null,
            );

            return response()->json(['redirect' => $redirect->getTargetUrl()]);
        }

        return $this->afterIdentityResolved(
            $request,
            $validated,
            $user,
            $methods,
            $user->email,
            $user->email_verified_at !== null,
        );
    }
}
