<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrgPermission;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\OAuthClient;
use App\Models\Organization;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Group('Audit logs', description: 'Immutable audit trail of authentication and administration events.', weight: 190)]
class AuditLogController extends Controller
{
    use AuthorizesOrganization;

    /**
     * List audit logs.
     *
     * Returns paginated audit events for the organization, newest first, with
     * filters for action, actor, resource type, application, search text, and date range.
     */
    public function index(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::AuditLogsRead);

        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:120'],
            'actor_id' => ['nullable', 'integer', 'min:1'],
            'resource_type' => ['nullable', 'string', 'max:255'],
            'application_id' => ['nullable', 'uuid'],
            'application_ids' => ['nullable'],
            'q' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $perPage = (int) ($filters['per_page'] ?? 25);
        $logs = $this->filteredQuery($request, $organization)
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return response()->json([
            'data' => $logs->items(),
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
            'filters' => array_diff_key($filters, ['page' => true, 'per_page' => true]),
        ]);
    }

    /**
     * Export audit logs.
     *
     * Downloads the filtered organization audit trail as CSV for compliance
     * reviews, incident investigations, and SIEM ingestion.
     */
    public function export(Request $request, Organization $org_id): StreamedResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::AuditLogsRead);

        $request->validate([
            'action' => ['nullable', 'string', 'max:120'],
            'actor_id' => ['nullable', 'integer', 'min:1'],
            'resource_type' => ['nullable', 'string', 'max:255'],
            'application_id' => ['nullable', 'uuid'],
            'application_ids' => ['nullable'],
            'q' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = $this->filteredQuery($request, $organization)->orderByDesc('created_at');

        return $this->streamCsv($query, $organization);
    }

    /**
     * @param  Builder<AuditLog>  $query
     */
    private function streamCsv(Builder $query, Organization $organization, ?OAuthClient $application = null): StreamedResponse
    {
        $filename = 'audit-logs-'.$organization->slug.($application !== null ? '-'.$application->id : '').'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'id',
                'occurred_at',
                'action',
                'actor_email',
                'actor_name',
                'resource_type',
                'resource_id',
                'application_id',
                'ip_address',
                'user_agent',
                'metadata',
            ]);

            $query->chunk(500, function ($logs) use ($handle): void {
                foreach ($logs as $log) {
                    /** @var AuditLog $log */
                    $metadata = $log->getAttribute('metadata');
                    $applicationId = is_array($metadata) ? ($metadata['application_id'] ?? null) : null;
                    fputcsv($handle, [
                        $log->id,
                        $log->created_at?->toIso8601String(),
                        $log->action,
                        $log->actor?->email,
                        $log->actor?->name,
                        $log->resource_type,
                        $log->resource_id,
                        $applicationId,
                        $log->ip_address,
                        $log->user_agent,
                        $log->metadata !== null ? json_encode($log->metadata) : null,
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
     * @return list<string>
     */
    private function applicationIds(Request $request): array
    {
        $raw = $request->input('application_ids', []);
        if (is_string($raw)) {
            $raw = preg_split('/[\s,]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        if (! is_array($raw)) {
            $raw = [];
        }

        $ids = [];
        foreach ($raw as $value) {
            if (! is_string($value) || ! Str::isUuid($value)) {
                abort(422, __('Every application id must be a valid UUID.'));
            }
            $ids[] = $value;
        }
        $single = $request->string('application_id')->toString();
        if ($single !== '') {
            if (! Str::isUuid($single)) {
                abort(422, __('The application id must be a valid UUID.'));
            }
            $ids[] = $single;
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return Builder<AuditLog>
     */
    private function filteredQuery(Request $request, Organization $organization, ?OAuthClient $application = null): Builder
    {
        $action = $request->string('action')->toString();
        $resourceType = $request->string('resource_type')->toString();
        $applicationIds = $application !== null
            ? [$application->id]
            : $this->applicationIds($request);
        $search = trim($request->string('q')->toString());
        $like = '%'.mb_strtolower($search).'%';

        return AuditLog::query()
            ->with(['actor:id,name,email,uuid', 'organization:id,name,slug'])
            ->where('organization_id', $organization->id)
            ->when($action !== '', fn (Builder $query) => $query->where('action', $action))
            ->when($request->filled('actor_id'), fn (Builder $query) => $query->where('actor_user_id', $request->integer('actor_id')))
            ->when($resourceType !== '', fn (Builder $query) => $query->where('resource_type', $resourceType))
            ->when($applicationIds !== [], function (Builder $query) use ($applicationIds): void {
                $query->where(function (Builder $builder) use ($applicationIds): void {
                    $builder->whereIn('metadata->application_id', $applicationIds)
                        ->orWhere(function (Builder $resource) use ($applicationIds): void {
                            $resource->where('resource_type', OAuthClient::class)
                                ->whereIn('resource_id', $applicationIds);
                        });
                });
            })
            ->when($search !== '', function (Builder $query) use ($like): void {
                $query->where(function (Builder $builder) use ($like): void {
                    $builder->whereRaw('LOWER(action) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(resource_type) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(resource_id) LIKE ?', [$like])
                        ->orWhereHas('actor', function (Builder $actor) use ($like): void {
                            $actor->whereRaw('LOWER(name) LIKE ?', [$like])
                                ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
                        });
                });
            })
            ->when($request->filled('date_from'), fn (Builder $query) => $query->whereDate('created_at', '>=', $request->string('date_from')->toString()))
            ->when($request->filled('date_to'), fn (Builder $query) => $query->whereDate('created_at', '<=', $request->string('date_to')->toString()));
    }
}
