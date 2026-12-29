<?php

namespace App\Services\Billing\Concerns;

use Illuminate\Support\Facades\Log;
use RuntimeException;

trait ManagesDodoSubscriptions
{
    /**
     * Preview a plan change charge without committing.
     *
     * @param  'prorated_immediately'|'full_immediately'|'difference_immediately'|'do_not_bill'  $prorationBillingMode
     * @param  'immediately'|'next_billing_date'  $effectiveAt
     * @return array<string, mixed>
     */
    public function previewChangePlan(
        string $subscriptionId,
        string $productId,
        string $prorationBillingMode = 'difference_immediately',
        int $quantity = 1,
        string $effectiveAt = 'immediately',
    ): array {
        $payload = [
            'product_id' => $productId,
            'quantity' => max(1, $quantity),
            'proration_billing_mode' => $prorationBillingMode,
            'effective_at' => $effectiveAt,
        ];

        $response = $this->http()->post(
            '/subscriptions/'.$subscriptionId.'/change-plan/preview',
            $payload,
        );

        if (! $response->successful()) {
            Log::warning('Dodo preview change-plan failed', [
                'subscription_id' => $subscriptionId,
                'product_id' => $productId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to preview the Dodo Payments plan change.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    /**
     * Change an existing subscription's product (upgrade/downgrade).
     *
     * @param  'prorated_immediately'|'full_immediately'|'difference_immediately'|'do_not_bill'  $prorationBillingMode
     * @param  'immediately'|'next_billing_date'  $effectiveAt
     * @param  'prevent_change'|'apply_change'  $onPaymentFailure
     * @param  array<string, string|int|float|bool>|null  $metadata
     * @return array<string, mixed>
     */
    public function changePlan(
        string $subscriptionId,
        string $productId,
        string $prorationBillingMode = 'difference_immediately',
        int $quantity = 1,
        string $effectiveAt = 'immediately',
        string $onPaymentFailure = 'prevent_change',
        ?array $metadata = null,
    ): array {
        $payload = [
            'product_id' => $productId,
            'quantity' => max(1, $quantity),
            'proration_billing_mode' => $prorationBillingMode,
            'effective_at' => $effectiveAt,
            'on_payment_failure' => $onPaymentFailure,
        ];

        if ($metadata !== null) {
            $payload['metadata'] = $metadata;
        }

        $response = $this->http()->post('/subscriptions/'.$subscriptionId.'/change-plan', $payload);

        if (! $response->successful()) {
            /** @var array{code?: string, message?: string}|null $body */
            $body = $response->json();
            $dodoMessage = is_array($body) && isset($body['message']) && is_string($body['message'])
                ? $body['message']
                : null;
            $dodoCode = is_array($body) && isset($body['code']) && is_string($body['code'])
                ? $body['code']
                : null;

            Log::warning('Dodo change-plan failed', [
                'subscription_id' => $subscriptionId,
                'product_id' => $productId,
                'status' => $response->status(),
                'body' => $body,
            ]);

            if ($dodoCode === 'PENDING_PLAN_CHANGE_EXISTS' || $dodoCode === 'PREVIOUS_PAYMENT_PENDING') {
                throw new RuntimeException(
                    $dodoMessage
                        ?? 'A previous plan-change payment is still processing. Wait a moment, then try again.',
                );
            }

            throw new RuntimeException(
                $dodoMessage ?? 'Unable to change the Dodo Payments subscription plan.',
            );
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSubscription(string $subscriptionId): array
    {
        $response = $this->http()->get('/subscriptions/'.$subscriptionId);

        if (! $response->successful()) {
            Log::warning('Dodo get subscription failed', [
                'subscription_id' => $subscriptionId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to retrieve the Dodo Payments subscription.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    /**
     * Resume a subscription that was set to cancel at the next billing date.
     *
     * @return array<string, mixed>
     */
    public function resumeSubscription(string $subscriptionId): array
    {
        $response = $this->http()->patch('/subscriptions/'.$subscriptionId, [
            'cancel_at_next_billing_date' => false,
        ]);

        if (! $response->successful()) {
            Log::warning('Dodo resume subscription failed', [
                'subscription_id' => $subscriptionId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to resume the Dodo Payments subscription.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    /**
     * Schedule cancellation at the next billing date (keeps access until then).
     *
     * @return array<string, mixed>
     */
    public function cancelSubscriptionAtPeriodEnd(string $subscriptionId): array
    {
        $response = $this->http()->patch('/subscriptions/'.$subscriptionId, [
            'cancel_at_next_billing_date' => true,
        ]);

        if (! $response->successful()) {
            Log::warning('Dodo cancel-at-period-end failed', [
                'subscription_id' => $subscriptionId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to cancel the Dodo Payments subscription.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    /**
     * End a subscription immediately (no further charges; remaining period forfeited).
     *
     * @return array<string, mixed>
     */
    public function cancelSubscriptionNow(string $subscriptionId): array
    {
        $response = $this->http()->patch('/subscriptions/'.$subscriptionId, [
            'status' => 'cancelled',
        ]);

        if (! $response->successful()) {
            Log::warning('Dodo immediate cancel failed', [
                'subscription_id' => $subscriptionId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to cancel the Dodo Payments subscription.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listSubscriptions(?string $customerId = null, ?string $status = null, int $pageSize = 50): array
    {
        $query = [
            'page_size' => min(100, max(1, $pageSize)),
            'page_number' => 0,
        ];

        if (filled($customerId)) {
            $query['customer_id'] = $customerId;
        }

        if (filled($status)) {
            $query['status'] = $status;
        }

        $response = $this->http()->get('/subscriptions', $query);

        if (! $response->successful()) {
            Log::warning('Dodo list subscriptions failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to list subscriptions from Dodo Payments.');
        }

        /** @var array{items?: list<array<string, mixed>>, data?: list<array<string, mixed>>} $body */
        $body = $response->json() ?? [];
        $items = $body['items'] ?? $body['data'] ?? [];

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }
}
