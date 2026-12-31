<?php

namespace App\Http\Controllers\Oidc;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\OAuthClient;
use App\Services\AuditLogger;
use App\Services\Oidc\IdTokenIssuer;
use App\Services\Oidc\IssuerResolver;
use App\Services\Oidc\OidcLogoutNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class LogoutController extends Controller
{
    public function __construct(
        private readonly IssuerResolver $issuerResolver,
        private readonly IdTokenIssuer $idTokens,
        private readonly AuditLogger $auditLogger,
        private readonly OidcLogoutNotifier $logoutNotifier,
    ) {}

    public function __invoke(Request $request): RedirectResponse|Response
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $client = null;
        $hintSub = null;

        $idTokenHint = $request->input('id_token_hint');
        if (is_string($idTokenHint) && $idTokenHint !== '') {
            try {
                $claims = $this->idTokens->verify($organization, $idTokenHint);
            } catch (InvalidArgumentException) {
                abort(400, 'Invalid id_token_hint.');
            }

            $aud = $claims['aud'] ?? null;
            $clientId = is_array($aud) ? (string) ($aud[0] ?? '') : (string) $aud;
            $hintSub = isset($claims['sub']) ? (string) $claims['sub'] : null;

            if ($clientId === '') {
                abort(400, 'Invalid id_token_hint.');
            }

            $client = OAuthClient::query()
                ->where('id', $clientId)
                ->where('organization_id', $organization->id)
                ->whereNull('revoked_at')
                ->first();

            if ($client === null) {
                abort(400, 'Unknown client.');
            }
        }

        if ($client === null) {
            $clientId = $request->input('client_id');
            if (is_string($clientId) && $clientId !== '') {
                $client = OAuthClient::query()
                    ->where('id', $clientId)
                    ->where('organization_id', $organization->id)
                    ->whereNull('revoked_at')
                    ->first();
            }
        }

        $redirectUri = $request->input('post_logout_redirect_uri');
        $redirectUri = is_string($redirectUri) ? trim($redirectUri) : '';
        $rawAllowedRedirects = $client?->getAttribute('post_logout_redirect_uris');
        $allowedRedirects = is_array($rawAllowedRedirects) ? array_values(array_filter($rawAllowedRedirects, 'is_string')) : [];

        if ($redirectUri !== '' && ! in_array($redirectUri, $allowedRedirects, true)) {
            abort(400, 'post_logout_redirect_uri is not registered for this client.');
        }

        $user = Auth::guard('web')->user();
        if ($user !== null) {
            $this->auditLogger->log(AuditAction::Logout, $user, $organization, metadata: [
                'client_id' => $client?->id,
                'id_token_sub' => $hintSub,
                'rp_initiated' => true,
            ]);
        }

        $frontchannelUris = $this->logoutNotifier->frontchannelUris($organization, $client);
        if ($user !== null) {
            $this->logoutNotifier->backchannel($organization, $user, $client);
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($redirectUri !== '') {
            $state = $request->input('state');
            if (is_string($state) && $state !== '') {
                $separator = str_contains($redirectUri, '?') ? '&' : '?';
                $redirectUri .= $separator.http_build_query(['state' => $state]);
            }

            return redirect()->away($redirectUri);
        }

        if ($frontchannelUris !== []) {
            $frames = collect($frontchannelUris)
                ->map(fn (string $uri): string => '<iframe src="'.e($uri).'" hidden></iframe>')
                ->implode('');

            return response('<!doctype html><html><body>'.$frames
                .'<script>setTimeout(function(){window.location.href='.json_encode(route('home')).';},800);</script></body></html>')
                ->header('Content-Type', 'text/html; charset=UTF-8');
        }

        return redirect()->route('home');
    }
}
