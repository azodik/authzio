<?php

namespace App\Services\Oidc;

use App\Models\Organization;
use App\Models\OrganizationSigningKey;
use App\Services\Billing\PlanEntitlements;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class SigningKeyService
{
    public function __construct(
        private readonly PlanEntitlements $entitlements,
    ) {}

    public function ensureActiveKey(Organization $organization): OrganizationSigningKey
    {
        $active = OrganizationSigningKey::query()
            ->where('organization_id', $organization->id)
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->first();

        if ($active !== null) {
            return $active;
        }

        return $this->generate($organization, custom: false);
    }

    public function generate(Organization $organization, bool $custom = false, string $alg = 'RS256'): OrganizationSigningKey
    {
        $alg = strtoupper($alg);
        if (! in_array($alg, ['RS256', 'PS256', 'ES256'], true)) {
            throw ValidationException::withMessages([
                'alg' => ['Supported signing algorithms are RS256, PS256, and ES256.'],
            ]);
        }

        if ($alg === 'ES256') {
            $keypair = openssl_pkey_new([
                'private_key_type' => OPENSSL_KEYTYPE_EC,
                'curve_name' => 'prime256v1',
            ]);
            $expectedType = OPENSSL_KEYTYPE_EC;
        } else {
            $keypair = openssl_pkey_new([
                'private_key_bits' => 2048,
                'private_key_type' => OPENSSL_KEYTYPE_RSA,
            ]);
            $expectedType = OPENSSL_KEYTYPE_RSA;
        }

        if ($keypair === false) {
            throw new RuntimeException('Unable to generate signing key pair.');
        }

        openssl_pkey_export($keypair, $privatePem);
        $details = openssl_pkey_get_details($keypair);

        if ($details === false || ($details['type'] ?? null) !== $expectedType) {
            throw new RuntimeException('Unable to read signing key details.');
        }

        /** @var array<string, string> $keyDetails */
        $keyDetails = $details;
        $kid = 'authzio_'.Str::lower(Str::random(16));

        return DB::transaction(function () use ($organization, $privatePem, $keyDetails, $kid, $custom, $alg, $expectedType): OrganizationSigningKey {
            OrganizationSigningKey::query()
                ->where('organization_id', $organization->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'rotated_at' => now(),
                ]);

            $rsa = (array) ($keyDetails['rsa'] ?? []);
            $jwk = $expectedType === OPENSSL_KEYTYPE_EC
                ? $this->ecToJwk($keyDetails, $kid, $alg)
                : $this->rsaToJwk((string) ($rsa['n'] ?? ''), (string) ($rsa['e'] ?? ''), $kid, $alg);

            return OrganizationSigningKey::query()->create([
                'organization_id' => $organization->id,
                'kid' => $kid,
                'alg' => $alg,
                'public_jwk' => $jwk,
                'private_key' => $privatePem,
                'is_active' => true,
                'is_custom' => $custom,
            ]);
        });
    }

    public function importPem(Organization $organization, string $privatePem, ?string $kid = null, ?string $alg = null): OrganizationSigningKey
    {
        $this->entitlements->assertCustomJwks($organization);

        $privatePem = trim($privatePem);
        $resource = openssl_pkey_get_private($privatePem);

        if ($resource === false) {
            throw ValidationException::withMessages([
                'private_key' => ['Invalid RSA private key PEM.'],
            ]);
        }

        $details = openssl_pkey_get_details($resource);
        if ($details === false) {
            throw ValidationException::withMessages([
                'private_key' => ['Invalid private key.'],
            ]);
        }

        $type = $details['type'] ?? null;
        if (! in_array($type, [OPENSSL_KEYTYPE_RSA, OPENSSL_KEYTYPE_EC], true)) {
            throw ValidationException::withMessages([
                'private_key' => ['Only RSA and EC P-256 private keys are supported.'],
            ]);
        }

        $resolvedAlg = $alg !== null && $alg !== '' ? strtoupper($alg) : ($type === OPENSSL_KEYTYPE_EC ? 'ES256' : 'RS256');
        if ($type === OPENSSL_KEYTYPE_EC && $resolvedAlg !== 'ES256') {
            throw ValidationException::withMessages([
                'alg' => ['EC keys must use ES256.'],
            ]);
        }
        if ($type === OPENSSL_KEYTYPE_RSA && ! in_array($resolvedAlg, ['RS256', 'PS256'], true)) {
            throw ValidationException::withMessages([
                'alg' => ['RSA keys must use RS256 or PS256.'],
            ]);
        }

        /** @var array<string, mixed> $keyDetails */
        $keyDetails = $details;
        $resolvedKid = $kid !== null && $kid !== ''
            ? $kid
            : 'custom_'.Str::lower(Str::random(12));

        return DB::transaction(function () use ($organization, $privatePem, $keyDetails, $resolvedKid, $resolvedAlg, $type): OrganizationSigningKey {
            OrganizationSigningKey::query()
                ->where('organization_id', $organization->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'rotated_at' => now(),
                ]);

            $rsa = (array) ($keyDetails['rsa'] ?? []);
            $jwk = $type === OPENSSL_KEYTYPE_EC
                ? $this->ecToJwk($keyDetails, $resolvedKid, $resolvedAlg)
                : $this->rsaToJwk((string) ($rsa['n'] ?? ''), (string) ($rsa['e'] ?? ''), $resolvedKid, $resolvedAlg);

            return OrganizationSigningKey::query()->create([
                'organization_id' => $organization->id,
                'kid' => $resolvedKid,
                'alg' => $resolvedAlg,
                'public_jwk' => $jwk,
                'private_key' => $privatePem,
                'is_active' => true,
                'is_custom' => true,
            ]);
        });
    }

    public function activate(Organization $organization, OrganizationSigningKey $key): OrganizationSigningKey
    {
        abort_unless($key->organization_id === $organization->id, 404);

        return DB::transaction(function () use ($organization, $key): OrganizationSigningKey {
            OrganizationSigningKey::query()
                ->where('organization_id', $organization->id)
                ->where('is_active', true)
                ->whereKeyNot($key->id)
                ->update(['is_active' => false, 'rotated_at' => now()]);

            $key->update(['is_active' => true, 'rotated_at' => null]);

            return $key->fresh() ?? $key;
        });
    }

    public function deactivate(Organization $organization, OrganizationSigningKey $key): OrganizationSigningKey
    {
        abort_unless($key->organization_id === $organization->id, 404);

        $activeOthers = OrganizationSigningKey::query()
            ->where('organization_id', $organization->id)
            ->where('is_active', true)
            ->whereKeyNot($key->id)
            ->exists();

        if ($key->is_active && ! $activeOthers) {
            throw ValidationException::withMessages([
                'key' => ['At least one active signing key is required.'],
            ]);
        }

        $key->update(['is_active' => false, 'rotated_at' => now()]);

        return $key->fresh() ?? $key;
    }

    /**
     * @return list<string>
     */
    public function supportedAlgorithms(Organization $organization): array
    {
        $algorithms = OrganizationSigningKey::query()
            ->where('organization_id', $organization->id)
            ->where('is_active', true)
            ->pluck('alg')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $algorithms !== [] ? $algorithms : ['RS256'];
    }

    /**
     * @return array{keys: list<array<string, mixed>>}
     */
    public function jwks(Organization $organization): array
    {
        $this->ensureActiveKey($organization);

        $keys = OrganizationSigningKey::query()
            ->where('organization_id', $organization->id)
            ->where('is_active', true)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (OrganizationSigningKey $key) => $key->public_jwk)
            ->values()
            ->all();

        return ['keys' => $keys];
    }

    /**
     * @return list<array{id: string, kid: string, alg: string, is_active: bool, is_custom: bool, created_at: string|null}>
     */
    public function listForConsole(Organization $organization): array
    {
        $this->ensureActiveKey($organization);

        return OrganizationSigningKey::query()
            ->where('organization_id', $organization->id)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (OrganizationSigningKey $key) => [
                'id' => $key->id,
                'kid' => $key->kid,
                'alg' => $key->alg,
                'is_active' => $key->is_active,
                'is_custom' => $key->is_custom,
                'created_at' => $key->created_at?->toIso8601String(),
                'public_jwk' => $key->public_jwk,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function rsaToJwk(string $n, string $e, string $kid, string $alg = 'RS256'): array
    {
        return [
            'kty' => 'RSA',
            'use' => 'sig',
            'alg' => $alg,
            'kid' => $kid,
            'n' => $this->base64UrlEncode($n),
            'e' => $this->base64UrlEncode($e),
        ];
    }

    /**
     * @param  array<string, mixed>  $details
     * @return array<string, string>
     */
    private function ecToJwk(array $details, string $kid, string $alg): array
    {
        /** @var array{x: string, y: string} $ec */
        $ec = $details['ec'];

        return [
            'kty' => 'EC',
            'crv' => 'P-256',
            'use' => 'sig',
            'alg' => $alg,
            'kid' => $kid,
            'x' => $this->base64UrlEncode($ec['x']),
            'y' => $this->base64UrlEncode($ec['y']),
        ];
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
