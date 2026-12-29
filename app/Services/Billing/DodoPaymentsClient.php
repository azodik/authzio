<?php

namespace App\Services\Billing;

use App\Models\Organization;
use App\Services\Billing\Concerns\CreatesDodoCheckoutSessions;
use App\Services\Billing\Concerns\ManagesDodoPayments;
use App\Services\Billing\Concerns\ManagesDodoProducts;
use App\Services\Billing\Concerns\ManagesDodoSubscriptions;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DodoPaymentsClient
{
    use CreatesDodoCheckoutSessions, ManagesDodoPayments, ManagesDodoProducts, ManagesDodoSubscriptions;

    public function isConfigured(): bool
    {
        return filled(config('billing.dodo.api_key'));
    }

    public function baseUrl(): string
    {
        return rtrim((string) config('billing.dodo.base_url'), '/');
    }

    private function http(): PendingRequest
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Dodo Payments is not configured. Set DODO_PAYMENTS_API_KEY.');
        }

        return Http::withToken((string) config('billing.dodo.api_key'))
            ->acceptJson()
            ->asJson()
            ->baseUrl($this->baseUrl())
            ->timeout(30);
    }

    private function checkoutReturnUrl(Organization $organization): string
    {
        $configured = (string) config('billing.dodo.return_url');
        $template = filled($configured)
            ? $configured
            : rtrim((string) config('app.url'), '/').'/console/org/{organization_id}/billing';

        $base = str_replace(
            ['{organization_id}', '{organizationId}'],
            $organization->id,
            $template,
        );

        $separator = str_contains($base, '?') ? '&' : '?';

        return $base.$separator.'checkout=pending';
    }
}
