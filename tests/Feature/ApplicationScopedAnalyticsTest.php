<?php

namespace Tests\Feature;

use App\Models\ApiRequestLog;
use App\Models\ApplicationUser;
use App\Models\AuditLog;
use App\Models\OAuthClient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class ApplicationScopedAnalyticsTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBillingPlans();
    }

    public function test_audit_logs_can_be_filtered_to_an_application(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);

        $first = $this->makeApplication($organization->id, 'First App');
        $second = $this->makeApplication($organization->id, 'Second App');

        AuditLog::query()->create([
            'organization_id' => $organization->id,
            'action' => 'end_user.created',
            'resource_type' => User::class,
            'resource_id' => 'user-1',
            'metadata' => ['application_id' => $first->id],
        ]);
        AuditLog::query()->create([
            'organization_id' => $organization->id,
            'action' => 'end_user.created',
            'resource_type' => User::class,
            'resource_id' => 'user-2',
            'metadata' => ['application_id' => $second->id],
        ]);
        AuditLog::query()->create([
            'organization_id' => $organization->id,
            'action' => 'oauth_client.updated',
            'resource_type' => OAuthClient::class,
            'resource_id' => $first->id,
        ]);

        $filtered = $this->getJson("/api/v1/organizations/{$organization->id}/audit-logs?application_id={$first->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertSame($first->id, $filtered->json('filters.application_id'));

        $secondFiltered = $this->getJson("/api/v1/organizations/{$organization->id}/audit-logs?application_id={$second->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->assertSame($second->id, $secondFiltered->json('filters.application_id'));
    }

    public function test_usage_summary_and_request_traces_are_available_per_application(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);

        $first = $this->makeApplication($organization->id, 'First App');
        $second = $this->makeApplication($organization->id, 'Second App');

        ApiRequestLog::query()->create([
            'organization_id' => $organization->id,
            'oauth_client_id' => $first->id,
            'request_id' => 'req-first',
            'method' => 'GET',
            'path' => '/api/v1/organizations/'.$organization->id,
            'route_name' => 'organizations.show',
            'status_code' => 200,
            'latency_ms' => 12,
            'response_bytes' => 512,
            'billable' => true,
            'occurred_on' => now()->toDateString(),
            'created_at' => now(),
        ]);
        ApiRequestLog::query()->create([
            'organization_id' => $organization->id,
            'oauth_client_id' => $second->id,
            'request_id' => 'req-second',
            'method' => 'GET',
            'path' => '/api/v1/organizations/'.$organization->id.'/applications',
            'route_name' => 'applications.index',
            'status_code' => 500,
            'latency_ms' => 30,
            'response_bytes' => 128,
            'billable' => false,
            'occurred_on' => now()->toDateString(),
            'created_at' => now(),
        ]);

        $summary = $this->getJson("/api/v1/organizations/{$organization->id}/applications/{$first->id}/usage")
            ->assertOk()
            ->assertJsonPath('data.application.id', $first->id)
            ->assertJsonPath('data.usage.api_requests', 1)
            ->assertJsonPath('data.usage.error_requests', 0)
            ->assertJsonPath('data.top_applications.0.id', $first->id)
            ->assertJsonPath('data.top_endpoints.0.endpoint', 'organizations.show');

        $this->assertSame(1, collect($summary->json('data.daily'))->sum('api_requests'));

        $traces = $this->getJson("/api/v1/organizations/{$organization->id}/applications/{$first->id}/usage/requests")
            ->assertOk()
            ->json('data');

        $this->assertTrue(collect($traces)->contains('request_id', 'req-first'));
        $this->assertFalse(collect($traces)->contains('request_id', 'req-second'));

        $this->getJson("/api/v1/organizations/{$organization->id}/usage?application_id={$second->id}")
            ->assertOk()
            ->assertJsonPath('data.usage.api_requests', 1)
            ->assertJsonPath('data.usage.error_requests', 1);
    }

    public function test_multiple_application_ids_filter_org_endpoints(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);

        $first = $this->makeApplication($organization->id, 'First App');
        $second = $this->makeApplication($organization->id, 'Second App');
        $third = $this->makeApplication($organization->id, 'Third App');

        foreach ([$first, $second, $third] as $application) {
            AuditLog::query()->create([
                'organization_id' => $organization->id,
                'action' => 'end_user.created',
                'resource_type' => OAuthClient::class,
                'resource_id' => $application->id,
                'metadata' => ['application_id' => $application->id],
            ]);
            ApiRequestLog::query()->create([
                'organization_id' => $organization->id,
                'oauth_client_id' => $application->id,
                'request_id' => 'req-'.$application->id,
                'method' => 'GET',
                'path' => '/api/v1/organizations/'.$organization->id,
                'route_name' => 'organizations.show',
                'status_code' => 200,
                'latency_ms' => 10,
                'response_bytes' => 100,
                'billable' => true,
                'occurred_on' => now()->toDateString(),
                'created_at' => now(),
            ]);
        }

        $audit = $this->getJson("/api/v1/organizations/{$organization->id}/audit-logs?application_ids[]={$first->id}&application_ids[]={$second->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            collect($audit->json('data'))->pluck('metadata.application_id')->all(),
        );

        $commaAudit = $this->getJson("/api/v1/organizations/{$organization->id}/audit-logs?application_ids={$first->id},{$second->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->assertCount(2, $commaAudit->json('data'));

        $usage = $this->getJson("/api/v1/organizations/{$organization->id}/usage?application_ids[]={$first->id}&application_ids[]={$second->id}")
            ->assertOk()
            ->assertJsonPath('data.usage.api_requests', 2);

        $this->assertCount(2, $usage->json('data.applications'));

        $requests = $this->getJson("/api/v1/organizations/{$organization->id}/usage/requests?application_ids={$first->id},{$second->id}")
            ->assertOk();
        $requestIds = collect($requests->json('data'))->pluck('request_id');
        $this->assertTrue($requestIds->contains('req-'.$first->id));
        $this->assertTrue($requestIds->contains('req-'.$second->id));
        $this->assertFalse($requestIds->contains('req-'.$third->id));

        $applications = $this->getJson("/api/v1/organizations/{$organization->id}/applications?ids={$first->id},{$second->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            collect($applications->json('data'))->pluck('id')->all(),
        );
    }

    public function test_single_end_user_and_service_account_show_endpoints(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);

        $application = $this->makeApplication($organization->id, 'Show App');
        $created = $this->postJson("/api/v1/organizations/{$organization->id}/end-users", [
            'name' => 'Maya Chen',
            'email' => 'maya@example.test',
            'application_id' => $application->id,
        ])->assertCreated()->json('data');

        $this->getJson("/api/v1/organizations/{$organization->id}/end-users/{$created['id']}")
            ->assertOk()
            ->assertJsonPath('data.email', 'maya@example.test');
        $this->getJson("/api/v1/organizations/{$organization->id}/applications/{$application->id}/users/{$created['id']}")
            ->assertOk()
            ->assertJsonPath('data.id', $created['id']);

        $account = $this->postJson("/api/v1/organizations/{$organization->id}/service-accounts", [
            'name' => 'Reporting',
        ])->assertCreated()->json('data');

        $this->getJson("/api/v1/organizations/{$organization->id}/service-accounts/{$account['id']}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Reporting')
            ->assertJsonStructure(['data' => ['id', 'name'], 'tokens', 'scopes']);
    }

    public function test_canonical_identity_linking_and_user_lifecycle_controls(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        Sanctum::actingAs($user);

        $first = $this->makeApplication($organization->id, 'First App');
        $second = $this->makeApplication($organization->id, 'Second App');

        $created = $this->postJson("/api/v1/organizations/{$organization->id}/applications/{$first->id}/users", [
            'name' => 'John Smith',
            'email' => 'john@example.test',
        ])->assertCreated()->json('data');

        $linked = $this->postJson("/api/v1/organizations/{$organization->id}/applications/{$second->id}/users", [
            'name' => 'John Smith',
            'email' => 'john@example.test',
        ])->assertOk()->json('data');

        $this->assertSame($created['id'], $linked['id']);
        $this->assertSame(1, User::query()->where('email', 'john@example.test')->count());
        $this->assertSame(2, ApplicationUser::query()->where('user_id', $created['id'])->count());

        $bulkUser = User::factory()->create(['email' => 'bulk@example.test', 'name' => 'Bulk User']);
        $bulk = $this->postJson("/api/v1/organizations/{$organization->id}/applications/{$first->id}/users/bulk", [
            'operations' => [
                ['action' => 'link', 'email' => 'bulk@example.test'],
                ['action' => 'link', 'email' => 'missing@example.test'],
            ],
        ])->assertOk()->json('data');
        $this->assertSame(1, $bulk['linked']);
        $this->assertSame(1, $bulk['failed']);
        $this->assertSame(1, ApplicationUser::query()->where('user_id', $bulkUser->id)->where('oauth_client_id', $first->id)->count());

        $this->postJson("/api/v1/organizations/{$organization->id}/applications/{$first->id}/users/bulk", [
            'operations' => [['action' => 'unlink', 'user_id' => $bulkUser->id]],
        ])->assertOk()->assertJsonPath('data.unlinked', 1);
        $this->assertSame(0, ApplicationUser::query()->where('user_id', $bulkUser->id)->where('oauth_client_id', $first->id)->count());

        $this->deleteJson("/api/v1/organizations/{$organization->id}/applications/{$second->id}/users/{$created['id']}")
            ->assertOk();
        $this->assertNotNull(User::query()->find($created['id']));
        $this->assertSame(1, ApplicationUser::query()->where('user_id', $created['id'])->count());

        $this->postJson("/api/v1/organizations/{$organization->id}/end-users/{$created['id']}/suspend")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
        $this->postJson("/api/v1/organizations/{$organization->id}/end-users/{$created['id']}/reactivate")
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $sessionId = 'admin-session-test';
        DB::table('sessions')->insert([
            'id' => $sessionId,
            'user_id' => $created['id'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Playwright',
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);
        $hash = hash('sha256', $sessionId);

        $this->getJson("/api/v1/organizations/{$organization->id}/end-users/{$created['id']}/sessions")
            ->assertOk()
            ->assertJsonFragment(['id' => $hash]);
        $this->deleteJson("/api/v1/organizations/{$organization->id}/end-users/{$created['id']}/sessions/{$hash}")
            ->assertOk();
        $this->assertSame(0, DB::table('sessions')->where('id', $sessionId)->count());
    }

    private function makeApplication(string $organizationId, string $name): OAuthClient
    {
        return OAuthClient::query()->create([
            'organization_id' => $organizationId,
            'name' => $name,
            'application_type' => 'spa',
            'redirect_uris' => ['https://client.example/callback'],
            'grant_types' => ['authorization_code', 'refresh_token'],
            'is_confidential' => false,
            'require_consent' => false,
            'login_headline' => 'Sign in',
            'login_description' => 'Sign in to continue.',
            'login_button_label' => 'Continue',
            'show_signup_link' => false,
            'show_forgot_password_link' => false,
        ]);
    }
}
