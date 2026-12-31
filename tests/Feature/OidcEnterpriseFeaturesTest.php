<?php

namespace Tests\Feature;

use App\Enums\ApplicationType;
use App\Models\OAuthAccessToken;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Models\OrganizationSsoConnection;
use App\Services\Oidc\AuthorizationService;
use App\Services\Oidc\DpopService;
use App\Services\Oidc\IdTokenIssuer;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesBillingFixtures;
use Tests\TestCase;

class OidcEnterpriseFeaturesTest extends TestCase
{
    use CreatesBillingFixtures;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBillingPlans();
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    private function pkce(): array
    {
        $verifier = Str::random(64);

        return [
            'verifier' => $verifier,
            'challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        ];
    }

    private function confidentialClient(Organization $organization, array $overrides = []): array
    {
        $secret = 'secret-'.Str::random(12);

        $client = OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'name' => 'OIDC Test App',
            'application_type' => ApplicationType::Web,
            'redirect_uris' => ['https://app.example.com/callback'],
            'post_logout_redirect_uris' => ['https://app.example.com/logged-out'],
            'grant_types' => ['authorization_code', 'refresh_token', 'client_credentials'],
            'is_confidential' => true,
            'secret' => Hash::make($secret),
            'login_methods' => [
                'password' => true,
                'google' => false,
                'github' => false,
                'passkey' => false,
                'email_otp' => false,
                'sync_profile' => true,
                'require_verified_email' => false,
                'allow_unverified_email_with_otp' => false,
            ],
            ...$overrides,
        ]);

