<?php

namespace App\Services\Usage;

use App\Models\ApiRequestLog;
use App\Models\OAuthClient;
use App\Models\Organization;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ApiUsageService
{
    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<ApiRequestLog>
     */
    public function filteredQuery(Organization $organization, array $filters): Builder
    {
        return $this->baseQuery($organization, $filters)->with([
            'oauthClient:id,name',
            'user:id,uuid,name,email',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<ApiRequestLog>
     */
    private function baseQuery(Organization $organization, array $filters): Builder
    {
        $query = ApiRequestLog::query()
            ->where('organization_id', $organization->id);

        $applicationIds = $filters['application_ids'] ?? [];
        if (! is_array($applicationIds)) {
            $applicationIds = [];
        }
        $applicationIds = array_values(array_filter(array_map('strval', $applicationIds)));
        $applicationId = (string) ($filters['application_id'] ?? '');
        if ($applicationId !== '') {
            $applicationIds[] = $applicationId;
        }
        if ($applicationIds !== []) {
            $query->whereIn('oauth_client_id', array_values(array_unique($applicationIds)));
        }

        $tokenId = $filters['token_id'] ?? null;
        if (is_numeric($tokenId)) {
            $query->where('personal_access_token_id', (int) $tokenId);
        }

        $method = strtoupper((string) ($filters['method'] ?? ''));
        if ($method !== '') {
            $query->where('method', $method);
        }

        $status = $filters['status'] ?? null;
        if (is_numeric($status)) {
            $query->where('status_code', (int) $status);
        }

        $statusClass = (string) ($filters['status_class'] ?? '');
        if (preg_match('/^([1-5])xx$/i', $statusClass, $matches) === 1) {
            $base = ((int) $matches[1]) * 100;
            $query->whereBetween('status_code', [$base, $base + 99]);
        }

        $path = trim((string) ($filters['path'] ?? ''));
        if ($path !== '') {
            $query->where('path', 'like', '%'.$path.'%');
        }

        $requestId = trim((string) ($filters['request_id'] ?? ''));
        if ($requestId !== '') {
            $query->where('request_id', $requestId);
        }

        $routeName = trim((string) ($filters['route'] ?? ''));
        if ($routeName !== '') {
            $query->where('route_name', $routeName);
        }

        $billable = $filters['billable'] ?? null;
        if (is_bool($billable)) {
            $query->where('billable', $billable);
        }

        $from = $filters['date_from'] ?? null;
        if (is_string($from) && $from !== '') {
            $query->whereDate('occurred_on', '>=', $from);
        }

        $to = $filters['date_to'] ?? null;
        if (is_string($to) && $to !== '') {
            $query->whereDate('occurred_on', '<=', $to);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(Organization $organization, array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $sort = (string) ($filters['sort'] ?? 'created_at');
        $direction = strtolower((string) ($filters['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $column = in_array($sort, ['created_at', 'latency_ms', 'status_code'], true) ? $sort : 'created_at';

        return $this->filteredQuery($organization, $filters)
            ->orderBy($column, $direction)
            ->orderByDesc('created_at')
            ->paginate(min(100, max(1, $perPage)))
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{
     *     requests: int,
     *     billable_requests: int,
     *     error_requests: int,
     *     error_rate: float,
     *     average_latency_ms: int,
     *     total_response_bytes: int
     * }
     */
    public function metrics(Organization $organization, array $filters): array
    {
        $query = $this->baseQuery($organization, $filters);
        $requests = (clone $query)->count();
        $billable = (clone $query)->where('billable', true)->count();
        $errors = (clone $query)->where('status_code', '>=', 400)->count();
        $averageLatency = (int) round((float) (clone $query)->avg('latency_ms'));
        $bytes = (int) (clone $query)->sum('response_bytes');

        return [
            'requests' => $requests,
            'billable_requests' => $billable,
            'error_requests' => $errors,
            'error_rate' => $requests > 0 ? round(($errors / $requests) * 100, 2) : 0.0,
            'average_latency_ms' => $averageLatency,
            'total_response_bytes' => $bytes,
        ];
    }

    /**
     * @return list<array{date: string, requests: int, errors: int}>
     */
    public function dailySeries(Organization $organization, int $days = 30, string|array|null $applicationIds = null): array
    {
        $timezone = config('billing.mau.timezone', 'UTC');
        $end = CarbonImmutable::now($timezone)->startOfDay();
        $start = $end->subDays(max(1, min($days, 90)) - 1);

        $rows = ApiRequestLog::query()
            ->select([
                'occurred_on',
                DB::raw('count(*) as requests'),
                DB::raw('sum(case when status_code >= 400 then 1 else 0 end) as errors'),
            ])
            ->where('organization_id', $organization->id)
            ->when($applicationIds !== null && $applicationIds !== [] && $applicationIds !== '', function ($query) use ($applicationIds): void {
                $ids = is_array($applicationIds) ? array_values($applicationIds) : [$applicationIds];
                $query->whereIn('oauth_client_id', $ids);
            })
            ->whereDate('occurred_on', '>=', $start->toDateString())
            ->whereDate('occurred_on', '<=', $end->toDateString())
            ->groupBy('occurred_on')
            ->orderBy('occurred_on')
            ->get()
            ->keyBy(fn ($row): string => CarbonImmutable::parse($row->occurred_on)->toDateString());

        $series = [];
        for ($cursor = $start; $cursor->lte($end); $cursor = $cursor->addDay()) {
            $key = $cursor->toDateString();
            $row = $rows->get($key);
            $series[] = [
                'date' => $key,
                'requests' => (int) ($row?->getAttribute('requests') ?? 0),
                'errors' => (int) ($row?->getAttribute('errors') ?? 0),
            ];
        }

        return $series;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{id: string, name: string, requests: int}>
     */
    public function topApplications(Organization $organization, array $filters, int $limit = 5): array
    {
        $rows = $this->baseQuery($organization, $filters)
            ->whereNotNull('oauth_client_id')
            ->select(['oauth_client_id', DB::raw('count(*) as requests')])
            ->groupBy('oauth_client_id')
            ->orderByDesc('requests')
            ->limit($limit)
            ->get();

        $clients = OAuthClient::query()
            ->where('organization_id', $organization->id)
            ->whereIn('id', $rows->pluck('oauth_client_id'))
            ->get(['id', 'name'])
            ->keyBy('id');

        return $rows
            ->map(function ($row) use ($clients): array {
                $clientId = (string) $row->getAttribute('oauth_client_id');
                $clientName = $clients->get($clientId)->name ?? $clientId;

                return [
                    'id' => $clientId,
                    'name' => (string) $clientName,
                    'requests' => (int) $row->getAttribute('requests'),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return list<array{method: string, endpoint: string, requests: int, errors: int, average_latency_ms: int}>
     */
    public function topEndpoints(Organization $organization, array $filters, int $limit = 8): array
    {
        return $this->baseQuery($organization, $filters)
            ->select([
                'method',
                DB::raw('coalesce(route_name, path) as endpoint'),
                DB::raw('count(*) as requests'),
                DB::raw('sum(case when status_code >= 400 then 1 else 0 end) as errors'),
                DB::raw('avg(latency_ms) as average_latency_ms'),
            ])
            ->groupBy('method', DB::raw('coalesce(route_name, path)'))
            ->orderByDesc('requests')
            ->limit($limit)
            ->get()
            ->map(fn ($row): array => [
                'method' => (string) $row->getAttribute('method'),
                'endpoint' => (string) $row->getAttribute('endpoint'),
                'requests' => (int) $row->getAttribute('requests'),
                'errors' => (int) $row->getAttribute('errors'),
                'average_latency_ms' => (int) round((float) $row->getAttribute('average_latency_ms')),
            ])
            ->values()
            ->all();
    }
}
