<?php

namespace Tests\Feature;

use App\Enums\ApplicationType;
use App\Models\OAuthClient;
use App\Models\OrganizationSsoConnection;
use App\Services\Auth\SsoIdentityService;
use App\Services\Oidc\IdTokenIssuer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class SsoRoleMappingTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBillingPlans();
    }

    public function test_sso_groups_map_to_oidc_role_claims_and_jit_can_be_disabled(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        $organization->subscription()->update(['billing_plan_id' => $this->plan('growth')->id]);
        $client = OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'name' => 'SSO Role App',
            'application_type' => ApplicationType::Spa,
            'redirect_uris' => ['https://app.example.com/callback'],
            'grant_types' => ['authorization_code'],
            'is_confidential' => false,
        ]);
        $connection = OrganizationSsoConnection::query()->create([
            'organization_id' => $organization->id,
            'name' => 'Acme SSO',
            'slug' => 'acme-sso',
            'protocol' => 'oidc',
            'issuer' => 'https://idp.example.com',
            'client_id' => 'client-id',
            'client_secret' => 'secret',
            'authorization_endpoint' => 'https://idp.example.com/auth',
            'token_endpoint' => 'https://idp.example.com/token',
            'userinfo_endpoint' => 'https://idp.example.com/userinfo',
            'email_domains' => ['acme.example'],
            'role_mappings' => ['engineers' => 'admin'],
            'enabled' => true,
            'jit_enabled' => true,
        ]);

        $socialUser = (new SocialiteUser)->setRaw([
            'sub' => 'sso-role-1',
            'email' => 'role-user@acme.example',
            'email_verified' => true,
            'name' => 'Role User',
            'groups' => ['engineers'],
        ])->map([
            'id' => 'sso-role-1',
            'nickname' => 'role-user',
            'name' => 'Role User',
            'email' => 'role-user@acme.example',
            'avatar' => null,
        ]);

        $resolved = app(SsoIdentityService::class)->resolveOrCreateUser($organization, $client, $connection, $socialUser);
        $idToken = app(IdTokenIssuer::class)->issue($organization, $resolved['user'], $client->id, ['openid', 'roles']);
        $claims = app(IdTokenIssuer::class)->verify($organization, $idToken);
        $this->assertContains('admin', $claims['roles']);

        $connection->update(['jit_enabled' => false, 'slug' => 'acme-no-jit']);
        $newUser = (new SocialiteUser)->setRaw([
            'sub' => 'sso-role-2',
            'email' => 'new-user@acme.example',
            'email_verified' => true,
            'name' => 'New User',
        ])->map([
            'id' => 'sso-role-2',
            'nickname' => 'new-user',
            'name' => 'New User',
            'email' => 'new-user@acme.example',
            'avatar' => null,
        ]);

        $this->expectException(ValidationException::class);
        app(SsoIdentityService::class)->resolveOrCreateUser($organization, $client, $connection->fresh(), $newUser);
    }
}
