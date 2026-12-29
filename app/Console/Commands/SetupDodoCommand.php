<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\ConfiguresDodoProducts;
use App\Console\Commands\Concerns\ConfiguresDodoWebhookEnvironment;
use App\Models\BillingPlan;
use App\Services\Billing\DodoPaymentsClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

class SetupDodoCommand extends Command
{
    use ConfiguresDodoProducts, ConfiguresDodoWebhookEnvironment;

    protected $signature = 'setup:dodo
                            {--force : Recreate products even when DODO_PRODUCT_* is already set}
                            {--skip-seed : Do not re-seed / update billing_plans rows}
                            {--webhook= : Public HTTPS URL for Dodo webhooks (e.g. https://xxx.ngrok.app/api/v1/webhooks/dodo)}
                            {--env-file= : Path to .env file (defaults to project .env)}';

    protected $description = 'Create Starter/Growth/Scale products in Dodo Payments, write product IDs to .env, and sync billing plans';

    /**
     * @var array<string, array{name: string, description: string, price_cents: int, env_key: string}>
     */
    private array $catalog = [
        'starter' => [
            'name' => 'Authzio Starter',
            'description' => '5,000 MAU · 5 apps · custom domains · branded email',
            'price_cents' => 500,
            'env_key' => 'DODO_PRODUCT_STARTER',
        ],
        'growth' => [
            'name' => 'Authzio Growth',
            'description' => '50,000 MAU · unlimited apps · OIDC enterprise SSO',
            'price_cents' => 2_000,
            'env_key' => 'DODO_PRODUCT_GROWTH',
        ],
        'scale' => [
            'name' => 'Authzio Scale',
            'description' => '250,000 MAU · custom JWKS · dedicated onboarding',
            'price_cents' => 9_900,
            'env_key' => 'DODO_PRODUCT_SCALE',
        ],
    ];

    public function handle(DodoPaymentsClient $dodo): int
    {
        $this->components->info('Dodo Payments setup');

        $envPath = $this->resolveEnvPath();
        if (! File::exists($envPath)) {
            $this->components->error('.env is missing. Run php artisan authzio:setup first.');

            return self::FAILURE;
        }

        $apiKey = (string) config('billing.dodo.api_key');
        if ($apiKey === '') {
            $this->components->error('Set DODO_PAYMENTS_API_KEY in .env, then re-run setup:dodo.');

            return self::FAILURE;
        }

        $environment = (string) (config('billing.dodo.environment') ?: 'test_mode');
        if (! in_array($environment, ['test_mode', 'live_mode'], true)) {
            $environment = 'test_mode';
        }

        $expectedBase = $environment === 'live_mode'
            ? 'https://live.dodopayments.com'
            : 'https://test.dodopayments.com';

        $currentBase = rtrim((string) config('billing.dodo.base_url'), '/');
        if ($currentBase === '' || str_contains($currentBase, 'api.dodopayments.com')) {
            $this->writeEnv($envPath, 'DODO_PAYMENTS_BASE_URL', $expectedBase);
            config(['billing.dodo.base_url' => $expectedBase]);
            $this->components->twoColumnDetail('DODO_PAYMENTS_BASE_URL', $expectedBase);
        }

        $this->writeEnv($envPath, 'DODO_PAYMENTS_ENVIRONMENT', $environment);
        $this->writeEnv(
            $envPath,
            'DODO_PAYMENTS_RETURN_URL',
            rtrim((string) config('app.url'), '/').'/console/org/{organization_id}/billing',
        );

        $this->components->twoColumnDetail('Environment', $environment);
        $this->components->twoColumnDetail('API', $dodo->baseUrl());

        try {
            $existing = $dodo->listProducts();
        } catch (\Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $productIds = [];

        foreach ($this->catalog as $slug => $definition) {
            $envKey = $definition['env_key'];
            $configured = trim((string) (config('billing.dodo.products.'.$slug) ?: $this->envValue($envPath, $envKey) ?? ''));

            if ($configured !== '' && ! $this->option('force')) {
                try {
                    $this->syncProduct($dodo, $configured, $slug, $definition);
                } catch (\Throwable $exception) {
                    $this->components->error($definition['name'].': '.$exception->getMessage());

                    return self::FAILURE;
                }

                $productIds[$slug] = $configured;
                $this->components->twoColumnDetail($definition['name'], 'updated '.$configured);

                continue;
            }

            $matched = $this->findExistingProduct($existing, $slug, $definition['name']);
            if ($matched !== null && ! $this->option('force')) {
                try {
                    $this->syncProduct($dodo, $matched, $slug, $definition);
                } catch (\Throwable $exception) {
                    $this->components->error($definition['name'].': '.$exception->getMessage());

                    return self::FAILURE;
                }

                $productIds[$slug] = $matched;
                $this->writeEnv($envPath, $envKey, $matched);
                config(["billing.dodo.products.{$slug}" => $matched]);
                $this->components->twoColumnDetail($definition['name'], 'updated '.$matched);

                continue;
            }

            try {
                $created = $dodo->createProduct($this->productPayload($slug, $definition));
            } catch (\Throwable $exception) {
                $this->components->error($definition['name'].': '.$exception->getMessage());

                return self::FAILURE;
            }

            $productId = $created['product_id'] ?? $created['id'] ?? null;
            if (! is_string($productId) || $productId === '') {
                $this->components->error($definition['name'].': unexpected create response.');

                return self::FAILURE;
            }

            $productIds[$slug] = $productId;
            $this->writeEnv($envPath, $envKey, $productId);
            config(["billing.dodo.products.{$slug}" => $productId]);
            $this->components->twoColumnDetail($definition['name'], 'created '.$productId);
        }

        if (! $this->option('skip-seed')) {
            $this->components->task('Syncing billing_plans.dodo_product_id', function () use ($productIds): void {
                Artisan::call('db:seed', [
                    '--class' => 'Database\\Seeders\\BillingPlanSeeder',
                    '--force' => true,
                ]);

                foreach ($productIds as $slug => $productId) {
                    BillingPlan::query()->where('slug', $slug)->update([
                        'dodo_product_id' => $productId,
                    ]);
                }
            });
        }

        $webhookOption = $this->option('webhook');
        if (is_string($webhookOption) && $webhookOption !== '') {
            $this->configureWebhook($dodo, $envPath, $webhookOption);
        } else {
            $this->newLine();
            $this->components->warn('Webhook not configured by this command.');
            $this->line('  For local tunnels:');
            $this->line('    php artisan setup:dodo --webhook=https://<tunnel>/api/v1/webhooks/dodo');
            $this->line('  Or create the endpoint in the Dodo dashboard and set DODO_PAYMENTS_WEBHOOK_SECRET.');
        }

        $this->newLine();
        $this->components->info('Done. Product IDs:');
        foreach ($productIds as $slug => $id) {
            $this->components->twoColumnDetail(strtoupper($slug), $id);
        }

        $this->newLine();
        $this->line('Open Billing in the console and upgrade an org to test checkout.');

        return self::SUCCESS;
    }
}
