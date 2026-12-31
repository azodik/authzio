<?php

namespace Tests\Feature;

use App\Enums\ApplicationType;
use App\Jobs\DeliverWebhookJob;
use App\Models\ApiRequestLog;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Models\User;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Services\Oidc\IdTokenIssuer;
use App\Services\Webhooks\WebhookDispatcher;
use Database\Seeders\BillingPlanSeeder;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class PlatformCapabilitiesTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BillingPlanSeeder::class);
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    /**
     * @return array{0: User, 1: Organization, 2: OAuthClient, 3: string, 4: User}
     */
    private function oidcFixture(bool $requireConsent = false): array
    {
        [, $organization] = $this->createOwnerWithOrganization('Lifecycle Org');

        $user = User::factory()->create([
            'email' => 'flow@example.com',
            'password' => Hash::make('SecurePass123!'),
            'email_verified_at' => now(),
        ]);

        $client = OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'name' => 'Lifecycle App',
            'application_type' => ApplicationType::Spa,
            'redirect_uris' => ['https://rp.example.com/callback'],
            'post_logout_redirect_uris' => ['https://rp.example.com/logged-out'],
            'require_consent' => $requireConsent,
            'grant_types' => ['authorization_code', 'refresh_token'],
            'is_confidential' => false,
            'login_methods' => [
                'password' => true,
                'google' => false,
                'github' => false,
                'passkey' => false,
                'email_otp' => false,
                'sync_profile' => true,
                'require_verified_email' => false,
                'allow_unverified_email_with_otp' => false,
            ],
        ]);

        $verifier = Str::random(64);
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        return [$user, $organization, $client, $challenge, $verifier];
    }

    /**
     * @return array<string, string>
     */
    private function authorizeQuery(OAuthClient $client, string $challenge, array $extra = []): array
    {
        return [
            'client_id' => $client->id,
            'redirect_uri' => 'https://rp.example.com/callback',
            'response_type' => 'code',
            'scope' => 'openid profile email offline_access',
            'state' => 'state-123',
            'nonce' => 'nonce-123',
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
            ...$extra,
        ];
    }

    #[Test]
    public function rp_initiated_logout_clears_the_session_and_redirects_when_registered(): void
    {
        [$user, $organization, $client] = $this->oidcFixture();
        $idToken = app(IdTokenIssuer::class)->issue($organization, $user, $client->id, ['openid', 'email']);

        $response = $this->actingAs($user)->get('/oauth/logout?'.http_build_query([
            'id_token_hint' => $idToken,
            'post_logout_redirect_uri' => 'https://rp.example.com/logged-out',
            'state' => 'logout-state',
        ]));

        $response->assertRedirect('https://rp.example.com/logged-out?state=logout-state');
        $this->assertGuest('web');
    }

    #[Test]
    public function logout_rejects_an_unregistered_post_logout_redirect(): void
    {
        [$user, , $client] = $this->oidcFixture();

        $this->actingAs($user)->get('/oauth/logout?'.http_build_query([
            'client_id' => $client->id,
            'post_logout_redirect_uri' => 'https://evil.example.com/escape',
        ]))->assertStatus(400);
    }

    #[Test]
    public function consent_is_required_for_flagged_clients_and_remembered_after_approval(): void
    {
        [$user, $organization, $client, $challenge] = $this->oidcFixture(requireConsent: true);
        $query = $this->authorizeQuery($client, $challenge);

        $this->actingAs($user)
            ->get('/oauth/authorize?'.http_build_query($query))
            ->assertRedirect(route('oauth.consent', $query));

        $this->get('/oauth/consent')
            ->assertOk()
            ->assertSee('Authorize Lifecycle App', false)
            ->assertSee('Allow access', false);

        $this->post('/oauth/consent', ['decision' => 'approve'])
            ->assertRedirect();

        $this->assertDatabaseHas('oauth_consents', [
            'user_id' => $user->id,
            'client_id' => $client->id,
        ]);

        // Next authorization with an existing consent no longer redirects to consent.
        $this->get('/oauth/authorize?'.http_build_query($query))
            ->assertRedirectContains('https://rp.example.com/callback?code=');
    }

    #[Test]
    public function refresh_token_reuse_revokes_the_entire_token_family(): void
    {
        [$user, $organization, $client, $challenge, $verifier] = $this->oidcFixture();

        $authResponse = $this->actingAs($user)->get('/oauth/authorize?'.http_build_query($this->authorizeQuery($client, $challenge)));
        $location = (string) $authResponse->headers->get('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $params);
        $code = (string) ($params['code'] ?? '');
        $this->assertNotSame('', $code);

        $tokens = $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/token', [
                'grant_type' => 'authorization_code',
                'client_id' => $client->id,
                'code' => $code,
                'redirect_uri' => 'https://rp.example.com/callback',
                'code_verifier' => $verifier,
            ])->assertOk();

        $oldRefresh = (string) $tokens->json('refresh_token');
        $rotated = $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/token', [
                'grant_type' => 'refresh_token',
                'client_id' => $client->id,
                'refresh_token' => $oldRefresh,
            ])->assertOk();

        $newAccess = (string) $rotated->json('access_token');
        $newRefresh = (string) $rotated->json('refresh_token');

        // Reusing the consumed token revokes the active successor as well.
        $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/token', [
                'grant_type' => 'refresh_token',
                'client_id' => $client->id,
                'refresh_token' => $oldRefresh,
            ])->assertStatus(400);

        $this->assertDatabaseHas('oauth_refresh_tokens', ['id' => $newRefresh, 'revoked' => true]);
        $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/introspect', ['token' => $newAccess])
            ->assertOk()
            ->assertJsonPath('active', false);
    }

    #[Test]
    public function account_sessions_can_be_listed_and_revoked(): void
    {
        [$user] = $this->createOwnerWithOrganization();

        $now = now()->timestamp;
        DB::table('sessions')->insert([
            [
                'id' => 'session-one',
                'user_id' => $user->id,
                'ip_address' => '203.0.113.5',
                'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X) AppleWebKit/537.36 Chrome/120.0 Safari/537.36',
                'payload' => '',
                'last_activity' => $now,
            ],
            [
                'id' => 'session-two',
                'user_id' => $user->id,
                'ip_address' => '203.0.113.6',
                'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) AppleWebKit/605.1.15 Safari/604.1',
                'payload' => '',
                'last_activity' => $now - 60,
            ],
        ]);

        $list = $this->actingAs($user)->getJson('/api/v1/auth/sessions')->assertOk();
        $this->assertCount(2, $list->json('data'));
        $this->assertSame('Chrome on macOS', $list->json('data.0.device'));

        $sessionHash = hash('sha256', 'session-two');
        $this->actingAs($user)->deleteJson('/api/v1/auth/sessions/'.$sessionHash)->assertOk();
        $this->assertDatabaseMissing('sessions', ['id' => 'session-two']);

        $this->actingAs($user)->postJson('/api/v1/auth/sessions/revoke-others')->assertOk();
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    }

    #[Test]
    public function webhook_endpoints_can_be_managed_and_delivered_with_signatures(): void
    {
        Queue::fake();
        [$owner, $organization] = $this->createOwnerWithOrganization();

        $created = $this->actingAs($owner)->postJson('/api/v1/organizations/'.$organization->id.'/webhooks', [
            'url' => 'https://hooks.example.com/authzio',
            'events' => ['end_user.created'],
            'description' => 'CRM sync',
        ])->assertCreated();

        $secret = (string) $created->json('secret');
        $webhookId = (string) $created->json('data.id');
        $this->assertStringStartsWith('whsec_', $secret);

        $endpoint = WebhookEndpoint::query()->findOrFail($webhookId);
        $this->assertNotSame($secret, DB::table('webhook_endpoints')->where('id', $webhookId)->value('secret'));

        $this->actingAs($owner)->postJson('/api/v1/organizations/'.$organization->id.'/webhooks/'.$webhookId.'/test')
            ->assertStatus(202);
        Queue::assertPushed(DeliverWebhookJob::class, 1);

        app(WebhookDispatcher::class)->dispatch($organization, 'end_user.created', ['user_id' => 'user-1']);
        Queue::assertPushed(DeliverWebhookJob::class, 2);

        $delivery = WebhookDelivery::query()->firstOrFail();
        Http::fake(['hooks.example.com/*' => Http::response(['ok' => true], 200)]);
        (new DeliverWebhookJob($delivery->id))->handle();

        $delivery->refresh();
        $this->assertSame('success', $delivery->status);
        Http::assertSent(function ($request) use ($secret, $delivery): bool {
            $expected = 'sha256='.hash_hmac('sha256', $request->body(), $secret);

            return $request->header('X-Authzio-Signature')[0] === $expected
                && $request->header('X-Authzio-Event')[0] === $delivery->event;
        });

        $this->actingAs($owner)->deleteJson('/api/v1/organizations/'.$organization->id.'/webhooks/'.$webhookId)
            ->assertOk();
        $this->assertDatabaseMissing('webhook_endpoints', ['id' => $webhookId]);
    }

    #[Test]
    public function scim_can_provision_list_update_and_deprovision_members(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrganization();

        $created = $this->actingAs($owner)->postJson('/api/v1/scim/v2/organizations/'.$organization->id.'/Users', [
            'schemas' => ['urn:ietf:params:scim:schemas:core:2.0:User'],
            'userName' => 'scim.user@example.com',
            'name' => ['formatted' => 'SCIM User'],
            'active' => true,
        ])->assertCreated()->assertHeader('Content-Type', 'application/scim+json');

        $scimId = (string) $created->json('id');

        $this->actingAs($owner)->getJson('/api/v1/scim/v2/organizations/'.$organization->id.'/Users')
            ->assertOk()
            ->assertJsonPath('totalResults', 2)
            ->assertJsonPath('Resources.0.userName', $owner->email);

        $this->actingAs($owner)->patchJson('/api/v1/scim/v2/organizations/'.$organization->id.'/Users/'.$scimId, [
            'Operations' => [['op' => 'replace', 'path' => 'active', 'value' => false]],
        ])->assertOk()->assertJsonPath('active', false);

        $this->assertDatabaseHas('organization_members', [
            'organization_id' => $organization->id,
            'status' => 'suspended',
        ]);

        $this->actingAs($owner)->deleteJson('/api/v1/scim/v2/organizations/'.$organization->id.'/Users/'.$scimId)
            ->assertNoContent();
    }

    #[Test]
    public function health_metrics_and_log_retention_are_available(): void
    {
        $this->getJson('/health')->assertOk()->assertJsonPath('status', 'ok');
        $this->getJson('/ready')->assertOk()->assertJsonPath('status', 'ready');

        $metrics = $this->get('/metrics');
        $metrics->assertOk();
        $this->assertStringContainsString('authzio_info{version=', (string) $metrics->getContent());

        $log = ApiRequestLog::query()->create([
            'method' => 'GET',
            'path' => '/api/v1/meta',
            'status_code' => 200,
            'occurred_on' => now()->subDays(120)->toDateString(),
            'created_at' => now()->subDays(120),
        ]);

        $this->artisan('authzio:prune-api-logs', ['--days' => 90])->assertSuccessful();
        $this->assertDatabaseMissing('api_request_logs', ['id' => $log->id]);
    }

    #[Test]
    public function docs_search_returns_matching_pages(): void
    {
        $this->getJson('/docs/search.json?q=webhook')
            ->assertOk()
            ->assertJsonStructure(['query', 'results' => [['slug', 'title', 'group', 'url']]]);

        $this->get('/docs/quickstarts')->assertOk()->assertSee('React / single-page app', false);
    }

    #[Test]
    public function breached_passwords_are_rejected_when_the_check_is_enabled(): void
    {
        config(['authzio.password.check_breached' => true]);

        $password = 'CompromisedPass123!';
        $hash = strtoupper(sha1($password));
        Http::fake([
            'api.pwnedpasswords.com/range/'.substr($hash, 0, 5) => Http::response(substr($hash, 5).":42\r\n", 200),
        ]);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Breach Test',
            'email' => 'breach@example.com',
            'password' => $password,
            'password_confirmation' => $password,
            'accepted_terms' => true,
        ])->assertStatus(422)->assertJsonValidationErrors('password');
    }

    #[Test]
    public function webhook_endpoints_support_listing_deliveries_retry_and_secret_rotation(): void
    {
        Queue::fake();
        [$owner, $organization] = $this->createOwnerWithOrganization('Webhook Coverage');
        $base = "/api/v1/organizations/{$organization->id}/webhooks";

        $created = $this->actingAs($owner)
            ->postJson($base, [
                'url' => 'https://hooks.example.com/coverage',
                'events' => ['end_user.created'],
                'description' => 'Initial endpoint',
            ])
            ->assertCreated();

        $webhookId = (string) $created->json('data.id');
        $secret = (string) $created->json('secret');

        $this->actingAs($owner)
            ->getJson($base)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $webhookId);

        $this->actingAs($owner)
            ->getJson("{$base}/{$webhookId}")
            ->assertOk()
            ->assertJsonPath('data.url', 'https://hooks.example.com/coverage');

        $this->actingAs($owner)
            ->putJson("{$base}/{$webhookId}", [
                'url' => 'https://hooks.example.com/updated',
                'events' => ['end_user.created', 'end_user.updated'],
            ])
            ->assertOk()
            ->assertJsonPath('data.url', 'https://hooks.example.com/updated');

        $this->actingAs($owner)
            ->patchJson("{$base}/{$webhookId}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $delivery = WebhookDelivery::query()->create([
            'webhook_endpoint_id' => $webhookId,
            'event' => 'end_user.created',
            'payload' => ['user_id' => 'user-1'],
            'status' => 'failed',
            'error' => 'Connection timeout',
        ]);

        $this->actingAs($owner)
            ->getJson("{$base}/{$webhookId}/deliveries")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $delivery->id);

        $this->actingAs($owner)
            ->postJson("{$base}/{$webhookId}/deliveries/{$delivery->id}/retry")
            ->assertStatus(202)
            ->assertJsonPath('data.id', $delivery->id);
        Queue::assertPushed(DeliverWebhookJob::class);

        $rotated = $this->actingAs($owner)
            ->postJson("{$base}/{$webhookId}/rotate-secret")
            ->assertOk();
        $this->assertNotSame($secret, $rotated->json('secret'));

        $this->actingAs($owner)
            ->deleteJson("{$base}/{$webhookId}")
            ->assertOk();
        $this->assertDatabaseMissing('webhook_endpoints', ['id' => $webhookId]);
    }
}
