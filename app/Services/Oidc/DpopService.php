<?php

namespace App\Services\Oidc;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use Throwable;

class DpopService
{
    /**
     * Verify a DPoP proof JWT and return its JWK thumbprint.
     *
     * @return array{jkt: string, jwk: array<string, mixed>}
     */
    public function verify(Request $request, string $method, ?string $url = null): array
    {
        $proof = $request->header('DPoP');
        if (! is_string($proof) || trim($proof) === '') {
            throw ValidationException::withMessages(['DPoP' => ['A DPoP proof JWT is required.']]);
        }

        $parts = explode('.', $proof);
        if (count($parts) !== 3) {
            throw ValidationException::withMessages(['DPoP' => ['Invalid DPoP proof format.']]);
        }

        $header = json_decode((string) base64_decode(strtr($parts[0], '-_', '+/'), true), true);
        $payload = json_decode((string) base64_decode(strtr($parts[1], '-_', '+/'), true), true);

        if (! is_array($header) || ! is_array($payload)) {
            throw ValidationException::withMessages(['DPoP' => ['Invalid DPoP proof.']]);
        }
        if (! is_string($header['typ'] ?? null) || strtolower($header['typ']) !== 'dpop+jwt') {
            throw ValidationException::withMessages(['DPoP' => ['DPoP proof typ must be dpop+jwt.']]);
        }
        if (! is_array($header['jwk'] ?? null)) {
            throw ValidationException::withMessages(['DPoP' => ['DPoP proof must contain a public JWK.']]);
        }
        if (isset($header['jwk']['d']) || isset($header['jwk']['p']) || isset($header['jwk']['q'])) {
            throw ValidationException::withMessages(['DPoP' => ['DPoP proof must not contain a private key.']]);
        }

        $alg = (string) ($header['alg'] ?? 'RS256');
        if (! in_array($alg, ['RS256', 'PS256', 'ES256'], true)) {
            throw ValidationException::withMessages(['DPoP' => ['Unsupported DPoP signing algorithm.']]);
        }

        $key = JWK::parseKey($header['jwk'], $alg);
        if ($key === null) {
            throw ValidationException::withMessages(['DPoP' => ['Invalid DPoP public key.']]);
        }

        try {
            JWT::decode($proof, $key);
        } catch (Throwable) {
            throw ValidationException::withMessages(['DPoP' => ['Invalid DPoP proof signature.']]);
        }

        $htm = strtoupper((string) ($payload['htm'] ?? ''));
        if ($htm !== strtoupper($method)) {
            throw ValidationException::withMessages(['DPoP' => ['DPoP htm does not match the request method.']]);
        }

        $expectedUrl = $url ?? rtrim($request->fullUrl(), '?');
        $htu = (string) ($payload['htu'] ?? '');
        $normalize = static fn (string $value): string => rtrim(strtok($value, '?') ?: $value, '/');
        if ($htu === '' || $normalize($htu) !== $normalize($expectedUrl)) {
            throw ValidationException::withMessages(['DPoP' => ['DPoP htu does not match the request URL.']]);
        }

        $iat = (int) ($payload['iat'] ?? 0);
        if (abs(time() - $iat) > 300) {
            throw ValidationException::withMessages(['DPoP' => ['DPoP proof is expired or not yet valid.']]);
        }

        $jti = (string) ($payload['jti'] ?? '');
        if ($jti === '' || ! Cache::add('dpop:jti:'.$jti, true, 300)) {
            throw ValidationException::withMessages(['DPoP' => ['DPoP proof jti was already used.']]);
        }

        return [
            'jkt' => $this->thumbprint($header['jwk']),
            'jwk' => $header['jwk'],
        ];
    }

    /**
     * @param  array<string, mixed>  $jwk
     */
    public function thumbprint(array $jwk): string
    {
        $members = match ((string) ($jwk['kty'] ?? '')) {
            'RSA' => ['e', 'kty', 'n'],
            'EC' => ['crv', 'kty', 'x', 'y'],
            'OKP' => ['crv', 'kty', 'x'],
            default => throw ValidationException::withMessages(['DPoP' => ['Unsupported JWK key type.']]),
        };

        $canonical = [];
        foreach ($members as $member) {
            if (! array_key_exists($member, $jwk)) {
                throw ValidationException::withMessages(['DPoP' => ['DPoP JWK is missing required members.']]);
            }
            $canonical[$member] = $jwk[$member];
        }

        return rtrim(strtr(base64_encode(hash('sha256', (string) json_encode($canonical), true)), '+/', '-_'), '=');
    }
}
