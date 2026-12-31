<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrgPermission;
use App\Http\Controllers\Concerns\AuthorizesOrganization;
use App\Http\Controllers\Concerns\EnsuresOrganizationMembership;
use App\Http\Controllers\Concerns\HandlesDemoSoftMutations;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationSsoConnection;
use App\Services\Auth\SamlService;
use App\Services\Auth\SsoIdentityService;
use App\Services\Billing\PlanEntitlements;
use App\Services\Demo\DemoCapability;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

#[Group('Enterprise SSO', description: 'Enterprise OIDC and SAML SSO connections.', weight: 150)]
class SsoConnectionController extends Controller
{
    use AuthorizesOrganization;
    use EnsuresOrganizationMembership;
    use HandlesDemoSoftMutations;

    public function __construct(
        private readonly PlanEntitlements $entitlements,
        private readonly SsoIdentityService $sso,
        private readonly SamlService $saml,
    ) {}

    /**
     * List SSO connections.
     *
     * Returns enterprise OIDC and SAML connections configured for the organization.
     */
    public function index(Request $request): JsonResponse
    {
        $organization = $this->resolveOrganization($request);
        $this->authorizeOrg($request, $organization, OrgPermission::SsoRead);

        $connections = OrganizationSsoConnection::query()
            ->where('organization_id', $organization->id)
            ->orderBy('name')
            ->get()
            ->map(fn (OrganizationSsoConnection $connection): array => $this->serialize($connection));

        return response()->json([
            'organization' => $organization->only(['id', 'name', 'slug']),
            'entitlements' => $this->entitlements->forOrganization($organization),
            'data' => $connections,
        ]);
    }

