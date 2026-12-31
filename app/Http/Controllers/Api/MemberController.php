<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\OrgPermission;
use App\Enums\WebhookEvent;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Concerns\HandlesDemoSoftMutations;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvitationRequest;
use App\Http\Requests\UpdateMemberRoleRequest;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\OrganizationMember;
use App\Models\Role;
use App\Services\AuditLogger;
use App\Services\Authorization\PermissionChecker;
use App\Services\Demo\DemoCapability;
use App\Services\OrganizationService;
use App\Services\Webhooks\WebhookDispatcher;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Members', description: 'Manage organization members and pending invitations.', weight: 70)]
class MemberController extends Controller
{
    use AuthorizesOrganization;
    use HandlesDemoSoftMutations;

    public function __construct(
        private readonly OrganizationService $organizationService,
        private readonly AuditLogger $auditLogger,
        private readonly PermissionChecker $permissionChecker,
        private readonly WebhookDispatcher $webhooks,
    ) {}

    /**
     * List members and invitations.
     *
     * Returns organization members alongside pending invitations.
     */
    public function index(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::MembersRead);

        $members = $organization->members()
            ->with([
                'user:id,uuid,name,email,email_verified_at,mfa_enabled,last_login_at,is_active',
                'role:id,name,slug,is_owner,is_system',
            ])
            ->orderBy('created_at')
            ->get();

        $invitations = $organization->invitations()
            ->with(['inviter:id,name,email', 'role:id,name,slug'])
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->orderByDesc('created_at')
            ->get();

        $invitationHistory = $organization->invitations()
            ->with(['inviter:id,name,email', 'role:id,name,slug'])
            ->where(function ($query): void {
                $query->whereNotNull('accepted_at')
                    ->orWhereNotNull('revoked_at');
            })
            ->orderByDesc('updated_at')
            ->get();

        return response()->json([
            'organization' => $organization->only(['id', 'name', 'slug', 'subdomain', 'primary_domain']),
            'members' => $members,
            'invitations' => $invitations,
            'invitation_history' => $invitationHistory,
        ]);
    }

    /**
     * Invite a member.
     *
     * Invites an email address to join the organization with a given role.
     */
    public function invite(StoreInvitationRequest $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        // demo-soft:DemoCapability::MemberInvite
        if ($response = $this->demoSoftAck($request, DemoCapability::MemberInvite)) {
            return $response;
        }

        $this->authorizeOrg($request, $organization, OrgPermission::MembersInvite);

        $role = Role::query()
            ->where('organization_id', $organization->id)
            ->whereKey($request->string('role_id')->toString())
            ->firstOrFail();

        $invitation = $this->organizationService->invite(
            $organization,
            $request->user(),
            $request->string('email')->toString(),
            $role,
        );

        $this->webhooks->dispatch($organization, WebhookEvent::MemberInvited->value, [
            'invitation_id' => $invitation->id,
            'email' => $invitation->email,
            'role_id' => $role->id,
        ]);

        return response()->json(['data' => $invitation], 201);
    }

    /**
     * Update a member role.
     *
     * Changes the role assigned to an organization member. The owner role cannot be changed.
     */
    public function updateRole(
        UpdateMemberRoleRequest $request,
        Organization $org_id,
        OrganizationMember $member_id,
    ): JsonResponse {
        $organization = $org_id;
        $member = $member_id;
        // demo-soft:DemoCapability::MemberUpdate
        if ($response = $this->demoSoftAck($request, DemoCapability::MemberUpdate)) {
            return $response;
        }

        $this->authorizeOrg($request, $organization, OrgPermission::MembersManageRoles);
        abort_unless($member->organization_id === $organization->id, 404);

        $role = Role::query()
            ->where('organization_id', $organization->id)
            ->whereKey($request->string('role_id')->toString())
            ->firstOrFail();

        if ($member->role?->is_owner || $role->is_owner) {
            return response()->json(['message' => __('Owner role cannot be reassigned this way.')], 422);
        }

        $member->update(['role_id' => $role->id]);
        $this->permissionChecker->forget($member->user, $organization);
        $this->webhooks->dispatch($organization, WebhookEvent::MemberUpdated->value, [
            'member_id' => $member->id,
            'user_id' => $member->user_id,
            'role_id' => $role->id,
        ]);

        return response()->json(['data' => $member->fresh(['role', 'user'])]);
    }

    /**
     * Resend an invitation.
     *
     * Sends a fresh invitation email for a pending invitation.
     */
    public function resendInvitation(
        Request $request,
        Organization $org_id,
        OrganizationInvitation $invitation_id,
    ): JsonResponse {
        $organization = $org_id;
        $invitation = $invitation_id;
        if ($response = $this->demoSoftAck($request, DemoCapability::MemberInvite)) {
            return $response;
        }

        $this->authorizeOrg($request, $organization, OrgPermission::MembersInvite);
        abort_unless($invitation->organization_id === $organization->id, 404);

        $invitation = $this->organizationService->resendInvitation($invitation, $request->user());

        return response()->json([
            'message' => __('Invitation resent.'),
            'data' => $invitation->load(['inviter:id,name,email', 'role:id,name,slug']),
        ]);
    }

    /**
     * Revoke an invitation.
     *
     * Cancels a pending invitation so its link can no longer be accepted.
     */
    public function revokeInvitation(
        Request $request,
        Organization $org_id,
        OrganizationInvitation $invitation_id,
    ): JsonResponse {
        $organization = $org_id;
        $invitation = $invitation_id;
        if ($response = $this->demoSoftAck($request, DemoCapability::MemberInvite)) {
            return $response;
        }

        $this->authorizeOrg($request, $organization, OrgPermission::MembersInvite);
        abort_unless($invitation->organization_id === $organization->id, 404);

        if ($invitation->accepted_at !== null) {
            return response()->json(['message' => __('Accepted invitations cannot be revoked.')], 422);
        }

        if ($invitation->revoked_at !== null) {
            return response()->json(['message' => __('Invitation already revoked.')], 422);
        }

        $invitation->update(['revoked_at' => now()]);

        return response()->json(['message' => __('Invitation revoked.')]);
    }

    /**
     * Remove a member.
     *
     * Removes a non-owner member from the organization.
     */
    public function destroy(Request $request, Organization $org_id, OrganizationMember $member_id): JsonResponse
    {
        $organization = $org_id;
        $member = $member_id;
        // demo-soft:DemoCapability::MemberDestroy
        if ($response = $this->demoSoftAck($request, DemoCapability::MemberDestroy)) {
            return $response;
        }

        $this->authorizeOrg($request, $organization, OrgPermission::MembersRemove);
        abort_unless($member->organization_id === $organization->id, 404);

        if ($member->role?->is_owner) {
            return response()->json(['message' => __('Owner cannot be removed.')], 422);
        }

        if ($member->user_id === $request->user()->id) {
            return response()->json(['message' => __('You cannot remove yourself.')], 422);
        }

        $this->auditLogger->log(
            AuditAction::MemberRemoved,
            $request->user(),
            $organization,
            OrganizationMember::class,
            $member->id,
        );

        $this->permissionChecker->forget($member->user, $organization);
        $member->delete();
        $this->webhooks->dispatch($organization, WebhookEvent::MemberRemoved->value, [
            'member_id' => $member->id,
            'user_id' => $member->user_id,
        ]);

        return response()->json(['message' => __('Member removed.')]);
    }
}
