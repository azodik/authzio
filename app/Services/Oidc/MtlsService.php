<?php

namespace App\Services\Oidc;

use Illuminate\Http\Request;

class MtlsService
{
    public function enabled(): bool
    {
        return (bool) config('authzio.oidc.mtls_enabled', false);
    }

    public function thumbprint(Request $request): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        $pem = $request->header('X-Client-Cert')
            ?? $request->header('X-SSL-Client-Cert')
            ?? ($_SERVER['SSL_CLIENT_CERT'] ?? null);

        if (! is_string($pem) || trim($pem) === '') {
            return null;
        }

        $pem = rawurldecode($pem);
        if (! str_contains($pem, 'BEGIN CERTIFICATE')) {
            return null;
        }

        $der = preg_replace('/-----BEGIN CERTIFICATE-----|-----END CERTIFICATE-----|\s+/', '', $pem) ?? '';
        $binary = base64_decode($der, true);
        if ($binary === false) {
            return null;
        }

        return rtrim(strtr(base64_encode(hash('sha256', $binary, true)), '+/', '-_'), '=');
    }
}
