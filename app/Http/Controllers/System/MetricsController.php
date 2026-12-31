<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\ApiRequestLog;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Support\BuildInfo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MetricsController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $configured = config('authzio.metrics.token');

        if (is_string($configured) && $configured !== '') {
            $provided = $request->bearerToken();
            abort_unless(is_string($provided) && hash_equals($configured, $provided), 403);
        } else {
            abort_unless(app()->environment(['local', 'testing', 'e2e']), 403);
        }

        $version = BuildInfo::version();
        $lines = [
            '# HELP authzio_info Authzio build information.',
            '# TYPE authzio_info gauge',
            'authzio_info{version="'.$this->escape($version).'"} 1',
            '# HELP authzio_users_total Total registered users.',
            '# TYPE authzio_users_total gauge',
            'authzio_users_total '.User::query()->count(),
            '# HELP authzio_organizations_total Total active organizations.',
            '# TYPE authzio_organizations_total gauge',
            'authzio_organizations_total '.Organization::query()->count(),
            '# HELP authzio_oauth_clients_total Total active OAuth clients.',
            '# TYPE authzio_oauth_clients_total gauge',
            'authzio_oauth_clients_total '.OAuthClient::query()->whereNull('revoked_at')->count(),
            '# HELP authzio_api_requests_total Total traced API requests.',
            '# TYPE authzio_api_requests_total gauge',
            'authzio_api_requests_total '.ApiRequestLog::query()->count(),
            '# HELP authzio_api_requests_24h Traced API requests in the last 24 hours.',
            '# TYPE authzio_api_requests_24h gauge',
            'authzio_api_requests_24h '.ApiRequestLog::query()->where('created_at', '>=', now()->subDay())->count(),
            '# HELP authzio_webhook_failures_total Failed webhook deliveries.',
            '# TYPE authzio_webhook_failures_total gauge',
            'authzio_webhook_failures_total '.WebhookDelivery::query()->where('status', 'failed')->count(),
        ];

        return response(implode("\n", $lines)."\n", 200, [
            'Content-Type' => 'text/plain; version=0.0.4; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function escape(string $value): string
    {
        return addcslashes($value, "\\\"\n");
    }
}
