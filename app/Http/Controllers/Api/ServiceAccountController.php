<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\OrgPermission;
use App\Enums\WebhookEvent;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\ServiceAccount;
use App\Models\ServiceAccountToken;
use App\Services\Api\ApiScopes;
use App\Services\AuditLogger;
use App\Services\Webhooks\WebhookDispatcher;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

#[Group('Service accounts', description: 'Organization-owned machine identities and scoped API tokens.', weight: 105)]
class ServiceAccountController extends Controller
{
    use AuthorizesOrganization;

    public function __construct(
        private readonly ApiScopes $scopes,
        private readonly AuditLogger $auditLogger,
        private readonly WebhookDispatcher $webhooks,
    ) {}

    public function index(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);

        $accounts = ServiceAccount::query()
            ->where('organization_id', $organization->id)
            ->withCount(['tokens as active_tokens_count' => fn ($query) => $query->whereNull('revoked_at')])
            ->orderBy('name')
            ->get()
            ->map(fn (ServiceAccount $account): array => $this->present($account));

        return response()->json(['data' => $accounts, 'scopes' => $this->scopes->granular()]);
    }

    public function store(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $account = ServiceAccount::query()->create([
            'organization_id' => $organization->id,
            'created_by_id' => $request->user()?->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        $this->auditLogger->log(AuditAction::ServiceAccountCreated, $request->user(), $organization, ServiceAccount::class, $account->id, ['name' => $account->name]);
        $this->webhooks->dispatch($organization, WebhookEvent::ServiceAccountCreated->value, ['service_account_id' => $account->id, 'name' => $account->name]);

        return response()->json(['data' => $this->present($account)], 201);
    }

    public function show(Request $request, Organization $org_id, ServiceAccount $service_account_id): JsonResponse
    {
        $organization = $org_id;
        $account = $service_account_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        abort_unless($account->organization_id === $organization->id, 404);
        $account->loadCount(['tokens as active_tokens_count' => fn ($query) => $query->whereNull('revoked_at')]);

        return response()->json([
            'data' => $this->present($account),
            'tokens' => $account->tokens()->latest()->get()->map(fn (ServiceAccountToken $token): array => $this->presentToken($token))->all(),
            'scopes' => $this->scopes->granular(),
        ]);
    }

    public function update(Request $request, Organization $org_id, ServiceAccount $service_account_id): JsonResponse
    {
        $organization = $org_id;
        $account = $service_account_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        abort_unless($account->organization_id === $organization->id, 404);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $account->update($validated);

        return response()->json(['data' => $this->present($account->fresh() ?? $account)]);
    }

    public function destroy(Request $request, Organization $org_id, ServiceAccount $service_account_id): JsonResponse
    {
        $organization = $org_id;
        $account = $service_account_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        abort_unless($account->organization_id === $organization->id, 404);

        $account->tokens()->delete();
        $account->delete();

        $this->auditLogger->log(AuditAction::ServiceAccountDeleted, $request->user(), $organization, ServiceAccount::class, $account->id, ['name' => $account->name]);
        $this->webhooks->dispatch($organization, WebhookEvent::ServiceAccountDeleted->value, ['service_account_id' => $account->id]);

        return response()->json(['message' => __('Service account deleted.')]);
    }

    public function tokens(Request $request, Organization $org_id, ServiceAccount $service_account_id): JsonResponse
    {
        $organization = $org_id;
        $account = $service_account_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        abort_unless($account->organization_id === $organization->id, 404);

        return response()->json([
            'data' => $account->tokens()->latest()->get()->map(fn (ServiceAccountToken $token): array => $this->presentToken($token))->all(),
        ]);
    }

    public function createToken(Request $request, Organization $org_id, ServiceAccount $service_account_id): JsonResponse
    {
        $organization = $org_id;
        $account = $service_account_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        abort_unless($account->organization_id === $organization->id, 404);
        abort_unless($account->is_active, 422, __('This service account is inactive.'));

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['required', 'string', Rule::in($this->scopes->granular())],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'rate_limit_per_minute' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        $plain = 'azsa_'.Str::random(64);
        $token = $account->tokens()->create([
            'name' => $validated['name'],
            'token_prefix' => substr($plain, 0, 12),
            'token_hash' => hash('sha256', $plain),
            'scopes' => array_values(array_unique($validated['scopes'])),
            'rate_limit_per_minute' => $validated['rate_limit_per_minute'] ?? 60,
            'expires_at' => isset($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null,
        ]);

        $this->auditLogger->log(AuditAction::ServiceAccountTokenCreated, $request->user(), $organization, ServiceAccountToken::class, $token->id, [
            'service_account_id' => $account->id,
            'scopes' => $token->scopes,
        ]);

        return response()->json([
            'data' => $this->presentToken($token),
            'token' => $plain,
            'warning' => __('Store this token now. It will not be shown again.'),
        ], 201);
    }

    public function rotateToken(Request $request, Organization $org_id, ServiceAccount $service_account_id, ServiceAccountToken $token_id): JsonResponse
    {
        $organization = $org_id;
        $account = $service_account_id;
        $token = $token_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        abort_unless($account->organization_id === $organization->id && $token->service_account_id === $account->id, 404);

        $plain = 'azsa_'.Str::random(64);
        $token->update([
            'token_prefix' => substr($plain, 0, 12),
            'token_hash' => hash('sha256', $plain),
            'revoked_at' => null,
        ]);

        return response()->json([
            'data' => $this->presentToken($token->fresh() ?? $token),
            'token' => $plain,
            'warning' => __('Store this token now. It will not be shown again.'),
        ]);
    }

    public function revokeToken(Request $request, Organization $org_id, ServiceAccount $service_account_id, ServiceAccountToken $token_id): JsonResponse
    {
        $organization = $org_id;
        $account = $service_account_id;
        $token = $token_id;
        $this->authorizeOrg($request, $organization, OrgPermission::SettingsWrite);
        abort_unless($account->organization_id === $organization->id && $token->service_account_id === $account->id, 404);

        $token->update(['revoked_at' => now()]);

        return response()->json(['message' => __('Service account token revoked.')]);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(ServiceAccount $account): array
    {
        return [
            'id' => $account->id,
            'name' => $account->name,
            'description' => $account->description,
            'is_active' => $account->is_active,
            'active_tokens_count' => $account->active_tokens_count ?? $account->tokens()->whereNull('revoked_at')->count(),
            'created_at' => $account->created_at,
            'updated_at' => $account->updated_at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentToken(ServiceAccountToken $token): array
    {
        return [
            'id' => $token->id,
            'name' => $token->name,
            'token_prefix' => $token->token_prefix,
            'scopes' => $token->scopes,
            'rate_limit_per_minute' => $token->rate_limit_per_minute,
            'last_used_at' => $token->last_used_at,
            'expires_at' => $token->expires_at,
            'revoked_at' => $token->revoked_at,
            'is_active' => $token->isUsable(),
            'created_at' => $token->created_at,
        ];
    }
}
