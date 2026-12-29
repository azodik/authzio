<?php

namespace Tests\Feature;

use App\Models\OAuthClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class ApiKeyTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBillingPlans();
    }

    #[Test]
    public function owners_can_create_list_and_revoke_organization_api_keys(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();

        $created = $this->actingAs($user)->postJson(
            "/api/v1/organizations/{$organization->id}/api-keys",
            ['name' => 'CI', 'scope' => 'organization'],
        );

        $created->assertCreated()
            ->assertJsonPath('data.scope', 'organization')
            ->assertJsonPath('data.name', 'CI');

        $plainTextToken = $created->json('token');
        $this->assertIsString($plainTextToken);
        $this->assertNotEmpty($plainTextToken);
        $keyId = $created->json('data.id');

        $list = $this->actingAs($user)->getJson(
            "/api/v1/organizations/{$organization->id}/api-keys",
        );
        $list->assertOk()
            ->assertJsonPath('data.0.name', 'CI')
            ->assertJsonMissingPath('data.0.token');

        $this->actingAs($user)->deleteJson(
            "/api/v1/organizations/{$organization->id}/api-keys/{$keyId}",
        )->assertOk();

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $keyId]);
    }

    #[Test]
    public function organization_api_keys_are_scoped_to_their_organization(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization('Scoped Org');
        [, $otherOrganization] = $this->createOwnerWithOrganization('Other Org');

        $plainTextToken = $this->actingAs($user)->postJson(
            "/api/v1/organizations/{$organization->id}/api-keys",
            ['name' => 'Scoped', 'scope' => 'organization'],
        )->assertCreated()->json('token');

        $this->app['auth']->forgetGuards();

        $this->withToken($plainTextToken)
            ->getJson("/api/v1/organizations/{$organization->id}")
            ->assertOk();

        $this->withToken($plainTextToken)
            ->getJson("/api/v1/organizations/{$otherOrganization->id}")
            ->assertForbidden();
    }

    #[Test]
    public function application_api_keys_cannot_access_other_applications_or_org_routes(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization('App Scoped Org');
        $app = OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'name' => 'Scoped App',
            'application_type' => 'web',
            'redirect_uris' => ['https://example.com/callback'],
            'grant_types' => ['authorization_code'],
            'is_confidential' => true,
        ]);

        $otherApp = OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'name' => 'Other App',
            'application_type' => 'web',
            'redirect_uris' => ['https://example.com/callback'],
            'grant_types' => ['authorization_code'],
            'is_confidential' => true,
        ]);

        $plainTextToken = $this->actingAs($user)->postJson(
            "/api/v1/organizations/{$organization->id}/api-keys",
            ['name' => 'App key', 'scope' => 'application', 'application_id' => $app->id],
        )->assertCreated()->json('token');

        $this->app['auth']->forgetGuards();

        $this->withToken($plainTextToken)
            ->getJson("/api/v1/organizations/{$organization->id}/applications/{$app->id}")
            ->assertOk();

        $this->withToken($plainTextToken)
            ->getJson("/api/v1/organizations/{$organization->id}/applications/{$otherApp->id}")
            ->assertForbidden();

        $this->withToken($plainTextToken)
            ->getJson("/api/v1/organizations/{$organization->id}/members")
            ->assertForbidden();
    }

    #[Test]
    public function unauthenticated_users_cannot_list_api_keys(): void
    {
        [, $organization] = $this->createOwnerWithOrganization();

        $this->getJson("/api/v1/organizations/{$organization->id}/api-keys")
            ->assertUnauthorized();
    }
}
