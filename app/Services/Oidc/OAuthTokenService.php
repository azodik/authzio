<?php

namespace App\Services\Oidc;

use App\Enums\UsageEventType;
use App\Models\OAuthAccessToken;
use App\Models\OAuthAuthCode;
use App\Models\OAuthClient;
use App\Models\OAuthDeviceCode;
use App\Models\OAuthRefreshToken;
use App\Models\Organization;
use App\Models\User;
use App\Services\Billing\UsageTracker;
use App\Services\Users\ApplicationUserTracker;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OAuthTokenService
{
    public function __construct(
        private readonly IdTokenIssuer $idTokens,
        private readonly UsageTracker $usageTracker,
        private readonly ApplicationUserTracker $applicationUsers,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function issue(Organization $organization, array $input): array
    {
        $grantType = (string) ($input['grant_type'] ?? '');

        return match ($grantType) {
            'authorization_code' => $this->authorizationCode($organization, $input),
            'refresh_token' => $this->refreshToken($organization, $input),
            'client_credentials' => $this->clientCredentials($organization, $input),
            'urn:ietf:params:oauth:grant-type:device_code' => $this->deviceCode($organization, $input),
            'urn:ietf:params:oauth:grant-type:token-exchange' => $this->tokenExchange($organization, $input),
            default => throw ValidationException::withMessages([
                'grant_type' => ['Unsupported grant_type.'],
            ]),
        };
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function authorizationCode(Organization $organization, array $input): array
    {
        $client = $this->authenticateClient($organization, $input, requireConfidential: false);
        $code = (string) ($input['code'] ?? '');
        $redirectUri = (string) ($input['redirect_uri'] ?? '');
        $codeVerifier = (string) ($input['code_verifier'] ?? '');

        $authCode = OAuthAuthCode::query()->where('id', $code)->first();

        if ($authCode === null
            || $authCode->revoked
            || Carbon::parse((string) $authCode->expires_at)->isPast()
            || $authCode->client_id !== $client->id
        ) {
            throw ValidationException::withMessages([
                'code' => ['Invalid or expired authorization code.'],
            ]);
        }

        if ($authCode->redirect_uri !== $redirectUri) {
            throw ValidationException::withMessages([
                'redirect_uri' => ['redirect_uri mismatch.'],
            ]);
        }

        if ($authCode->code_challenge !== null) {
            if ($codeVerifier === '') {
                throw ValidationException::withMessages([
                    'code_verifier' => ['PKCE code_verifier is required.'],
                ]);
            }

            $method = $authCode->code_challenge_method ?: 'S256';
            $computed = $method === 'plain'
                ? $codeVerifier
                : rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

            if (! hash_equals($authCode->code_challenge, $computed)) {
                throw ValidationException::withMessages([
                    'code_verifier' => ['Invalid PKCE code_verifier.'],
                ]);
            }
        }

        $authCode->update(['revoked' => true]);

        /** @var User $user */
        $user = $authCode->user;
        $scopes = $authCode->scopes ?? [];

        return $this->createTokenResponse($organization, $client, $user, $scopes, $authCode->nonce, dpopJkt: $this->optionalString($input['_dpop_jkt'] ?? null));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function refreshToken(Organization $organization, array $input): array
    {
        $client = $this->authenticateClient($organization, $input, requireConfidential: false);
        $refreshId = (string) ($input['refresh_token'] ?? '');

        $refresh = OAuthRefreshToken::query()->where('id', $refreshId)->first();
        $access = $refresh?->accessToken;

        if ($refresh !== null && $refresh->revoked) {
            $this->revokeTokenFamily($refresh);
        }

        if ($refresh === null
            || $refresh->revoked
            || ($refresh->expires_at !== null && Carbon::parse((string) $refresh->expires_at)->isPast())
            || $access === null
            || $access->revoked
            || $access->client_id !== $client->id
        ) {
            throw ValidationException::withMessages([
                'refresh_token' => ['Invalid refresh token.'],
            ]);
        }

        $familyId = $refresh->family_id ?? $refresh->id;
        $refresh->update(['revoked' => true]);
        $access->update(['revoked' => true]);

        $user = $access->user;
        abort_if($user === null, 400, 'Refresh token is not bound to a user.');

        return $this->createTokenResponse(
            $organization,
            $client,
            $user,
            $access->scopes ?? [],
            familyId: $familyId,
            dpopJkt: $access->dpop_jkt,
            mtlsX5t: $access->mtls_x5t,
        );
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function clientCredentials(Organization $organization, array $input): array
    {
        $client = $this->authenticateClient($organization, $input, requireConfidential: true);

        if (! in_array('client_credentials', $client->grant_types ?? [], true)) {
            throw ValidationException::withMessages([
                'grant_type' => ['Client is not allowed to use client_credentials.'],
            ]);
        }

        $scopes = $this->parseScopes((string) ($input['scope'] ?? ''));
        $rawAllowedScopes = $client->getAttribute('allowed_scopes');
        $allowedScopes = is_array($rawAllowedScopes) && $rawAllowedScopes !== []
            ? array_values(array_filter($rawAllowedScopes, 'is_string'))
            : (array) config('authzio.oidc.scopes_supported', ['openid', 'profile', 'email', 'offline_access']);
        foreach ($scopes as $requested) {
            if (! in_array($requested, $allowedScopes, true)) {
                throw ValidationException::withMessages([
                    'scope' => ["Unsupported scope: {$requested}"],
                ]);
            }
        }

        $access = $this->storeAccessToken($client, null, $scopes, name: 'client_credentials', dpopJkt: $this->optionalString($input['_dpop_jkt'] ?? null), mtlsX5t: $this->optionalString($input['_mtls_x5t'] ?? null));

        return [
            'access_token' => $access->id,
            'token_type' => 'Bearer',
            'expires_in' => (int) config('authzio.oidc.access_token_ttl', 3600),
            'scope' => implode(' ', $scopes),
        ];
    }

    /**
     * @param  list<string>  $scopes
     * @return array<string, mixed>
     */
    private function createTokenResponse(
        Organization $organization,
        OAuthClient $client,
        User $user,
        array $scopes,
        ?string $nonce = null,
        ?string $familyId = null,
        ?string $dpopJkt = null,
        ?string $mtlsX5t = null,
    ): array {
        $access = $this->storeAccessToken($client, $user, $scopes, name: 'authorization_code', dpopJkt: $dpopJkt, mtlsX5t: $mtlsX5t);
        $refresh = null;

        if (in_array('offline_access', $scopes, true) || in_array('refresh_token', $client->grant_types ?? [], true)) {
            $refresh = OAuthRefreshToken::query()->create([
                'id' => Str::random(80),
                'access_token_id' => $access->id,
                'family_id' => $familyId ?? Str::random(80),
                'revoked' => false,
                'expires_at' => now()->addSeconds((int) config('authzio.oidc.refresh_token_ttl', 2_592_000)),
            ]);
        }

        $this->usageTracker->record(
            $organization,
            UsageEventType::TokenIssued,
            $user->uuid,
            $user,
            ['application_id' => $client->id],
        );
        $this->usageTracker->recordUserAuthenticated($organization, $user, $client->id);
        $this->applicationUsers->record($client, $user);

        $response = [
            'access_token' => $access->id,
            'token_type' => 'Bearer',
            'expires_in' => (int) config('authzio.oidc.access_token_ttl', 3600),
            'scope' => implode(' ', $scopes),
        ];

        if ($refresh !== null) {
            $response['refresh_token'] = $refresh->id;
        }

        if (in_array('openid', $scopes, true)) {
            $response['id_token'] = $this->idTokens->issue(
                $organization,
                $user,
                $client->id,
                $scopes,
                $nonce,
                (int) config('authzio.oidc.id_token_ttl', 3600),
            );
        }

        return $response;
    }

    /**
     * @param  list<string>  $scopes
     */
    private function storeAccessToken(
        OAuthClient $client,
        ?User $user,
        array $scopes,
        string $name,
        ?string $dpopJkt = null,
        ?string $mtlsX5t = null,
    ): OAuthAccessToken {
        return OAuthAccessToken::query()->create([
            'id' => Str::random(80),
            'user_id' => $user?->id,
            'client_id' => $client->id,
            'name' => $name,
            'scopes' => $scopes,
            'dpop_jkt' => $dpopJkt,
            'mtls_x5t' => $mtlsX5t,
            'revoked' => false,
            'expires_at' => now()->addSeconds((int) config('authzio.oidc.access_token_ttl', 3600)),
        ]);
    }

    private function revokeTokenFamily(OAuthRefreshToken $refresh): void
    {
        $familyId = $refresh->family_id;
        if ($familyId === null || $familyId === '') {
            return;
        }

        $accessIds = OAuthRefreshToken::query()
            ->where('family_id', $familyId)
            ->pluck('access_token_id')
            ->filter()
            ->all();

        if ($accessIds !== []) {
            OAuthAccessToken::query()->whereIn('id', $accessIds)->update(['revoked' => true]);
        }

        OAuthRefreshToken::query()
            ->where('family_id', $familyId)
            ->update(['revoked' => true]);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public function authenticateClient(
        Organization $organization,
        array $input,
        bool $requireConfidential,
    ): OAuthClient {
        $clientId = (string) ($input['client_id'] ?? '');
        $clientSecret = (string) ($input['client_secret'] ?? '');

        $client = OAuthClient::query()
            ->where('id', $clientId)
            ->where('organization_id', $organization->id)
            ->whereNull('revoked_at')
            ->first();

        if ($client === null) {
            throw ValidationException::withMessages([
                'client_id' => ['Unknown client_id.'],
            ]);
        }

        if ($client->is_confidential || $requireConfidential) {
            if ($client->secret === null || $clientSecret === '' || ! Hash::check($clientSecret, $client->secret)) {
                throw ValidationException::withMessages([
                    'client_secret' => ['Invalid client credentials.'],
                ]);
            }
        }

        if ($client->dpop_required && $this->optionalString($input['_dpop_jkt'] ?? null) === null) {
            throw ValidationException::withMessages([
                'DPoP' => ['This client requires DPoP-bound access tokens.'],
            ]);
        }

        return $client;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function deviceCode(Organization $organization, array $input): array
    {
        $client = $this->authenticateClient($organization, $input, requireConfidential: true);
        $code = (string) ($input['device_code'] ?? '');
        $record = OAuthDeviceCode::query()
            ->where('device_code', $code)
            ->where('organization_id', $organization->id)
            ->where('client_id', $client->id)
            ->first();

        if ($record === null || Carbon::parse((string) $record->expires_at)->isPast()) {
            throw ValidationException::withMessages(['device_code' => ['Invalid or expired device code.']]);
        }

        if ($record->status === 'pending') {
            throw ValidationException::withMessages(['authorization_pending' => ['The user has not approved this device yet.']]);
        }
        if ($record->status !== 'approved' || $record->user === null) {
            throw ValidationException::withMessages(['access_denied' => ['The device authorization was denied.']]);
        }

        $record->update(['status' => 'consumed']);

        return $this->createTokenResponse(
            $organization,
            $client,
            $record->user,
            $record->scopes ?? [],
            dpopJkt: $this->optionalString($input['_dpop_jkt'] ?? null),
            mtlsX5t: $this->optionalString($input['_mtls_x5t'] ?? null),
        );
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function tokenExchange(Organization $organization, array $input): array
    {
        $client = $this->authenticateClient($organization, $input, requireConfidential: true);
        $subjectToken = (string) ($input['subject_token'] ?? '');
        $subjectType = (string) ($input['subject_token_type'] ?? 'urn:ietf:params:oauth:token-type:access_token');

        if ($subjectToken === '' || ! in_array($subjectType, [
            'urn:ietf:params:oauth:token-type:access_token',
            'urn:ietf:params:oauth:token-type:refresh_token',
        ], true)) {
            throw ValidationException::withMessages(['subject_token' => ['A supported subject_token is required.']]);
        }

        $subject = OAuthAccessToken::query()->whereKey($subjectToken)->first();
        if ($subject === null
            || $subject->revoked
            || ($subject->expires_at !== null && Carbon::parse((string) $subject->expires_at)->isPast())
            || $subject->client?->organization_id !== $organization->id
        ) {
            throw ValidationException::withMessages(['subject_token' => ['Invalid or expired subject_token.']]);
        }

        $requested = $this->parseScopes((string) ($input['scope'] ?? ''));
        $scopes = $requested !== [] ? $requested : ($subject->scopes ?? []);
        $subjectScopes = $subject->scopes ?? [];
        foreach ($scopes as $scope) {
            if (! in_array($scope, $subjectScopes, true)) {
                throw ValidationException::withMessages(['scope' => ["Scope {$scope} exceeds the subject token scope."]]);
            }
        }

        $access = $this->storeAccessToken($client, $subject->user, $scopes, name: 'token_exchange', dpopJkt: $this->optionalString($input['_dpop_jkt'] ?? null), mtlsX5t: $this->optionalString($input['_mtls_x5t'] ?? null));

        return [
            'access_token' => $access->id,
            'issued_token_type' => 'urn:ietf:params:oauth:token-type:access_token',
            'token_type' => 'Bearer',
            'expires_in' => (int) config('authzio.oidc.access_token_ttl', 3600),
            'scope' => implode(' ', $scopes),
        ];
    }

    private function optionalString(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * @return list<string>
     */
    private function parseScopes(string $scope): array
    {
        if (trim($scope) === '') {
            return [];
        }

        return array_values(array_unique(array_filter(preg_split('/\s+/', trim($scope)) ?: [])));
    }

    public function revoke(?string $token, ?string $hint = null): void
    {
        if ($token === null || $token === '') {
            return;
        }

        if ($hint === 'refresh_token' || OAuthRefreshToken::query()->where('id', $token)->exists()) {
            $refresh = OAuthRefreshToken::query()->where('id', $token)->first();
            if ($refresh !== null) {
                $refresh->update(['revoked' => true]);
                $refresh->accessToken?->update(['revoked' => true]);
            }

            return;
        }

        OAuthAccessToken::query()->where('id', $token)->update(['revoked' => true]);
        OAuthRefreshToken::query()->where('access_token_id', $token)->update(['revoked' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    public function introspect(Organization $organization, string $token): array
    {
        $access = OAuthAccessToken::query()->where('id', $token)->first();

        if ($access === null
            || $access->revoked
            || ($access->expires_at !== null && Carbon::parse((string) $access->expires_at)->isPast())
            || $access->client?->organization_id !== $organization->id
        ) {
            return ['active' => false];
        }

        $result = [
            'active' => true,
            'scope' => implode(' ', $access->scopes ?? []),
            'client_id' => $access->client_id,
            'token_type' => 'Bearer',
            'exp' => $access->expires_at?->timestamp,
            'iat' => $access->created_at?->timestamp,
            'sub' => $access->user?->uuid,
            'username' => $access->user?->email,
        ];

        if ($access->dpop_jkt !== null || $access->mtls_x5t !== null) {
            $result['cnf'] = array_filter([
                'jkt' => $access->dpop_jkt,
                'x5t#S256' => $access->mtls_x5t,
            ]);
        }

        return $result;
    }
}
