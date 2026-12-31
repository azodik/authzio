<?php

namespace App\Support\OpenApi;

class ApiResponseExamples
{
    /**
     * @return array<string, mixed>
     */
    public function responseExamples(): array
    {
        $values = new ApiExampleValues;
        $user = $values->user();
        $organization = $values->organization();
        $application = $values->application();
        $member = [
            'id' => '7a2c4e6f-1b3d-4f5a-8c9e-2b4d6f8a1c3e',
            'organization_id' => ApiExampleValues::ORG_ID,
            'user_id' => 1,
            'role_id' => ApiExampleValues::ROLE_ID,
            'role' => $values->role(),
            'user' => $user,
            'status' => 'active',
            'created_at' => '2026-01-15T10:30:00Z',
            'updated_at' => '2026-01-15T10:30:00Z',
        ];
        $applicationList = [
            'organization' => ['id' => ApiExampleValues::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme'],
            'data' => [$application],
            'entitlements' => $values->entitlements(),
        ];
        $ssoConnection = [
            'id' => '6b1d3f5a-7c9e-4b2d-8f1a-3c5e7b9d2f4a',
            'organization_id' => ApiExampleValues::ORG_ID,
            'name' => 'Acme Okta',
            'slug' => 'acme-okta',
            'issuer' => 'https://acme.okta.com',
            'client_id' => 'okta-client-id',
            'scopes' => ['openid', 'email', 'profile'],
            'email_domains' => ['acme.test'],
            'enabled' => true,
            'created_at' => '2026-01-15T10:30:00Z',
            'updated_at' => '2026-01-15T10:30:00Z',
        ];

        return [
            'auth.register' => ['user' => $user],
            'auth.login' => ['user' => $user],
            'auth.socialProviders' => ['providers' => ['google' => true, 'github' => false]],
            'auth.linkedAccounts' => [
                'providers' => ['google' => true, 'github' => false],
                'accounts' => [
                    [
                        'provider' => 'google',
                        'label' => 'Google',
                        'linked' => true,
                        'provider_email' => 'ada@example.com',
                        'can_unlink' => true,
                        'enabled' => '1',
                    ],
                ],
            ],
            'auth.unlinkAccount' => [
                'message' => 'Google disconnected.',
                'accounts' => [
                    [
                        'provider' => 'google',
                        'label' => 'Google',
                        'linked' => false,
                        'provider_email' => null,
                        'can_unlink' => true,
                        'enabled' => '1',
                    ],
                ],
            ],
            'auth.forgotPassword' => [
                'message' => 'If an account exists for that email, we sent password reset instructions.',
            ],
            'auth.resetPassword' => ['message' => 'Your password has been reset. You can sign in now.'],
            'auth.logout' => ['message' => 'Logged out successfully.'],
            'auth.changePassword' => [
                'message' => 'Password updated. Other sessions and API keys have been revoked.',
            ],
            'auth.me' => [
                'user' => $user,
                'locales' => ['en', 'de', 'fr', 'es', 'hi', 'ja'],
                'linked_accounts' => [
                    [
                        'provider' => 'google',
                        'label' => 'Google',
                        'linked' => false,
                        'provider_email' => null,
                        'can_unlink' => true,
                        'enabled' => '1',
                    ],
                ],
                'social_providers' => ['google' => true, 'github' => false],
            ],
            'auth.updatePreferences' => ['user' => $user],
            'auth.uploadAvatar' => ['user' => $user],
            'auth.destroyAvatar' => ['user' => $user],
            'auth.resendConfirmation' => ['message' => 'Confirmation email sent.'],
            'auth.verifyEmail' => ['message' => 'Email verified.', 'user' => $user],
            'mfa.status' => [
                'enabled' => true,
                'confirmed_at' => '2026-01-15T10:30:00Z',
                'recovery_codes_remaining' => 8,
            ],
            'mfa.beginSetup' => [
                'secret' => 'JBSWY3DPEHPK3PXP',
                'otpauth_url' => 'otpauth://totp/Authzio:ada@example.com?secret=JBSWY3DPEHPK3PXP&issuer=Authzio',
                'qr_svg' => '<svg xmlns="http://www.w3.org/2000/svg">...</svg>',
            ],
            'mfa.confirmSetup' => [
                'enabled' => true,
                'recovery_codes' => ['ABCDE-12345', 'FGHIJ-67890'],
                'warning' => 'Store these recovery codes now. They will not be shown again.',
            ],
            'mfa.disable' => ['enabled' => false, 'user' => $user],
            'mfa.regenerateRecoveryCodes' => [
                'recovery_codes' => ['KLMNO-12345', 'PQRST-67890'],
                'warning' => 'Store these recovery codes now. Previous codes no longer work.',
                'recovery_codes_remaining' => 2,
            ],
            'mfa.challenge' => ['user' => $user],
            'workspace.show' => [
                'organizations' => [$organization],
                'organization' => $organization,
                'applications' => [$application],
                'application' => $application,
                'entitlements' => $values->entitlements(),
                'permissions' => ['members.read', 'members.invite', 'applications.read', 'applications.write'],
                'locales' => ['en', 'de', 'fr', 'es', 'hi', 'ja'],
                'domain_root' => 'authzio.test',
                'user_preferences' => ['preferred_locale' => 'en', 'theme' => 'system'],
            ],
            'invitation.index' => [
                'data' => [
                    [
                        'id' => '8c2e4a6b-1d3f-4a5c-9e7b-2d4f6a8c1e3b',
                        'email' => 'ada@example.com',
                        'organization' => $organization,
                        'role' => $values->role(),
                        'expires_at' => '2026-02-01T10:30:00Z',
                        'created_at' => '2026-01-15T10:30:00Z',
                    ],
                ],
            ],
            'invitation.show' => [
                'data' => [
                    'email' => 'ada@example.com',
                    'organization' => $organization,
                    'role' => $values->role(),
                    'expires_at' => '2026-02-01T10:30:00Z',
                    'is_pending' => true,
                ],
            ],
            'invitation.update' => [
                'data' => $member,
                'organization_id' => ApiExampleValues::ORG_ID,
            ],
            'organizations.index' => ['data' => [$organization]],
            'organizations.store' => ['data' => $organization],
            'organizations.show' => ['data' => $organization],
            'organizations.update' => ['data' => $organization],
            'overview.stats' => [
                'data' => [
                    'users' => 24,
                    'organizations' => 1,
                    'applications' => 2,
                    'mfa_enabled_users' => 6,
                ],
            ],
            'overview.analytics' => [
                'data' => [
                    'daily' => [
                        ['date' => '2026-01-14', 'sign_ins' => 12, 'active_users' => 8],
                        ['date' => '2026-01-15', 'sign_ins' => 18, 'active_users' => 11],
                    ],
                    'active_users' => ['dau' => 11, 'wau' => 18, 'mau' => 21],
                ],
            ],
            'member.index' => [
                'organization' => [
                    'id' => ApiExampleValues::ORG_ID,
                    'name' => 'Acme Inc.',
                    'slug' => 'acme',
                    'subdomain' => 'acme',
                    'primary_domain' => 'auth.acme.test',
                ],
                'members' => [$member],
                'invitations' => [],
                'invitation_history' => [],
            ],
            'member.invite' => [
                'data' => [
                    'id' => '8c2e4a6b-1d3f-4a5c-9e7b-2d4f6a8c1e3b',
                    'email' => 'grace@acme.test',
                    'role_id' => ApiExampleValues::ROLE_ID,
                    'organization_id' => ApiExampleValues::ORG_ID,
                    'expires_at' => '2026-02-01T10:30:00Z',
                ],
            ],
            'member.updateRole' => ['data' => $member],
            'member.resendInvitation' => [
                'message' => 'Invitation resent.',
                'data' => [
                    'id' => '8c2e4a6b-1d3f-4a5c-9e7b-2d4f6a8c1e3b',
                    'email' => 'grace@acme.test',
                    'role_id' => ApiExampleValues::ROLE_ID,
                    'organization_id' => ApiExampleValues::ORG_ID,
                ],
            ],
            'member.revokeInvitation' => ['message' => 'Invitation revoked.'],
            'member.destroy' => ['message' => 'Member removed.'],
            'role.index' => [
                'data' => [$values->role()],
                'permissions' => [
                    ['id' => 1, 'slug' => 'members.read', 'name' => 'View members', 'group' => 'members', 'description' => 'View organization members and invitations.'],
                ],
                'groups' => [
                    ['slug' => 'members', 'name' => 'Members'],
                ],
            ],
            'role.store' => ['data' => $values->role()],
            'role.update' => ['data' => $values->role()],
            'role.destroy' => ['message' => 'Role deleted.'],
            'endUser.index' => [
                'data' => [
                    [
                        'id' => 101,
                        'uuid' => 'd1e2f3a4-b5c6-4d7e-8f9a-0b1c2d3e4f5a',
                        'name' => 'Grace Hopper',
                        'email' => 'grace@acme.test',
                        'email_verified_at' => '2026-01-10T09:00:00Z',
                        'is_active' => true,
                        'preferred_locale' => 'en',
                        'last_login_at' => '2026-01-15T09:45:00Z',
                        'last_seen_at' => '2026-01-15T09:45:00Z',
                        'created_at' => '2026-01-10T09:00:00Z',
                        'applications' => [
                            [
                                'id' => ApiExampleValues::CLIENT_ID,
                                'name' => 'Acme Dashboard',
                                'application_type' => 'web',
                                'last_login_at' => '2026-01-15T09:45:00Z',
                                'last_seen_at' => '2026-01-15T09:45:00Z',
                                'sign_in_count' => 12,
                            ],
                        ],
                    ],
                ],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 25,
                    'total' => 1,
                    'from' => 1,
                    'to' => 1,
                ],
                'links' => [
                    'first' => 'http://127.0.0.1:8000/api/v1/organizations/'.ApiExampleValues::ORG_ID.'/end-users?page=1',
                    'last' => 'http://127.0.0.1:8000/api/v1/organizations/'.ApiExampleValues::ORG_ID.'/end-users?page=1',
                    'prev' => null,
                    'next' => null,
                ],
            ],
            'endUser.store' => [
                'data' => [
                    'id' => 101,
                    'uuid' => 'd1e2f3a4-b5c6-4d7e-8f9a-0b1c2d3e4f5a',
                    'name' => 'Grace Hopper',
                    'email' => 'grace@acme.test',
                    'email_verified_at' => '2026-01-15T10:30:00Z',
                    'is_active' => true,
                    'preferred_locale' => 'en',
                    'last_login_at' => null,
                    'last_seen_at' => '2026-01-15T10:30:00Z',
                    'created_at' => '2026-01-15T10:30:00Z',
                    'applications' => [
                        [
                            'id' => ApiExampleValues::CLIENT_ID,
                            'name' => 'Acme Dashboard',
                            'application_type' => 'web',
                            'last_login_at' => null,
                            'last_seen_at' => '2026-01-15T10:30:00Z',
                            'sign_in_count' => 0,
                        ],
                    ],
                ],
                'message' => 'End user created.',
            ],
            'endUser.update' => [
                'data' => [
                    'id' => 101,
                    'uuid' => 'd1e2f3a4-b5c6-4d7e-8f9a-0b1c2d3e4f5a',
                    'name' => 'Grace Hopper',
                    'email' => 'grace@acme.test',
                    'email_verified_at' => '2026-01-15T10:30:00Z',
                    'is_active' => false,
                    'preferred_locale' => 'en',
                    'last_login_at' => null,
                    'last_seen_at' => '2026-01-15T10:30:00Z',
                    'created_at' => '2026-01-15T10:30:00Z',
                    'applications' => [],
                ],
                'message' => 'End user updated.',
            ],
            'endUser.password' => [
                'message' => 'End-user password updated. Existing sessions for this application were revoked.',
            ],
            'endUser.destroy' => [
                'message' => 'End user removed from the application.',
            ],
            'endUser.import' => [
                'data' => [
                    'created' => 2,
                    'updated' => 1,
                    'failed' => 1,
                    'errors' => [
                        [
                            'row' => 3,
                            'email' => 'invalid-email',
                            'errors' => ['The email field must be a valid email address.'],
                        ],
                    ],
                ],
                'message' => 'Import completed.',
            ],
            'usage.show' => [
                'data' => [
                    'period' => [
                        'month' => '2026-01',
                        'start' => '2026-01-01',
                        'end' => '2026-01-31',
                        'days' => 30,
                    ],
                    'plan' => [
                        'slug' => 'growth',
                        'name' => 'Growth',
                        'application_limit' => null,
                        'email_daily_limit' => 500,
                        'email_monthly_limit' => 10000,
                    ],
                    'usage' => [
                        'mau' => 1240,
                        'authentications' => 8210,
                        'users_created' => 84,
                        'tokens_issued' => 7320,
                        'api_requests' => 15432,
                        'billable_api_requests' => 14208,
                        'error_requests' => 45,
                        'error_rate' => 0.29,
                        'average_latency_ms' => 42,
                    ],
                    'daily' => [
                        [
                            'date' => '2026-01-14',
                            'active_users' => 8,
                            'authentications' => 12,
                            'api_requests' => 430,
                            'api_errors' => 1,
                        ],
                    ],
                    'top_applications' => [
                        [
                            'id' => ApiExampleValues::CLIENT_ID,
                            'name' => 'Acme Dashboard',
                            'requests' => 9800,
                        ],
                    ],
                    'top_endpoints' => [
                        [
                            'method' => 'GET',
                            'endpoint' => 'api/v1/organizations/{org_id}/metrics',
                            'requests' => 2900,
                            'errors' => 12,
                            'average_latency_ms' => 38,
                        ],
                    ],
                ],
            ],
            'usage.requests' => [
                'data' => [
                    [
                        'id' => 'f1d2c3b4-a5e6-4f70-8a9b-0c1d2e3f4a5b',
                        'request_id' => 'req_abc123',
                        'method' => 'GET',
                        'path' => '/api/v1/organizations/'.ApiExampleValues::ORG_ID.'/metrics',
                        'route' => 'generated::abc',
                        'status_code' => 200,
                        'billable' => true,
                        'latency_ms' => 38,
                        'response_bytes' => 512,
                        'application' => [
                            'id' => ApiExampleValues::CLIENT_ID,
                            'name' => 'Acme Dashboard',
                        ],
                        'api_key_id' => 42,
                        'user' => [
                            'id' => 1,
                            'uuid' => 'd1e2f3a4-b5c6-4d7e-8f9a-0b1c2d3e4f5a',
                            'name' => 'Ada Lovelace',
                            'email' => 'ada@example.com',
                        ],
                        'ip_address' => '203.0.113.10',
                        'user_agent' => 'Authzio-SDK/1.0',
                        'occurred_at' => '2026-01-15T10:30:00Z',
                    ],
                ],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => 25,
                    'total' => 1,
                    'from' => 1,
                    'to' => 1,
                ],
                'links' => [
                    'first' => 'http://127.0.0.1:8000/api/v1/organizations/'.ApiExampleValues::ORG_ID.'/usage/requests?page=1',
                    'last' => 'http://127.0.0.1:8000/api/v1/organizations/'.ApiExampleValues::ORG_ID.'/usage/requests?page=1',
                    'prev' => null,
                    'next' => null,
                ],
                'filters' => [
                    'date_from' => '2026-01-01',
                ],
            ],
            'applications.index' => $applicationList,
            'applications.store' => [
                'data' => $application,
                'client_id' => ApiExampleValues::CLIENT_ID,
                'client_secret' => 'secret_once_shown_here',
                'warning' => 'Copy the client secret now. It will not be shown again.',
            ],
            'applications.show' => $applicationList,
            'applications.update' => [
                'data' => $application,
                'preview_url' => 'http://127.0.0.1:8000/preview/org/'.ApiExampleValues::ORG_ID.'/apps/'.ApiExampleValues::CLIENT_ID,
            ],
            'oAuthClient.rotateSecret' => [
                'data' => $application,
                'client_id' => ApiExampleValues::CLIENT_ID,
                'client_secret' => 'new_secret_once_shown_here',
                'warning' => 'Copy the new client secret now. It will not be shown again. Existing tokens were revoked.',
            ],
            'oAuthClient.uploadLogo' => [
                'data' => $application,
                'preview_url' => 'http://127.0.0.1:8000/preview/org/'.ApiExampleValues::ORG_ID.'/apps/'.ApiExampleValues::CLIENT_ID,
            ],
            'oAuthClient.destroyLogo' => [
                'data' => $application,
                'preview_url' => 'http://127.0.0.1:8000/preview/org/'.ApiExampleValues::ORG_ID.'/apps/'.ApiExampleValues::CLIENT_ID,
            ],
            'applications.destroy' => ['message' => 'OAuth client revoked successfully.'],
            'domain.index' => [
                'organization' => [
                    'id' => ApiExampleValues::ORG_ID,
                    'name' => 'Acme Inc.',
                    'slug' => 'acme',
                    'subdomain' => 'acme',
                    'primary_domain' => 'auth.acme.test',
                ],
                'root_domain' => 'authzio.test',
                'cname_target' => 'cname.authzio.test',
                'platform_cname_target' => 'platform.authzio.test',
                'cloudflare_saas' => false,
                'data' => [
                    [
                        'id' => '1a2b3c4d-5e6f-4a7b-8c9d-0e1f2a3b4c5d',
                        'host' => 'auth.acme.test',
                        'verified_at' => null,
                        'verification_token' => 'authzio-verify=abc123',
                    ],
                ],
            ],
            'domain.store' => [
                'data' => [
                    'id' => '1a2b3c4d-5e6f-4a7b-8c9d-0e1f2a3b4c5d',
                    'host' => 'auth.acme.test',
                    'verified_at' => null,
                    'verification_token' => 'authzio-verify=abc123',
                ],
                'instructions' => [
                    'dns' => [
                        ['type' => 'CNAME', 'name' => 'auth.acme.test', 'value' => 'cname.authzio.test'],
                    ],
                    'steps' => ['Add the DNS records above at your domain provider.'],
                ],
            ],
            'domain.verify' => [
                'data' => [
                    'id' => '1a2b3c4d-5e6f-4a7b-8c9d-0e1f2a3b4c5d',
                    'host' => 'auth.acme.test',
                    'verified_at' => '2026-01-15T11:00:00Z',
                ],
            ],
            'domain.destroy' => ['message' => 'Domain removed.'],
            'emailTemplate.index' => [
                'organization' => ['id' => ApiExampleValues::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme'],
                'data' => [
                    [
                        'slug' => 'welcome',
                        'name' => 'Welcome email',
                        'subject' => 'Welcome to {{ app_name }}',
                        'is_active' => true,
                    ],
                ],
                'entitlements' => $values->entitlements(),
                'variables' => ['welcome' => ['app_name', 'user_name']],
            ],
            'emailTemplate.preview' => [
                'data' => [
                    'subject' => 'Welcome to Acme',
                    'html' => '<p>Welcome Ada!</p>',
                    'text' => 'Welcome Ada!',
                ],
            ],
            'emailTemplate.update' => [
                'data' => [
                    'slug' => 'welcome',
                    'subject' => 'Welcome to {{ app_name }}',
                    'body_html' => '<p>Welcome {{ user_name }}!</p>',
                    'body_text' => 'Welcome {{ user_name }}!',
                    'is_active' => true,
                ],
                'preview' => ['subject' => 'Welcome to Acme', 'html' => '<p>Welcome Ada!</p>', 'text' => 'Welcome Ada!'],
            ],
            'emailProvider.show' => [
                'entitlements' => [
                    'allows_custom_email_provider' => true,
                    'email_daily_limit' => 500,
                    'email_monthly_limit' => 10000,
                ],
                'data' => [
                    'driver' => 'smtp',
                    'from_address' => 'no-reply@acme.test',
                    'from_name' => 'Acme',
                    'is_active' => true,
                    'last_error' => null,
                ],
            ],
            'emailProvider.upsert' => ['message' => 'Email provider saved.', 'id' => '2b3c4d5e-6f7a-4b8c-9d0e-1f2a3b4c5d6e'],
            'emailProvider.test' => ['message' => 'Test email sent to ada@example.com.'],
            'billing.show' => [
                'organization' => ['id' => ApiExampleValues::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme', 'billing_email' => 'billing@acme.test'],
                'data' => [
                    'plan' => ['slug' => 'growth', 'name' => 'Growth', 'mau_limit' => 5000],
                    'subscription' => ['status' => 'active', 'current_period_end' => '2026-02-15T00:00:00Z'],
                    'usage' => ['mau' => 1240, 'limit' => 5000],
                ],
            ],
            'billing.checkout' => [
                'checkout_url' => 'https://checkout.dodopayments.com/session/abc123',
                'session_id' => 'session_abc123',
                'mode' => 'checkout',
            ],
            'billing.previewChange' => [
                'data' => [
                    'plan_slug' => 'scale',
                    'amount_due' => 4900,
                    'currency' => 'USD',
                    'proration' => true,
                ],
            ],
            'billing.invoices' => [
                'data' => [
                    [
                        'id' => 'pay_abc123',
                        'amount' => 4900,
                        'currency' => 'USD',
                        'status' => 'paid',
                        'paid_at' => '2026-01-15T00:00:00Z',
                        'invoice_url' => 'https://example.test/invoices/pay_abc123.pdf',
                    ],
                ],
            ],
            'oidcSettings.show' => [
                'organization' => ['id' => ApiExampleValues::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme', 'subdomain' => 'acme', 'primary_domain' => 'auth.acme.test'],
                'entitlements' => $values->entitlements(),
                'issuer' => 'https://acme.authzio.test',
                'endpoints' => [
                    'issuer' => 'https://acme.authzio.test',
                    'authorization_endpoint' => 'https://acme.authzio.test/oauth/authorize',
                    'token_endpoint' => 'https://acme.authzio.test/api/oauth/token',
                    'userinfo_endpoint' => 'https://acme.authzio.test/api/oauth/userinfo',
                    'jwks_uri' => 'https://acme.authzio.test/api/oauth/jwks',
                ],
                'discovery_url' => 'https://acme.authzio.test/.well-known/openid-configuration',
            ],
            'oidcSettings.storeSigningKey' => [
                'message' => 'New RS256 signing key activated.',
                'key' => ['id' => 12, 'kid' => 'key-2026-01', 'alg' => 'RS256', 'is_active' => true, 'is_custom' => false, 'public_jwk' => ['kty' => 'RSA', 'kid' => 'key-2026-01']],
                'keys' => [],
            ],
            'socialProvider.index' => [
                'organization' => ['id' => ApiExampleValues::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme'],
                'entitlements' => $values->entitlements(),
                'data' => [
                    ['provider' => 'google', 'label' => 'Google', 'configured' => true, 'enabled' => true],
                ],
            ],
            'socialProvider.upsert' => [
                'data' => [
                    'provider' => 'google',
                    'label' => 'Google',
                    'configured' => true,
                    'enabled' => true,
                ],
            ],
            'ssoConnection.index' => [
                'organization' => ['id' => ApiExampleValues::ORG_ID, 'name' => 'Acme Inc.', 'slug' => 'acme'],
                'entitlements' => $values->entitlements(),
                'data' => [$ssoConnection],
            ],
            'ssoConnection.store' => ['data' => $ssoConnection],
            'ssoConnection.update' => ['data' => $ssoConnection],
            'ssoConnection.destroy' => ['message' => 'SSO connection deleted.'],
            'ssoConnection.discover' => [
                'data' => [
                    'issuer' => 'https://acme.okta.com',
                    'authorization_endpoint' => 'https://acme.okta.com/oauth2/default/v1/authorize',
                    'token_endpoint' => 'https://acme.okta.com/oauth2/default/v1/token',
                    'userinfo_endpoint' => 'https://acme.okta.com/oauth2/default/v1/userinfo',
                    'jwks_uri' => 'https://acme.okta.com/oauth2/default/v1/keys',
                ],
            ],
            'apiKey.index' => [
                'data' => [
                    [
                        'id' => 42,
                        'name' => 'CI deployment',
                        'scope' => 'organization',
                        'access' => 'read_write',
                        'application_id' => null,
                        'abilities' => ['api:org:'.ApiExampleValues::ORG_ID, 'api:write'],
                        'last_used_at' => '2026-01-15T10:30:00Z',
                        'expires_at' => '2026-12-31T23:59:59Z',
                        'created_at' => '2026-01-15T10:30:00Z',
                    ],
                ],
            ],
            'apiKey.store' => [
                'data' => [
                    'id' => 42,
                    'name' => 'CI deployment',
                    'scope' => 'organization',
                    'access' => 'read_write',
                    'application_id' => null,
                    'abilities' => ['api:org:'.ApiExampleValues::ORG_ID, 'api:write'],
                    'last_used_at' => null,
                    'expires_at' => '2026-12-31T23:59:59Z',
                    'created_at' => '2026-01-15T10:30:00Z',
                ],
                'token' => '42|azk_abcdefghijklmnopqrstuvwxyz1234567890',
                'warning' => 'Store this token now. It will not be shown again.',
            ],
            'apiKey.rotate' => [
                'data' => [
                    'id' => 43,
                    'name' => 'CI deployment',
                    'scope' => 'organization',
                    'access' => 'read_write',
                    'application_id' => null,
                    'abilities' => ['api:org:'.ApiExampleValues::ORG_ID, 'api:write'],
                    'last_used_at' => null,
                    'expires_at' => '2026-12-31T23:59:59Z',
                    'created_at' => '2026-01-15T10:30:00Z',
                ],
                'token' => '43|azk_abcdefghijklmnopqrstuvwxyz1234567890',
                'warning' => 'Store this token now. The previous key has been revoked.',
            ],
            'apiKey.destroy' => ['message' => 'API key revoked.'],
            'auditLog.index' => [
                'data' => [
                    [
                        'id' => 501,
                        'action' => 'oauth_client.created',
                        'actor' => ['id' => 1, 'name' => 'Ada Lovelace', 'email' => 'ada@example.com'],
                        'resource_type' => 'App\\Models\\OAuthClient',
                        'resource_id' => ApiExampleValues::CLIENT_ID,
                        'created_at' => '2026-01-15T10:30:00Z',
                    ],
                ],
                'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 25, 'total' => 1],
                'links' => [
                    'first' => 'http://127.0.0.1:8000/api/v1/organizations/'.ApiExampleValues::ORG_ID.'/audit-logs?page=1',
                    'last' => 'http://127.0.0.1:8000/api/v1/organizations/'.ApiExampleValues::ORG_ID.'/audit-logs?page=1',
                    'prev' => null,
                    'next' => null,
                ],
                'filters' => [],
            ],
            'meta.show' => [
                'name' => 'Authzio',
                'version' => '0.0.3',
                'build' => 'local',
                'commit' => 'abc1234',
                'display' => 'Authzio 0.0.3',
            ],
            'locale.show' => [
                'locale' => 'en',
                'messages' => ['Sign in' => 'Sign in', 'Email' => 'Email'],
            ],
            'dodoWebhook' => ['received' => true],
            'oauth.token' => [
                'access_token' => 'authz_oat_abc123',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
                'refresh_token' => 'authz_ort_def456',
                'scope' => 'openid email profile',
            ],
            'oauth.userinfo' => [
                'sub' => 'd1e2f3a4-b5c6-4d7e-8f9a-0b1c2d3e4f5a',
                'email' => 'grace@acme.test',
                'email_verified' => true,
                'name' => 'Grace Hopper',
            ],
            'oauth.revoke' => [],
            'oauth.introspect' => [
                'active' => true,
                'scope' => 'openid email profile',
                'client_id' => ApiExampleValues::CLIENT_ID,
                'token_type' => 'Bearer',
                'exp' => 1768473000,
                'iat' => 1768470000,
                'sub' => 'd1e2f3a4-b5c6-4d7e-8f9a-0b1c2d3e4f5a',
                'username' => 'grace@acme.test',
            ],
        ];
    }
}
