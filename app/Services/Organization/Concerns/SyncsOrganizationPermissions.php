<?php

namespace App\Services\Organization\Concerns;

use App\Enums\OrgPermission;
use App\Models\Permission;

trait SyncsOrganizationPermissions
{
    public function syncPermissionCatalog(): void
    {
        foreach (OrgPermission::catalog() as $permission) {
            Permission::query()->updateOrCreate(
                ['slug' => $permission['slug']],
                [
                    'name' => $permission['name'],
                    'group' => $permission['group'],
                    'description' => $permission['description'],
                ],
            );
        }

        // Remove obsolete permission slugs from the previous catalog.
        Permission::query()
            ->whereNotIn('slug', OrgPermission::allSlugs())
            ->delete();
    }
}
