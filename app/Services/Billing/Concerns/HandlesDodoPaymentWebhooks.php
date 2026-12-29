<?php

namespace App\Services\Billing\Concerns;

use App\Models\Organization;
use App\Services\Billing\BillingService;
use Illuminate\Support\Arr;

trait HandlesDodoPaymentWebhooks
{
    /**
     * @param  array<string, mixed>  $payload
     */
    private function handlePayment(string $eventType, array $payload): void
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
        $organizationId = Arr::get($metadata, 'organization_id');
        $paymentId = Arr::get($data, 'payment_id') ?? Arr::get($data, 'id');

        if (! is_string($organizationId) || $organizationId === '') {
            return;
        }

        $organization = Organization::query()->find($organizationId);
        if ($organization === null) {
            return;
        }

        if (! in_array($eventType, ['payment.succeeded', 'payment.failed'], true)) {
            return;
        }

        // Upgrades apply only from verified payment webhooks (not from subscription.plan_changed).
        app(BillingService::class)->finalizeUpgradeAfterRemotePayment(
            $organization,
            is_string($paymentId) ? $paymentId : null,
        );
    }
}
