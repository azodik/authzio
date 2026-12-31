<?php

namespace App\Services\Organization\Concerns;

use App\Enums\AuditAction;
use App\Enums\DomainType;
use App\Models\Organization;
use App\Models\OrganizationDomain;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait ManagesOrganizationDomains
{
    public function addCustomDomain(
        Organization $organization,
        User $actor,
        string $host,
    ): OrganizationDomain {
        $host = Str::lower(trim($host));
        $host = preg_replace('#^https?://#', '', $host) ?? $host;
        $host = rtrim($host, '/');

        if (! preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $host)) {
            throw ValidationException::withMessages([
                'host' => ['Enter a valid domain such as auth.example.com.'],
            ]);
        }

        if (OrganizationDomain::query()->whereRaw('LOWER(host) = ?', [$host])->exists()) {
            throw ValidationException::withMessages([
                'host' => ['This domain is already registered.'],
            ]);
        }

        $token = 'authzio-verify='.Str::random(32);
        $cnameTarget = $this->customDomainCnameTarget($organization);

        $domain = OrganizationDomain::create([
            'organization_id' => $organization->id,
            'host' => $host,
            'type' => DomainType::Custom,
            'is_primary' => false,
            'verification_token' => $token,
            'verified_at' => null,
            'dns_records' => [
                [
                    'purpose' => 'cname',
                    'type' => 'CNAME',
                    'name' => $host,
                    'value' => $cnameTarget,
                    'caption' => 'Point traffic at Authzio',
                ],
                [
                    'purpose' => 'ownership',
                    'type' => 'TXT',
                    'name' => $host,
                    'value' => $token,
                    'caption' => 'Ownership verification (hostname apex)',
                ],
                [
                    'purpose' => 'ownership',
                    'type' => 'TXT',
                    'name' => '_authzio-challenge.'.$host,
                    'value' => $token,
                    'caption' => 'Or ownership verification (challenge subdomain)',
                ],
            ],
        ]);

        if ($this->cloudflareDomains->enabled()) {
            try {
                $domain = $this->cloudflareDomains->provision($domain);
            } catch (\Throwable $exception) {
                $domain->delete();
                throw $exception;
            }
        }

        $this->auditLogger->log(
            AuditAction::DomainAdded,
            $actor,
            $organization,
            OrganizationDomain::class,
            $domain->id,
            ['host' => $host],
        );

        return $domain;
    }

    public function setSubdomain(
        Organization $organization,
        User $actor,
        string $subdomain,
    ): OrganizationDomain {
        $subdomain = Str::slug($subdomain);

        if ($subdomain === '' || strlen($subdomain) < 2) {
            throw ValidationException::withMessages([
                'subdomain' => ['Subdomain must be at least 2 characters.'],
            ]);
        }

        $root = config('authzio.domains.root', 'authzio.test');
        $host = $subdomain.'.'.$root;

        if (
            Organization::query()
                ->where('subdomain', $subdomain)
                ->where('id', '!=', $organization->id)
                ->exists()
            || OrganizationDomain::query()->where('host', $host)->where('organization_id', '!=', $organization->id)->exists()
        ) {
            throw ValidationException::withMessages([
                'subdomain' => ['That subdomain is already taken.'],
            ]);
        }

        $organization->update([
            'subdomain' => $subdomain,
        ]);

        $domain = OrganizationDomain::query()->updateOrCreate(
            [
                'organization_id' => $organization->id,
                'type' => DomainType::Subdomain,
            ],
            [
                'host' => $host,
                'is_primary' => true,
                'verification_token' => null,
                'verified_at' => now(),
            ],
        );

        OrganizationDomain::query()
            ->where('organization_id', $organization->id)
            ->where('id', '!=', $domain->id)
            ->update(['is_primary' => false]);

        $organization->update([
            'primary_domain' => $host,
        ]);

        $this->auditLogger->log(
            AuditAction::DomainAdded,
            $actor,
            $organization,
            OrganizationDomain::class,
            $domain->id,
            ['host' => $host, 'type' => 'subdomain'],
        );

        return $domain;
    }

    /**
     * Align the platform subdomain host with AUTHZIO_DOMAIN_ROOT
     * (e.g. after moving from authzio.test → authzio.com).
     */
    public function syncSubdomainHost(Organization $organization): ?OrganizationDomain
    {
        $label = $organization->subdomain;
        if (! is_string($label) || $label === '') {
            return null;
        }

        $root = (string) config('authzio.domains.root', 'authzio.test');
        $expectedHost = $label.'.'.$root;

        $domain = OrganizationDomain::query()
            ->where('organization_id', $organization->id)
            ->where('type', DomainType::Subdomain)
            ->first();

        if ($domain === null) {
            return null;
        }

        $previousHost = $domain->host;

        if ($previousHost !== $expectedHost) {
            $domain->update([
                'host' => $expectedHost,
                'verified_at' => now(),
                'verification_token' => null,
            ]);
        }

        $customPrimary = OrganizationDomain::query()
            ->where('organization_id', $organization->id)
            ->where('type', DomainType::Custom)
            ->where('is_primary', true)
            ->whereNotNull('verified_at')
            ->exists();

        if (! $customPrimary) {
            $primary = (string) ($organization->primary_domain ?? '');
            if ($primary === '' || $primary === $previousHost || str_starts_with($primary, $label.'.')) {
                if ($organization->primary_domain !== $expectedHost) {
                    $organization->update(['primary_domain' => $expectedHost]);
                }
            }
        }

        return $domain->fresh();
    }

    public function promoteDomainToPrimary(OrganizationDomain $domain): void
    {
        $organization = $domain->organization;

        OrganizationDomain::query()
            ->where('organization_id', $organization->id)
            ->where('id', '!=', $domain->id)
            ->update(['is_primary' => false]);

        $domain->update(['is_primary' => true]);
        $organization->update(['primary_domain' => $domain->host]);
    }

    public function ensurePrimaryDomain(Organization $organization): void
    {
        $primary = OrganizationDomain::query()
            ->where('organization_id', $organization->id)
            ->where('is_primary', true)
            ->whereNotNull('verified_at')
            ->first();

        if ($primary !== null) {
            if ($organization->primary_domain !== $primary->host) {
                $organization->update(['primary_domain' => $primary->host]);
            }

            return;
        }

        $custom = OrganizationDomain::query()
            ->where('organization_id', $organization->id)
            ->where('type', DomainType::Custom)
            ->whereNotNull('verified_at')
            ->orderByDesc('verified_at')
            ->first();

        if ($custom !== null) {
            $this->promoteDomainToPrimary($custom);

            return;
        }

        $root = (string) config('authzio.domains.root', 'authzio.test');
        $label = $organization->subdomain ?: $organization->slug;
        $host = $label.'.'.$root;

        OrganizationDomain::query()
            ->where('organization_id', $organization->id)
            ->update(['is_primary' => false]);

        $subdomain = OrganizationDomain::query()
            ->where('organization_id', $organization->id)
            ->where('type', DomainType::Subdomain)
            ->first();

        if ($subdomain !== null) {
            $subdomain->update([
                'host' => $host,
                'is_primary' => true,
                'verified_at' => now(),
                'verification_token' => null,
            ]);
        }

        $organization->update(['primary_domain' => $host]);
    }

    private function customDomainCnameTarget(Organization $organization): string
    {
        if ($this->cloudflareDomains->enabled()) {
            return $this->cloudflareDomains->cnameTarget();
        }

        $root = (string) config('authzio.domains.root', 'authzio.test');
        $label = $organization->subdomain ?: $organization->slug;

        return $label.'.'.$root;
    }
}
