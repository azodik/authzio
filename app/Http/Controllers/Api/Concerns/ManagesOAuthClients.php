<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Enums\ApplicationType;
use App\Enums\AuditAction;
use App\Enums\LoginThemePreset;
use App\Enums\OrgPermission;
use App\Enums\WebhookEvent;
use App\Http\Requests\StoreOAuthClientRequest;
use App\Http\Requests\UpdateOAuthClientRequest;
use App\Models\OAuthAccessToken;
use App\Models\OAuthClient;
use App\Models\OAuthRefreshToken;
use App\Models\Organization;
use App\Services\Auth\LoginMethods;
use App\Services\Demo\DemoCapability;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

trait ManagesOAuthClients
{
    /**
     * List applications.
     *
     * Returns OAuth 2.1/OIDC applications configured for the organization.
     * Filter with `ids` or `application_ids` (comma-separated or array) to
     * retrieve specific applications, and `q` to search by name or description.
     */
    public function index(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::ApplicationsRead);

        $rawIds = $request->input('ids', $request->input('application_ids', []));
        if (is_string($rawIds)) {
            $rawIds = preg_split('/[\s,]+/', trim($rawIds), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        }
        if (! is_array($rawIds)) {
            $rawIds = [];
        }
        $ids = [];
        foreach ($rawIds as $value) {
            if (! is_string($value) || ! Str::isUuid($value)) {
                abort(422, __('Every application id must be a valid UUID.'));
            }
            $ids[] = $value;
        }
        $ids = array_values(array_unique($ids));
        $search = trim($request->string('q')->toString());

        $clients = OAuthClient::query()
            ->where('organization_id', $organization->id)
            ->whereNull('revoked_at')
            ->when($ids !== [], fn ($query) => $query->whereIn('id', $ids))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.mb_strtolower($search).'%';
                $query->where(function ($builder) use ($like): void {
                    $builder->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(COALESCE(description, \'\')) LIKE ?', [$like]);
                });
            })
            ->orderBy('name')
            ->get()
            ->makeHidden(['secret'])
            ->map(fn (OAuthClient $client) => $this->presentClient($request, $client));

