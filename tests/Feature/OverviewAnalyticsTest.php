<?php

namespace Tests\Feature;

use App\Enums\ApplicationType;
use App\Enums\UsageEventType;
use App\Models\ApplicationUser;
use App\Models\AuditLog;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Models\UsageEvent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\BillingPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class OverviewAnalyticsTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BillingPlanSeeder::class);
        config(['billing.mau.timezone' => 'UTC']);
    }

    private function analyticsUrl(Organization $organization): string
    {
        return "/api/v1/organizations/{$organization->id}/overview/analytics";
    }

    private function seedSignIn(
        Organization $organization,
        string $subjectKey,
        CarbonImmutable $day,
        UsageEventType $type = UsageEventType::UserAuthenticated,
    ): void {
        UsageEvent::query()->create([
            'id' => (string) Str::uuid(),
            'organization_id' => $organization->id,
            'subject_key' => $subjectKey,
            'event_type' => $type,
            'occurred_on' => $day->toDateString(),
            'metadata' => null,
        ]);
    }

    private function createClientApp(Organization $organization, string $name): OAuthClient
    {
        return OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'name' => $name,
            'application_type' => ApplicationType::Spa,
            'redirect_uris' => ['https://app.example.com/callback'],
            'grant_types' => ['authorization_code'],
            'is_confidential' => false,
            'login_methods' => [],
        ]);
    }

    #[Test]
    public function member_gets_analytics_with_expected_shape(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrganization();

        $response = $this->actingAs($owner)->getJson($this->analyticsUrl($organization));

        $response->assertOk()->assertJsonStructure([
            'data' => [
                'daily' => [['date', 'count']],
                'active_users' => ['dau', 'wau', 'mau'],
                'totals' => ['users', 'applications', 'mfa_enabled_users', 'sign_ins_30d'],
                'top_applications',
                'recent_activity' => [['id', 'action', 'actor', 'subject', 'created_at']],
            ],
        ]);

        $this->assertCount(30, $response->json('data.daily'));
        $this->assertSame(1, $response->json('data.totals.users'));
        $this->assertNotEmpty($response->json('data.recent_activity'));
    }

    #[Test]
    public function daily_series_is_zero_filled_and_counts_only_sign_ins_in_window(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrganization();
        $today = CarbonImmutable::now('UTC')->startOfDay();
        $fiveDaysAgo = $today->subDays(5);

        $this->seedSignIn($organization, 'subject-a', $today);
        $this->seedSignIn($organization, 'subject-b', $today);
        $this->seedSignIn($organization, 'subject-a', $fiveDaysAgo);
        $this->seedSignIn($organization, 'subject-b', $fiveDaysAgo);
        $this->seedSignIn($organization, 'subject-c', $fiveDaysAgo);
        // Token issuance is not an interactive sign-in and must be excluded.
        $this->seedSignIn($organization, 'subject-a', $today, UsageEventType::TokenIssued);
        // Outside the 30-day window.
        $this->seedSignIn($organization, 'subject-d', $today->subDays(40));

        [, $otherOrganization] = $this->createOwnerWithOrganization('Other Org');
        $this->seedSignIn($otherOrganization, 'subject-x', $today);

        $response = $this->actingAs($owner)->getJson($this->analyticsUrl($organization));

        $response->assertOk();
        $daily = collect($response->json('data.daily'));

        $this->assertCount(30, $daily);
        $this->assertSame(2, $daily->firstWhere('date', $today->toDateString())['count']);
        $this->assertSame(3, $daily->firstWhere('date', $fiveDaysAgo->toDateString())['count']);
        $this->assertSame(5, $daily->sum('count'));
        $this->assertSame(5, $response->json('data.totals.sign_ins_30d'));
    }

    #[Test]
    public function active_users_uses_rolling_one_seven_and_thirty_day_windows(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrganization();
        $today = CarbonImmutable::now('UTC')->startOfDay();

        $this->seedSignIn($organization, 'subject-today', $today);
        $this->seedSignIn($organization, 'subject-week', $today->subDays(3));
        $this->seedSignIn($organization, 'subject-month', $today->subDays(10));
        $this->seedSignIn($organization, 'subject-stale', $today->subDays(45));

        $response = $this->actingAs($owner)->getJson($this->analyticsUrl($organization));

        $response->assertOk()
            ->assertJsonPath('data.active_users.dau', 1)
            ->assertJsonPath('data.active_users.wau', 2)
            ->assertJsonPath('data.active_users.mau', 3);
    }

    #[Test]
    public function top_applications_are_ranked_by_sign_ins_in_the_period(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrganization();
        $now = now();

        $alpha = $this->createClientApp($organization, 'Alpha App');
        $beta = $this->createClientApp($organization, 'Beta App');
        $stale = $this->createClientApp($organization, 'Stale App');
        $revoked = $this->createClientApp($organization, 'Revoked App');
        $revoked->forceFill(['revoked_at' => $now])->save();

        $users = User::factory()->count(3)->create();

        ApplicationUser::query()->create([
            'organization_id' => $organization->id,
            'oauth_client_id' => $alpha->id,
            'user_id' => $users[0]->id,
            'first_seen_at' => $now,
            'last_seen_at' => $now,
            'last_login_at' => $now,
            'sign_in_count' => 7,
        ]);
        ApplicationUser::query()->create([
            'organization_id' => $organization->id,
            'oauth_client_id' => $alpha->id,
            'user_id' => $users[1]->id,
            'first_seen_at' => $now,
            'last_seen_at' => $now,
            'last_login_at' => $now,
            'sign_in_count' => 3,
        ]);
        ApplicationUser::query()->create([
            'organization_id' => $organization->id,
            'oauth_client_id' => $beta->id,
            'user_id' => $users[2]->id,
            'first_seen_at' => $now,
            'last_seen_at' => $now,
            'last_login_at' => $now,
            'sign_in_count' => 4,
        ]);
        ApplicationUser::query()->create([
            'organization_id' => $organization->id,
            'oauth_client_id' => $stale->id,
            'user_id' => $users[0]->id,
            'first_seen_at' => $now,
            'last_seen_at' => $now,
            'last_login_at' => $now->copy()->subDays(60),
            'sign_in_count' => 100,
        ]);
        ApplicationUser::query()->create([
            'organization_id' => $organization->id,
            'oauth_client_id' => $revoked->id,
            'user_id' => $users[1]->id,
            'first_seen_at' => $now,
            'last_seen_at' => $now,
            'last_login_at' => $now,
            'sign_in_count' => 50,
        ]);

        $response = $this->actingAs($owner)->getJson($this->analyticsUrl($organization));

        $response->assertOk();

        $this->assertSame([
            ['id' => $alpha->id, 'name' => 'Alpha App', 'count' => 10],
            ['id' => $beta->id, 'name' => 'Beta App', 'count' => 4],
        ], $response->json('data.top_applications'));
    }

    #[Test]
    public function recent_activity_returns_latest_eight_entries_with_actor(): void
    {
        [$owner, $organization] = $this->createOwnerWithOrganization();

        for ($i = 1; $i <= 9; $i++) {
            AuditLog::query()->create([
                'organization_id' => $organization->id,
                'actor_user_id' => $owner->id,
                'action' => "test.action.{$i}",
                'resource_type' => 'application',
                'resource_id' => (string) Str::uuid(),
                'created_at' => now()->addSeconds($i),
            ]);
        }

        $response = $this->actingAs($owner)->getJson($this->analyticsUrl($organization));

        $response->assertOk();
        $activity = $response->json('data.recent_activity');

        $this->assertCount(8, $activity);
        $this->assertSame('test.action.9', $activity[0]['action']);
        $this->assertSame($owner->email, $activity[0]['actor']['email']);
        $this->assertSame('application', $activity[0]['subject']);
    }

    #[Test]
    public function non_member_gets_forbidden(): void
    {
        [, $organization] = $this->createOwnerWithOrganization();
        $outsider = User::factory()->create();

        $this->actingAs($outsider)
            ->getJson($this->analyticsUrl($organization))
            ->assertForbidden();
    }
}
