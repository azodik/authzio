<?php

namespace App\Services\Billing\Concerns;

use Illuminate\Support\Facades\Log;
use RuntimeException;

trait ManagesDodoPayments
{
    /**
     * @return array<string, mixed>
     */
    public function getPayment(string $paymentId): array
    {
        $response = $this->http()->get('/payments/'.$paymentId);

        if (! $response->successful()) {
            Log::warning('Dodo get payment failed', [
                'payment_id' => $paymentId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to retrieve the Dodo Payments charge.');
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    /**
     * Open a hosted payment-method session (used when an off-session upgrade charge needs 3DS / a new card).
     *
     * @return array{payment_link: string, payment_id: string|null, session_id: string}
     */
    public function createPaymentMethodUpdateSession(string $subscriptionId, string $returnUrl): array
    {
        $response = $this->http()->post('/subscriptions/'.$subscriptionId.'/update-payment-method', [
            'type' => 'new',
            'return_url' => $returnUrl,
        ]);

        if (! $response->successful()) {
            Log::warning('Dodo update-payment-method failed', [
                'subscription_id' => $subscriptionId,
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to open a Dodo Payments authentication session.');
        }

        /** @var array{payment_link?: string, payment_id?: string|null, client_secret?: string|null} $data */
        $data = $response->json() ?? [];
        $paymentLink = $data['payment_link'] ?? null;

        if (! is_string($paymentLink) || $paymentLink === '') {
            throw new RuntimeException('Dodo Payments did not return a payment link for authentication.');
        }

        $paymentId = isset($data['payment_id']) && is_string($data['payment_id']) ? $data['payment_id'] : null;

        return [
            'payment_link' => $paymentLink,
            'payment_id' => $paymentId,
            'session_id' => $paymentId ?? ('pm-update-'.substr(hash('sha256', $paymentLink), 0, 12)),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listPayments(?string $customerId = null, ?string $subscriptionId = null, int $pageSize = 50): array
    {
        $query = [
            'page_size' => min(100, max(1, $pageSize)),
            'page_number' => 0,
            'status' => 'succeeded',
        ];

        if (filled($customerId)) {
            $query['customer_id'] = $customerId;
        }

        if (filled($subscriptionId)) {
            $query['subscription_id'] = $subscriptionId;
        }

        $response = $this->http()->get('/payments', $query);

        if (! $response->successful()) {
            Log::warning('Dodo list payments failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to list invoices from Dodo Payments.');
        }

        /** @var array{items?: list<array<string, mixed>>} $body */
        $body = $response->json() ?? [];
        $items = $body['items'] ?? [];

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }

    public function downloadInvoicePdf(string $paymentId): string
    {
        $response = $this->http()
            ->accept('application/pdf')
            ->get('/invoices/payments/'.$paymentId);

        if (! $response->successful()) {
            Log::warning('Dodo invoice download failed', [
                'payment_id' => $paymentId,
                'status' => $response->status(),
            ]);

            throw new RuntimeException('Unable to download invoice from Dodo Payments.');
        }

        return $response->body();
    }
}
