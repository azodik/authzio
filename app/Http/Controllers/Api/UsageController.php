<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrgPermission;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Controller;
use App\Models\ApiRequestLog;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Services\Billing\PlanEntitlements;
use App\Services\Billing\UsageTracker;
use App\Services\Usage\ApiUsageService;
use Carbon\CarbonImmutable;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Group('Usage', description: 'API request tracing, billable usage, latency, and exportable request logs.', weight: 70)]
class UsageController extends Controller
{
    use AuthorizesOrganization;

    public function __construct(
        private readonly ApiUsageService $apiUsage,
        private readonly UsageTracker $usageTracker,
        private readonly PlanEntitlements $entitlements,
    ) {}

    /**
     * Get organization usage.
     *
     * Returns plan limits and live usage for the selected month, including MAU,
     * authentication events, API requests, error rate, average latency, daily
     * activity, and the busiest applications and endpoints.
     */
    public function show(Request $request, Organization $org_id): JsonResponse
    {
        return $this->summary($request, $org_id);
    }

    /**
     * Get application usage.
     *
     * Returns plan limits and usage for one application, including its end-user
     * activity, API request metrics, daily series, and top endpoints.
     */
    public function showForApplication(Request $request, Organization $org_id, OAuthClient $app_id): JsonResponse
    {
        return $this->summary($request, $org_id, $app_id);
    }

