<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\OrgPermission;
use App\Enums\WebhookEvent;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Controller;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Services\Api\ApiScopes;
use App\Services\AuditLogger;
use App\Services\Webhooks\WebhookDispatcher;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Laravel\Sanctum\PersonalAccessToken;

#[Group('API keys', description: 'Create and revoke organization-scoped and application-scoped API keys.', weight: 100)]
class ApiKeyController extends Controller
{
    use AuthorizesOrganization;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly ApiScopes $scopes,
        private readonly WebhookDispatcher $webhooks,
    ) {}

    /**
     * List API keys.
     *
     * Returns the authenticated user's API keys scoped to the organization.
     */
    public function index(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        $orgAbility = 'api:org:'.$organization->id;

        $keys = $request->user()
            ->tokens()
            ->whereJsonContains('abilities', $orgAbility)
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (PersonalAccessToken $token): array => $this->present($token))
            ->values();

        return response()->json(['data' => $keys]);
    }

    /**
     * Create an API key.
     *
     * Creates an organization-scoped API key or an application-scoped key limited to one application. The plain-text token is returned only once.
     */
    public function store(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'scope' => ['required', Rule::in(['organization', 'application'])],
            'access' => ['nullable', Rule::in(['read_write', 'read_only'])],
            'application_id' => ['nullable', 'required_if:scope,application', 'uuid'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'scopes' => ['nullable', 'array'],
            'scopes.*' => ['required', 'string', Rule::in($this->scopes->granular())],
        ]);

        $access = (string) ($validated['access'] ?? 'read_write');
        $abilities = [
            'api:org:'.$organization->id,
            $access === 'read_only' ? 'api:read' : 'api:write',
        ];

        foreach ((array) ($validated['scopes'] ?? []) as $scope) {
            if (is_string($scope)) {
                $abilities[] = $scope;
            }
        }

        if ($validated['scope'] === 'application') {
            $application = OAuthClient::query()
                ->where('organization_id', $organization->id)
                ->whereNull('revoked_at')
                ->find($validated['application_id']);

            abort_if($application === null, 404, __('Application not found.'));

            $abilities[] = 'api:app:'.$application->id;
        }

        $expiresAt = isset($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null;

        $newToken = $request->user()->createToken($validated['name'], $abilities, $expiresAt);

        $this->auditLogger->log(
            AuditAction::ApiKeyCreated,
            $request->user(),
            $organization,
            PersonalAccessToken::class,
            (string) $newToken->accessToken->id,
            [
                'name' => $validated['name'],
                'scope' => $validated['scope'],
                'access' => $access,
                'scopes' => $validated['scopes'] ?? [],
                'application_id' => $validated['application_id'] ?? null,
            ],
        );

        $this->webhooks->dispatch($organization, WebhookEvent::ApiKeyCreated->value, [
            'api_key_id' => $newToken->accessToken->id,
            'name' => $validated['name'],
        ]);

        return response()->json([
            'data' => $this->present($newToken->accessToken),
            'token' => $newToken->plainTextToken,
            'warning' => __('Store this token now. It will not be shown again.'),
        ], 201);
    }

    /**
     * Revoke an API key.
     *
     * Permanently revokes an API key belonging to the authenticated user for this organization.
     */
    public function destroy(Request $request, Organization $org_id, string $api_key_id): JsonResponse
    {
        $organization = $org_id;
        $apiKey = $api_key_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);

        $accessToken = $request->user()->tokens()->whereKey($apiKey)->first();

        abort_if(
            $accessToken === null || ! in_array('api:org:'.$organization->id, $accessToken->abilities ?? [], true),
            404,
        );

        $this->auditLogger->log(
            AuditAction::ApiKeyRevoked,
            $request->user(),
            $organization,
            PersonalAccessToken::class,
            (string) $accessToken->id,
            ['name' => $accessToken->name],
        );

        $this->webhooks->dispatch($organization, WebhookEvent::ApiKeyRevoked->value, ['api_key_id' => $accessToken->id]);
        $accessToken->delete();

        return response()->json(['message' => __('API key revoked.')]);
    }

    /**
     * Rotate an API key.
     *
     * Revokes the selected API key and issues a replacement with the same scope,
     * application restriction, access mode, and expiry. The new plain-text token
     * is returned only once.
     */
    public function rotate(Request $request, Organization $org_id, string $api_key_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);

        $accessToken = $request->user()->tokens()->whereKey($api_key_id)->first();
        abort_if(
            $accessToken === null || ! in_array('api:org:'.$organization->id, $accessToken->abilities ?? [], true),
            404,
            __('API key not found.'),
        );

        $expiresAt = $accessToken->expires_at;
        if ($expiresAt !== null && $expiresAt->isPast()) {
            $expiresAt = null;
        }

        $newToken = $request->user()->createToken(
            $accessToken->name,
            $accessToken->abilities ?? ['api:org:'.$organization->id],
            $expiresAt,
        );

        $this->auditLogger->log(
            AuditAction::ApiKeyRotated,
            $request->user(),
            $organization,
            PersonalAccessToken::class,
            (string) $newToken->accessToken->id,
            ['replaced_key_id' => (int) $accessToken->getKey(), 'name' => $accessToken->name],
        );

        $accessToken->delete();

        $this->webhooks->dispatch($organization, WebhookEvent::ApiKeyRotated->value, [
            'api_key_id' => $newToken->accessToken->id,
            'name' => $accessToken->name,
        ]);

        return response()->json([
            'data' => $this->present($newToken->accessToken),
            'token' => $newToken->plainTextToken,
            'warning' => __('Store this token now. The previous key has been revoked.'),
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(PersonalAccessToken $token): array
    {
        $abilities = $token->abilities ?? [];
        $appAbility = collect($abilities)->first(fn (string $ability): bool => str_starts_with($ability, 'api:app:'));
        $applicationId = is_string($appAbility) ? substr($appAbility, strlen('api:app:')) : null;
        $readOnly = in_array('api:read', $abilities, true) && ! in_array('api:write', $abilities, true);

        return [
            'id' => $token->id,
            'name' => $token->name,
            'scope' => $applicationId !== null ? 'application' : 'organization',
            'access' => $readOnly ? 'read_only' : 'read_write',
            'application_id' => $applicationId,
            'abilities' => $abilities,
            'last_used_at' => $token->last_used_at?->toIso8601String(),
            'expires_at' => $token->expires_at?->toIso8601String(),
            'created_at' => $token->created_at?->toIso8601String(),
        ];
    }
}
