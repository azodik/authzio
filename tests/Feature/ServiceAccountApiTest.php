<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class ServiceAccountApiTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBillingPlans();
    }

    public function test_service_account_token_is_org_scoped_and_enforces_granular_scopes(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        [, $otherOrganization] = $this->createOwnerWithOrganization('Other Organization');

        Sanctum::actingAs($user);
        $account = $this->postJson("/api/v1/organizations/{$organization->id}/service-accounts", [
            'name' => 'Automation',
        ])->assertCreated()->json('data');

        $token = $this->postJson("/api/v1/organizations/{$organization->id}/service-accounts/{$account['id']}/tokens", [
            'name' => 'read-only roles',
            'scopes' => ['roles.read'],
        ])->assertCreated()->json('token');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson("/api/v1/organizations/{$organization->id}/roles")
            ->assertOk();

        $this->withToken($token)
            ->postJson("/api/v1/organizations/{$organization->id}/roles", [
                'name' => 'Automation role',
                'permissions' => ['roles.read'],
            ])->assertForbidden();

        $this->withToken($token)
            ->getJson("/api/v1/organizations/{$otherOrganization->id}/roles")
            ->assertForbidden();
    }

    public function test_service_account_tokens_support_idempotent_requests(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();

        Sanctum::actingAs($user);
        $account = $this->postJson("/api/v1/organizations/{$organization->id}/service-accounts", [
            'name' => 'Provisioning',
        ])->assertCreated()->json('data');

        $token = $this->postJson("/api/v1/organizations/{$organization->id}/service-accounts/{$account['id']}/tokens", [
            'name' => 'writer',
            'scopes' => ['roles.write', 'roles.read', 'settings.write'],
        ])->assertCreated()->json('token');

        $this->app['auth']->forgetGuards();

        $payload = ['name' => 'Provisioned role', 'permissions' => ['roles.read']];
        $headers = ['Idempotency-Key' => 'role-create-1'];

        $first = $this->withToken($token)->withHeaders($headers)
            ->postJson("/api/v1/organizations/{$organization->id}/roles", $payload)
            ->assertCreated();
        $second = $this->withToken($token)->withHeaders($headers)
            ->postJson("/api/v1/organizations/{$organization->id}/roles", $payload)
            ->assertCreated();

        $this->assertSame($first->json('data.id'), $second->json('data.id'));

        $this->withToken($token)
            ->putJson("/api/v1/organizations/{$organization->id}", ['name' => 'Renamed by automation'])
            ->assertOk();
        $audit = AuditLog::query()
            ->where('organization_id', $organization->id)
            ->where('action', 'organization.updated')
            ->latest('created_at')
            ->firstOrFail();
        $this->assertSame('service_account', $audit->metadata['initiator_type'] ?? null);
        $this->assertSame($account['id'], $audit->metadata['initiator_service_account_id'] ?? null);
        $this->assertNotEmpty($audit->metadata['request_id'] ?? null);
        $this->assertSame('true', $second->headers->get('Idempotent-Replayed'));
        $this->assertSame(1, Role::query()->where('organization_id', $organization->id)->where('name', 'Provisioned role')->count());
    }

    public function test_oauth_client_credentials_token_can_use_management_api_when_scoped(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);

        $application = $this->postJson("/api/v1/organizations/{$organization->id}/applications", [
            'name' => 'Management M2M',
            'application_type' => 'machine',
            'grant_types' => ['client_credentials'],
            'is_confidential' => true,
            'allowed_scopes' => ['roles.read'],
        ])->assertCreated();

        $clientId = $application->json('client_id');
        $clientSecret = $application->json('client_secret');

        $this->app['auth']->forgetGuards();

        $token = $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/token', [
                'grant_type' => 'client_credentials',
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
                'scope' => 'roles.read',
            ])->assertOk()->json('access_token');

        $this->withToken($token)
            ->getJson("/api/v1/organizations/{$organization->id}/roles")
            ->assertOk();
    }

    public function test_service_account_tokens_can_be_listed_rotated_and_revoked(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);
        $base = "/api/v1/organizations/{$organization->id}/service-accounts";

        $account = $this->postJson($base, ['name' => 'Coverage automation'])
            ->assertCreated()
            ->json('data');

        $token = $this->postJson("{$base}/{$account['id']}/tokens", [
            'name' => 'Initial token',
            'scopes' => ['roles.read'],
        ])->assertCreated();

        $tokenId = (string) $token->json('data.id');
        $initialPrefix = (string) $token->json('data.token_prefix');

        $this->getJson("{$base}/{$account['id']}/tokens")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $tokenId);

        $rotated = $this->postJson("{$base}/{$account['id']}/tokens/{$tokenId}/rotate")
            ->assertOk();

        $this->assertNotSame($initialPrefix, $rotated->json('data.token_prefix'));
        $this->assertNotEmpty($rotated->json('token'));

        $this->deleteJson("{$base}/{$account['id']}/tokens/{$tokenId}")
            ->assertOk()
            ->assertJsonPath('message', 'Service account token revoked.');

        $this->getJson("{$base}/{$account['id']}/tokens")
            ->assertOk()
            ->assertJsonPath('data.0.revoked_at', fn ($value): bool => $value !== null);
    }
}
