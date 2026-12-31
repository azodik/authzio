<?php

namespace App\Services\Api;

use App\Models\OAuthAccessToken;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\ServiceAccountToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ApiCredentialService
{
    public function __construct(
        private readonly ApiScopes $scopes,
    ) {}

    /**
     * @return array{
     *     kind: string,
     *     organization_id: string,
     *     scopes: list<string>,
     *     rate_limit_per_minute: int,
     *     service_account_id?: string,
     *     token_id?: string,
     *     client_id?: string,
     *     user: User
     * }|null
     */
    public function authenticate(Request $request): ?array
    {
        $token = $request->bearerToken();
        if (! is_string($token) || $token === '') {
            return null;
        }

        if (str_starts_with($token, 'azsa_')) {
            return $this->serviceAccountToken($token);
        }

        if (str_contains($token, '|')) {
            return null;
        }

        return $this->oauthAccessToken($token);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function serviceAccountToken(string $plain): ?array
    {
        $record = ServiceAccountToken::query()
            ->with(['serviceAccount.organization', 'serviceAccount.creator'])
            ->where('token_hash', hash('sha256', $plain))
            ->first();

        if ($record === null
            || ! $record->isUsable()
            || $record->serviceAccount === null
            || ! $record->serviceAccount->is_active
            || $record->serviceAccount->organization === null
        ) {
            return null;
        }

        $account = $record->serviceAccount;
        $user = $this->actorFor($account->creator, $account->organization);
        if ($user === null) {
            return null;
        }

        $record->forceFill(['last_used_at' => now()])->save();

        return [
            'kind' => 'service_account',
            'organization_id' => $account->organization_id,
            'scopes' => array_filter((array) $record->scopes, 'is_string'),
            'rate_limit_per_minute' => max(1, (int) $record->rate_limit_per_minute),
            'service_account_id' => $account->id,
            'token_id' => $record->id,
            'client_id' => null,
            'user' => $user,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function oauthAccessToken(string $token): ?array
    {
        $access = OAuthAccessToken::query()
            ->with(['client.organization', 'client.creator'])
            ->whereKey($token)
            ->first();

        if ($access === null
            || $access->revoked
            || ($access->expires_at !== null && Carbon::parse((string) $access->expires_at)->isPast())
            || $access->name !== 'client_credentials'
            || $access->client === null
            || $access->client->organization === null
        ) {
            return null;
        }

        $scopes = array_filter((array) $access->scopes, 'is_string');
        if (! $this->scopes->hasGranular($scopes)) {
            return null;
        }

        $user = $this->actorFor($access->client->creator, $access->client->organization);
        if ($user === null) {
            return null;
        }

        return [
            'kind' => 'oauth_client',
            'organization_id' => $access->client->organization_id,
            'scopes' => $scopes,
            'rate_limit_per_minute' => 60,
            'client_id' => $access->client_id,
            'token_id' => $access->id,
            'user' => $user,
        ];
    }

    private function actorFor(?User $preferred, Organization $organization): ?User
    {
        if ($preferred !== null && $preferred->is_active) {
            return $preferred;
        }

        $owner = OrganizationMember::query()
            ->with('user')
            ->where('organization_id', $organization->id)
            ->whereHas('role', fn ($query) => $query->where('is_owner', true))
            ->where('status', 'active')
            ->first();

        return $owner?->user?->is_active ? $owner->user : null;
    }
}
