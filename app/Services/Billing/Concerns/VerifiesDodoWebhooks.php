<?php

namespace App\Services\Billing\Concerns;

use App\Models\DodoWebhook;

trait VerifiesDodoWebhooks
{
    public function verifySignature(string $payload, string $webhookId, string $timestamp, string $signatureHeader): bool
    {
        $secret = DodoWebhook::activeSecret() ?? '';

        if ($secret === '') {
            return false;
        }

        $secretKey = str_starts_with($secret, 'whsec_')
            ? base64_decode(substr($secret, 6), true)
            : $secret;

        if ($secretKey === false || $secretKey === '') {
            return false;
        }

        // Reject stale deliveries (5 minutes skew).
        if (ctype_digit($timestamp)) {
            $age = abs(time() - (int) $timestamp);
            if ($age > 300) {
                return false;
            }
        }

        $signedContent = $webhookId.'.'.$timestamp.'.'.$payload;
        $expected = base64_encode(hash_hmac('sha256', $signedContent, $secretKey, true));

        foreach (explode(' ', $signatureHeader) as $part) {
            $value = str_contains($part, ',')
                ? (explode(',', $part, 2)[1] ?? '')
                : (str_contains($part, '=') ? explode('=', $part, 2)[1] : $part);

            if ($value !== '' && hash_equals($expected, $value)) {
                return true;
            }

            // Some payloads use v1,<sig>
            if (str_starts_with($part, 'v1,')) {
                $sig = substr($part, 3);
                if (hash_equals($expected, $sig)) {
                    return true;
                }
            }
        }

        return hash_equals($expected, $signatureHeader);
    }
}
