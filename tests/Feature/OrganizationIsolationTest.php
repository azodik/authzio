<?php

namespace Tests\Feature;

use App\Models\OAuthClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class OrganizationIsolationTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBillingPlans();
    }

    #[Test]
    public function users_cannot_access_another_organizations_metrics_or_resources(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization('Own Org');
        [, $otherOrganization] = $this->createOwnerWithOrganization('Other Org');

        $this->actingAs($user)
            ->getJson("/api/v1/organizations/{$otherOrganization->id}/metrics")
            ->assertForbidden();

        $this->actingAs($user)
            ->getJson("/api/v1/organizations/{$otherOrganization->id}/applications")
            ->assertForbidden();
    }

    #[Test]
    public function users_cannot_mutate_another_organizations_application_via_their_org_route(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization('Own Org');
        [$otherOwner, $otherOrganization] = $this->createOwnerWithOrganization('Other Org');

        $otherApp = OAuthClient::query()->create([
            'organization_id' => $otherOrganization->id,
            'user_id' => $otherOwner->id,
            'name' => 'Foreign App',
            'application_type' => 'web',
            'redirect_uris' => ['https://example.com/callback'],
            'grant_types' => ['authorization_code'],
            'is_confidential' => true,
        ]);

        $this->actingAs($user)
            ->putJson(
                "/api/v1/organizations/{$organization->id}/applications/{$otherApp->id}",
                ['name' => 'Hijacked'],
            )
            ->assertNotFound();
    }
}
