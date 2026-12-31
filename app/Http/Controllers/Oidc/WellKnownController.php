<?php

namespace App\Http\Controllers\Oidc;

use App\Http\Controllers\Controller;
use App\Services\Oidc\IssuerResolver;
use App\Services\Oidc\MtlsService;
use App\Services\Oidc\SigningKeyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WellKnownController extends Controller
{
    public function __construct(
        private readonly IssuerResolver $issuerResolver,
        private readonly SigningKeyService $signingKeys,
        private readonly MtlsService $mtls,
    ) {}

    public function openidConfiguration(Request $request): JsonResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $this->signingKeys->ensureActiveKey($organization);
        $endpoints = $this->issuerResolver->endpoints($organization);

        return response()->json([
            'issuer' => $endpoints['issuer'],
            'authorization_endpoint' => $endpoints['authorization_endpoint'],
            'token_endpoint' => $endpoints['token_endpoint'],
            'userinfo_endpoint' => $endpoints['userinfo_endpoint'],
            'revocation_endpoint' => $endpoints['revocation_endpoint'],
            'introspection_endpoint' => $endpoints['introspection_endpoint'],
            'jwks_uri' => $endpoints['jwks_uri'],
            'end_session_endpoint' => $endpoints['end_session_endpoint'] ?? null,
            'par_endpoint' => $endpoints['par_endpoint'],
            'device_authorization_endpoint' => $endpoints['device_authorization_endpoint'],
            'registration_endpoint' => $endpoints['registration_endpoint'],
            'check_session_iframe' => $endpoints['check_session_iframe'],
            'response_types_supported' => ['code'],
            'response_modes_supported' => ['query', 'jwt'],
            'subject_types_supported' => ['public'],
            'id_token_signing_alg_values_supported' => $this->signingKeys->supportedAlgorithms($organization),
            'scopes_supported' => array_values(array_unique([
                ...config('authzio.oidc.scopes_supported'),
                'roles',
                'groups',
            ])),
            'prompt_values_supported' => ['none', 'login', 'consent', 'select_account'],
            'token_endpoint_auth_methods_supported' => ['client_secret_post', 'client_secret_basic', 'none'],
            'code_challenge_methods_supported' => ['S256'],
            'grant_types_supported' => [
                'authorization_code',
                'refresh_token',
                'client_credentials',
                'urn:ietf:params:oauth:grant-type:device_code',
                'urn:ietf:params:oauth:grant-type:token-exchange',
            ],
            'dpop_signing_alg_values_supported' => ['RS256', 'PS256', 'ES256'],
            'tls_client_certificate_bound_access_tokens' => $this->mtls->enabled(),
            'backchannel_logout_supported' => true,
            'backchannel_logout_session_supported' => true,
            'frontchannel_logout_supported' => true,
            'frontchannel_logout_session_supported' => true,
            'request_parameter_supported' => true,
            'request_uri_parameter_supported' => true,
            'claims_supported' => [
                'sub', 'iss', 'aud', 'exp', 'iat', 'auth_time', 'nonce', 'email', 'email_verified',
                'name', 'preferred_username', 'updated_at', 'locale', 'roles', 'groups',
            ],
        ])->header('Cache-Control', 'public, max-age=300');
    }

    public function jwks(Request $request): JsonResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);

        return response()->json(
            $this->signingKeys->jwks($organization),
        )->header('Cache-Control', 'public, max-age=60');
    }
}