        return [$client, $secret];
    }

    public function test_id_token_and_userinfo_include_roles_groups_and_custom_claims(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        [$client] = $this->confidentialClient($organization, [
            'allowed_scopes' => ['openid', 'profile', 'email', 'roles', 'groups'],
            'claims' => [
                'organization_slug' => '@organization.slug',
                'email_alias' => '@user.email',
                'roles_copy' => '@roles',
            ],
        ]);

        $pkce = $this->pkce();
        $scopes = ['openid', 'profile', 'email', 'roles', 'groups'];
        $code = app(AuthorizationService::class)->createAuthorizationCode(
            $client,
            $user,
            $scopes,
            'https://app.example.com/callback',
            'nonce-123',
            $pkce['challenge'],
            'S256',
        );

        $tokens = $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/token', [
                'grant_type' => 'authorization_code',
                'client_id' => $client->id,
                'client_secret' => '',
                'code' => $code->id,
                'redirect_uri' => 'https://app.example.com/callback',
                'code_verifier' => $pkce['verifier'],
            ]);

        // Confidential client requires secret; obtain one through a new client below.
        $tokens->assertStatus(400);

        [$client, $secret] = $this->confidentialClient($organization, [
            'allowed_scopes' => ['openid', 'profile', 'email', 'roles', 'groups'],
            'claims' => [
                'organization_slug' => '@organization.slug',
                'email_alias' => '@user.email',
                'roles_copy' => '@roles',
            ],
        ]);
        $code = app(AuthorizationService::class)->createAuthorizationCode(
            $client,
            $user,
            $scopes,
            'https://app.example.com/callback',
            'nonce-123',
            $pkce['challenge'],
            'S256',
        );

        $tokens = $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/token', [
                'grant_type' => 'authorization_code',
                'client_id' => $client->id,
                'client_secret' => $secret,
                'code' => $code->id,
                'redirect_uri' => 'https://app.example.com/callback',
                'code_verifier' => $pkce['verifier'],
            ])->assertOk();

        $claims = app(IdTokenIssuer::class)->verify($organization, (string) $tokens->json('id_token'));
        $this->assertSame($user->uuid, $claims['sub']);
        $this->assertSame('nonce-123', $claims['nonce']);
        $this->assertSame(['owner'], $claims['roles']);
        $this->assertSame(['owner'], $claims['groups']);
        $this->assertSame($organization->slug, $claims['organization_slug']);
        $this->assertSame($user->email, $claims['email_alias']);
        $this->assertNotEmpty($claims['preferred_username']);
        $this->assertArrayHasKey('updated_at', $claims);

        $this->withHeaders([
            'X-Authzio-Organization' => $organization->id,
            'Authorization' => 'Bearer '.$tokens->json('access_token'),
        ])->getJson('/api/oauth/userinfo')
            ->assertOk()
            ->assertJsonPath('roles.0', 'owner')
            ->assertJsonPath('organization_slug', $organization->slug);
    }

    public function test_dynamic_client_registration_par_and_authorize_flow(): void
    {
        [, $organization] = $this->createOwnerWithOrganization();
        $organization->update(['settings' => ['dynamic_registration_enabled' => true]]);

        $registered = $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/register', [
                'client_name' => 'Dynamic App',
                'redirect_uris' => ['https://dynamic.example.com/cb'],
                'grant_types' => ['authorization_code', 'refresh_token'],
                'token_endpoint_auth_method' => 'client_secret_basic',
                'scope' => 'openid profile email',
            ])->assertCreated();

        $clientId = (string) $registered->json('client_id');
        $clientSecret = (string) $registered->json('client_secret');
        $this->assertDatabaseHas('oauth_clients', ['id' => $clientId, 'is_dynamic' => true]);

        $pkce = $this->pkce();
        $params = [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => 'https://dynamic.example.com/cb',
            'response_type' => 'code',
            'scope' => 'openid profile',
            'state' => 'par-state',
            'code_challenge' => $pkce['challenge'],
            'code_challenge_method' => 'S256',
        ];

        $par = $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/par', $params)
            ->assertCreated()
            ->assertJsonStructure(['request_uri', 'expires_in']);

        $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->get('/oauth/authorize?'.http_build_query([
                'client_id' => $clientId,
                'request_uri' => $par->json('request_uri'),
            ]))
            ->assertOk()
            ->assertSee('Dynamic App', false);
    }

    public function test_device_authorization_flow_issues_token_after_user_approval(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        [$client, $secret] = $this->confidentialClient($organization, [
            'allowed_scopes' => ['openid', 'profile'],
        ]);

        $auth = $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/device/authorize', [
                'client_id' => $client->id,
                'client_secret' => $secret,
                'scope' => 'openid profile',
            ])->assertOk();

        $userCode = (string) $auth->json('user_code');
        $deviceCode = (string) $auth->json('device_code');

        $this->actingAs($user)
            ->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/oauth/device', ['user_code' => $userCode, 'action' => 'approve'])
            ->assertOk()
            ->assertJsonPath('status', 'approved');

        $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:device_code',
                'client_id' => $client->id,
                'client_secret' => $secret,
                'device_code' => $deviceCode,
            ])->assertOk()
            ->assertJsonStructure(['access_token', 'token_type']);
    }

    public function test_token_exchange_and_dpop_binding_work(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        [$client, $secret] = $this->confidentialClient($organization, [
            'allowed_scopes' => ['openid', 'profile'],
            'dpop_required' => true,
        ]);

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->assertNotFalse($key);
        openssl_pkey_export($key, $pem);
        $details = openssl_pkey_get_details($key);
        $this->assertIsArray($details);
        $rsa = $details['rsa'];
        $encode = static fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $jwk = [
            'kty' => 'RSA',
            'alg' => 'RS256',
            'n' => $encode($rsa['n']),
            'e' => $encode($rsa['e']),
        ];
        $jkt = app(DpopService::class)->thumbprint($jwk);

        $makeProof = function (string $method, string $url) use ($pem, $jwk): string {
            return JWT::encode([
                'htm' => $method,
                'htu' => $url,
                'iat' => time(),
                'jti' => Str::random(16),
            ], $pem, 'RS256', null, ['typ' => 'dpop+jwt', 'jwk' => $jwk]);
        };

        $tokenUrl = 'http://localhost/api/oauth/token';
        $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/token', [
                'grant_type' => 'client_credentials',
                'client_id' => $client->id,
                'client_secret' => $secret,
            ])->assertStatus(400)
            ->assertJsonPath('error', 'invalid_dpop_proof');

        $tokens = $this->withHeaders([
            'X-Authzio-Organization' => $organization->id,
            'DPoP' => $makeProof('POST', $tokenUrl),
        ])->postJson('/api/oauth/token', [
            'grant_type' => 'client_credentials',
            'client_id' => $client->id,
            'client_secret' => $secret,
        ])->assertOk();

        $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->postJson('/api/oauth/introspect', ['token' => $tokens->json('access_token')])
            ->assertOk()
            ->assertJsonPath('cnf.jkt', $jkt);

        $subject = OAuthAccessToken::query()->create([
            'id' => Str::random(80),
            'user_id' => $user->id,
            'client_id' => $client->id,
            'name' => 'authorization_code',
            'scopes' => ['openid', 'profile'],
            'revoked' => false,
            'expires_at' => now()->addHour(),
        ]);

        $this->withHeaders([
            'X-Authzio-Organization' => $organization->id,
            'DPoP' => $makeProof('POST', $tokenUrl),
        ])->postJson('/api/oauth/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:token-exchange',
            'client_id' => $client->id,
            'client_secret' => $secret,
            'subject_token' => $subject->id,
            'subject_token_type' => 'urn:ietf:params:oauth:token-type:access_token',
            'scope' => 'openid',
        ])->assertOk()
            ->assertJsonPath('token_type', 'Bearer');
    }

    public function test_saml_sso_connection_and_authn_request_redirect(): void
    {
        [$user, $organization] = $this->createOwnerWithOrganization();
        $organization->subscription()->update(['billing_plan_id' => $this->plan('growth')->id]);
        $client = OAuthClient::query()->create([
            'organization_id' => $organization->id,
            'name' => 'SAML App',
            'application_type' => ApplicationType::Spa,
            'redirect_uris' => ['https://app.example.com/callback'],
            'grant_types' => ['authorization_code'],
            'is_confidential' => false,
        ]);

        $connection = OrganizationSsoConnection::query()->create([
            'organization_id' => $organization->id,
            'name' => 'Acme SAML',
            'slug' => 'acme-saml',
            'protocol' => 'saml',
            'issuer' => 'https://idp.acme.example',
            'client_id' => 'https://idp.acme.example',
            'client_secret' => '',
            'saml_entity_id' => 'https://idp.acme.example',
            'saml_sso_url' => 'https://idp.acme.example/sso',
            'saml_x509_cert' => 'certificate-placeholder',
            'email_domains' => ['acme.example'],
            'enabled' => true,
        ]);

        $pkce = $this->pkce();
        $query = [
            'client_id' => $client->id,
            'redirect_uri' => 'https://app.example.com/callback',
            'response_type' => 'code',
            'scope' => 'openid',
            'state' => 'saml-state',
            'code_challenge' => $pkce['challenge'],
            'code_challenge_method' => 'S256',
        ];

        $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->get('/oauth/sso/'.$connection->id.'/metadata')
            ->assertOk()
            ->assertSee('EntityDescriptor', false);

        $redirect = $this->withHeaders(['X-Authzio-Organization' => $organization->id])
            ->get('/oauth/sso/'.$connection->id.'/redirect?'.http_build_query($query))
            ->assertRedirect();
        $this->assertStringContainsString('SAMLRequest=', (string) $redirect->headers->get('Location'));
    }
}