    /**
     * Create an SSO connection.
     *
     * Adds an enterprise SSO connection for the organization.
     */
    public function store(Request $request): JsonResponse
    {
        // demo-soft:DemoCapability::SsoMutate
        if ($response = $this->demoSoftAck($request, DemoCapability::SsoMutate)) {
            return $response;
        }

        $validated = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:80', 'alpha_dash'],
            'protocol' => ['sometimes', 'string', 'in:oidc,saml'],
            'issuer' => ['nullable', 'required_if:protocol,oidc', 'url', 'max:500'],
            'client_id' => ['nullable', 'required_if:protocol,oidc', 'string', 'max:255'],
            'client_secret' => ['nullable', 'required_if:protocol,oidc', 'string', 'max:2000'],
            'scopes' => ['sometimes', 'array'],
            'scopes.*' => ['string', 'max:100'],
            'email_domains' => ['sometimes', 'array'],
            'email_domains.*' => ['string', 'max:255'],
            'enabled' => ['sometimes', 'boolean'],
            'discover' => ['sometimes', 'boolean'],
            'saml_entity_id' => ['nullable', 'string', 'max:512'],
            'saml_sso_url' => ['nullable', 'required_if:protocol,saml', 'url', 'max:2048'],
            'saml_slo_url' => ['nullable', 'url', 'max:2048'],
            'saml_x509_cert' => ['nullable', 'required_if:protocol,saml', 'string'],
            'saml_metadata_url' => ['nullable', 'url', 'max:2048'],
            'attribute_mappings' => ['sometimes', 'nullable', 'array'],
            'role_mappings' => ['sometimes', 'nullable', 'array'],
            'jit_enabled' => ['sometimes', 'boolean'],
        ]);

        $protocol = (string) ($validated['protocol'] ?? 'oidc');

        $organization = $this->organizationForUser(
            $request,
            Organization::query()->findOrFail($validated['organization_id']),
        );
        $this->authorizeOrg($request, $organization, OrgPermission::SsoWrite);
        $this->entitlements->assertSso($organization);

        $slug = $validated['slug'] ?? Str::slug($validated['name']);
        if ($slug === '') {
            $slug = 'sso';
        }

        $slugTaken = OrganizationSsoConnection::query()
            ->where('organization_id', $organization->id)
            ->where('slug', $slug)
            ->exists();

        if ($slugTaken) {
            $slug = $slug.'-'.Str::lower(Str::random(4));
        }

        $endpoints = [
            'authorization_endpoint' => null,
            'token_endpoint' => null,
            'userinfo_endpoint' => null,
            'jwks_uri' => null,
            'issuer' => $protocol === 'oidc' ? rtrim((string) $validated['issuer'], '/') : (string) ($validated['saml_entity_id'] ?? $validated['name']),
            'saml_entity_id' => $validated['saml_entity_id'] ?? null,
            'saml_sso_url' => $validated['saml_sso_url'] ?? null,
            'saml_slo_url' => $validated['saml_slo_url'] ?? null,
            'saml_x509_cert' => $validated['saml_x509_cert'] ?? null,
            'saml_metadata_url' => $validated['saml_metadata_url'] ?? null,
        ];

        if ($protocol === 'oidc' && ($validated['discover'] ?? true)) {
            $discovered = $this->sso->discover($validated['issuer']);
            $endpoints = array_merge($endpoints, [
                'issuer' => $discovered['issuer'],
                'authorization_endpoint' => $discovered['authorization_endpoint'],
                'token_endpoint' => $discovered['token_endpoint'],
                'userinfo_endpoint' => $discovered['userinfo_endpoint'],
                'jwks_uri' => $discovered['jwks_uri'],
            ]);
        }

        if ($protocol === 'saml' && filled($validated['saml_metadata_url'] ?? null)) {
            $metadata = $this->saml->discoverMetadata((string) $validated['saml_metadata_url']);
            $endpoints = array_merge($endpoints, [
                'saml_entity_id' => $validated['saml_entity_id'] ?? $metadata['entity_id'],
                'saml_sso_url' => $validated['saml_sso_url'] ?? $metadata['sso_url'],
                'saml_slo_url' => $validated['saml_slo_url'] ?? $metadata['slo_url'],
                'saml_x509_cert' => $validated['saml_x509_cert'] ?? $metadata['certificate'],
            ]);
            $endpoints['issuer'] = (string) ($endpoints['saml_entity_id'] ?? $endpoints['issuer']);
        }

        $connection = OrganizationSsoConnection::query()->create([
            'organization_id' => $organization->id,
            'name' => $validated['name'],
            'slug' => $slug,
            'protocol' => $protocol,
            'client_id' => $validated['client_id'] ?? (string) ($endpoints['saml_entity_id'] ?? 'saml-'.$slug),
            'client_secret' => $validated['client_secret'] ?? '',
            'scopes' => $validated['scopes'] ?? ['openid', 'profile', 'email'],
            'email_domains' => $this->normalizeDomains($validated['email_domains'] ?? []),
            'attribute_mappings' => $validated['attribute_mappings'] ?? null,
            'role_mappings' => $validated['role_mappings'] ?? null,
            'jit_enabled' => $validated['jit_enabled'] ?? true,
            'enabled' => $validated['enabled'] ?? true,
            ...$endpoints,
        ]);

        return response()->json(['data' => $this->serialize($connection)], 201);
    }

    /**
     * Update an SSO connection.
     *
     * Updates an SSO connection issuer, client, domain, or enabled state.
     */
    public function update(Request $request, Organization $org_id, OrganizationSsoConnection $sso_connection_id): JsonResponse
    {
        $organization = $org_id;
        $ssoConnection = $sso_connection_id;
        $organization = $this->organizationForUser($request, $organization);
        $this->authorizeOrg($request, $organization, OrgPermission::SsoWrite);
        $this->entitlements->assertSso($organization);
        $this->assertConnectionBelongs($organization, $ssoConnection);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'slug' => ['sometimes', 'string', 'max:80', 'alpha_dash', Rule::unique('organization_sso_connections', 'slug')
                ->where('organization_id', $ssoConnection->organization_id)
                ->ignore($ssoConnection->id)],
            'issuer' => ['sometimes', 'url', 'max:500'],
            'client_id' => ['sometimes', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:2000'],
            'scopes' => ['sometimes', 'array'],
            'scopes.*' => ['string', 'max:100'],
            'email_domains' => ['sometimes', 'array'],
            'email_domains.*' => ['string', 'max:255'],
            'enabled' => ['sometimes', 'boolean'],
            'discover' => ['sometimes', 'boolean'],
            'saml_entity_id' => ['nullable', 'string', 'max:512'],
            'saml_sso_url' => ['nullable', 'url', 'max:2048'],
            'saml_slo_url' => ['nullable', 'url', 'max:2048'],
            'saml_x509_cert' => ['nullable', 'string'],
            'saml_metadata_url' => ['nullable', 'url', 'max:2048'],
            'attribute_mappings' => ['sometimes', 'nullable', 'array'],
            'role_mappings' => ['sometimes', 'nullable', 'array'],
            'jit_enabled' => ['sometimes', 'boolean'],
        ]);

        $payload = [];

        foreach ([
            'name', 'slug', 'client_id', 'enabled', 'scopes', 'saml_entity_id', 'saml_sso_url',
            'saml_slo_url', 'saml_x509_cert', 'saml_metadata_url', 'attribute_mappings', 'role_mappings', 'jit_enabled',
        ] as $field) {
            if (array_key_exists($field, $validated)) {
                $payload[$field] = $validated[$field];
            }
        }

        if (array_key_exists('email_domains', $validated)) {
            $payload['email_domains'] = $this->normalizeDomains($validated['email_domains']);
        }

        if (filled($validated['client_secret'] ?? null)) {
            $payload['client_secret'] = $validated['client_secret'];
        }

        if (isset($validated['issuer']) && $ssoConnection->protocol === 'oidc') {
            $issuer = rtrim($validated['issuer'], '/');
            $payload['issuer'] = $issuer;

            if ($validated['discover'] ?? true) {
                $discovered = $this->sso->discover($issuer);
                $payload['issuer'] = $discovered['issuer'];
                $payload['authorization_endpoint'] = $discovered['authorization_endpoint'];
                $payload['token_endpoint'] = $discovered['token_endpoint'];
                $payload['userinfo_endpoint'] = $discovered['userinfo_endpoint'];
                $payload['jwks_uri'] = $discovered['jwks_uri'];
            }
        }

        if (filled($validated['saml_metadata_url'] ?? null)) {
            $metadata = $this->saml->discoverMetadata((string) $validated['saml_metadata_url']);
            $payload['saml_entity_id'] = $payload['saml_entity_id'] ?? $metadata['entity_id'];
            $payload['saml_sso_url'] = $payload['saml_sso_url'] ?? $metadata['sso_url'];
            $payload['saml_slo_url'] = $payload['saml_slo_url'] ?? $metadata['slo_url'];
            $payload['saml_x509_cert'] = $payload['saml_x509_cert'] ?? $metadata['certificate'];
        }

        $ssoConnection->fill($payload)->save();

        return response()->json(['data' => $this->serialize($ssoConnection->fresh() ?? $ssoConnection)]);
    }

    /**
     * Delete an SSO connection.
     *
     * Deletes an enterprise SSO connection from the organization.
     */
    public function destroy(Request $request, Organization $org_id, OrganizationSsoConnection $sso_connection_id): JsonResponse
    {
        $organization = $org_id;
        $ssoConnection = $sso_connection_id;
        $organization = $this->organizationForUser($request, $organization);
        $this->authorizeOrg($request, $organization, OrgPermission::SsoWrite);
        $this->assertConnectionBelongs($organization, $ssoConnection);

        $ssoConnection->delete();

        return response()->json(['message' => __('SSO connection deleted.')]);
    }

    /**
     * Discover SSO configuration.
     *
     * Fetches OIDC discovery metadata for an issuer URL to prefill connection settings.
     */
    public function discover(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'uuid', 'exists:organizations,id'],
            'issuer' => ['required_without:metadata_url', 'nullable', 'url', 'max:500'],
            'metadata_url' => ['required_without:issuer', 'nullable', 'url', 'max:2048'],
        ]);

        $organization = $this->organizationForUser(
            $request,
            Organization::query()->findOrFail($validated['organization_id']),
        );
        $this->authorizeOrg($request, $organization, OrgPermission::SsoWrite);
        $this->entitlements->assertSso($organization);

        if (filled($validated['metadata_url'] ?? null)) {
            return response()->json(['data' => $this->saml->discoverMetadata((string) $validated['metadata_url'])]);
        }

        return response()->json(['data' => $this->sso->discover((string) $validated['issuer'])]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(OrganizationSsoConnection $connection): array
    {
        return [
            'id' => $connection->id,
            'name' => $connection->name,
            'slug' => $connection->slug,
            'protocol' => $connection->protocol,
            'issuer' => $connection->issuer,
            'client_id' => $connection->client_id,
            'has_client_secret' => filled($connection->client_secret),
            'authorization_endpoint' => $connection->authorization_endpoint,
            'token_endpoint' => $connection->token_endpoint,
            'userinfo_endpoint' => $connection->userinfo_endpoint,
            'jwks_uri' => $connection->jwks_uri,
            'scopes' => $connection->scopes ?? ['openid', 'profile', 'email'],
            'email_domains' => $connection->normalizedEmailDomains(),
            'saml_entity_id' => $connection->saml_entity_id,
            'saml_sso_url' => $connection->saml_sso_url,
            'saml_slo_url' => $connection->saml_slo_url,
            'saml_metadata_url' => $connection->saml_metadata_url,
            'has_saml_certificate' => filled($connection->saml_x509_cert),
            'attribute_mappings' => $connection->attribute_mappings,
            'role_mappings' => $connection->role_mappings,
            'jit_enabled' => $connection->jit_enabled,
            'enabled' => $connection->enabled,
            'callback_url' => $connection->protocol === 'saml' ? $this->saml->acsUrl($connection) : $this->sso->callbackUrl($connection),
        ];
    }

    /**
     * @param  list<string>  $domains
     * @return list<string>
     */
    private function normalizeDomains(array $domains): array
    {
        return array_values(array_unique(array_filter(array_map(
            static fn (string $domain): string => strtolower(trim($domain)),
            $domains,
        ))));
    }

    private function assertConnectionBelongs(Organization $organization, OrganizationSsoConnection $connection): void
    {
        if ($connection->organization_id !== $organization->id) {
            abort(404);
        }
    }
}
