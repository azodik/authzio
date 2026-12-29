<?php

namespace App\Console\Commands\Concerns;

use App\Models\DodoWebhook;
use App\Services\Billing\DodoPaymentsClient;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

trait ConfiguresDodoWebhookEnvironment
{
    private function configureWebhook(DodoPaymentsClient $dodo, string $envPath, string $url): void
    {
        $url = trim($url);
        if (! Str::startsWith($url, 'https://')) {
            $this->components->error('Webhook URL must be HTTPS.');

            return;
        }

        $filterTypes = [
            'subscription.active',
            'subscription.renewed',
            'subscription.on_hold',
            'subscription.failed',
            'subscription.cancelled',
            'subscription.expired',
            'payment.succeeded',
            'payment.failed',
        ];

        try {
            $webhook = $dodo->createWebhook([
                'url' => $url,
                'description' => 'Authzio billing subscriptions',
                'filter_types' => $filterTypes,
                'metadata' => [
                    'authzio' => 'true',
                ],
            ]);
        } catch (\Throwable $exception) {
            $this->components->error('Webhook: '.$exception->getMessage());

            return;
        }

        $webhookId = $webhook['id'] ?? $webhook['webhook_id'] ?? null;
        $this->components->twoColumnDetail(
            'Webhook',
            is_string($webhookId) ? $webhookId : 'created',
        );

        $secret = null;
        if (is_string($webhookId)) {
            $secret = $dodo->retrieveWebhookSecret($webhookId);
        }

        $secret = $secret
            ?? (is_string($webhook['secret'] ?? null) ? $webhook['secret'] : null)
            ?? (is_string($webhook['webhook_secret'] ?? null) ? $webhook['webhook_secret'] : null);

        $environment = (string) (config('billing.dodo.environment') ?: 'test_mode');

        DodoWebhook::query()
            ->where('environment', $environment)
            ->where('is_active', true)
            ->update(['is_active' => false]);

        $attributes = [
            'url' => $url,
            'secret' => is_string($secret) && $secret !== '' ? $secret : null,
            'environment' => $environment,
            'description' => 'Authzio billing subscriptions',
            'filter_types' => $filterTypes,
            'metadata' => [
                'authzio' => true,
                'created_via' => 'setup:dodo',
            ],
            'is_active' => true,
        ];

        $record = is_string($webhookId) && $webhookId !== ''
            ? DodoWebhook::query()->updateOrCreate(
                ['dodo_webhook_id' => $webhookId],
                $attributes,
            )
            : DodoWebhook::query()->updateOrCreate(
                [
                    'url' => $url,
                    'environment' => $environment,
                ],
                $attributes,
            );

        $this->components->twoColumnDetail('dodo_webhooks', $record->id);

        if (is_string($secret) && $secret !== '') {
            $this->writeEnv($envPath, 'DODO_PAYMENTS_WEBHOOK_SECRET', $secret);
            config(['billing.dodo.webhook_secret' => $secret]);
            $this->components->twoColumnDetail('DODO_PAYMENTS_WEBHOOK_SECRET', 'saved to .env + database');
        } else {
            $this->components->warn(
                'Webhook row saved without secret. Copy the signing secret from the Dodo dashboard into DODO_PAYMENTS_WEBHOOK_SECRET (or update dodo_webhooks.secret).',
            );
        }
    }

    private function resolveEnvPath(): string
    {
        $custom = $this->option('env-file');
        if (is_string($custom) && $custom !== '') {
            return $custom;
        }

        return base_path('.env');
    }

    private function envValue(string $envPath, string $key): ?string
    {
        $contents = File::get($envPath);
        if (! preg_match('/^'.preg_quote($key, '/').'=(.*)$/m', $contents, $matches)) {
            return null;
        }

        $value = trim($matches[1]);
        if (Str::startsWith($value, '"') && Str::endsWith($value, '"')) {
            $value = substr($value, 1, -1);
        }

        return $value;
    }

    private function writeEnv(string $envPath, string $key, string $value): void
    {
        $contents = File::get($envPath);
        $needsQuotes = str_contains($value, ' ') || str_contains($value, '#') || str_contains($value, '"');
        $encoded = $needsQuotes ? '"'.str_replace('"', '\\"', $value).'"' : $value;
        $line = $key.'='.$encoded;

        if (preg_match('/^'.preg_quote($key, '/').'=.*/m', $contents) === 1) {
            $contents = preg_replace('/^'.preg_quote($key, '/').'=.*/m', $line, $contents) ?? $contents;
        } else {
            $contents = rtrim($contents).PHP_EOL.$line.PHP_EOL;
        }

        File::put($envPath, $contents);
    }
}
