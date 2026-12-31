<?php

namespace App\Services\Oidc;

use App\Models\OAuthClient;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class OidcLogoutNotifier
{
    public function __construct(
        private readonly IdTokenIssuer $idTokens,
        private readonly SigningKeyService $signingKeys,
        private readonly IssuerResolver $issuerResolver,
    ) {}

    public function backchannel(Organization $organization, User $user, ?OAuthClient $only = null): void
    {
        $clients = $only !== null
            ? collect([$only])
            : OAuthClient::query()
                ->where('organization_id', $organization->id)
                ->whereNull('revoked_at')
                ->whereNotNull('backchannel_logout_uri')
                ->where('backchannel_logout_uri', '!=', '')
                ->get();

        if ($clients->isEmpty()) {
            return;
        }

        $key = $this->signingKeys->ensureActiveKey($organization);
        $sid = $this->sessionId();

        foreach ($clients as $client) {
            $uri = trim((string) $client->backchannel_logout_uri);
            if ($uri === '') {
                continue;
            }

            $claims = [
                'iss' => $this->issuerResolver->issuerUrl($organization),
                'aud' => $client->id,
                'iat' => time(),
                'jti' => (string) Str::uuid(),
                'sub' => $user->uuid,
                'events' => [
                    'http://schemas.openid.net/event/backchannel-logout' => new \stdClass,
                ],
            ];
            if ($sid !== null) {
                $claims['sid'] = $sid;
            }

            $logoutToken = $this->idTokens->encode($key, $claims);

            try {
                Http::asForm()->timeout(5)->post($uri, ['logout_token' => $logoutToken]);
            } catch (\Throwable) {
                // Logout notification failures must not block completing the local logout.
            }
        }
    }

    /**
     * @return list<string>
     */
    public function frontchannelUris(Organization $organization, ?OAuthClient $only = null): array
    {
        return OAuthClient::query()
            ->where('organization_id', $organization->id)
            ->when($only !== null, fn ($query) => $query->whereKey($only->id))
            ->whereNull('revoked_at')
            ->whereNotNull('frontchannel_logout_uri')
            ->where('frontchannel_logout_uri', '!=', '')
            ->pluck('frontchannel_logout_uri')
            ->filter(fn ($uri) => is_string($uri) && $uri !== '')
            ->values()
            ->all();
    }

    public function sessionId(): ?string
    {
        if (! request()->hasSession()) {
            return null;
        }

        $id = request()->session()->getId();

        return $id !== '' ? substr(hash('sha256', $id), 0, 32) : null;
    }
}
