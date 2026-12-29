<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrganizationInvitation;
use App\Services\OrganizationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Validation\Rule;

#[Group('Invitations', description: 'Review and accept organization invitations.', weight: 40)]
class InvitationController extends Controller
{
    public function __construct(
        private readonly OrganizationService $organizationService,
    ) {}

    /**
     * List pending invitations.
     *
     * Returns pending organization invitations addressed to the authenticated user's email.
     */
    public function index(Request $request): JsonResponse
    {
        $email = Str::lower((string) $request->user()->email);

        $invitations = OrganizationInvitation::query()
            ->with([
                'organization:id,name,slug',
                'role:id,name,slug',
                'inviter:id,name,email',
            ])
            ->whereRaw('lower(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->orderByDesc('created_at')
            ->get()
            ->each(fn (OrganizationInvitation $invitation) => $invitation->makeVisible(['token']));

        return response()->json(['data' => $invitations]);
    }

    /**
     * Get an invitation.
     *
     * Returns invitation details for the supplied invitation token so the invitee can review the organization and role before accepting.
     */
    public function show(string $invitation_id): JsonResponse
    {
        $invitation = $invitation_id;
        $invitation = OrganizationInvitation::query()
            ->with(['organization:id,name,slug', 'role:id,name,slug'])
            ->where('token', $invitation)
            ->firstOrFail();

        return response()->json([
            'data' => [
                'email' => $invitation->email,
                'organization' => $invitation->organization,
                'role' => $invitation->role,
                'expires_at' => $invitation->expires_at,
                'is_pending' => $invitation->isPending(),
            ],
        ]);
    }

    /**
     * Update an invitation.
     *
     * Accepts a pending invitation for the authenticated user when status is set to `accepted` and adds them to the organization.
     */
    public function update(Request $request, string $invitation_id): JsonResponse
    {
        $invitation = $invitation_id;
        $request->validate([
            'status' => ['required', Rule::in(['accepted'])],
        ]);

        $invitation = OrganizationInvitation::query()
            ->where('token', $invitation)
            ->firstOrFail();

        $member = $this->organizationService->acceptInvitation($invitation, $request->user());

        return response()->json([
            'data' => $member,
            'organization_id' => $invitation->organization_id,
        ]);
    }
}
