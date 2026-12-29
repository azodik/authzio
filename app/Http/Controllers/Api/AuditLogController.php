<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrgPermission;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Organization;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Audit logs', description: 'Immutable audit trail of authentication and administration events.', weight: 190)]
class AuditLogController extends Controller
{
    use AuthorizesOrganization;

    /**
     * List audit logs.
     *
     * Returns paginated audit events for the organization, newest first.
     */
    public function index(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::AuditLogsRead);

        $logs = AuditLog::query()
            ->with(['actor:id,name,email,uuid', 'organization:id,name,slug'])
            ->where('organization_id', $organization->id)
            ->when(
                $request->filled('action'),
                fn ($query) => $query->where('action', $request->string('action')),
            )
            ->orderByDesc('created_at')
            ->paginate(25);

        return response()->json($logs);
    }
}
