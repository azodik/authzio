<?php

namespace App\Jobs;

use App\Models\WebhookDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class DeliverWebhookJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 20;

    /**
     * @var list<int>
     */
    public array $backoff = [10, 60, 300];

    public function __construct(public readonly string $deliveryId) {}

    public function handle(): void
    {
        $delivery = WebhookDelivery::query()->find($this->deliveryId);
        $endpoint = $delivery?->endpoint;

        if ($delivery === null || $endpoint === null || ! $endpoint->is_active) {
            return;
        }

        $delivery->increment('attempts');

        $body = json_encode([
            'id' => $delivery->id,
            'event' => $delivery->event,
            'created_at' => $delivery->created_at?->toIso8601String(),
            'data' => $delivery->payload,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';

        $signature = 'sha256='.hash_hmac('sha256', $body, (string) $endpoint->secret);

        try {
            $response = Http::timeout(10)
                ->acceptJson()
                ->withHeaders([
                    'X-Authzio-Event' => $delivery->event,
                    'X-Authzio-Delivery' => $delivery->id,
                    'X-Authzio-Signature' => $signature,
                    'User-Agent' => 'Authzio-Webhook/1.0',
                ])
                ->withBody($body, 'application/json')
                ->post($endpoint->url);

            if (! $response->successful()) {
                $delivery->update([
                    'status' => 'pending',
                    'response_status' => $response->status(),
                    'error' => mb_substr($response->body(), 0, 1000),
                    'next_retry_at' => now()->addSeconds($this->backoff[0] ?? 10),
                ]);

                throw new RuntimeException('Webhook endpoint returned HTTP '.$response->status());
            }

            $delivery->update([
                'status' => 'success',
                'response_status' => $response->status(),
                'error' => null,
                'delivered_at' => now(),
                'next_retry_at' => null,
            ]);
            $endpoint->update([
                'last_success_at' => now(),
                'failure_count' => 0,
            ]);
        } catch (Throwable $exception) {
            if ($delivery->fresh()?->status !== 'success') {
                $delivery->update([
                    'status' => 'failed',
                    'error' => mb_substr($exception->getMessage(), 0, 1000),
                ]);
            }

            throw $exception;
        }
    }

    public function failed(?Throwable $exception): void
    {
        $delivery = WebhookDelivery::query()->find($this->deliveryId);
        if ($delivery === null) {
            return;
        }

        $delivery->update([
            'status' => 'failed',
            'error' => $exception !== null ? mb_substr($exception->getMessage(), 0, 1000) : 'Delivery failed.',
        ]);
        $delivery->endpoint?->increment('failure_count');
    }
}
