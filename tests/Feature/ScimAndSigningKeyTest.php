<?php

namespace Tests\Feature;

use App\Models\OAuthClient;
use App\Models\OrganizationMember;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class ScimAndSigningKeyTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBillingPlans();
    }

    public function test_scim_discovery_and_group_membership_management(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        $other = User::factory()->create(['name' => 'Group Member', 'email' => 'member@example.com']);
        $memberRole = Role::query()->where('organization_id', $organization->id)->where('slug', 'member')->firstOrFail();
        OrganizationMember::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $other->id,
            'role_id' => $memberRole->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($user);

        $base = "/api/v1/scim/v2/organizations/{$organization->id}";
        $this->getJson($base.'/ServiceProviderConfig')->assertOk()->assertJsonPath('bulk.supported', true);
        $this->getJson($base.'/ResourceTypes')->assertOk();
        $this->getJson($base.'/Schemas')->assertOk();

        $created = $this->postJson($base.'/Groups', [
            'displayName' => 'Engineering',
            'members' => [['value' => $other->uuid]],
        ])->assertCreated()
            ->assertJsonPath('displayName', 'Engineering')
            ->assertJsonPath('members.0.value', $other->uuid);

        $groupId = (string) $created->json('id');
        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $other->id,
            'role_id' => $groupId,
        ]);

        $this->getJson($base.'/Groups/'.$groupId)->assertOk()->assertJsonPath('displayName', 'Engineering');

        $this->patchJson($base.'/Groups/'.$groupId, [
            'Operations' => [
                ['op' => 'remove', 'path' => 'members', 'value' => [['value' => $other->uuid]]],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'user_id' => $other->id,
            'role_id' => $memberRole->id,
        ]);

        $this->deleteJson($base.'/Groups/'.$groupId)->assertNoContent();
        $this->assertDatabaseMissing('roles', ['id' => $groupId]);
    }

    public function test_scim_bulk_operations_process_users(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);

        $base = "/api/v1/scim/v2/organizations/{$organization->id}";
        $response = $this->postJson($base.'/Bulk', [
            'Operations' => [
                [
                    'method' => 'POST',
                    'path' => '/Users',
                    'data' => [
                        'userName' => 'bulk@example.com',
                        'name' => ['formatted' => 'Bulk User'],
                        'active' => true,
                    ],
                ],
            ],
        ]);

        $response->assertOk()
            ->assertJsonPath('Operations.0.status', '201');
        $this->assertDatabaseHas('users', ['email' => 'bulk@example.com']);
    }

    public function test_signing_key_alg_and_key_lifecycle(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);

        $created = $this->postJson("/api/v1/organizations/{$organization->id}/signing-keys", [
            'alg' => 'ES256',
        ])->assertCreated()
            ->assertJsonPath('key.alg', 'ES256')
            ->assertJsonPath('key.public_jwk.kty', 'EC');

        $keyId = (string) $created->json('key.id');

        $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->getJson('/.well-known/openid-configuration')
            ->assertOk()
            ->assertJsonFragment(['ES256']);

        $this->deleteJson("/api/v1/organizations/{$organization->id}/signing-keys/{$keyId}")
            ->assertStatus(422);

        $second = $this->postJson("/api/v1/organizations/{$organization->id}/signing-keys")
            ->assertCreated();
        $secondId = (string) $second->json('key.id');

        $this->deleteJson("/api/v1/organizations/{$organization->id}/signing-keys/{$keyId}")
            ->assertOk();
        $this->postJson("/api/v1/organizations/{$organization->id}/signing-keys/{$secondId}/activate")
            ->assertOk();
    }

    public function test_admin_can_bulk_create_end_users_and_reset_mfa_and_sessions(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        $app = OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'name' => 'Bulk App',
            'application_type' => 'web',
            'redirect_uris' => ['https://app.example.com/callback'],
            'grant_types' => ['authorization_code'],
            'is_confidential' => true,
        ]);
        Sanctum::actingAs($user);

        $bulk = $this->postJson("/api/v1/organizations/{$organization->id}/end-users/bulk", [
            'application_id' => $app->id,
            'operations' => [
                [
                    'action' => 'create',
                    'data' => ['name' => 'Bulk End User', 'email' => 'bulk-end@example.com'],
                ],
            ],
        ])->assertOk()
            ->assertJsonPath('data.created', 1);

        $endUser = User::query()->where('email', 'bulk-end@example.com')->firstOrFail();
        $endUser->forceFill(['mfa_enabled' => true, 'mfa_secret' => 'secret'])->save();

        $this->postJson("/api/v1/organizations/{$organization->id}/end-users/{$endUser->id}/reset-mfa")
            ->assertOk();
        $this->assertFalse((bool) $endUser->fresh()->mfa_enabled);

        $this->postJson("/api/v1/organizations/{$organization->id}/end-users/{$endUser->id}/revoke-sessions")
            ->assertOk();
        $this->assertNotEmpty($bulk->json('data'));
    }

    public function test_scim_users_and_groups_support_show_list_and_put(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrganization('SCIM Coverage');
        $memberRole = $organization->roles()->where('slug', 'member')->firstOrFail();
        $scimUser = User::factory()->create(['name' => 'SCIM Member', 'email' => 'scim-member@example.com']);
        OrganizationMember::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $scimUser->id,
            'role_id' => $memberRole->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        $customRole = Role::query()->create([
            'organization_id' => $organization->id,
            'name' => 'SCIM Group',
            'slug' => 'scim-group',
            'is_system' => false,
            'is_owner' => false,
        ]);

        $base = "/api/v1/scim/v2/organizations/{$organization->id}";
        Sanctum::actingAs($owner);

        $this->getJson($base.'/Groups')
            ->assertOk()
            ->assertJsonPath('totalResults', fn ($value): bool => $value >= 3)
            ->assertJsonFragment(['displayName' => 'SCIM Group']);

        $this->getJson($base.'/Users/'.$scimUser->uuid)
            ->assertOk()
            ->assertJsonPath('userName', 'scim-member@example.com');

        $this->putJson($base.'/Users/'.$scimUser->uuid, [
            'userName' => 'scim-updated@example.com',
            'name' => ['formatted' => 'SCIM Updated'],
            'active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('userName', 'scim-updated@example.com')
            ->assertJsonPath('active', false);

        $this->assertDatabaseHas('users', [
            'id' => $scimUser->id,
            'name' => 'SCIM Updated',
            'email' => 'scim-updated@example.com',
            'is_active' => false,
        ]);

        $this->putJson($base.'/Groups/'.$customRole->id, [
            'displayName' => 'SCIM Group Updated',
            'members' => [['value' => $scimUser->uuid]],
        ])
            ->assertOk()
            ->assertJsonPath('displayName', 'SCIM Group Updated')
            ->assertJsonPath('members.0.value', $scimUser->uuid);
    }
}
