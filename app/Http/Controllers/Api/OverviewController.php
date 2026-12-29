<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\EnsuresOrganizationMembership;
use App\Http\Controllers\Controller;
use App\Models\ApplicationUser;
use App\Models\AuditLog;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Models\User;
use App\Services\Billing\UsageTracker;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Dedoc\Scramble\Attributes\Group;

#[Group('Overview', description: 'Organization usage metrics and sign-in analytics.', weight: 60)]
class OverviewController extends Controller
{
    use EnsuresOrganizationMembership;

    /**
     * Get organization stats.
     *
     * Returns headline dashboard metrics such as member count and monthly active users.
     */
    public function stats(Request $request, ?Organization $org_id = null): JsonResponse
    {
        $organization = $org_id;
        if ($organization !== null) {
            $this->organizationForUser($request, $organization);
            $userIds = $organization->members()->pluck('user_id');

            return response()->json([
                'data' => [
                    'users' => User::query()->whereIn('id', $userIds)->count(),
                    'organizations' => 1,
                    'applications' => OAuthClient::query()
                        ->where('organization_id', $organization->id)
                        ->whereNull('revoked_at')
                        ->count(),
                    'mfa_enabled_users' => User::query()
                        ->whereIn('id', $userIds)
                        ->where('mfa_enabled', true)
                        ->count(),
                    'end_users' => $organization->applicationUsers()->distinct('user_id')->count('user_id'),
                ],
                'organization' => $organization->only(['id', 'name', 'slug']),
            ]);
        }

        return response()->json([
            'data' => [
                'users' => User::query()->count(),
                'organizations' => $request->user()->organizations()->count(),
                'applications' => OAuthClient::query()->whereNull('revoked_at')->count(),
                'mfa_enabled_users' => User::query()->where('mfa_enabled', true)->count(),
            ],
        ]);
    }

    /**
     * Get sign-in analytics.
     *
     * Returns daily sign-in and active-user trends for the organization.
     */
    public function analytics(
        Request $request,
        Organization $org_id,
        UsageTracker $usageTracker,
    ): JsonResponse {
        $organization = $org_id;
        $this->organizationForUser($request, $organization);

        $tz = config('billing.mau.timezone', 'UTC');
        $periodStart = CarbonImmutable::now($tz)->startOfDay()->subDays(29);
        $userIds = $organization->members()->pluck('user_id');

        $daily = $usageTracker->dailySignIns($organization, 30);

        return response()->json([
            'data' => [
                'daily' => $daily,
                'active_users' => [
                    'dau' => $usageTracker->activeUsersWithin($organization, 1),
                    'wau' => $usageTracker->activeUsersWithin($organization, 7),
                    'mau' => $usageTracker->activeUsersWithin($organization, 30),
                ],
                'totals' => [
                    'users' => User::query()->whereIn('id', $userIds)->count(),
                    'applications' => OAuthClient::query()
                        ->where('organization_id', $organization->id)
                        ->whereNull('revoked_at')
                        ->count(),
                    'mfa_enabled_users' => User::query()
                        ->whereIn('id', $userIds)
                        ->where('mfa_enabled', true)
                        ->count(),
                    'sign_ins_30d' => array_sum(array_column($daily, 'count')),
                ],
                'top_applications' => $this->topApplications($organization, $periodStart),
                'recent_activity' => $this->recentActivity($organization),
            ],
        ]);
    }

    /**
     * @return list<array{id: string, name: string, count: int}>
     */
    private function topApplications(Organization $organization, CarbonImmutable $periodStart): array
    {
        $rows = ApplicationUser::query()
            ->select(['oauth_client_id', DB::raw('sum(sign_in_count) as sign_ins')])
            ->where('organization_id', $organization->id)
            ->where('last_login_at', '>=', $periodStart)
            ->groupBy('oauth_client_id')
            ->orderByDesc('sign_ins')
            ->limit(5)
            ->get();

        $clients = OAuthClient::query()
            ->where('organization_id', $organization->id)
            ->whereNull('revoked_at')
            ->whereIn('id', $rows->pluck('oauth_client_id'))
            ->get(['id', 'name'])
            ->keyBy('id');

        return $rows
            ->filter(fn ($row) => $clients->has($row->oauth_client_id))
            ->map(fn ($row) => [
                'id' => $row->oauth_client_id,
                'name' => $clients->get($row->oauth_client_id)->name,
                'count' => (int) $row->sign_ins,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: string, action: string, actor: array{name: string, email: string}|null, subject: string|null, created_at: string|null}>
     */
    private function recentActivity(Organization $organization): array
    {
        return AuditLog::query()
            ->with('actor:id,name,email')
            ->where('organization_id', $organization->id)
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'actor' => $log->actor !== null
                    ? ['name' => $log->actor->name, 'email' => $log->actor->email]
                    : null,
                'subject' => $log->resource_type,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->all();
    }
}
