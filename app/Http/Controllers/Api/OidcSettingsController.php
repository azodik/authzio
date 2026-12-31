<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Enums\OrgPermission;
use App\Enums\WebhookEvent;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Concerns\HandlesDemoSoftMutations;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationSigningKey;
use App\Services\AuditLogger;
use App\Services\Billing\PlanEntitlements;
use App\Services\Demo\DemoCapability;
use App\Services\Oidc\IssuerResolver;
use App\Services\Oidc\SigningKeyService;
use App\Services\Webhooks\WebhookDispatcher;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

#[Group('OIDC settings', description: 'Signing keys and OpenID Connect issuer configuration.', weight: 130)]
class OidcSettingsController extends Controller
{
    use AuthorizesOrganization;
    use HandlesDemoSoftMutations;

    public function __construct(
        private readonly SigningKeyService $signingKeys,
        private readonly IssuerResolver $issuerResolver,
        private readonly PlanEntitlements $entitlements,
        private readonly AuditLogger $auditLogger,
        private readonly WebhookDispatcher $webhooks,
    ) {}

    /**
     * Get OIDC settings.
     *
     * Returns the organization OIDC issuer details, signing keys, and discovery endpoints.
     */
    public function show(Request $request): JsonResponse
    {
        $organization = $this->resolveOrganizationWithPermission($request, OrgPermission::OidcManage);
        $endpoints = $this->issuerResolver->endpoints($organization);

        return response()->json([
            'organization' => $organization->only(['id', 'name', 'slug', 'subdomain', 'primary_domain']),
            'entitlements' => $this->entitlements->forOrganization($organization),
            'issuer' => $endpoints['issuer'],
            'endpoints' => $endpoints,
            'discovery_url' => $endpoints['issuer'].'/.well-known/openid-configuration',
            'keys' => $this->signingKeys->listForConsole($organization),
        ]);
    }

    /**
     * Create a signing key.
     *
     * Generates a new RSA signing key for the organization OIDC issuer, or imports a PEM-encoded private key when `private_key` is provided.
     */
    public function storeSigningKey(Request $request, Organization $org_id): JsonResponse
    {
        $organization = $org_id;
        // demo-soft:DemoCapability::OidcKeys
        if ($response = $this->demoSoftAck($request, DemoCapability::OidcKeys, [
            'message' => 'Saved for this demo session.',
            'keys' => [],
        ])) {
            return $response;
        }

        $this->authorizeOrg($request, $organization, OrgPermission::OidcManage);

        $validated = $request->validate([
            'private_key' => ['sometimes', 'nullable', 'string'],
            'kid' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'alg' => ['nullable', Rule::in(['RS256', 'PS256', 'ES256'])],
        ]);

        if (filled($validated['private_key'] ?? null)) {
            $key = $this->signingKeys->importPem(
                $organization,
                $validated['private_key'],
                $validated['kid'] ?? null,
                $validated['alg'] ?? null,
            );
            $message = 'Custom signing key imported and activated.';
        } else {
            $alg = (string) ($validated['alg'] ?? 'RS256');
            $key = $this->signingKeys->generate($organization, custom: false, alg: $alg);
            $message = "New {$alg} signing key activated.";
        }

        $this->auditLogger->log(
            AuditAction::SigningKeyCreated,
            $request->user(),
            $organization,
            null,
            (string) $key->id,
            ['kid' => $key->kid, 'imported' => filled($validated['private_key'] ?? null)],
        );
        $this->webhooks->dispatch($organization, WebhookEvent::SigningKeyCreated->value, ['kid' => $key->kid, 'alg' => $key->alg]);

        return response()->json([
            'message' => $message,
            'key' => [
                'id' => $key->id,
                'kid' => $key->kid,
                'alg' => $key->alg,
                'is_active' => $key->is_active,
                'is_custom' => $key->is_custom,
                'public_jwk' => $key->public_jwk,
            ],
            'keys' => $this->signingKeys->listForConsole($organization),
        ], 201);
    }

    public function activateSigningKey(Request $request, Organization $org_id, OrganizationSigningKey $key_id): JsonResponse
    {
        $organization = $org_id;
        $key = $key_id;
        $this->authorizeOrg($request, $organization, OrgPermission::OidcManage);

        $activated = $this->signingKeys->activate($organization, $key);
        $this->webhooks->dispatch($organization, WebhookEvent::SigningKeyCreated->value, ['kid' => $activated->kid, 'alg' => $activated->alg, 'action' => 'activated']);

        return response()->json([
            'message' => __('Signing key activated.'),
            'key' => [
                'id' => $activated->id,
                'kid' => $activated->kid,
                'alg' => $activated->alg,
                'is_active' => $activated->is_active,
            ],
            'keys' => $this->signingKeys->listForConsole($organization),
        ]);
    }

    public function deactivateSigningKey(Request $request, Organization $org_id, OrganizationSigningKey $key_id): JsonResponse
    {
        $organization = $org_id;
        $key = $key_id;
        $this->authorizeOrg($request, $organization, OrgPermission::OidcManage);

        $deactivated = $this->signingKeys->deactivate($organization, $key);
        $this->auditLogger->log(AuditAction::SigningKeyDeactivated, $request->user(), $organization, OrganizationSigningKey::class, (string) $deactivated->id, ['kid' => $deactivated->kid]);
        $this->webhooks->dispatch($organization, WebhookEvent::SigningKeyDeactivated->value, ['kid' => $deactivated->kid, 'alg' => $deactivated->alg]);

        return response()->json([
            'message' => __('Signing key deactivated.'),
            'key' => [
                'id' => $deactivated->id,
                'kid' => $deactivated->kid,
                'alg' => $deactivated->alg,
                'is_active' => $deactivated->is_active,
            ],
            'keys' => $this->signingKeys->listForConsole($organization),
        ]);
    }
}
