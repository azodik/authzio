<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\OrgPermission;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizationRequest;
use App\Models\Organization;
use App\Services\AuditLogger;
use App\Services\OrganizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Dedoc\Scramble\Attributes\Group;

#[Group('Organizations', description: 'Create, list, and inspect organizations.', weight: 50)]
class OrganizationController extends Controller
{
    use AuthorizesOrganization;

    public function __construct(
        private readonly OrganizationService $organizationService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * List organizations.
     *
     * Returns organizations the authenticated user belongs to.
     */
    public function index(Request $request): JsonResponse
    {
        $organizations = $request->user()
            ->organizations()
            ->withPivot(['role_id', 'status', 'joined_at'])
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $organizations,
        ]);
    }

    /**
     * Create an organization.
     *
     * Creates an organization with the authenticated user as owner.
     */
    public function store(StoreOrganizationRequest $request): JsonResponse
    {
        $organization = $this->organizationService->create(
            $request->user(),
            $request->validated('name'),
            $request->validated('slug'),
        );

        if ($request->filled('billing_email')) {
            $organization->update([
                'billing_email' => $request->validated('billing_email'),
            ]);
        }

        return response()->json([
            'data' => $organization->fresh(),
        ], 201);
    }

    /**
     * Get an organization.
     *
     * Returns a single organization and the current user role.
     */
    public function show(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->ensureMember($request, $organization);

        $organization->load(['members.user', 'roles']);

        return response()->json([
            'data' => $organization,
        ]);
    }

    /**
     * Update an organization.
     *
     * Updates organization details such as its name, billing email, or Authzio subdomain.
     */
    public function update(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'billing_email' => ['sometimes', 'nullable', 'string', 'email', 'max:255'],
            'subdomain' => ['sometimes', 'string', 'min:2', 'max:63', 'alpha_dash'],
        ]);

        if (array_key_exists('name', $validated) || array_key_exists('billing_email', $validated)) {
            $organization->update(array_intersect_key($validated, array_flip(['name', 'billing_email'])));
        }

        if (isset($validated['subdomain'])) {
            $this->organizationService->setSubdomain(
                $organization,
                $request->user(),
                $validated['subdomain'],
            );
        }

        $this->auditLogger->log(
            AuditAction::OrganizationUpdated,
            $request->user(),
            $organization,
            Organization::class,
            (string) $organization->id,
            ['fields' => array_keys($validated)],
        );

        return response()->json([
            'data' => $organization->fresh(),
        ]);
    }

    /**
     * Delete an organization.
     *
     * Soft-deletes an organization. Only the organization owner can delete it.
     */
    public function destroy(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $isOwner = $organization->members()
            ->where('user_id', $request->user()->id)
            ->where('status', 'active')
            ->whereHas('role', fn ($query) => $query->where('is_owner', true))
            ->exists();

        abort_unless($isOwner, 403, __('Only the organization owner can delete this organization.'));

        $this->auditLogger->log(
            AuditAction::OrganizationDeleted,
            $request->user(),
            $organization,
            Organization::class,
            (string) $organization->id,
        );

        $organization->delete();

        return response()->json(null, 204);
    }

    private function ensureMember(Request $request, Organization $organization): void
    {
        $isMember = $request->user()
            ->organizationMemberships()
            ->where('organization_id', $organization->id)
            ->where('status', 'active')
            ->exists();

        abort_unless($isMember, 403, 'You are not a member of this organization.');
    }
}
