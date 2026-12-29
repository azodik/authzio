<?php

namespace App\Services;

use App\Services\Authorization\PermissionChecker;
use App\Services\Billing\BillingService;
use App\Services\Cloudflare\CustomDomainCloudflareService;
use App\Services\Mail\TransactionalMailer;
use App\Services\Oidc\SigningKeyService;
use App\Services\Organization\Concerns\CreatesOrganizations;
use App\Services\Organization\Concerns\ManagesOrganizationDomains;
use App\Services\Organization\Concerns\ManagesOrganizationInvitations;
use App\Services\Organization\Concerns\ResolvesOrganizationSlugs;
use App\Services\Organization\Concerns\SyncsOrganizationPermissions;

class OrganizationService
{
    use CreatesOrganizations, ManagesOrganizationDomains, ManagesOrganizationInvitations, ResolvesOrganizationSlugs, SyncsOrganizationPermissions;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly BillingService $billingService,
        private readonly SigningKeyService $signingKeys,
        private readonly TransactionalMailer $mailer,
        private readonly PermissionChecker $permissions,
        private readonly CustomDomainCloudflareService $cloudflareDomains,
    ) {}
}