        return response()->json([
            'organization' => $organization->only(['id', 'name', 'slug']),
            'data' => $clients,
            'entitlements' => $this->entitlements->forOrganization($organization, $request->user()),
            'application_types' => collect(ApplicationType::cases())->map(fn (ApplicationType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
                'grant_types' => $type->defaultGrantTypes(),
                'is_confidential' => $type->isConfidentialByDefault(),
                'requires_redirect_uris' => $type !== ApplicationType::Machine,
            ]),
        ]);
    }

    /**
     * Create an application.
     *
     * Creates an OAuth 2.1/OIDC application and returns its client credentials.
     */
    public function store(StoreOAuthClientRequest $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::ApplicationsWrite);

        if ($this->isDemoSoft($request, DemoCapability::ApplicationCreate)) {
            return $this->demoSoftResponse([
                'data' => [
                    'id' => (string) Str::uuid(),
                    'name' => $request->validated('name'),
                    'application_type' => $request->validated('application_type'),
                    'redirect_uris' => $request->validated('redirect_uris') ?? [],
                ],
                'client_id' => 'demo-soft-client',
                'client_secret' => null,
                'warning' => 'Demo session only — application was not persisted.',
                'message' => 'Saved for this demo session.',
            ], 201);
        }

        $this->entitlements->assertCanCreateApplication($organization);

        $type = ApplicationType::from($request->validated('application_type'));
        $isConfidential = $request->has('is_confidential')
            ? $request->boolean('is_confidential')
            : $type->isConfidentialByDefault();

        $grantTypes = $request->validated('grant_types') ?? $type->defaultGrantTypes();
        $redirectUris = $request->validated('redirect_uris') ?? [];
        $plainSecret = $isConfidential ? Str::random(64) : null;

        $client = OAuthClient::create([
            'organization_id' => $organization->id,
            'user_id' => $request->user()->id,
            'name' => $request->validated('name'),
            'application_type' => $type,
            'description' => $request->validated('description'),
            'secret' => $plainSecret !== null ? Hash::make($plainSecret) : null,
            'redirect_uris' => $redirectUris,
            'post_logout_redirect_uris' => $request->validated('post_logout_redirect_uris') ?? [],
            'require_consent' => $request->boolean('require_consent'),
            'grant_types' => $grantTypes,
            'allowed_scopes' => $request->validated('allowed_scopes'),
            'claims' => $request->validated('claims'),
            'backchannel_logout_uri' => $request->validated('backchannel_logout_uri'),
            'frontchannel_logout_uri' => $request->validated('frontchannel_logout_uri'),
            'dpop_required' => $request->boolean('dpop_required'),
            'jwks' => $request->validated('jwks'),
            'is_confidential' => $isConfidential,
            'is_first_party' => $request->boolean('is_first_party'),
            'login_headline' => 'Sign in',
            'login_description' => 'Use your account to continue to '.$request->validated('name').'.',
            'login_button_label' => 'Continue',
            'show_signup_link' => true,
            'show_forgot_password_link' => true,
            'allow_theme_switch' => true,
            'primary_color' => '#0F766E',
            'background_color' => '#F4F7F6',
            'login_background_image_url' => null,
            'login_theme_preset' => LoginThemePreset::Azodik->value,
            'password_policy' => [
                'min_length' => (int) config('authzio.password.min_length', 12),
                'require_mixed_case' => (bool) config('authzio.password.require_mixed_case', true),
                'require_numbers' => (bool) config('authzio.password.require_numbers', true),
                'require_symbols' => (bool) config('authzio.password.require_symbols', true),
            ],
            'security_policy' => [
                'mfa_required' => false,
                'session_lifetime_minutes' => (int) config('authzio.session.lifetime_minutes', 120),
                'single_device' => (bool) config('authzio.session.single_device', false),
            ],
            'login_methods' => LoginMethods::defaults(),
            'require_legal_accept' => false,
        ]);

        $this->auditLogger->log(
            AuditAction::OauthClientCreated,
            $request->user(),
            $organization,
            OAuthClient::class,
            $client->id,
            ['name' => $client->name, 'application_type' => $type->value],
        );

        $this->billingNotifier->checkApplicationThresholds($organization->fresh());
        $this->webhooks->dispatch($organization, WebhookEvent::OAuthClientCreated->value, [
            'application_id' => $client->id,
            'name' => $client->name,
        ]);

        return response()->json([
            'data' => $client->makeHidden(['secret']),
            'client_id' => $client->id,
            'client_secret' => $plainSecret,
            'warning' => $plainSecret !== null
                ? 'Copy the client secret now. It will not be shown again.'
                : null,
        ], 201);
    }

    /**
     * Update an application.
     *
     * Updates an application name, redirect URIs, branding, and authentication settings.
     */
    public function update(
        UpdateOAuthClientRequest $request,
        Organization $org_id,
        OAuthClient $app_id,
    ): JsonResponse {
        $organization = $org_id;
        $oauthClient = $app_id;
        $this->authorizeOrg($request, $organization, OrgPermission::ApplicationsWrite);
        $this->assertClientInOrganization($oauthClient, $organization);
        abort_if($oauthClient->isRevoked(), 404);

        $brandingKeys = [
            'logo_url',
            'primary_color',
            'background_color',
            'login_background_image_url',
            'login_headline',
            'login_description',
            'login_button_label',
            'show_signup_link',
            'show_forgot_password_link',
            'default_locale',
            'allow_locale_switch',
            'allow_theme_switch',
            'login_layout',
            'login_theme',
            'login_theme_preset',
            'login_theme_tokens',
            'password_policy',
            'security_policy',
            'login_methods',
            'allowed_scopes',
            'claims',
            'backchannel_logout_uri',
            'frontchannel_logout_uri',
            'dpop_required',
            'jwks',
            'terms_url',
            'privacy_url',
            'require_legal_accept',
        ];

        $payload = $request->validated();
        $touchesBranding = collect($brandingKeys)->contains(fn (string $key) => array_key_exists($key, $payload));

        if ($touchesBranding) {
            $this->entitlements->assertLoginCustomization($organization);
        }

        if ($this->isDemoSoft($request, DemoCapability::ApplicationUpdate)) {
            $this->demoOverlay->put($request, $this->demoOverlay->applicationKey($oauthClient->id), $payload);
            $presented = $this->presentClient($request, $oauthClient);

            return $this->demoSoftResponse([
                'data' => $presented,
                'preview_url' => route('login.preview', ['organization' => $oauthClient->organization_id, 'oauthClient' => $oauthClient]),
            ]);
        }

        $oauthClient->update($payload);

        $this->auditLogger->log(
            AuditAction::OauthClientUpdated,
            $request->user(),
            $organization,
            OAuthClient::class,
            $oauthClient->id,
            ['name' => $oauthClient->name],
        );
        $this->webhooks->dispatch($organization, WebhookEvent::OAuthClientUpdated->value, [
            'application_id' => $oauthClient->id,
            'name' => $oauthClient->name,
        ]);

        return response()->json([
            'data' => $oauthClient->fresh()?->makeHidden(['secret']),
            'preview_url' => route('login.preview', ['organization' => $oauthClient->organization_id, 'oauthClient' => $oauthClient]),
        ]);
    }

    /**
     * Delete an application.
     *
     * Revokes and deletes an application so it can no longer sign users in.
     */
    public function destroy(Request $request, Organization $org_id, OAuthClient $app_id): JsonResponse
    {
        $organization = $org_id;
        $oauthClient = $app_id;
        $this->authorizeOrg($request, $organization, OrgPermission::ApplicationsDelete);
        $this->assertClientInOrganization($oauthClient, $organization);

        $oauthClient->update([
            'revoked_at' => now(),
        ]);

        $this->auditLogger->log(
            AuditAction::OauthClientRevoked,
            $request->user(),
            $organization,
            OAuthClient::class,
            $oauthClient->id,
            ['name' => $oauthClient->name],
        );
        $this->webhooks->dispatch($organization, WebhookEvent::OAuthClientRevoked->value, [
            'application_id' => $oauthClient->id,
            'name' => $oauthClient->name,
        ]);

        return response()->json([
            'message' => 'OAuth client revoked successfully.',
        ]);
    }

    /**
     * Rotate an application client secret.
     *
     * Issues a new client secret and immediately revokes existing access and
     * refresh tokens issued to the application.
     */
    public function rotateSecret(Request $request, Organization $org_id, OAuthClient $app_id): JsonResponse
    {
        $organization = $org_id;
        $oauthClient = $app_id;
        $this->authorizeOrg($request, $organization, OrgPermission::ApplicationsWrite);
        $this->assertClientInOrganization($oauthClient, $organization);
        abort_if($oauthClient->isRevoked(), 404);

        if (! $oauthClient->is_confidential) {
            abort(422, __('Only confidential applications have a client secret.'));
        }

        $plainSecret = Str::random(64);
        $oauthClient->update(['secret' => Hash::make($plainSecret)]);

        $tokenIds = OAuthAccessToken::query()
            ->where('client_id', $oauthClient->id)
            ->pluck('id');

        if ($tokenIds->isNotEmpty()) {
            OAuthAccessToken::query()->whereIn('id', $tokenIds)->update(['revoked' => true]);
            OAuthRefreshToken::query()->whereIn('access_token_id', $tokenIds)->update(['revoked' => true]);
        }

        $this->auditLogger->log(
            AuditAction::OauthClientUpdated,
            $request->user(),
            $organization,
            OAuthClient::class,
            $oauthClient->id,
            ['name' => $oauthClient->name, 'secret_rotated' => true],
        );

        return response()->json([
            'data' => $oauthClient->fresh()?->makeHidden(['secret']),
            'client_id' => $oauthClient->id,
            'client_secret' => $plainSecret,
            'warning' => __('Copy the new client secret now. It will not be shown again. Existing tokens were revoked.'),
        ]);
    }

    private function assertClientInOrganization(OAuthClient $oauthClient, Organization $organization): void
    {
        abort_unless($oauthClient->organization_id === $organization->id, 404);
    }

    /**
     * @return array<string, mixed>
     */
    private function presentClient(Request $request, OAuthClient $oauthClient): array
    {
        /** @var array<string, mixed> $base */
        $base = $oauthClient->makeHidden(['secret'])->toArray();

        return $this->demoOverlay->merge(
            $request,
            $this->demoOverlay->applicationKey($oauthClient->id),
            $base,
        );
    }
}
