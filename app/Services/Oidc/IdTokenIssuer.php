<?php

namespace App\Services\Oidc;

use App\Models\OAuthClient;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizationSigningKey;
use App\Models\User;
use App\Models\UserIdentity;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class IdTokenIssuer
{
    public function __construct(
        private readonly SigningKeyService $signingKeys,
        private readonly IssuerResolver $issuerResolver,
    ) {}

    /**
     * @param  list<string>  $scopes
     */
    public function issue(
        Organization $organization,
        User $user,
        string $clientId,
        array $scopes,
        ?string $nonce = null,
        int $ttlSeconds = 3600,
    ): string {
        $key = $this->signingKeys->ensureActiveKey($organization);
        $client = OAuthClient::query()->find($clientId);
        $now = time();

        $payload = [
            'iss' => $this->issuerResolver->issuerUrl($organization),
            'sub' => $user->uuid,
            'aud' => $clientId,
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
            'auth_time' => $now,
        ];

        if ($client !== null) {
            $payload = array_merge($payload, $this->claimsFor($organization, $user, $client, $scopes));
        }

        if ($nonce !== null && $nonce !== '') {
            $payload['nonce'] = $nonce;
        }

        $sid = app(OidcLogoutNotifier::class)->sessionId();
        if ($sid !== null) {
            $payload['sid'] = $sid;
        }

        return $this->encode($key, $payload);
    }

    /**
     * Build standard and per-application claims for ID tokens and UserInfo.
     *
     * @param  list<string>  $scopes
     * @return array<string, mixed>
     */
    public function claimsFor(Organization $organization, User $user, OAuthClient $client, array $scopes): array
    {
        $claims = [];

        if (in_array('email', $scopes, true)) {
            $claims['email'] = $user->email;
            $claims['email_verified'] = $user->email_verified_at !== null;
        }

        if (in_array('profile', $scopes, true)) {
            $claims['name'] = $user->name;
            $claims['preferred_username'] = str_contains($user->email, '@') ? strstr($user->email, '@', true) : $user->email;
            $claims['updated_at'] = $user->updated_at?->timestamp;
            $locale = $user->preferred_locale;
            if (filled($locale)) {
                $claims['locale'] = $locale;
            }
        }

        $roles = $this->rolesFor($organization, $user);
        if (in_array('roles', $scopes, true)) {
            $claims['roles'] = $roles;
        }
        if (in_array('groups', $scopes, true)) {
            $claims['groups'] = $roles;
        }

        $rawClaims = $client->getAttribute('claims');
        $custom = is_array($rawClaims) ? $rawClaims : [];
        foreach ($custom as $name => $value) {
            if (! is_string($name) || in_array($name, ['iss', 'sub', 'aud', 'exp', 'iat', 'nonce', 'auth_time'], true)) {
                continue;
            }

            $claims[$name] = $this->resolveClaimValue($value, $user, $organization, $client, $roles);
        }

        return $claims;
    }

    /**
     * @param  list<string>  $roles
     */
    private function resolveClaimValue(mixed $value, User $user, Organization $organization, OAuthClient $client, array $roles): mixed
    {
        if (is_array($value)) {
            return array_map(fn (mixed $item): mixed => $this->resolveClaimValue($item, $user, $organization, $client, $roles), $value);
        }

        if (! is_string($value) || ! str_starts_with($value, '@')) {
            return $value;
        }

        return match ($value) {
            '@roles' => $roles,
            '@groups' => $roles,
            '@user.id' => $user->id,
            '@user.uuid' => $user->uuid,
            '@user.email' => $user->email,
            '@user.name' => $user->name,
            '@organization.id' => $organization->id,
            '@organization.slug' => $organization->slug,
            '@organization.name' => $organization->name,
            '@app.id' => $client->id,
            '@app.name' => $client->name,
            default => $value,
        };
    }

    /**
     * @return list<string>
     */
    private function rolesFor(Organization $organization, User $user): array
    {
        $membership = OrganizationMember::query()
            ->with('role')
            ->where('organization_id', $organization->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        $roles = [];
        $role = $membership?->role?->slug;
        if (is_string($role) && $role !== '') {
            $roles[] = $role;
        }

        $identities = UserIdentity::query()
            ->where('user_id', $user->id)
            ->where('organization_id', $organization->id)
            ->get();

        foreach ($identities as $identity) {
            $profile = $identity->getAttribute('profile');
            if (is_array($profile) && is_array($profile['roles'] ?? null)) {
                foreach ($profile['roles'] as $identityRole) {
                    if (is_string($identityRole) && $identityRole !== '') {
                        $roles[] = $identityRole;
                    }
                }
            }
        }

        return array_values(array_unique($roles));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function encode(OrganizationSigningKey $key, array $payload): string
    {
        $privateKey = openssl_pkey_get_private((string) $key->private_key);

        if ($privateKey === false) {
            throw new RuntimeException('Active signing key is invalid.');
        }

        return JWT::encode($payload, $privateKey, $key->alg ?: 'RS256', $key->kid);
    }

    /**
     * @return array<string, mixed>
     */
    public function verify(Organization $organization, string $token): array
    {
        $keys = OrganizationSigningKey::query()
            ->where('organization_id', $organization->id)
            ->orderByDesc('is_active')
            ->get();

        foreach ($keys as $key) {
            $privateKey = openssl_pkey_get_private((string) $key->private_key);

            if ($privateKey === false) {
                continue;
            }

            $details = openssl_pkey_get_details($privateKey);
            if ($details === false || ! isset($details['key'])) {
                continue;
            }

            try {
                $decoded = JWT::decode($token, new Key($details['key'], $key->alg ?: 'RS256'));
                /** @var array<string, mixed> $claims */
                $claims = (array) $decoded;

                if (($claims['iss'] ?? null) === $this->issuerResolver->issuerUrl($organization)) {
                    return $claims;
                }
            } catch (Throwable) {
                continue;
            }
        }

        throw new InvalidArgumentException('Invalid ID token.');
    }
}
