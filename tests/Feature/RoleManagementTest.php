<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBillingPlans();
    }

    #[Test]
    public function organization_roles_can_be_updated_and_deleted(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrganization('Roles Coverage');

        $created = $this->actingAs($owner)
            ->postJson("/api/v1/organizations/{$organization->id}/roles", [
                'name' => 'Auditor',
                'description' => 'Read-only access',
                'permissions' => ['members.read'],
            ])
            ->assertCreated();

        $roleId = (string) $created->json('data.id');

        $this->actingAs($owner)
            ->putJson("/api/v1/organizations/{$organization->id}/roles/{$roleId}", [
                'name' => 'Auditor Updated',
                'description' => 'Updated description',
                'permissions' => ['members.read', 'roles.read'],
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Auditor Updated')
            ->assertJsonPath('data.description', 'Updated description');

        $this->assertDatabaseHas('roles', [
            'id' => $roleId,
            'organization_id' => $organization->id,
            'name' => 'Auditor Updated',
        ]);

        $this->actingAs($owner)
            ->deleteJson("/api/v1/organizations/{$organization->id}/roles/{$roleId}")
            ->assertOk()
            ->assertJsonPath('message', 'Role deleted.');

        $this->assertDatabaseMissing('roles', ['id' => $roleId]);
    }
}
