<?php

namespace App\Console\Commands\Concerns;

use App\Services\Billing\DodoPaymentsClient;

trait ConfiguresDodoProducts
{
    /**
     * @param  array{name: string, description: string, price_cents: int, env_key: string}  $definition
     */
    private function syncProduct(DodoPaymentsClient $dodo, string $productId, string $slug, array $definition): void
    {
        $dodo->updateProduct($productId, [
            'name' => $definition['name'],
            'description' => $definition['description'],
            'price' => [
                'type' => 'recurring_price',
                'price' => $definition['price_cents'],
                'currency' => strtoupper((string) config('billing.currency', 'USD')),
                'discount' => 0,
                'purchasing_power_parity' => false,
                'payment_frequency_count' => 1,
                'payment_frequency_interval' => 'Month',
                'subscription_period_count' => 1,
                'subscription_period_interval' => 'Month',
                'trial_period_days' => 0,
            ],
            'metadata' => [
                'authzio_plan_slug' => $slug,
                'authzio_product' => 'true',
            ],
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $products
     */
    private function findExistingProduct(array $products, string $slug, string $name): ?string
    {
        foreach ($products as $product) {
            $metadata = $product['metadata'] ?? [];
            $metaSlug = is_array($metadata) ? ($metadata['authzio_plan_slug'] ?? null) : null;
            $productName = $product['name'] ?? null;
            $id = $product['product_id'] ?? $product['id'] ?? null;

            if (! is_string($id) || $id === '') {
                continue;
            }

            if ($metaSlug === $slug || $productName === $name) {
                return $id;
            }
        }

        return null;
    }

    /**
     * @param  array{name: string, description: string, price_cents: int, env_key: string}  $definition
     * @return array<string, mixed>
     */
    private function productPayload(string $slug, array $definition): array
    {
        $currency = strtoupper((string) config('billing.currency', 'USD'));

        return [
            'name' => $definition['name'],
            'description' => $definition['description'],
            'tax_category' => 'saas',
            'price' => [
                'type' => 'recurring_price',
                'price' => $definition['price_cents'],
                'currency' => $currency,
                'discount' => 0,
                'purchasing_power_parity' => false,
                'payment_frequency_count' => 1,
                'payment_frequency_interval' => 'Month',
                'subscription_period_count' => 1,
                'subscription_period_interval' => 'Month',
                'trial_period_days' => 0,
            ],
            'metadata' => [
                'authzio_plan_slug' => $slug,
                'authzio_product' => 'true',
            ],
        ];
    }
}
