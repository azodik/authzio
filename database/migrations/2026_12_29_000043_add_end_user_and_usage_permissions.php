<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $newPermissions = collect([
            [
                'slug' => 'end_users.write',
                'name' => 'Manage end-users',
                'group' => 'users',
                'description' => 'Create, update, import, and reset application end-users.',
            ],
            [
                'slug' => 'usage.read',
                'name' => 'View usage',
                'group' => 'billing',
                'description' => 'View API request logs and usage metrics.',
            ],
        ])->map(fn (array $permission): Permission => Permission::query()->updateOrCreate(
            ['slug' => $permission['slug']],
            [
                'name' => $permission['name'],
                'group' => $permission['group'],
                'description' => $permission['description'],
            ],
        ));

        $grantTo = Role::query()
            ->where(function ($query): void {
                $query->where('is_owner', true)->orWhere('slug', 'admin');
            })
            ->get();

        foreach ($grantTo as $role) {
            $role->permissions()->syncWithoutDetaching($newPermissions->pluck('id')->all());
        }
    }

    public function down(): void
    {
        Permission::query()->whereIn('slug', ['end_users.write', 'usage.read'])->delete();
    }
};