    private function summary(Request $request, Organization $org_id, ?OAuthClient $application = null): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::UsageRead);
        if ($application !== null) {
            abort_unless($application->organization_id === $organization->id, 404);
        }

        $validated = $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'application_id' => ['nullable', 'uuid'],
            'application_ids' => ['nullable'],
        ]);

        $selectedApplications = $this->resolveSelectedApplications($request, $organization, $application);
        $applicationIds = array_map(fn (OAuthClient $app): string => $app->id, $selectedApplications);

        $timezone = config('billing.mau.timezone', 'UTC');
        $month = isset($validated['month'])
            ? CarbonImmutable::createFromFormat('Y-m', $validated['month'], $timezone)->startOfMonth()
            : CarbonImmutable::now($timezone)->startOfMonth();
        $days = (int) ($validated['days'] ?? 30);
        $summary = $this->usageTracker->recomputeMonthlySummary($organization, $month);
        $entitlements = $this->entitlements->forOrganization($organization);

        $monthFilters = [
            'date_from' => $month->toDateString(),
            'date_to' => $month->endOfMonth()->toDateString(),
        ];
        if ($applicationIds !== []) {
            $monthFilters['application_ids'] = $applicationIds;
        }

        $dailyBreakdown = $this->usageTracker->dailyBreakdown($organization, $days, $applicationIds !== [] ? $applicationIds : null);
        $apiDaily = collect($this->apiUsage->dailySeries($organization, $days, $applicationIds !== [] ? $applicationIds : null))->keyBy('date');
        $daily = collect($dailyBreakdown)
            ->map(function (array $row) use ($apiDaily): array {
                $api = $apiDaily->get($row['date']);

                return [
                    'date' => $row['date'],
                    'active_users' => $row['mau'],
                    'authentications' => $row['authentications'],
                    'api_requests' => (int) ($api['requests'] ?? 0),
                    'api_errors' => (int) ($api['errors'] ?? 0),
                ];
            })
            ->values()
            ->all();

        if ($applicationIds !== []) {
            $appUsage = $this->usageTracker->applicationMonthlyUsage($organization, $applicationIds, $month);
            $apiMetrics = $this->apiUsage->metrics($organization, $monthFilters);
            $usage = [
                'mau' => $appUsage['mau'],
                'authentications' => $appUsage['authentications'],
                'users_created' => $appUsage['users_created'],
                'tokens_issued' => $appUsage['tokens_issued'],
                'api_requests' => $apiMetrics['requests'],
                'billable_api_requests' => $apiMetrics['billable_requests'],
                'error_requests' => $apiMetrics['error_requests'],
                'error_rate' => $apiMetrics['error_rate'],
                'average_latency_ms' => $apiMetrics['average_latency_ms'],
            ];
            $topApplications = $this->apiUsage->topApplications($organization, $monthFilters);
            $topEndpoints = $this->apiUsage->topEndpoints($organization, $monthFilters);
        } else {
            $rate = $summary->api_request_count > 0
                ? round(($summary->error_request_count / $summary->api_request_count) * 100, 2)
                : 0.0;
            $usage = [
                'mau' => $summary->mau_count,
                'authentications' => $summary->authentication_count,
                'users_created' => $summary->user_created_count,
                'tokens_issued' => $summary->token_issued_count,
                'api_requests' => $summary->api_request_count,
                'billable_api_requests' => $summary->billable_api_request_count,
                'error_requests' => $summary->error_request_count,
                'error_rate' => $rate,
                'average_latency_ms' => $summary->avg_latency_ms,
            ];
            $topApplications = $this->apiUsage->topApplications($organization, $monthFilters);
            $topEndpoints = $this->apiUsage->topEndpoints($organization, $monthFilters);
        }

        return response()->json([
            'data' => [
                'application' => $application !== null ? [
                    'id' => $application->id,
                    'name' => $application->name,
                ] : null,
                'applications' => collect($selectedApplications)
                    ->map(fn (OAuthClient $selected): array => ['id' => $selected->id, 'name' => $selected->name])
                    ->values()
                    ->all(),
                'period' => [
                    'month' => $month->format('Y-m'),
                    'start' => $month->startOfMonth()->toDateString(),
                    'end' => $month->endOfMonth()->toDateString(),
                    'days' => $days,
                ],
                'plan' => [
                    'slug' => $entitlements['plan_slug'],
                    'name' => $entitlements['plan_name'],
                    'application_limit' => $entitlements['application_limit'],
                    'email_daily_limit' => $entitlements['email_daily_limit'],
                    'email_monthly_limit' => $entitlements['email_monthly_limit'],
                ],
                'usage' => $usage,
                'daily' => $daily,
                'top_applications' => $topApplications,
                'top_endpoints' => $topEndpoints,
            ],
        ]);
    }

    /**
     * List API requests.
     *
     * Returns a filterable, paginated trace of requests made against the
     * organization API, including status, latency, application, and API key.
     */
    public function requests(Request $request, Organization $org_id): JsonResponse
    {
        return $this->requestListing($request, $org_id);
    }

    /**
     * List application API requests.
     */
    public function requestsForApplication(Request $request, Organization $org_id, OAuthClient $app_id): JsonResponse
    {
        return $this->requestListing($request, $org_id, $app_id);
    }

    private function requestListing(Request $request, Organization $org_id, ?OAuthClient $application = null): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::UsageRead);
        if ($application !== null) {
            abort_unless($application->organization_id === $organization->id, 404);
        }

        $filters = $this->validateFilters($request, includePagination: true);
        if ($application !== null) {
            $filters['application_id'] = $application->id;
            unset($filters['application_ids']);
        }
        $perPage = (int) ($filters['per_page'] ?? 25);
        $logs = $this->apiUsage->paginate($organization, $filters, $perPage);

        return response()->json([
            'data' => collect($logs->items())->map(fn (ApiRequestLog $log): array => $this->present($log))->values(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
                'from' => $logs->firstItem(),
                'to' => $logs->lastItem(),
            ],
            'links' => [
                'first' => $logs->url(1),
                'last' => $logs->url($logs->lastPage()),
                'prev' => $logs->previousPageUrl(),
                'next' => $logs->nextPageUrl(),
            ],
            'filters' => $this->publicFilters($filters),
        ]);
    }

    /**
     * Export API requests.
     *
     * Downloads the filtered API request trace as a CSV file for billing,
     * investigation, or reconciliation.
     */
    public function exportRequests(Request $request, Organization $org_id): StreamedResponse
    {
        return $this->exportRequestListing($request, $org_id);
    }

    /**
     * Export application API requests.
     */
    public function exportRequestsForApplication(Request $request, Organization $org_id, OAuthClient $app_id): StreamedResponse
    {
        return $this->exportRequestListing($request, $org_id, $app_id);
    }

    private function exportRequestListing(Request $request, Organization $org_id, ?OAuthClient $application = null): StreamedResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::UsageRead);
        if ($application !== null) {
            abort_unless($application->organization_id === $organization->id, 404);
        }

        $filters = $this->validateFilters($request, includePagination: false);
        if ($application !== null) {
            $filters['application_id'] = $application->id;
            unset($filters['application_ids']);
        }
        $query = $this->apiUsage->filteredQuery($organization, $filters)
            ->orderByDesc('created_at');
        $filename = 'api-requests-'.$organization->slug.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'request_id',
                'occurred_at',
                'method',
                'path',
                'route',
                'status_code',
                'billable',
                'latency_ms',
                'response_bytes',
                'application_id',
                'application_name',
                'api_key_id',
                'user_id',
                'ip_address',
            ]);

            $query->chunk(500, function ($logs) use ($handle): void {
                foreach ($logs as $log) {
                    /** @var ApiRequestLog $log */
                    fputcsv($handle, [
                        $log->request_id,
                        CarbonImmutable::parse($log->created_at)->toIso8601String(),
                        $log->method,
                        $log->path,
                        $log->route_name,
                        $log->status_code,
                        $log->billable ? 'yes' : 'no',
                        $log->latency_ms,
                        $log->response_bytes,
                        $log->oauth_client_id,
                        $log->oauthClient?->name,
                        $log->personal_access_token_id,
                        $log->user_id,
                        $log->ip_address,
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * @return list<OAuthClient>
     */
    private function resolveSelectedApplications(Request $request, Organization $organization, ?OAuthClient $application): array
    {
        if ($application !== null) {
            return [$application];
        }

        $ids = $this->extractApplicationIds($request->input('application_ids'));
        $single = $request->string('application_id')->toString();
        if ($single !== '') {
            if (! Str::isUuid($single)) {
                abort(422, __('The application id must be a valid UUID.'));
            }
            $ids[] = $single;
        }
        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }

        $applications = OAuthClient::query()
            ->where('organization_id', $organization->id)
            ->whereIn('id', $ids)
            ->get();

        abort_if($applications->count() !== count($ids), 422, __('One or more applications were not found.'));

        return $applications->all();
    }

    /**
     * @return list<string>
     */
    private function extractApplicationIds(mixed $raw): array
    {
        if (is_string($raw)) {
            $raw = preg_split('/[\s,]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $value) {
            if (! is_string($value) || ! Str::isUuid($value)) {
                abort(422, __('Every application id must be a valid UUID.'));
            }
            $ids[] = $value;
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateFilters(Request $request, bool $includePagination): array
    {
        $rules = [
            'application_id' => ['nullable', 'uuid'],
            'application_ids' => ['nullable'],
            'token_id' => ['nullable', 'integer', 'min:1'],
            'method' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', 'integer', 'min:100', 'max:599'],
            'status_class' => ['nullable', 'string', Rule::in(['1xx', '2xx', '3xx', '4xx', '5xx'])],
            'path' => ['nullable', 'string', 'max:255'],
            'route' => ['nullable', 'string', 'max:255'],
            'request_id' => ['nullable', 'string', 'max:64'],
            'billable' => ['nullable', 'boolean'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort' => ['nullable', Rule::in(['created_at', 'latency_ms', 'status_code'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
        ];

        if ($includePagination) {
            $rules['page'] = ['nullable', 'integer', 'min:1'];
            $rules['per_page'] = ['nullable', 'integer', 'min:1', 'max:100'];
        }

        $validator = Validator::make($request->query(), $rules);
        if ($validator->fails()) {
            abort(422, $validator->errors()->first());
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();
        if (array_key_exists('application_ids', $validated)) {
            $validated['application_ids'] = $this->extractApplicationIds($validated['application_ids']);
            if ($validated['application_ids'] === []) {
                unset($validated['application_ids']);
            }
        }
        if (array_key_exists('billable', $validated)) {
            $validated['billable'] = filter_var($validated['billable'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    private function publicFilters(array $filters): array
    {
        unset($filters['page'], $filters['per_page']);

        return $filters;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(ApiRequestLog $log): array
    {
        return [
            'id' => $log->id,
            'request_id' => $log->request_id,
            'method' => $log->method,
            'path' => $log->path,
            'route' => $log->route_name,
            'status_code' => $log->status_code,
            'billable' => $log->billable,
            'latency_ms' => $log->latency_ms,
            'response_bytes' => $log->response_bytes,
            'application' => $log->oauthClient !== null ? [
                'id' => $log->oauthClient->id,
                'name' => $log->oauthClient->name,
            ] : null,
            'api_key_id' => $log->personal_access_token_id,
            'user' => $log->user !== null ? [
                'id' => $log->user->id,
                'uuid' => $log->user->uuid,
                'name' => $log->user->name,
                'email' => $log->user->email,
            ] : null,
            'ip_address' => $log->ip_address,
            'user_agent' => $log->user_agent,
            'occurred_at' => CarbonImmutable::parse($log->created_at)->toIso8601String(),
        ];
    }
}
