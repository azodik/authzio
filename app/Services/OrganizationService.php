<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\DomainType;
use App\Enums\EmailTemplateSlug;
use App\Enums\OrgPermission;
use App\Models\EmailTemplate;
use App\Models\Organization;
use App\Models\OrganizationDomain;
use App\Models\OrganizationInvitation;
use App\Models\OrganizationMember;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;
use App\Services\Billing\BillingService;
use App\Services\Cloudflare\CustomDomainCloudflareService;
use App\Services\Mail\TransactionalMailer;
use App\Services\Oidc\SigningKeyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Services\Organization\Concerns\CreatesOrganizations;
use App\Services\Organization\Concerns\ManagesOrganizationInvitations;
use App\Services\Organization\Concerns\ManagesOrganizationDomains;
use App\Services\Organization\Concerns\SyncsOrganizationPermissions;
use App\Services\Organization\Concerns\ResolvesOrganizationSlugs;

class OrganizationService
{
    use CreatesOrganizations, ManagesOrganizationInvitations, ManagesOrganizationDomains, SyncsOrganizationPermissions, ResolvesOrganizationSlugs;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly BillingService $billingService,
        private readonly SigningKeyService $signingKeys,
        private readonly TransactionalMailer $mailer,
        private readonly PermissionChecker $permissions,
        private readonly CustomDomainCloudflareService $cloudflareDomains,
    ) {}
}
