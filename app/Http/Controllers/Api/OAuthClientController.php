<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesOAuthClientBranding;
use App\Http\Controllers\Api\Concerns\ManagesOAuthClients;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Concerns\HandlesDemoSoftMutations;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Billing\BillingNotifier;
use App\Services\Billing\PlanEntitlements;
use App\Services\Demo\DemoOverlay;
use App\Services\EmailTemplateRenderer;
use App\Services\Storage\AssetStorage;
use App\Services\Webhooks\WebhookDispatcher;
use Dedoc\Scramble\Attributes\Group;

#[Group('Applications', description: 'Manage OAuth 2.1/OIDC applications, redirect URIs, and branding.', weight: 110)]
class OAuthClientController extends Controller
{
    use AuthorizesOrganization;
    use HandlesDemoSoftMutations;
    use HandlesOAuthClientBranding, ManagesOAuthClients;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly PlanEntitlements $entitlements,
        private readonly BillingNotifier $billingNotifier,
        private readonly EmailTemplateRenderer $emailRenderer,
        private readonly AssetStorage $assets,
        private readonly DemoOverlay $demoOverlay,
        private readonly WebhookDispatcher $webhooks,
    ) {}

}
