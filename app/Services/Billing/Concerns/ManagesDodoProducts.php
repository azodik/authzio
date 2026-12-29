<?php

namespace App\Services\Billing\Concerns;

use RuntimeException;

trait ManagesDodoProducts
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listProducts(): array
    {
        $items = [];
        $page = 0;

        do {
            $response = $this->http()->get('/products', [
                'page_size' => 100,
                'page_number' => $page,
                'recurring' => 'true',
            ]);

            if (! $response->successful()) {
                throw new RuntimeException(
                    'Unable to list Dodo products: HTTP '.$response->status().' '.$response->body(),
                );
            }

            /** @var array{items?: list<array<string, mixed>>, data?: list<array<string, mixed>>} $body */
            $body = $response->json() ?? [];
            $batch = $body['items'] ?? $body['data'] ?? [];
            if (! is_array($batch) || $batch === []) {
                break;
            }

            foreach ($batch as $product) {
                if (is_array($product)) {
                    $items[] = $product;
                }
            }

            $page++;
        } while (count($batch) >= 100 && $page < 20);

        return $items;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createProduct(array $payload): array
    {
        $response = $this->http()->post('/products', $payload);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Unable to create Dodo product: HTTP '.$response->status().' '.$response->body(),
            );
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function updateProduct(string $productId, array $payload): array
    {
        $response = $this->http()->patch('/products/'.$productId, $payload);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Unable to update Dodo product ['.$productId.']: HTTP '.$response->status().' '.$response->body(),
            );
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    public function getProduct(string $productId): array
    {
        $response = $this->http()->get('/products/'.$productId);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Unable to get Dodo product ['.$productId.']: HTTP '.$response->status().' '.$response->body(),
            );
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createWebhook(array $payload): array
    {
        $response = $this->http()->post('/webhooks', $payload);

        if (! $response->successful()) {
            throw new RuntimeException(
                'Unable to create Dodo webhook: HTTP '.$response->status().' '.$response->body(),
            );
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return $data;
    }

    public function retrieveWebhookSecret(string $webhookId): ?string
    {
        $response = $this->http()->get('/webhooks/'.$webhookId.'/secret');

        if (! $response->successful()) {
            return null;
        }

        /** @var array{secret?: string, key?: string, webhook_secret?: string} $data */
        $data = $response->json() ?? [];
        $secret = $data['secret'] ?? $data['key'] ?? $data['webhook_secret'] ?? null;

        return is_string($secret) && $secret !== '' ? $secret : null;
    }
}
