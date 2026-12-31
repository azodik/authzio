<?php

namespace Tests\Feature;

use App\Models\ApiRequestLog;
use App\Models\AuditLog;
use App\Models\OAuthAccessToken;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class UsageAndEndUserManagementTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBillingPlans();
    }

    #[Test]
    public function api_requests_are_traced_reported_and_exported(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        $application = $this->makeApplication($organization, $user);

        $response = $this->actingAs($user)
            ->withHeader('X-Request-Id', 'req-usage-test-1')
            ->getJson("/api/v1/organizations/{$organization->id}/metrics");

        $response->assertOk();
        $this->assertSame('req-usage-test-1', $response->headers->get('X-Request-Id'));

        $log = ApiRequestLog::query()->where('request_id', 'req-usage-test-1')->first();
        $this->assertNotNull($log);
        $this->assertSame($organization->id, $log->organization_id);
        $this->assertSame(200, $log->status_code);
        $this->assertTrue($log->billable);

        ApiRequestLog::query()->create([
            'organization_id' => $organization->id,
            'oauth_client_id' => $application->id,
            'method' => 'POST',
            'path' => '/api/v1/oauth/token',
            'status_code' => 400,
            'latency_ms' => 35,
            'response_bytes' => 64,
            'billable' => false,
            'occurred_on' => now()->toDateString(),
            'created_at' => now(),
        ]);

        $list = $this->actingAs($user)->getJson(
            "/api/v1/organizations/{$organization->id}/usage/requests?status_class=4xx&application_id={$application->id}",
        );
        $list->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.status_code', 400)
            ->assertJsonPath('data.0.application.id', $application->id);

        $summary = $this->actingAs($user)->getJson("/api/v1/organizations/{$organization->id}/usage");
        $summary->assertOk()
            ->assertJsonPath('data.usage.api_requests', 3)
            ->assertJsonPath('data.usage.error_requests', 1)
            ->assertJsonPath('data.usage.error_rate', 33.33);

        $export = $this->actingAs($user)->get(
            "/api/v1/organizations/{$organization->id}/usage/requests/export?status_class=4xx",
        );
        $export->assertOk();
        $export->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('status_code', $export->streamedContent());
    }

    #[Test]
    public function end_users_can_be_created_updated_password_reset_and_removed(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        $application = $this->makeApplication($organization, $user);

        $created = $this->actingAs($user)->postJson(
            "/api/v1/organizations/{$organization->id}/applications/{$application->id}/users",
            [
                'name' => 'End User',
                'email' => 'end-user@example.com',
                'password' => 'StrongPass!2345',
                'email_verified' => true,
            ],
        );

        $created->assertCreated()
            ->assertJsonPath('data.name', 'End User')
            ->assertJsonPath('data.email', 'end-user@example.com')
            ->assertJsonPath('data.applications.0.id', $application->id);

        $endUser = User::query()->where('email', 'end-user@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('StrongPass!2345', (string) $endUser->password));
        $this->assertDatabaseHas('application_users', [
            'organization_id' => $organization->id,
            'oauth_client_id' => $application->id,
            'user_id' => $endUser->id,
        ]);

        $this->actingAs($user)->patchJson(
            "/api/v1/organizations/{$organization->id}/applications/{$application->id}/users/{$endUser->id}",
            ['name' => 'Updated User', 'is_active' => false],
        )->assertOk()
            ->assertJsonPath('data.name', 'Updated User')
            ->assertJsonPath('data.is_active', false);

        $tokenId = str_repeat('a', 80);
        OAuthAccessToken::query()->create([
            'id' => $tokenId,
            'user_id' => $endUser->id,
            'client_id' => $application->id,
            'name' => 'authorization_code',
            'scopes' => ['openid'],
            'revoked' => false,
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAs($user)->postJson(
            "/api/v1/organizations/{$organization->id}/applications/{$application->id}/users/{$endUser->id}/password",
            ['password' => 'AnotherStrong!2345'],
        )->assertOk();

        $endUser->refresh();
        $this->assertTrue(Hash::check('AnotherStrong!2345', (string) $endUser->password));
        $this->assertTrue((bool) OAuthAccessToken::query()->findOrFail($tokenId)->revoked);

        $this->actingAs($user)->deleteJson(
            "/api/v1/organizations/{$organization->id}/applications/{$application->id}/users/{$endUser->id}",
        )->assertOk();

        $this->assertDatabaseMissing('application_users', [
            'organization_id' => $organization->id,
            'oauth_client_id' => $application->id,
            'user_id' => $endUser->id,
        ]);
        $this->assertDatabaseHas('users', ['id' => $endUser->id]);

        $this->assertDatabaseHas('audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'end_user.created',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'end_user.password_reset',
        ]);
    }

    #[Test]
    public function end_users_can_be_imported_exported_and_paginated(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        $application = $this->makeApplication($organization, $user);

        $import = $this->actingAs($user)->postJson(
            "/api/v1/organizations/{$organization->id}/applications/{$application->id}/users/import",
            ['users' => [
                ['name' => 'One User', 'email' => 'one@example.com', 'email_verified' => true],
                ['name' => 'Two User', 'email' => 'two@example.com'],
                ['name' => 'Bad User', 'email' => 'not-an-email'],
            ]],
        );

        $import->assertOk()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.failed', 1);

        $this->assertDatabaseCount('application_users', 2);

        $csv = "name,email,is_active\nCsv User,csv@example.com,true\n";
        $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

        $this->actingAs($user)
            ->post(
                "/api/v1/organizations/{$organization->id}/applications/{$application->id}/users/import",
                ['file' => $file],
                ['Accept' => 'application/json'],
            )
            ->assertOk()
            ->assertJsonPath('data.created', 1);

        $list = $this->actingAs($user)->getJson(
            "/api/v1/organizations/{$organization->id}/applications/{$application->id}/users?per_page=2&page=2",
        );
        $list->assertOk()
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.total', 3);

        $export = $this->actingAs($user)->get(
            "/api/v1/organizations/{$organization->id}/applications/{$application->id}/users/export",
        );
        $export->assertOk();
        $export->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('one@example.com', $export->streamedContent());
    }

    #[Test]
    public function api_keys_can_be_read_only_and_rotated(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();

        $readOnly = $this->actingAs($user)->postJson(
            "/api/v1/organizations/{$organization->id}/api-keys",
            ['name' => 'Read only', 'scope' => 'organization', 'access' => 'read_only'],
        )->assertCreated();
        $readOnlyToken = $readOnly->json('token');
        $readOnly->assertJsonPath('data.access', 'read_only');

        $this->app['auth']->forgetGuards();
        $this->withToken($readOnlyToken)
            ->getJson("/api/v1/organizations/{$organization->id}")
            ->assertOk();

        $this->withToken($readOnlyToken)
            ->postJson("/api/v1/organizations/{$organization->id}/api-keys", [
                'name' => 'Not allowed',
                'scope' => 'organization',
            ])
            ->assertForbidden();

        $this->app['auth']->forgetGuards();
        $key = $this->actingAs($user)->postJson(
            "/api/v1/organizations/{$organization->id}/api-keys",
            ['name' => 'Rotate me', 'scope' => 'organization'],
        )->assertCreated();
        $oldId = $key->json('data.id');

        $rotated = $this->actingAs($user)->postJson(
            "/api/v1/organizations/{$organization->id}/api-keys/{$oldId}/rotate",
        )->assertCreated();
        $this->assertNotSame($oldId, $rotated->json('data.id'));
        $this->assertNotEmpty($rotated->json('token'));
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $oldId]);
        $this->assertDatabaseHas('audit_logs', [
            'organization_id' => $organization->id,
            'action' => 'api_key.rotated',
        ]);
    }

    #[Test]
    public function usage_and_end_user_endpoints_require_organization_access(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrganization();
        $application = $this->makeApplication($organization, $owner);
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->getJson("/api/v1/organizations/{$organization->id}/usage")
            ->assertForbidden();

        $this->actingAs($outsider)
            ->postJson(
                "/api/v1/organizations/{$organization->id}/applications/{$application->id}/users",
                ['name' => 'Blocked', 'email' => 'blocked@example.com'],
            )
            ->assertForbidden();
    }

    #[Test]
    public function audit_logs_can_be_filtered_and_exported(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();

        AuditLog::query()->create([
            'organization_id' => $organization->id,
            'actor_user_id' => $user->id,
            'action' => 'organization.updated',
            'resource_type' => Organization::class,
            'resource_id' => $organization->id,
            'ip_address' => '127.0.0.1',
            'created_at' => now(),
        ]);
        AuditLog::query()->create([
            'organization_id' => $organization->id,
            'actor_user_id' => $user->id,
            'action' => 'api_key.created',
            'resource_type' => 'token',
            'ip_address' => '127.0.0.1',
            'created_at' => now()->subDay(),
        ]);

        $this->actingAs($user)->getJson(
            "/api/v1/organizations/{$organization->id}/audit-logs?action=organization.updated&per_page=10",
        )->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.action', 'organization.updated');

        $export = $this->actingAs($user)->get(
            "/api/v1/organizations/{$organization->id}/audit-logs/export?action=api_key.created",
        );
        $export->assertOk();
        $this->assertStringContainsString('api_key.created', $export->streamedContent());
    }

    #[Test]
    public function account_password_change_revokes_api_keys_and_requires_current_password(): void
    {
        [$user] = $this->createOwnerWithOrganization();
        $token = $user->createToken('test-key', ['api:org:test']);

        $this->actingAs($user)->postJson('/api/v1/auth/password', [
            'current_password' => 'wrong-password',
            'password' => 'NewStrongPass!2345',
            'password_confirmation' => 'NewStrongPass!2345',
        ])->assertUnprocessable();

        $this->actingAs($user)->postJson('/api/v1/auth/password', [
            'current_password' => 'password',
            'password' => 'NewStrongPass!2345',
            'password_confirmation' => 'NewStrongPass!2345',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewStrongPass!2345', (string) $user->fresh()->password));
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.password_changed']);
    }

    #[Test]
    public function application_client_secret_can_be_rotated(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        $application = $this->makeApplication($organization, $user);
        $tokenId = str_repeat('b', 80);
        OAuthAccessToken::query()->create([
            'id' => $tokenId,
            'user_id' => $user->id,
            'client_id' => $application->id,
            'name' => 'authorization_code',
            'scopes' => ['openid'],
            'revoked' => false,
            'expires_at' => now()->addHour(),
        ]);

        $response = $this->actingAs($user)->postJson(
            "/api/v1/organizations/{$organization->id}/applications/{$application->id}/rotate-secret",
        )->assertOk();

        $secret = $response->json('client_secret');
        $this->assertIsString($secret);
        $this->assertTrue(Hash::check($secret, (string) $application->fresh()->secret));
        $this->assertTrue((bool) OAuthAccessToken::query()->findOrFail($tokenId)->revoked);
        $this->assertDatabaseHas('audit_logs', ['action' => 'oauth_client.updated']);
    }

    private function makeApplication(Organization $organization, User $user): OAuthClient
    {
        return OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'user_id' => $user->id,
            'name' => 'Test App',
            'application_type' => 'web',
            'redirect_uris' => ['https://example.com/callback'],
            'grant_types' => ['authorization_code'],
            'is_confidential' => true,
            'secret' => Hash::make('old-secret'),
        ]);
    }

    #[Test]
    public function end_users_can_be_exported_and_have_org_level_passwords_reset(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        $application = $this->makeApplication($organization, $user);

        $this->actingAs($user)->postJson(
            "/api/v1/organizations/{$organization->id}/applications/{$application->id}/users",
            [
                'name' => 'Export User',
                'email' => 'export-password@example.com',
                'password' => 'OldStrongPass123!',
                'email_verified' => true,
            ],
        )->assertCreated();

        $endUser = User::query()->where('email', 'export-password@example.com')->firstOrFail();

        $jsonExport = $this->actingAs($user)
            ->getJson("/api/v1/organizations/{$organization->id}/end-users/export?format=json")
            ->assertOk()
            ->assertJsonPath('format', 'authzio.end_users.export.v1');
        $this->assertContains('export-password@example.com', collect($jsonExport->json('data'))->pluck('email')->all());

        $csvExport = $this->actingAs($user)
            ->get("/api/v1/organizations/{$organization->id}/end-users/export?format=csv")
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('export-password@example.com', $csvExport->streamedContent());

        $this->actingAs($user)
            ->postJson("/api/v1/organizations/{$organization->id}/end-users/{$endUser->id}/password", [
                'password' => 'NewStrongPass123!',
            ])
            ->assertOk();

        $endUser->refresh();
        $this->assertTrue(Hash::check('NewStrongPass123!', (string) $endUser->password));
    }

    #[Test]
    public function application_usage_requests_can_be_exported(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        $application = $this->makeApplication($organization, $user);

        ApiRequestLog::query()->create([
            'organization_id' => $organization->id,
            'oauth_client_id' => $application->id,
            'method' => 'POST',
            'path' => '/api/oauth/token',
            'status_code' => 200,
            'latency_ms' => 42,
            'response_bytes' => 128,
            'billable' => true,
            'occurred_on' => now()->toDateString(),
            'created_at' => now(),
        ]);

        $response = $this->actingAs($user)
            ->get("/api/v1/organizations/{$organization->id}/applications/{$application->id}/usage/requests/export")
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('request_id', $content);
        $this->assertStringContainsString('/api/oauth/token', $content);
    }
}
