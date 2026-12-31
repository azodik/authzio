<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\EmailVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class RealWorldApiLifecycleTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->seedBillingPlans();
        Mail::fake();
    }

    #[Test]
    public function owner_signs_up_logs_in_invites_member_and_manages_access(): void
    {
        $owner = $this->registerAccount('Jai Owner', 'owner-lifecycle@example.com', 'SecurePass123!');
        $this->assertNull($owner->email_verified_at);

        $this->postJson('/api/v1/auth/email/resend-confirmation')
            ->assertOk()
            ->assertJsonPath('message', 'Confirmation email sent.');

        $verification = app(EmailVerificationService::class)->issue($owner);
        $this->postJson('/api/v1/auth/email/verify', ['code' => $verification['code']])
            ->assertOk()
            ->assertJsonPath('message', 'Email verified.');

        $this->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'owner-lifecycle@example.com');

        $this->logout();
        Auth::shouldUse('web');
        $this->postJson('/api/v1/auth/login', [
            'email' => 'owner-lifecycle@example.com',
            'password' => 'WrongPassword123!',
        ])->assertStatus(422);
        $this->login('owner-lifecycle@example.com', 'SecurePass123!');

        $organization = $this->postJson('/api/v1/organizations', [
            'name' => 'Lifecycle Organization',
            'slug' => 'lifecycle-org',
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Lifecycle Organization')
            ->json('data');

        $orgId = (string) $organization['id'];

        $this->getJson('/api/v1/organizations')
            ->assertOk()
            ->assertJsonFragment(['id' => $orgId]);
        $this->getJson("/api/v1/organizations/{$orgId}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Lifecycle Organization');
        $this->putJson("/api/v1/organizations/{$orgId}", [
            'name' => 'Lifecycle Organization Updated',
            'billing_email' => 'billing@example.com',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Lifecycle Organization Updated');

        $role = $this->postJson("/api/v1/organizations/{$orgId}/roles", [
            'name' => 'Operations',
            'permissions' => ['members.read'],
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Operations')
            ->json('data');

        $roleId = (string) $role['id'];
        $this->putJson("/api/v1/organizations/{$orgId}/roles/{$roleId}", [
            'name' => 'Operations Lead',
            'permissions' => ['members.read', 'roles.read'],
        ])->assertOk()
            ->assertJsonPath('data.name', 'Operations Lead');

        $memberRole = $this->getJson("/api/v1/organizations/{$orgId}/roles")
            ->assertOk()
            ->json('data');
        $memberRole = collect($memberRole)->firstWhere('slug', 'member');
        $this->assertIsArray($memberRole);

        $invitation = $this->postJson("/api/v1/organizations/{$orgId}/invitations", [
            'email' => 'invitee-lifecycle@example.com',
            'role_id' => $memberRole['id'],
        ])->assertCreated()
            ->assertJsonPath('data.email', 'invitee-lifecycle@example.com');

        $this->logout();
        $invitee = $this->registerAccount('Invited Member', 'invitee-lifecycle@example.com', 'SecurePass123!');
        Sanctum::actingAs($invitee);

        $pending = $this->getJson('/api/v1/users/me/invitations')
            ->assertOk()
            ->assertJsonPath('data.0.email', 'invitee-lifecycle@example.com');
        $token = (string) $pending->json('data.0.token');
        $this->assertNotSame('', $token);
        $this->getJson("/api/v1/invitations/{$token}")
            ->assertOk()
            ->assertJsonPath('data.organization.id', $orgId);

        $this->patchJson("/api/v1/invitations/{$token}", ['status' => 'accepted'])
            ->assertOk()
            ->assertJsonPath('organization_id', $orgId);

        $this->getJson("/api/v1/organizations/{$orgId}/members")
            ->assertOk();

        Sanctum::actingAs($owner);

        $members = $this->getJson("/api/v1/organizations/{$orgId}/members")
            ->assertOk()
            ->assertJsonFragment(['email' => 'invitee-lifecycle@example.com'])
            ->json('members');
        $inviteeMember = collect($members)->firstWhere('user.email', 'invitee-lifecycle@example.com');
        $this->assertIsArray($inviteeMember);

        $this->patchJson("/api/v1/organizations/{$orgId}/members/{$inviteeMember['id']}", [
            'role_id' => $roleId,
        ])->assertOk()
            ->assertJsonPath('data.role.id', $roleId);

        $this->deleteJson("/api/v1/organizations/{$orgId}/members/{$inviteeMember['id']}")
            ->assertOk()
            ->assertJsonPath('message', 'Member removed.');

        $this->deleteJson("/api/v1/organizations/{$orgId}/roles/{$roleId}")
            ->assertOk()
            ->assertJsonPath('message', 'Role deleted.');

        $this->assertNotNull($invitation->json('data.id'));
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'email' => 'owner-lifecycle@example.com']);
        $this->assertDatabaseHas('users', ['id' => $invitee->id, 'email' => 'invitee-lifecycle@example.com']);
    }

    #[Test]
    public function organization_owner_runs_full_app_key_user_and_billing_surfaces(): void
    {
        Queue::fake();
        [$owner, $organization] = $this->createOwnerWithOrganization('Journey Org');
        $this->actingAs($owner);
        $base = "/api/v1/organizations/{$organization->id}";

        $application = $this->postJson("{$base}/applications", [
            'name' => 'Journey App',
            'application_type' => 'web',
            'redirect_uris' => ['https://journey.example.com/callback'],
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Journey App')
            ->json('data');
        $appId = (string) $application['id'];

        $this->getJson("{$base}/applications")->assertOk()->assertJsonFragment(['id' => $appId]);
        $this->getJson("{$base}/applications/{$appId}")->assertOk()->assertJsonPath('data.name', 'Journey App');
        $this->putJson("{$base}/applications/{$appId}", [
            'name' => 'Journey App Updated',
            'redirect_uris' => ['https://journey.example.com/callback', 'https://journey.example.com/other'],
        ])->assertOk()->assertJsonPath('data.name', 'Journey App Updated');
        $this->postJson("{$base}/applications/{$appId}/rotate-secret")->assertOk();

        $this->getJson("{$base}/oidc")->assertOk();
        $signingKey = $this->postJson("{$base}/signing-keys", ['alg' => 'ES256'])
            ->assertCreated()
            ->assertJsonPath('key.alg', 'ES256');

        $apiKey = $this->postJson("{$base}/api-keys", [
            'name' => 'Journey API Key',
            'scope' => 'organization',
            'access' => 'read_write',
        ])->assertCreated();
        $apiKeyId = (string) $apiKey->json('data.id');
        $this->getJson("{$base}/api-keys")->assertOk()->assertJsonFragment(['name' => 'Journey API Key']);
        $rotatedKey = $this->postJson("{$base}/api-keys/{$apiKeyId}/rotate")->assertCreated();
        $this->deleteJson("{$base}/api-keys/".$rotatedKey->json('data.id'))->assertOk();

        $serviceAccount = $this->postJson("{$base}/service-accounts", [
            'name' => 'Journey Automation',
        ])->assertCreated()->json('data');
        $serviceAccountId = (string) $serviceAccount['id'];
        $this->getJson("{$base}/service-accounts")->assertOk()->assertJsonFragment(['id' => $serviceAccountId]);
        $this->getJson("{$base}/service-accounts/{$serviceAccountId}")->assertOk();
        $serviceToken = $this->postJson("{$base}/service-accounts/{$serviceAccountId}/tokens", [
            'name' => 'Journey Token',
            'scopes' => ['roles.read'],
        ])->assertCreated();
        $serviceTokenId = (string) $serviceToken->json('data.id');
        $this->getJson("{$base}/service-accounts/{$serviceAccountId}/tokens")->assertOk();
        $this->postJson("{$base}/service-accounts/{$serviceAccountId}/tokens/{$serviceTokenId}/rotate")->assertOk();
        $this->deleteJson("{$base}/service-accounts/{$serviceAccountId}/tokens/{$serviceTokenId}")->assertOk();
        $this->deleteJson("{$base}/service-accounts/{$serviceAccountId}")->assertOk();

        $webhook = $this->postJson("{$base}/webhooks", [
            'url' => 'https://hooks.journey.example.com/authzio',
            'events' => ['end_user.created', 'member.invited'],
        ])->assertCreated()->json('data');
        $webhookId = (string) $webhook['id'];
        $this->getJson("{$base}/webhooks")->assertOk()->assertJsonFragment(['id' => $webhookId]);
        $this->getJson("{$base}/webhooks/{$webhookId}")->assertOk();
        $this->patchJson("{$base}/webhooks/{$webhookId}", ['description' => 'Journey webhook'])->assertOk();
        $this->postJson("{$base}/webhooks/{$webhookId}/rotate-secret")->assertOk();
        $this->postJson("{$base}/webhooks/{$webhookId}/test")->assertStatus(202);
        $this->getJson("{$base}/webhooks/{$webhookId}/deliveries")->assertOk();

        $endUser = $this->postJson("{$base}/applications/{$appId}/users", [
            'name' => 'Journey End User',
            'email' => 'end-user-journey@example.com',
            'password' => 'SecurePass123!',
            'email_verified' => true,
        ])->assertCreated()->json('data');
        $endUserId = (string) $endUser['id'];

        $this->getJson("{$base}/end-users")->assertOk()->assertJsonFragment(['email' => 'end-user-journey@example.com']);
        $this->getJson("{$base}/end-users/{$endUserId}")->assertOk();
        $this->patchJson("{$base}/applications/{$appId}/users/{$endUserId}", [
            'name' => 'Journey End User Updated',
        ])->assertOk()->assertJsonPath('data.name', 'Journey End User Updated');
        $this->postJson("{$base}/end-users/{$endUserId}/password", [
            'password' => 'AnotherSecurePass123!',
        ])->assertOk();
        $this->getJson("{$base}/end-users/export?format=json")->assertOk();
        $this->getJson("{$base}/applications/{$appId}/users/export?format=json")->assertOk();
        $this->getJson("{$base}/applications/{$appId}/users")->assertOk();
        $this->getJson("{$base}/applications/{$appId}/users/{$endUserId}")->assertOk();

        $this->getJson("{$base}/usage")->assertOk();
        $this->getJson("{$base}/usage/requests")->assertOk();
        $this->getJson("{$base}/usage/requests/export")->assertOk();
        $this->getJson("{$base}/applications/{$appId}/usage")->assertOk();
        $this->getJson("{$base}/applications/{$appId}/usage/requests")->assertOk();
        $this->getJson("{$base}/applications/{$appId}/usage/requests/export")->assertOk();

        $this->getJson("{$base}/audit-logs")->assertOk();
        $this->getJson("{$base}/audit-logs/export")->assertOk();
        $this->getJson("{$base}/email-templates")->assertOk();

        $this->getJson("{$base}/billing")->assertOk()->assertJsonPath('data.plan.slug', 'free');
        $this->postJson("{$base}/billing/preview-change", ['plan_slug' => 'starter'])
            ->assertOk()
            ->assertJsonPath('data.requires_checkout', true);

        $this->deleteJson("{$base}/webhooks/{$webhookId}")->assertOk();
        $this->deleteJson("{$base}/applications/{$appId}/users/{$endUserId}")->assertOk();
        $this->deleteJson("{$base}/applications/{$appId}")->assertOk();
        $this->assertNotNull($signingKey->json('key.id'));
    }

    private function registerAccount(string $name, string $email, string $password): User
    {
        Auth::shouldUse('web');
        $this->postJson('/api/v1/auth/register', [
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $password,
            'accepted_terms' => true,
        ])->assertCreated()
            ->assertJsonPath('user.email', $email);

        return User::query()->where('email', $email)->firstOrFail();
    }

    private function logout(): void
    {
        $this->postJson('/api/v1/auth/logout')->assertOk();
    }

    private function login(string $email, string $password): void
    {
        Auth::shouldUse('web');
        $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => $password,
        ])->assertOk()
            ->assertJsonPath('user.email', $email);
    }
}
