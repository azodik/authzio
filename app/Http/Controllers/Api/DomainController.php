<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\DomainType;
use App\Enums\OrgPermission;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDomainRequest;
use App\Models\Organization;
use App\Models\OrganizationDomain;
use App\Services\AuditLogger;
use App\Services\Billing\PlanEntitlements;
use App\Services\Cloudflare\CustomDomainCloudflareService;
use App\Services\DomainDnsVerifier;
use App\Services\OrganizationService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

#[Group('Domains', description: 'Authzio subdomains and custom domain verification.', weight: 120)]
class DomainController extends Controller
{
    use AuthorizesOrganization;

    public function __construct(
        private readonly OrganizationService $organizationService,
        private readonly AuditLogger $auditLogger,
        private readonly DomainDnsVerifier $dnsVerifier,
        private readonly CustomDomainCloudflareService $cloudflareDomains,
    ) {}

    /**
     * List domains.
     *
     * Returns the organization Authzio subdomain and custom domains with verification status.
     */
    public function index(Request $request): JsonResponse
    {
        $organization = $this->resolveOrganizationWithPermission($request, OrgPermission::DomainsRead);
        $this->organizationService->syncSubdomainHost($organization);
        $organization->refresh();

        $root = (string) config('authzio.domains.root', 'authzio.test');
        $platformCname = is_string($organization->subdomain) && $organization->subdomain !== ''
            ? $organization->subdomain.'.'.$root
            : null;

        $customCnameTarget = $this->cloudflareDomains->enabled()
            ? $this->cloudflareDomains->cnameTarget()
            : $platformCname;

        return response()->json([
            'organization' => $organization->only(['id', 'name', 'slug', 'subdomain', 'primary_domain']),
            'root_domain' => $root,
            'cname_target' => $customCnameTarget,
            'platform_cname_target' => $platformCname,
            'cloudflare_saas' => $this->cloudflareDomains->enabled(),
            'app_url' => $organization->primary_domain
                ? 'https://'.$organization->primary_domain
                : null,
            'domains' => $organization->domains()->orderByDesc('is_primary')->orderBy('host')->get(),
            'entitlements' => app(PlanEntitlements::class)->forOrganization($organization),
        ]);
    }

    /**
     * Add a custom domain.
     *
     * Registers a custom domain for the organization and returns DNS verification records.
     */
    public function store(StoreDomainRequest $request): JsonResponse
    {
        $organization = $this->authorizeOrg(
            $request,
            Organization::query()->findOrFail($request->validated('organization_id')),
            OrgPermission::DomainsWrite,
        );

        app(PlanEntitlements::class)->assertCustomDomains($organization);

        $domain = $this->organizationService->addCustomDomain(
            $organization,
            $request->user(),
            $request->validated('host'),
        );

        return response()->json([
            'data' => $domain,
            'instructions' => [
                'dns' => $domain->dns_records ?? [],
                'steps' => $this->cloudflareDomains->enabled()
                    ? [
                        'Add the CNAME to '.$this->cloudflareDomains->cnameTarget().' (required for Cloudflare for SaaS).',
                        'Add the Cloudflare ownership TXT (and SSL TXT records if shown).',
                        'Wait for DNS, then click Verify. Authzio marks the domain verified when Cloudflare hostname and SSL are active.',
                    ]
                    : [
                        'Publish a TXT ownership record (apex or _authzio-challenge) with the verification token.',
                        'Point a CNAME at '.$this->cloudflareDomains->cnameTarget().' (or your Authzio host).',
                        'Wait for DNS, then click Verify.',
                    ],
            ],
        ], 201);
    }

    /**
     * Remove a domain.
     *
     * Deletes a custom domain from the organization.
     */
    public function destroy(Request $request, Organization $org_id, OrganizationDomain $domain_id): JsonResponse
    {
        $organization = $org_id;
        $domain = $domain_id;
        $this->authorizeOrg($request, $organization, OrgPermission::DomainsWrite);
        $this->assertDomainBelongsToOrganization($domain, $organization);

        if ($domain->type === DomainType::Subdomain) {
            abort(422, 'The Authzio subdomain cannot be deleted. Change it instead.');
        }

        if ($this->cloudflareDomains->enabled()) {
            $this->cloudflareDomains->deleteRemote($domain);
        }

        $domain->delete();
        $this->organizationService->ensurePrimaryDomain($organization);

        $this->auditLogger->log(
            AuditAction::DomainRemoved,
            $request->user(),
            $domain->organization,
            OrganizationDomain::class,
            $domain->id,
            ['host' => $domain->host],
        );

        return response()->json([
            'message' => 'Domain removed.',
        ]);
    }

    /**
     * Verify a custom domain.
     *
     * Checks DNS records and marks the domain as verified when they match.
     */
    public function verify(Request $request, Organization $org_id, OrganizationDomain $domain_id): JsonResponse
    {
        $organization = $org_id;
        $domain = $domain_id;
        $this->authorizeOrg($request, $organization, OrgPermission::DomainsWrite);
        $this->assertDomainBelongsToOrganization($domain, $organization);

        if ($domain->type === DomainType::Subdomain) {
            throw ValidationException::withMessages([
                'host' => ['Authzio subdomains are verified automatically.'],
            ]);
        }

        if ($domain->isVerified()) {
            return response()->json([
                'data' => $domain,
            ]);
        }

        if ($this->cloudflareDomains->enabled() && filled($domain->cloudflare_hostname_id)) {
            $domain = $this->cloudflareDomains->refreshAndVerify($domain);
            $this->organizationService->promoteDomainToPrimary($domain);
            $domain = $domain->fresh() ?? $domain;

            $this->auditLogger->log(
                AuditAction::DomainVerified,
                $request->user(),
                $domain->organization,
                OrganizationDomain::class,
                $domain->id,
                ['host' => $domain->host, 'via' => 'cloudflare'],
            );

            return response()->json([
                'data' => $domain,
            ]);
        }

        $token = $domain->verification_token;
        if (! is_string($token) || $token === '') {
            throw ValidationException::withMessages([
                'host' => ['This domain has no verification token. Remove it and add it again.'],
            ]);
        }

        if (! $this->dnsVerifier->tokenPresent($domain->host, $token)) {
            $challenge = '_authzio-challenge.'.$domain->host;

            throw ValidationException::withMessages([
                'host' => [
                    "TXT record not found for {$domain->host} (or {$challenge}). "
                    .'Publish the verification token as a TXT value, wait for DNS, then try again.',
                ],
            ]);
        }

        $domain->update([
            'verified_at' => now(),
        ]);
        $this->organizationService->promoteDomainToPrimary($domain);

        $this->auditLogger->log(
            AuditAction::DomainVerified,
            $request->user(),
            $domain->organization,
            OrganizationDomain::class,
            $domain->id,
            ['host' => $domain->host],
        );

        return response()->json([
            'data' => $domain->fresh(),
        ]);
    }

    private function assertDomainBelongsToOrganization(OrganizationDomain $domain, Organization $organization): void
    {
        abort_unless($domain->organization_id === $organization->id, 404);
    }
}
