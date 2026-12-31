<?php

namespace App\Services\Billing;

use App\Enums\UsageEventType;
use App\Jobs\CheckMauUsageAlertsJob;
use App\Models\ApiRequestLog;
use App\Models\Organization;
use App\Models\UsageEvent;
use App\Models\UsageMonthlySummary;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UsageTracker
{
    public function record(
        Organization $organization,
        UsageEventType $type,
        string $subjectKey,
        ?User $user = null,
        array $metadata = [],
        ?CarbonImmutable $at = null,
    ): void {
        if (! config('billing.enabled', true)) {
            return;
        }

        $at ??= CarbonImmutable::now(config('billing.mau.timezone', 'UTC'));
        $occurredOn = $at->toDateString();
        $created = false;

        try {
            $event = UsageEvent::query()->firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'subject_key' => $subjectKey,
                    'occurred_on' => $occurredOn,
                    'event_type' => $type,
                ],
                [
                    'id' => (string) Str::uuid(),
                    'user_id' => $user?->id,
                    'metadata' => $metadata !== [] ? $metadata : null,
                    'created_at' => $at,
                ],
            );
            $created = $event->wasRecentlyCreated;
        } catch (UniqueConstraintViolationException) {
            // SQLite/date-cast lookups can miss an existing day row; unique index is source of truth.
            $event = UsageEvent::query()
                ->where('organization_id', $organization->id)
                ->where('subject_key', $subjectKey)
                ->whereDate('occurred_on', $occurredOn)
                ->where('event_type', $type)
                ->firstOrFail();
        }

        if ($created) {
            CheckMauUsageAlertsJob::dispatch($organization->id);
        }
    }

    public function recordConsoleLogin(User $user): void
    {
        $user->loadMissing('organizations');

        foreach ($user->organizations as $organization) {
            $this->record(
                $organization,
                UsageEventType::ConsoleLogin,
                $user->uuid,
                $user,
                ['source' => 'console'],
            );
        }
    }

    public function recordUserAuthenticated(Organization $organization, User $user, ?string $applicationId = null): void
    {
        $this->record(
            $organization,
            UsageEventType::UserAuthenticated,
            $user->uuid,
            $user,
            $applicationId !== null ? ['application_id' => $applicationId] : [],
        );
    }

    /**
     * Interactive sign-in events (end-user or console login), excluding token issuance.
     *
     * @return list<string>
     */
    public static function signInEventTypes(): array
    {
        return [
            UsageEventType::UserAuthenticated->value,
            UsageEventType::ConsoleLogin->value,
        ];
    }

    /**
     * Distinct users with a sign-in event in the trailing N days (rolling window).
     */
    public function activeUsersWithin(Organization $organization, int $days): int
    {
        $tz = config('billing.mau.timezone', 'UTC');
        $end = CarbonImmutable::now($tz)->startOfDay();
        $start = $end->subDays($days - 1);

        return (int) UsageEvent::query()
            ->where('organization_id', $organization->id)
            ->whereIn('event_type', self::signInEventTypes())
            ->whereDate('occurred_on', '>=', $start->toDateString())
            ->whereDate('occurred_on', '<=', $end->toDateString())
            ->distinct()
            ->count('subject_key');
    }

    /**
     * Zero-filled per-day sign-in counts for the trailing N days.
     *
     * @return list<array{date: string, count: int}>
     */
    public function dailySignIns(Organization $organization, int $days = 30): array
    {
        $tz = config('billing.mau.timezone', 'UTC');
        $end = CarbonImmutable::now($tz)->startOfDay();
        $start = $end->subDays($days - 1);

        $rows = UsageEvent::query()
            ->select([
                'occurred_on',
                DB::raw('count(*) as sign_ins'),
            ])
            ->where('organization_id', $organization->id)
            ->whereIn('event_type', self::signInEventTypes())
            ->whereDate('occurred_on', '>=', $start->toDateString())
            ->whereDate('occurred_on', '<=', $end->toDateString())
            ->groupBy('occurred_on')
            ->orderBy('occurred_on')
            ->get()
            ->keyBy(fn ($row) => CarbonImmutable::parse($row->occurred_on)->toDateString());

        $series = [];
        for ($cursor = $start; $cursor->lte($end); $cursor = $cursor->addDay()) {
            $key = $cursor->toDateString();
            $series[] = [
                'date' => $key,
                'count' => (int) ($rows->get($key)->sign_ins ?? 0),
            ];
        }

        return $series;
    }

    /**
     * Distinct users with a qualifying auth event in the month (MAU).
     */
    public function monthlyActiveUsers(Organization $organization, ?CarbonImmutable $month = null): int
    {
        $month ??= CarbonImmutable::now(config('billing.mau.timezone', 'UTC'));
        $start = $month->startOfMonth();
        $end = $month->endOfMonth();
        $events = config('billing.mau.qualifying_events', []);

        return (int) UsageEvent::query()
            ->where('organization_id', $organization->id)
            ->whereIn('event_type', $events)
            ->whereDate('occurred_on', '>=', $start->toDateString())
            ->whereDate('occurred_on', '<=', $end->toDateString())
            ->distinct()
            ->count('subject_key');
    }

    /**
     * @return list<array{date: string, mau: int, authentications: int}>
     */
    public function dailyBreakdown(Organization $organization, int $days = 30, string|array|null $applicationIds = null): array
    {
        $tz = config('billing.mau.timezone', 'UTC');
        $end = CarbonImmutable::now($tz)->startOfDay();
        $start = $end->subDays($days - 1);
        $events = config('billing.mau.qualifying_events', []);

        $rows = UsageEvent::query()
            ->select([
                'occurred_on',
                DB::raw('count(distinct subject_key) as mau'),
                DB::raw('count(*) as authentications'),
            ])
            ->where('organization_id', $organization->id)
            ->when($applicationIds !== null && $applicationIds !== [] && $applicationIds !== '', function ($query) use ($applicationIds): void {
                $ids = is_array($applicationIds) ? array_values($applicationIds) : [$applicationIds];
                $query->whereIn('metadata->application_id', $ids);
            })
            ->whereIn('event_type', $events)
            ->whereDate('occurred_on', '>=', $start->toDateString())
            ->whereDate('occurred_on', '<=', $end->toDateString())
            ->groupBy('occurred_on')
            ->orderBy('occurred_on')
            ->get()
            ->keyBy(fn ($row) => CarbonImmutable::parse($row->occurred_on)->toDateString());

        $series = [];
        for ($cursor = $start; $cursor->lte($end); $cursor = $cursor->addDay()) {
            $key = $cursor->toDateString();
            $row = $rows->get($key);
            $series[] = [
                'date' => $key,
                'mau' => (int) ($row->mau ?? 0),
                'authentications' => (int) ($row->authentications ?? 0),
            ];
        }

        return $series;
    }

    /**
     * @return array{mau: int, authentications: int, users_created: int, tokens_issued: int}
     */
    public function applicationMonthlyUsage(Organization $organization, string|array $applicationIds, CarbonImmutable $month): array
    {
        $start = $month->startOfMonth()->toDateString();
        $end = $month->endOfMonth()->toDateString();
        $events = config('billing.mau.qualifying_events', []);
        $ids = is_array($applicationIds) ? array_values($applicationIds) : [$applicationIds];

        $base = UsageEvent::query()
            ->where('organization_id', $organization->id)
            ->whereIn('metadata->application_id', $ids)
            ->whereDate('occurred_on', '>=', $start)
            ->whereDate('occurred_on', '<=', $end);

        return [
            'mau' => (int) (clone $base)->whereIn('event_type', $events)->distinct()->count('subject_key'),
            'authentications' => (int) (clone $base)->whereIn('event_type', $events)->count(),
            'users_created' => (int) (clone $base)->where('event_type', UsageEventType::UserCreated->value)->count(),
            'tokens_issued' => (int) (clone $base)->where('event_type', UsageEventType::TokenIssued->value)->count(),
        ];
    }

    public function recomputeMonthlySummary(Organization $organization, ?CarbonImmutable $month = null): UsageMonthlySummary
    {
        $month ??= CarbonImmutable::now(config('billing.mau.timezone', 'UTC'));
        $yearMonth = $month->format('Y-m');
        $start = $month->startOfMonth()->toDateString();
        $end = $month->endOfMonth()->toDateString();

        $mau = $this->monthlyActiveUsers($organization, $month);

        $authCount = UsageEvent::query()
            ->where('organization_id', $organization->id)
            ->whereIn('event_type', config('billing.mau.qualifying_events', []))
            ->whereDate('occurred_on', '>=', $start)
            ->whereDate('occurred_on', '<=', $end)
            ->count();

        $created = UsageEvent::query()
            ->where('organization_id', $organization->id)
            ->where('event_type', UsageEventType::UserCreated->value)
            ->whereDate('occurred_on', '>=', $start)
            ->whereDate('occurred_on', '<=', $end)
            ->count();

        $tokens = UsageEvent::query()
            ->where('organization_id', $organization->id)
            ->where('event_type', UsageEventType::TokenIssued->value)
            ->whereDate('occurred_on', '>=', $start)
            ->whereDate('occurred_on', '<=', $end)
            ->count();

        $apiRequests = ApiRequestLog::query()
            ->where('organization_id', $organization->id)
            ->whereDate('occurred_on', '>=', $start)
            ->whereDate('occurred_on', '<=', $end);

        $apiRequestCount = (clone $apiRequests)->count();
        $billableApiRequests = (clone $apiRequests)->where('billable', true)->count();
        $errorApiRequests = (clone $apiRequests)->where('status_code', '>=', 400)->count();
        $avgLatency = (int) round((float) (clone $apiRequests)->avg('latency_ms'));

        return UsageMonthlySummary::query()->updateOrCreate(
            [
                'organization_id' => $organization->id,
                'year_month' => $yearMonth,
            ],
            [
                'mau_count' => $mau,
                'authentication_count' => $authCount,
                'user_created_count' => $created,
                'token_issued_count' => $tokens,
                'api_request_count' => $apiRequestCount,
                'billable_api_request_count' => $billableApiRequests,
                'error_request_count' => $errorApiRequests,
                'avg_latency_ms' => $avgLatency,
                'computed_at' => now(),
            ],
        );
    }
}
