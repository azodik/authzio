<?php

namespace App\Http\Controllers\Oidc;

use App\Enums\ApplicationType;
use App\Http\Controllers\Controller;
use App\Models\OAuthClient;
use App\Models\OAuthDeviceCode;
use App\Models\OAuthParRequest;
use App\Models\Organization;
use App\Models\OrganizationSsoConnection;
use App\Services\Auth\SamlService;
use App\Services\Oidc\AuthorizationService;
use App\Services\Oidc\IssuerResolver;
use App\Services\Oidc\OAuthTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OAuthProtocolController extends Controller
{
    public function __construct(
        private readonly IssuerResolver $issuerResolver,
        private readonly AuthorizationService $authorization,
        private readonly OAuthTokenService $tokens,
    ) {}

    public function par(Request $request): JsonResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $params = $request->all();

        try {
            $this->tokens->authenticateClient($organization, $params, requireConfidential: false);
            $validated = $this->authorization->validateAuthorizeRequest($params, $organization->id);
        } catch (ValidationException $exception) {
            return response()->json([
                'error' => 'invalid_request',
                'error_description' => collect($exception->errors())->flatten()->first(),
            ], 400);
        }

        $requestUri = 'urn:ietf:params:oauth:request_uri:'.Str::uuid();
        OAuthParRequest::query()->create([
            'request_uri' => $requestUri,
            'organization_id' => $organization->id,
            'client_id' => $validated['client']->id,
            'params' => [
                'client_id' => $validated['client']->id,
                'redirect_uri' => $validated['redirect_uri'],
                'response_type' => 'code',
                'scope' => implode(' ', $validated['scopes']),
                'state' => $validated['state'],
                'nonce' => $validated['nonce'],
                'code_challenge' => $validated['code_challenge'],
                'code_challenge_method' => $validated['code_challenge_method'],
                'response_mode' => $validated['response_mode'],
            ],
            'expires_at' => now()->addSeconds(90),
        ]);

        return response()->json([
            'request_uri' => $requestUri,
            'expires_in' => 90,
        ], 201);
    }

    public function register(Request $request): JsonResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $this->assertRegistrationAllowed($organization, $request);

        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'redirect_uris' => ['sometimes', 'array', 'max:20'],
            'redirect_uris.*' => ['required', 'string', 'url', 'max:2048'],
            'grant_types' => ['sometimes', 'array', 'min:1'],
            'grant_types.*' => ['required', 'string', Rule::in(['authorization_code', 'refresh_token', 'client_credentials'])],
            'response_types' => ['sometimes', 'array'],
            'token_endpoint_auth_method' => ['sometimes', 'string', Rule::in(['none', 'client_secret_basic', 'client_secret_post'])],
            'scope' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'contacts' => ['sometimes', 'array'],
            'client_uri' => ['sometimes', 'nullable', 'url', 'max:2048'],
            'logo_uri' => ['sometimes', 'nullable', 'url', 'max:2048'],
        ]);

        $authMethod = $validated['token_endpoint_auth_method'] ?? 'client_secret_basic';
        $isConfidential = $authMethod !== 'none';
        $redirectUris = $validated['redirect_uris'] ?? [];
        if ($isConfidential && $redirectUris === []) {
            // Machine clients may omit redirect URIs when using client_credentials.
            $grants = $validated['grant_types'] ?? ['authorization_code'];
            if (! in_array('client_credentials', $grants, true) || count($grants) > 1) {
                throw ValidationException::withMessages(['redirect_uris' => ['redirect_uris are required for browser-based clients.']]);
            }
        }

        $plainSecret = $isConfidential ? Str::random(64) : null;
        $grants = $validated['grant_types'] ?? ($isConfidential ? ['authorization_code', 'refresh_token'] : ['authorization_code', 'refresh_token']);
        $scope = isset($validated['scope']) && is_string($validated['scope']) && trim($validated['scope']) !== ''
            ? array_values(array_unique(array_filter(preg_split('/\s+/', trim($validated['scope'])) ?: [])))
            : null;

        $client = OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'name' => $validated['client_name'],
            'description' => $validated['client_uri'] ?? null,
            'application_type' => $isConfidential ? ApplicationType::Web : ApplicationType::Spa,
            'secret' => $plainSecret !== null ? Hash::make($plainSecret) : null,
            'redirect_uris' => $redirectUris,
            'post_logout_redirect_uris' => [],
            'grant_types' => array_values(array_unique($grants)),
            'allowed_scopes' => $scope,
            'is_confidential' => $isConfidential,
            'require_consent' => true,
            'login_headline' => 'Sign in',
            'login_description' => 'Use your account to continue to '.$validated['client_name'].'.',
            'login_button_label' => 'Continue',
            'show_signup_link' => true,
            'show_forgot_password_link' => true,
            'is_dynamic' => true,
        ]);

        return response()->json([
            'client_id' => $client->id,
            'client_secret' => $plainSecret,
            'client_secret_expires_at' => 0,
            'client_name' => $client->name,
            'redirect_uris' => $client->redirect_uris,
            'grant_types' => $client->grant_types,
            'response_types' => ['code'],
            'token_endpoint_auth_method' => $authMethod,
            'scope' => $scope !== null ? implode(' ', $scope) : null,
        ], 201);
    }

    public function deviceAuthorization(Request $request): JsonResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);

        try {
            $client = $this->tokens->authenticateClient($organization, $request->all(), requireConfidential: false);
        } catch (ValidationException $exception) {
            return response()->json([
                'error' => 'invalid_client',
                'error_description' => collect($exception->errors())->flatten()->first(),
            ], 401);
        }

        $scopes = array_values(array_unique(array_filter(preg_split('/\s+/', trim((string) $request->input('scope', ''))) ?: [])));
        $clientScopes = $client->getAttribute('allowed_scopes');
        $allowed = is_array($clientScopes) && $clientScopes !== []
            ? $clientScopes
            : (array) config('authzio.oidc.scopes_supported', ['openid', 'profile', 'email', 'offline_access']);

        foreach ($scopes as $scope) {
            if (! in_array($scope, $allowed, true)) {
                return response()->json(['error' => 'invalid_scope', 'error_description' => "Unsupported scope: {$scope}"], 400);
            }
        }

        $deviceCode = Str::random(80);
        $userCode = $this->generateUserCode();

        OAuthDeviceCode::query()->create([
            'device_code' => $deviceCode,
            'user_code' => $userCode,
            'organization_id' => $organization->id,
            'client_id' => $client->id,
            'scopes' => $scopes,
            'status' => 'pending',
            'interval' => 5,
            'expires_at' => now()->addMinutes(10),
        ]);

        $issuer = $this->issuerResolver->issuerUrl($organization);

        return response()->json([
            'device_code' => $deviceCode,
            'user_code' => $userCode,
            'verification_uri' => $issuer.'/oauth/device',
            'verification_uri_complete' => $issuer.'/oauth/device?user_code='.urlencode($userCode),
            'expires_in' => 600,
            'interval' => 5,
        ]);
    }

    public function deviceForm(Request $request): Response|RedirectResponse
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $user = Auth::guard('web')->user();
        if ($user === null) {
            return redirect()->route('console.login');
        }

        $userCode = strtoupper(trim((string) $request->query('user_code', '')));
        $record = $userCode !== ''
            ? OAuthDeviceCode::query()->where('user_code', $userCode)->where('organization_id', $organization->id)->first()
            : null;

        $html = '<!doctype html><html><head><meta charset="utf-8"><title>Device authorization</title></head><body>'
            .'<h1>Authorize device</h1>'
            .($record !== null && $record->status === 'pending'
                ? '<p>Enter this code to approve: '.e($record->user_code).'</p><form method="post">'.csrf_field()
                    .'<input type="hidden" name="user_code" value="'.e($record->user_code).'">'
                    .'<button name="action" value="approve">Approve</button><button name="action" value="deny">Deny</button></form>'
                : '<form method="post">'.csrf_field().'<label>Code <input name="user_code" value="'.e($userCode).'"></label><button name="action" value="approve">Continue</button></form>')
            .'</body></html>';

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function deviceApprove(Request $request): JsonResponse|Response
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        $user = Auth::guard('web')->user();
        abort_if($user === null, 401, __('Sign in first.'));

        $validated = $request->validate([
            'user_code' => ['required', 'string', 'max:32'],
            'action' => ['nullable', Rule::in(['approve', 'deny'])],
        ]);

        $record = OAuthDeviceCode::query()
            ->where('user_code', strtoupper(trim($validated['user_code'])))
            ->where('organization_id', $organization->id)
            ->first();

        abort_if($record === null || Carbon::parse((string) $record->expires_at)->isPast(), 404, __('Invalid or expired device code.'));

        if ($record->status === 'pending') {
            $approved = ($validated['action'] ?? 'approve') === 'approve';
            $record->update([
                'status' => $approved ? 'approved' : 'denied',
                'user_id' => $approved ? $user->id : null,
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['status' => $record->status]);
        }

        return response('<!doctype html><html><body><h1>Device '.e($record->status).'</h1></body></html>')
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function ssoMetadata(Request $request, OrganizationSsoConnection $connection): Response
    {
        $organization = $this->issuerResolver->resolveOrganization($request);
        abort_unless($connection->organization_id === $organization->id, 404);

        $entityId = e(app(SamlService::class)->spEntityId($connection));
        $acs = e(app(SamlService::class)->acsUrl($connection));
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'
            .'<md:EntityDescriptor xmlns:md="urn:oasis:names:tc:SAML:2.0:metadata" entityID="'.$entityId.'">'
            .'<md:SPSSODescriptor AuthnRequestsSigned="false" WantAssertionsSigned="true" protocolSupportEnumeration="urn:oasis:names:tc:SAML:2.0:protocol">'
            .'<md:NameIDFormat>urn:oasis:names:tc:SAML:1.1:nameid-format:emailAddress</md:NameIDFormat>'
            .'<md:AssertionConsumerService Binding="urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST" Location="'.$acs.'" index="1" isDefault="true"/>'
            .'</md:SPSSODescriptor></md:EntityDescriptor>';

        return response($xml)->header('Content-Type', 'application/samlmetadata+xml; charset=UTF-8');
    }

    public function checkSession(Request $request): Response
    {
        $loggedIn = Auth::guard('web')->check() ? 'true' : 'false';
        $html = <<<HTML
<!doctype html><html><body><script>
window.addEventListener('message', function (event) {
  if (event.data && event.data.client_id) {
    event.source.postMessage({ client_id: event.data.client_id, status: 'changed', logged_in: {$loggedIn} }, event.origin);
  }
});
</script></body></html>
HTML;

        return response($html)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    private function assertRegistrationAllowed(Organization $organization, Request $request): void
    {
        $settings = $organization->getAttribute('settings');
        $settings = is_array($settings) ? $settings : [];
        $configuredToken = $settings['dynamic_registration_token'] ?? config('authzio.oidc.registration_token');
        $enabled = (bool) ($settings['dynamic_registration_enabled'] ?? ($configuredToken !== null && $configuredToken !== ''));

        abort_unless($enabled, 403, __('Dynamic client registration is disabled for this organization.'));

        if (is_string($configuredToken) && $configuredToken !== '') {
            $provided = $request->bearerToken();
            abort_unless(is_string($provided) && hash_equals($configuredToken, $provided), 401, __('A valid initial access token is required.'));
        }
    }

    private function generateUserCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $formatted = substr($code, 0, 4).'-'.substr($code, 4, 4);
        } while (OAuthDeviceCode::query()->where('user_code', $formatted)->exists());

        return $formatted;
    }
}
