<?php

namespace App\Services\Billing\Concerns;

use App\Models\Organization;
use RuntimeException;

trait ManagesBillingInvoices
{
    /**
     * @return list<array{
     *     payment_id: string,
     *     amount_cents: int,
     *     currency: string,
     *     status: string|null,
     *     created_at: string|null,
     *     invoice_url: string|null,
     *     download_path: string
     * }>
     */
    public function listInvoices(Organization $organization): array
    {
        if (! $this->dodo->isConfigured()) {
            return [];
        }

        $subscription = $this->ensureSubscription($organization);
        $customerId = $subscription->dodo_customer_id;
        $subscriptionId = $subscription->dodo_subscription_id;

        if (! filled($customerId) && ! filled($subscriptionId)) {
            return [];
        }

        $payments = $this->dodo->listPayments(
            is_string($customerId) ? $customerId : null,
            is_string($subscriptionId) ? $subscriptionId : null,
        );

        return array_values(array_map(function (array $payment) use ($organization): array {
            $paymentId = (string) ($payment['payment_id'] ?? '');

            return [
                'payment_id' => $paymentId,
                'amount_cents' => (int) ($payment['total_amount'] ?? 0),
                'currency' => (string) ($payment['currency'] ?? 'USD'),
                'status' => isset($payment['status']) && is_string($payment['status']) ? $payment['status'] : null,
                'created_at' => isset($payment['created_at']) && is_string($payment['created_at'])
                    ? $payment['created_at']
                    : null,
                'invoice_url' => isset($payment['invoice_url']) && is_string($payment['invoice_url'])
                    ? $payment['invoice_url']
                    : null,
                'download_path' => "/api/v1/organizations/{$organization->id}/billing/invoices/{$paymentId}",
            ];
        }, array_filter($payments, fn (array $payment): bool => filled($payment['payment_id'] ?? null))));
    }

    public function downloadInvoice(Organization $organization, string $paymentId): string
    {
        if (! $this->dodo->isConfigured()) {
            throw new RuntimeException('Dodo Payments is not configured.');
        }

        $subscription = $this->ensureSubscription($organization);
        if (! filled($subscription->dodo_customer_id) && ! filled($subscription->dodo_subscription_id)) {
            throw new RuntimeException('No billing customer is linked to this organization.');
        }

        $payments = $this->dodo->listPayments(
            is_string($subscription->dodo_customer_id) ? $subscription->dodo_customer_id : null,
            is_string($subscription->dodo_subscription_id) ? $subscription->dodo_subscription_id : null,
        );

        $owned = collect($payments)->contains(
            fn (array $payment): bool => ($payment['payment_id'] ?? null) === $paymentId,
        );

        if (! $owned) {
            throw new RuntimeException('Invoice not found for this organization.');
        }

        return $this->dodo->downloadInvoicePdf($paymentId);
    }
}
