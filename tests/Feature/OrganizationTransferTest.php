<?php

namespace Tests\Feature;

use App\Enums\ApplicationType;
use App\Models\OAuthClient;
use App\Models\Role;
use App\Services\Organization\OrganizationTransferService;
use App\Services\OrganizationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class OrganizationTransferTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBillingPlans();
    }

    public function test_organization_export_contains_configuration_but_no_secrets(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);

        OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'name' => 'Exported App',
            'application_type' => ApplicationType::Web,
            'redirect_uris' => ['https://app.example.com/callback'],
            'grant_types' => ['authorization_code', 'refresh_token'],
            'is_confidential' => true,
            'secret' => bcrypt('super-secret'),
        ]);

        $response = $this->getJson("/api/v1/organizations/{$organization->id}/export")
            ->assertOk()
            ->assertJsonPath('format', 'authzio.organization.export.v1')
            ->assertJsonPath('applications.0.name', 'Exported App');

        $data = $response->json();
        $this->assertArrayHasKey('roles', $data);
        $this->assertArrayHasKey('members', $data);
        $this->assertArrayHasKey('end_users', $data);
        $this->assertArrayHasKey('secrets_excluded', $data);
        $this->assertArrayNotHasKey('secret', $data['applications'][0]);
    }

    public function test_organization_import_restores_roles_applications_and_members_and_supports_dry_run(): void
    {
        [$user, $source] = $this->createOwnerWithOrganization('Source Org');
        Sanctum::actingAs($user);

        OAuthClient::query()->create([
            'organization_id' => $source->id,
            'user_id' => $user->id,
            'name' => 'Imported App',
            'application_type' => ApplicationType::Spa,
            'redirect_uris' => ['https://import.example.com/cb'],
            'grant_types' => ['authorization_code'],
            'is_confidential' => false,
        ]);
        Role::query()->create([
            'organization_id' => $source->id,
            'name' => 'Support',
            'slug' => 'support',
            'is_system' => false,
            'is_owner' => false,
        ]);

        $export = $this->getJson("/api/v1/organizations/{$source->id}/export")->assertOk()->json();

        $target = app(OrganizationService::class)->create($user, 'Target Org');

        app(OrganizationTransferService::class)->import($target, $export, dryRun: true);
        $this->assertDatabaseMissing('oauth_clients', ['organization_id' => $target->id, 'name' => 'Imported App']);
        $this->assertDatabaseMissing('roles', ['organization_id' => $target->id, 'slug' => 'support']);

        $report = app(OrganizationTransferService::class)->import($target, $export);
        $this->assertGreaterThan(0, $report['applications']['created']);
        $this->assertDatabaseHas('oauth_clients', ['organization_id' => $target->id, 'name' => 'Imported App']);
        $this->assertDatabaseHas('roles', ['organization_id' => $target->id, 'slug' => 'support']);
        $this->assertDatabaseHas('organization_members', ['organization_id' => $target->id, 'user_id' => $user->id]);
    }

    public function test_import_sample_endpoints_are_available(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);

        $sample = $this->get("/api/v1/organizations/{$organization->id}/end-users/import-sample");
        $sample->assertOk();
        $this->assertStringContainsString('application,name,email,password,is_active,email_verified', $sample->streamedContent());

        $this->getJson("/api/v1/organizations/{$organization->id}/import-sample")
            ->assertOk()
            ->assertJsonPath('data.format', 'authzio.organization.export.v1');
    }

    public function test_end_user_import_can_target_an_application_by_name(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        $application = OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'name' => 'Import Target',
            'application_type' => ApplicationType::Spa,
            'redirect_uris' => ['https://import.example.com/callback'],
            'grant_types' => ['authorization_code'],
            'is_confidential' => false,
        ]);
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/organizations/{$organization->id}/end-users/import", [
            'users' => [
                [
                    'application' => 'Import Target',
                    'name' => 'Application Column User',
                    'email' => 'application-column@example.com',
                    'email_verified' => true,
                ],
            ],
        ])->assertOk()->assertJsonPath('data.created', 1);

        $this->assertDatabaseHas('application_users', [
            'organization_id' => $organization->id,
            'oauth_client_id' => $application->id,
        ]);
    }

    public function test_import_job_endpoint_reports_status(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);

        $response = $this->postJson("/api/v1/organizations/{$organization->id}/import", [
            'async' => true,
            'data' => [
                'format' => 'authzio.organization.export.v1',
                'roles' => [
                    ['name' => 'Async Role', 'slug' => 'async-role', 'permissions' => ['end_users.read']],
                ],
            ],
        ])->assertStatus(202);

        $jobId = $response->json('data.id');
        $this->getJson("/api/v1/organizations/{$organization->id}/import-jobs/{$jobId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');
        $this->assertDatabaseHas('roles', ['organization_id' => $organization->id, 'slug' => 'async-role']);
    }
}
