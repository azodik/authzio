<?php

namespace App\Http\Controllers\Oidc;

use App\Http\Controllers\Controller;
use App\Models\OAuthAccessToken;
use App\Services\Oidc\DpopService;
use App\Services\Oidc\IdTokenIssuer;
use App\Services\Oidc\IssuerResolver;
use App\Services\Oidc\MtlsService;
use App\Services\Oidc\OAuthTokenService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

#[Group('OAuth & OIDC protocol', description: 'OAuth 2.1 and OpenID Connect protocol endpoints for applications.', weight: 230)]
class TokenController extends Controller
{
    public function __construct(
        private readonly IssuerResolver $issuerResolver,
        private readonly OAuthTokenService $tokens,
        private readonly IdTokenIssuer $idTokens,
        private readonly DpopService $dpop,
        private readonly MtlsService $mtls,
    ) {}

    /**
     * Exchange an authorization code or refresh token.
     *
     * OAuth 2.1 token endpoint supporting authorization_code, refresh_token, and client_credentials grants. Authenticate the client with HTTP Basic or client credentials in the request body.
     */
    public function token(Request $request): JsonResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $input = $this->normalizeInput($request);
        $this->markContext($request, $organization->id, $input['client_id'] ?? null);

        if (($mtlsThumbprint = $this->mtls->thumbprint($request)) !== null) {
            $input['_mtls_x5t'] = $mtlsThumbprint;
        }

        if ($request->hasHeader('DPoP')) {
            try {
                $proof = $this->dpop->verify($request, 'POST', $request->fullUrl());
                $input['_dpop_jkt'] = $proof['jkt'];
            } catch (ValidationException $exception) {
                return response()->json([
                    'error' => 'invalid_dpop_proof',
                    'error_description' => collect($exception->errors())->flatten()->first(),
                ], 400);
            }
        }

        try {
            $response = $this->tokens->issue($organization, $input);
        } catch (ValidationException $exception) {
            $errors = collect($exception->errors());
            $isDpop = $errors->has('DPoP');

            return response()->json([
                'error' => $isDpop ? 'invalid_dpop_proof' : 'invalid_request',
                'error_description' => $errors->flatten()->first(),
            ], 400);
        }

        return response()->json($response);
    }

    /**
     * Get OpenID Connect user info.
     *
     * Returns claims for the user associated with the presented OAuth access token.
     */
    public function userinfo(Request $request): JsonResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $this->markContext($request, $organization->id);
        $token = $this->bearerToken($request);

        if ($token === null) {
            return response()->json(['error' => 'invalid_token'], 401);
        }

        $access = OAuthAccessToken::query()->where('id', $token)->first();

        if ($access === null
            || $access->revoked
            || ($access->expires_at !== null && $access->expires_at->isPast())
            || $access->client?->organization_id !== $organization->id
            || $access->user === null
        ) {
            return response()->json(['error' => 'invalid_token'], 401);
        }

        $this->markContext($request, $organization->id, $access->client_id);

        if ($access->mtls_x5t !== null && ! hash_equals((string) $access->mtls_x5t, (string) $this->mtls->thumbprint($request))) {
            return response()->json(['error' => 'invalid_token'], 401);
        }

        if ($access->dpop_jkt !== null) {
            try {
                $proof = $this->dpop->verify($request, $request->method(), $request->fullUrl());
                if (! hash_equals((string) $access->dpop_jkt, $proof['jkt'])) {
                    return response()->json(['error' => 'invalid_token'], 401);
                }
            } catch (ValidationException) {
                return response()->json(['error' => 'invalid_dpop_proof'], 401);
            }
        }

        $user = $access->user;
        $scopes = $access->scopes ?? [];
        $claims = array_merge(
            ['sub' => $user->uuid],
            $this->idTokens->claimsFor($organization, $user, $access->client, $scopes),
        );

        return response()->json($claims);
    }

    /**
     * Revoke an OAuth token.
     *
     * Revokes an access or refresh token per RFC 7009.
     */
    public function revoke(Request $request): JsonResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $input = $this->normalizeInput($request);
        $this->markContext($request, $organization->id, $input['client_id'] ?? null);
        $this->tokens->revoke(
            isset($input['token']) ? (string) $input['token'] : null,
            isset($input['token_type_hint']) ? (string) $input['token_type_hint'] : null,
        );

        return response()->json(new \stdClass);
    }

    /**
     * Introspect an OAuth token.
     *
     * Returns whether an access or refresh token is active along with its metadata per RFC 7662.
     */
    public function introspect(Request $request): JsonResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $input = $this->normalizeInput($request);
        $this->markContext($request, $organization->id, $input['client_id'] ?? null);
        $token = (string) ($input['token'] ?? '');

        return response()->json($this->tokens->introspect($organization, $token));
    }

    private function markContext(Request $request, string $organizationId, mixed $clientId = null): void
    {
        $request->attributes->set('authzio.organization_id', $organizationId);

        if (is_string($clientId) && $clientId !== '') {
            $request->attributes->set('authzio.oauth_client_id', $clientId);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeInput(Request $request): array
    {
        $input = $request->all();

        $auth = $request->header('Authorization');
        if (is_string($auth) && str_starts_with($auth, 'Basic ')) {
            $decoded = base64_decode(substr($auth, 6), true);
            if (is_string($decoded) && str_contains($decoded, ':')) {
                [$id, $secret] = explode(':', $decoded, 2);
                $input['client_id'] ??= $id;
                $input['client_secret'] ??= $secret;
            }
        }

        return $input;
    }

    private function bearerToken(Request $request): ?string
    {
        $header = $request->header('Authorization');
        if (is_string($header) && preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) === 1) {
            return $matches[1];
        }

        $token = $request->query('access_token');

        return is_string($token) && $token !== '' ? $token : null;
    }
}
