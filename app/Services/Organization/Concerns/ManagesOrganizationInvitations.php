<?php

namespace App\Services\Organization\Concerns;

use App\Enums\AuditAction;
use App\Enums\EmailTemplateSlug;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\OrganizationMember;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait ManagesOrganizationInvitations
{
    public function invite(
        Organization $organization,
        User $actor,
        string $email,
        Role $role,
    ): OrganizationInvitation {
        $email = Str::lower(trim($email));

        if ($role->organization_id !== $organization->id) {
            throw ValidationException::withMessages([
                'role_id' => [__('Selected role does not belong to this organization.')],
            ]);
        }

        if ($role->is_owner) {
            throw ValidationException::withMessages([
                'role_id' => [__('Owner role cannot be assigned via invitation.')],
            ]);
        }

        $alreadyMember = $organization->members()
            ->whereHas('user', fn ($query) => $query->where('email', $email))
            ->exists();

        if ($alreadyMember) {
            throw ValidationException::withMessages([
                'email' => [__('This user is already a member of the organization.')],
            ]);
        }

        $invitation = OrganizationInvitation::query()->updateOrCreate(
            [
                'organization_id' => $organization->id,
                'email' => $email,
            ],
            [
                'invited_by' => $actor->id,
                'role_id' => $role->id,
                'token' => Str::random(64),
                'expires_at' => now()->addDays((int) config('authzio.invitations.expires_days', 7)),
                'accepted_at' => null,
                'revoked_at' => null,
            ],
        );

        $this->auditLogger->log(
            AuditAction::MemberInvited,
            $actor,
            $organization,
            OrganizationInvitation::class,
            $invitation->id,
            ['email' => $email, 'role_id' => $role->id, 'role' => $role->slug],
        );

        $this->sendInviteEmail($organization, $actor, $invitation);

        return $invitation->load('role');
    }

    public function resendInvitation(OrganizationInvitation $invitation, User $actor): OrganizationInvitation
    {
        if ($invitation->accepted_at !== null) {
            throw ValidationException::withMessages([
                'invitation' => [__('This invitation was already accepted.')],
            ]);
        }

        if ($invitation->revoked_at !== null) {
            throw ValidationException::withMessages([
                'invitation' => [__('This invitation was revoked.')],
            ]);
        }

        $invitation->update([
            'invited_by' => $actor->id,
            'token' => Str::random(64),
            'expires_at' => now()->addDays((int) config('authzio.invitations.expires_days', 7)),
        ]);

        $invitation->load(['organization', 'role']);

        $this->sendInviteEmail($invitation->organization, $actor, $invitation);

        return $invitation;
    }

    public function acceptInvitation(OrganizationInvitation $invitation, User $user): OrganizationMember
    {
        if (! $invitation->isPending()) {
            throw ValidationException::withMessages([
                'token' => [__('This invitation is no longer valid.')],
            ]);
        }

        if (Str::lower($user->email) !== Str::lower($invitation->email)) {
            throw ValidationException::withMessages([
                'email' => [__('Sign in with the invited email address to accept.')],
            ]);
        }

        return DB::transaction(function () use ($invitation, $user): OrganizationMember {
            $role = $invitation->role;
            if ($role === null || $role->is_owner) {
                $role = Role::query()
                    ->where('organization_id', $invitation->organization_id)
                    ->where('slug', 'member')
                    ->firstOrFail();
            }

            $member = OrganizationMember::query()->updateOrCreate(
                [
                    'organization_id' => $invitation->organization_id,
                    'user_id' => $user->id,
                ],
                [
                    'role_id' => $role->id,
                    'status' => 'active',
                    'joined_at' => now(),
                ],
            );

            $invitation->update(['accepted_at' => now()]);

            $this->auditLogger->log(
                AuditAction::MemberJoined,
                $user,
                $invitation->organization,
                OrganizationMember::class,
                $member->id,
                ['invitation_id' => $invitation->id],
            );

            $this->permissions->forget($user, $invitation->organization);

            return $member->load(['role', 'user']);
        });
    }

    private function sendInviteEmail(
        Organization $organization,
        User $actor,
        OrganizationInvitation $invitation,
    ): void {
        $inviteUrl = rtrim((string) config('app.url'), '/').'/console/invites/'.$invitation->token;

        $this->mailer->sendPlatform($invitation->email, EmailTemplateSlug::InviteMember, [
            'organization_name' => $organization->name,
            'inviter_name' => $actor->name,
            'role' => $invitation->role?->name ?? 'Member',
            'invite_url' => $inviteUrl,
            'expires_at' => $invitation->expires_at->toDayDateTimeString(),
        ]);
    }
}
