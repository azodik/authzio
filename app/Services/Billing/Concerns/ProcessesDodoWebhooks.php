<?php

namespace App\Services\Billing\Concerns;

use App\Models\DodoWebhook;
use App\Models\DodoWebhookEvent;
use App\Services\Billing\BillingNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait ProcessesDodoWebhooks
{
    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     */
    public function process(string $webhookId, string $eventType, array $payload, array $headers = []): void
    {
        $existing = DodoWebhookEvent::query()->where('webhook_id', $webhookId)->first();
        if ($existing?->processed_at !== null) {
            return;
        }

        $endpoint = DodoWebhook::activeForEnvironment();

        $event = $existing ?? DodoWebhookEvent::query()->create([
            'dodo_webhook_id' => $endpoint?->id,
            'webhook_id' => $webhookId,
            'event_type' => $eventType,
            'payload' => $payload,
            'headers' => $headers !== [] ? $headers : null,
        ]);

        if ($existing !== null && $headers !== []) {
            $existing->update([
                'headers' => $headers,
                'dodo_webhook_id' => $existing->dodo_webhook_id ?? $endpoint?->id,
            ]);
        }

        try {
            $notify = null;

            DB::transaction(function () use ($eventType, $payload, &$notify): void {
                if (str_starts_with($eventType, 'subscription.')) {
                    $notify = $this->handleSubscription($eventType, $payload);
                }

                if (str_starts_with($eventType, 'payment.')) {
                    $this->handlePayment($eventType, $payload);
                }
            });

            if (is_array($notify)) {
                try {
                    app(BillingNotifier::class)->notifyPlanChange(
                        $notify['organization'],
                        $notify['previous_plan'],
                        $notify['new_plan'],
                        $notify['status'],
                    );
                } catch (\Throwable $mailException) {
                    Log::error('Billing plan email failed after webhook', [
                        'webhook_id' => $webhookId,
                        'event_type' => $eventType,
                        'error' => $mailException->getMessage(),
                    ]);
                }
            }

            $event->update([
                'processed_at' => now(),
                'processing_error' => null,
            ]);

            $endpoint?->forceFill(['last_delivered_at' => now()])->save();
        } catch (\Throwable $exception) {
            $event->update([
                'processing_error' => $exception->getMessage(),
            ]);

            Log::error('Dodo webhook processing failed', [
                'webhook_id' => $webhookId,
                'event_type' => $eventType,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}
