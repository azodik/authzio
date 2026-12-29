<?php

namespace App\Services\Organization\Concerns;

use App\Enums\AuditAction;
use App\Enums\EmailTemplateSlug;
use App\Enums\OrgPermission;
use App\Models\EmailTemplate;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

trait CreatesOrganizations
{
    public function create(User $owner, string $name, ?string $slug = null): Organization
    {
        return DB::transaction(function () use ($owner, $name, $slug): Organization {
            $slug = $this->resolveSlug($name, $slug);

            $organization = Organization::create([
                'name' => $name,
                'slug' => $slug,
                'subdomain' => $slug,
            ]);

            $roles = $this->createDefaultRoles($organization);

            OrganizationMember::create([
                'organization_id' => $organization->id,
                'user_id' => $owner->id,
                'role_id' => $roles['owner']->id,
                'status' => 'active',
                'joined_at' => now(),
            ]);

            $this->provisionSubdomain($organization, $owner);
            $this->seedEmailTemplates($organization);
            $this->billingService->ensureSubscription($organization);
            $this->signingKeys->ensureActiveKey($organization);

            $this->auditLogger->log(
                AuditAction::OrganizationCreated,
                $owner,
                $organization,
                Organization::class,
                $organization->id,
            );

            return $organization->fresh(['domains', 'emailTemplates']) ?? $organization;
        });
    }

    public function ensurePlatformDefaults(Organization $organization, User $actor): void
    {
        if ($organization->subdomain === null || $organization->subdomain === '') {
            $this->setSubdomain($organization, $actor, $organization->slug);
        } elseif ($organization->domains()->where('type', 'subdomain')->doesntExist()) {
            $this->setSubdomain($organization, $actor, $organization->subdomain);
        } else {
            $this->syncSubdomainHost($organization);
        }

        $this->seedEmailTemplates($organization);
        $this->billingService->ensureSubscription($organization);
        $this->signingKeys->ensureActiveKey($organization);
    }

    private function provisionSubdomain(Organization $organization, User $actor): void
    {
        $this->setSubdomain($organization, $actor, $organization->slug);
    }

    private function seedEmailTemplates(Organization $organization): void
    {
        foreach (EmailTemplateSlug::organizationCustomizable() as $slug) {
            EmailTemplate::query()->firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'slug' => $slug->value,
                ],
                [
                    'name' => $slug->defaultName(),
                    'subject' => $slug->defaultSubject(),
                    'body_html' => $slug->defaultHtml(),
                    'body_text' => strip_tags(str_replace(['</p>', '<br>', '<br/>'], "\n", $slug->defaultHtml())),
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @return array{owner: Role, admin: Role, member: Role}
     */
    private function createDefaultRoles(Organization $organization): array
    {
        $this->syncPermissionCatalog();
        $permissionMap = Permission::query()->pluck('id', 'slug');

        $ownerRole = Role::create([
            'organization_id' => $organization->id,
            'name' => 'Owner',
            'slug' => 'owner',
            'description' => 'Full access to the organization.',
            'is_system' => true,
            'is_owner' => true,
        ]);

        $adminRole = Role::create([
            'organization_id' => $organization->id,
            'name' => 'Admin',
            'slug' => 'admin',
            'description' => 'Administer members, applications, and settings.',
            'is_system' => true,
            'is_owner' => false,
        ]);

        $memberRole = Role::create([
            'organization_id' => $organization->id,
            'name' => 'Member',
            'slug' => 'member',
            'description' => 'Standard organization member access.',
            'is_system' => true,
            'is_owner' => false,
        ]);

        $ownerRole->permissions()->sync($permissionMap->values()->all());
        $adminRole->permissions()->sync(
            $permissionMap->only(OrgPermission::adminDefaults())->values()->all(),
        );
        $memberRole->permissions()->sync(
            $permissionMap->only(OrgPermission::memberDefaults())->values()->all(),
        );

        return [
            'owner' => $ownerRole,
            'admin' => $adminRole,
            'member' => $memberRole,
        ];
    }
}
