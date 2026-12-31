<?php

namespace App\Services\Oidc;

use App\Models\OAuthAuthCode;
use App\Models\OAuthClient;
use App\Models\OAuthParRequest;
use App\Models\User;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthorizationService
{
    public function __construct(
        private readonly SigningKeyService $signingKeys,
        private readonly IdTokenIssuer $idTokens,
        private readonly IssuerResolver $issuerResolver,
    ) {}

    /**
     * @param  array<string, mixed>  $params
     * @return array{client: OAuthClient, scopes: list<string>, redirect_uri: string, state: string|null, nonce: string|null, code_challenge: string|null, code_challenge_method: string|null, response_mode: string}
     */
    public function validateAuthorizeRequest(array $params, string $organizationId): array
    {
        if (is_string($params['request_uri'] ?? null) && $params['request_uri'] !== '') {
            $par = OAuthParRequest::query()
                ->where('request_uri', $params['request_uri'])
                ->where('organization_id', $organizationId)
                ->first();

            if ($par === null || Carbon::parse((string) $par->expires_at)->isPast()) {
                throw ValidationException::withMessages([
                    'request_uri' => ['Invalid or expired request_uri.'],
                ]);
            }

            $parParams = $par->getAttribute('params');
            $params = array_merge(is_array($parParams) ? $parParams : [], array_filter([
                'client_id' => $params['client_id'] ?? null,
                'state' => $params['state'] ?? null,
            ], fn ($value) => $value !== null && $value !== ''));
        }

        if (is_string($params['request'] ?? null) && $params['request'] !== '') {
            $params = $this->decodeRequestObject($params, $organizationId);
        }

        $clientId = (string) ($params['client_id'] ?? '');
        $redirectUri = (string) ($params['redirect_uri'] ?? '');
        $responseType = (string) ($params['response_type'] ?? '');
        $scope = (string) ($params['scope'] ?? 'openid');
        $state = isset($params['state']) ? (string) $params['state'] : null;
        $nonce = isset($params['nonce']) ? (string) $params['nonce'] : null;
        $codeChallenge = isset($params['code_challenge']) ? (string) $params['code_challenge'] : null;
        $codeChallengeMethod = isset($params['code_challenge_method']) ? (string) $params['code_challenge_method'] : null;
        $responseMode = (string) ($params['response_mode'] ?? 'query');
        if (! in_array($responseMode, ['query', 'jwt'], true)) {
            throw ValidationException::withMessages([
                'response_mode' => ['Unsupported response_mode. Use query or jwt.'],
            ]);
        }

        if ($responseType !== 'code') {
            throw ValidationException::withMessages([
                'response_type' => ['Only response_type=code is supported.'],
            ]);
        }

        $client = OAuthClient::query()
            ->where('id', $clientId)
            ->where('organization_id', $organizationId)
            ->whereNull('revoked_at')
            ->first();

        if ($client === null) {
            throw ValidationException::withMessages([
                'client_id' => ['Unknown client_id.'],
            ]);
        }

        $allowed = $client->redirect_uris ?? [];
        if ($redirectUri === '' || ! in_array($redirectUri, $allowed, true)) {
            throw ValidationException::withMessages([
                'redirect_uri' => ['redirect_uri is not registered for this client.'],
            ]);
        }

        if (! $client->is_confidential) {
            if ($codeChallenge === null || $codeChallenge === '') {
                throw ValidationException::withMessages([
                    'code_challenge' => ['PKCE code_challenge is required for public clients.'],
                ]);
            }
            if ($codeChallengeMethod !== null && $codeChallengeMethod !== 'S256') {
                throw ValidationException::withMessages([
                    'code_challenge_method' => ['Only S256 is supported.'],
                ]);
            }
            $codeChallengeMethod = 'S256';
        } elseif ($codeChallenge !== null && $codeChallengeMethod !== null && $codeChallengeMethod !== 'S256') {
            throw ValidationException::withMessages([
                'code_challenge_method' => ['Only S256 is supported.'],
            ]);
        }

        $scopes = array_values(array_unique(array_filter(preg_split('/\s+/', trim($scope)) ?: [])));
        if ($scopes === []) {
            $scopes = ['openid'];
        }

        $rawClientScopes = $client->getAttribute('allowed_scopes');
        $clientScopes = is_array($rawClientScopes) ? array_values(array_filter($rawClientScopes, 'is_string')) : [];
        $supported = $clientScopes !== []
            ? $clientScopes
            : config('authzio.oidc.scopes_supported', ['openid', 'profile', 'email', 'offline_access']);
        $supported[] = 'openid';
        foreach ($scopes as $requested) {
            if (! in_array($requested, $supported, true)) {
                throw ValidationException::withMessages([
                    'scope' => ["Unsupported scope: {$requested}"],
                ]);
            }
        }

        return [
            'client' => $client,
            'scopes' => $scopes,
            'redirect_uri' => $redirectUri,
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => $codeChallengeMethod,
            'response_mode' => $responseMode,
        ];
    }

    /**
     * @param  list<string>  $scopes
     */
    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    private function decodeRequestObject(array $params, string $organizationId): array
    {
        $requestJwt = (string) $params['request'];
        $segments = explode('.', $requestJwt);
        if (count($segments) !== 3) {
            throw ValidationException::withMessages(['request' => ['Invalid request object JWT.']]);
        }

        $header = json_decode((string) base64_decode(strtr($segments[0], '-_', '+/'), true), true);
        $unverified = json_decode((string) base64_decode(strtr($segments[1], '-_', '+/'), true), true);
        if (! is_array($header) || ! is_array($unverified)) {
            throw ValidationException::withMessages(['request' => ['Invalid request object JWT.']]);
        }

        $clientId = (string) ($unverified['client_id'] ?? $params['client_id'] ?? '');
        $client = OAuthClient::query()
            ->where('id', $clientId)
            ->where('organization_id', $organizationId)
            ->whereNull('revoked_at')
            ->first();

        $clientJwks = $client?->getAttribute('jwks');
        if ($client === null || ! is_array($clientJwks) || $clientJwks === []) {
            throw ValidationException::withMessages(['request' => ['Client has no JWKS for signed request objects.']]);
        }

        $keys = JWK::parseKeySet(['keys' => $clientJwks], (string) ($header['alg'] ?? 'RS256'));
        $key = $keys[(string) ($header['kid'] ?? '')] ?? reset($keys);
        if ($key === false) {
            throw ValidationException::withMessages(['request' => ['No matching request object signing key.']]);
        }

        try {
            $claims = (array) JWT::decode($requestJwt, $key);
        } catch (Throwable) {
            throw ValidationException::withMessages(['request' => ['Invalid request object signature.']]);
        }

        unset($claims['iss'], $claims['aud'], $claims['exp'], $claims['nbf'], $claims['iat'], $claims['jti']);

        if (isset($params['client_id']) && $params['client_id'] !== '' && $params['client_id'] !== $clientId) {
            throw ValidationException::withMessages(['client_id' => ['request object client_id does not match.']]);
        }

        return array_merge($params, $claims, ['client_id' => $clientId]);
    }

    public function createAuthorizationCode(
        OAuthClient $client,
        User $user,
        array $scopes,
        string $redirectUri,
        ?string $nonce,
        ?string $codeChallenge,
        ?string $codeChallengeMethod,
    ): OAuthAuthCode {
        return OAuthAuthCode::query()->create([
            'id' => Str::random(64),
            'client_id' => $client->id,
            'user_id' => $user->id,
            'scopes' => $scopes,
            'redirect_uri' => $redirectUri,
            'nonce' => $nonce,
            'revoked' => false,
            'expires_at' => now()->addMinutes((int) config('authzio.oidc.auth_code_ttl_minutes', 10)),
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => $codeChallengeMethod,
        ]);
    }

    public function redirectWithCode(string $redirectUri, string $code, ?string $state): string
    {
        $query = http_build_query(array_filter([
            'code' => $code,
            'state' => $state,
        ], fn ($value) => $value !== null && $value !== ''));

        $separator = str_contains($redirectUri, '?') ? '&' : '?';

        return $redirectUri.$separator.$query;
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    public function redirectWithJwt(string $redirectUri, array $claims, OAuthClient $client): string
    {
        $organization = $client->organization;
        abort_if($organization === null, 500);
        $key = $this->signingKeys->ensureActiveKey($organization);
        $payload = [
            'iss' => $this->issuerResolver->issuerUrl($organization),
            'aud' => $client->id,
            'iat' => time(),
            'exp' => time() + 120,
            ...$claims,
        ];
        $jwt = $this->idTokens->encode($key, $payload);
        $separator = str_contains($redirectUri, '?') ? '&' : '?';

        return $redirectUri.$separator.'response='.rawurlencode($jwt);
    }

    public function redirectWithError(string $redirectUri, string $error, string $description, ?string $state): string
    {
        $query = http_build_query(array_filter([
            'error' => $error,
            'error_description' => $description,
            'state' => $state,
        ], fn ($value) => $value !== null && $value !== ''));

        $separator = str_contains($redirectUri, '?') ? '&' : '?';

        return $redirectUri.$separator.$query;
    }
}
