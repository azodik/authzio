<?php

namespace App\Services\Webhooks;

use App\Jobs\DeliverWebhookJob;
use App\Models\Organization;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;

class WebhookDispatcher
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function dispatch(Organization $organization, string $event, array $payload = []): void
    {
        $endpoints = WebhookEndpoint::query()
            ->where('organization_id', $organization->id)
            ->where('is_active', true)
            ->get()
            ->filter(function (WebhookEndpoint $endpoint) use ($event): bool {
                $rawEvents = $endpoint->getAttribute('events');
                $events = is_array($rawEvents) ? array_values(array_filter($rawEvents, 'is_string')) : [];

                return in_array('*', $events, true) || in_array($event, $events, true);
            });

        foreach ($endpoints as $endpoint) {
            $delivery = WebhookDelivery::query()->create([
                'webhook_endpoint_id' => $endpoint->id,
                'event' => $event,
                'payload' => $payload,
                'status' => 'pending',
            ]);

            DeliverWebhookJob::dispatch($delivery->id);
        }
    }
}
