<?php

namespace App\Services\Billing\Concerns;

use App\Models\BillingPlan;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use RuntimeException;

trait CreatesDodoCheckoutSessions
{
    /**
     * @return array{checkout_url: string, session_id: string}
     */
    public function createCheckoutSession(
        Organization $organization,
        BillingPlan $plan,
        User $actor,
    ): array {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Dodo Payments is not configured. Set DODO_PAYMENTS_API_KEY.');
        }

        if (! filled($plan->dodo_product_id)) {
            throw new RuntimeException("Plan [{$plan->slug}] has no Dodo product ID configured.");
        }

        $payload = [
            'product_cart' => [
                [
                    'product_id' => $plan->dodo_product_id,
                    'quantity' => 1,
                ],
            ],
            'customer' => [
                'email' => $organization->billing_email ?: $actor->email,
                'name' => $actor->name,
            ],
            'return_url' => $this->checkoutReturnUrl($organization),
            'metadata' => [
                'organization_id' => $organization->id,
                'billing_plan_id' => $plan->id,
                'billing_plan_slug' => $plan->slug,
            ],
        ];

        $response = $this->http()->post('/checkouts', $payload);

        if (! $response->successful()) {
            Log::warning('Dodo checkout session failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            throw new RuntimeException('Unable to create Dodo Payments checkout session.');
        }

        /** @var array{checkout_url?: string, url?: string, session_id?: string, id?: string} $data */
        $data = $response->json();

        $checkoutUrl = $data['checkout_url'] ?? $data['url'] ?? null;
        $sessionId = $data['session_id'] ?? $data['id'] ?? null;

        if (! is_string($checkoutUrl) || ! is_string($sessionId)) {
            throw new RuntimeException('Unexpected Dodo Payments checkout response.');
        }

        return [
            'checkout_url' => $checkoutUrl,
            'session_id' => $sessionId,
        ];
    }
}
