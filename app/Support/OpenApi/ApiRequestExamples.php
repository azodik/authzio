<?php

namespace App\Support\OpenApi;

class ApiRequestExamples
{
    /**
     * @return array<string, mixed>
     */
    public function requestExamples(): array
    {
        return [
            'auth.register' => [
                'name' => 'Ada Lovelace',
                'email' => 'ada@example.com',
                'password' => 'CorrectHorseBattery1!',
                'password_confirmation' => 'CorrectHorseBattery1!',
                'accepted_terms' => true,
            ],
            'auth.login' => [
                'email' => 'ada@example.com',
                'password' => 'CorrectHorseBattery1!',
                'remember' => true,
            ],
            'auth.forgotPassword' => ['email' => 'ada@example.com'],
            'auth.resetPassword' => [
                'token' => 'a1b2c3d4e5f6',
                'email' => 'ada@example.com',
                'password' => 'NewSecurePassword1!',
                'password_confirmation' => 'NewSecurePassword1!',
            ],
            'auth.verifyEmail' => ['code' => '123456'],
            'auth.updatePreferences' => ['preferred_locale' => 'en', 'theme' => 'system'],
            'auth.changePassword' => [
                'current_password' => 'CorrectHorseBattery1!',
                'password' => 'NewSecurePassword2!',
                'password_confirmation' => 'NewSecurePassword2!',
            ],
            'endUser.store' => [
                'name' => 'Grace Hopper',
                'email' => 'grace@acme.test',
                'password' => 'CorrectHorseBattery1!',
                'email_verified' => true,
                'is_active' => true,
            ],
            'endUser.update' => [
                'name' => 'Grace Hopper',
                'is_active' => false,
                'email_verified' => true,
            ],
            'endUser.password' => [
                'password' => 'NewSecurePassword2!',
            ],
            'endUser.import' => [
                'users' => [
                    [
                        'name' => 'Grace Hopper',
                        'email' => 'grace@acme.test',
                        'password' => 'CorrectHorseBattery1!',
                        'is_active' => true,
                        'email_verified' => true,
                    ],
                    [
                        'name' => 'Alan Turing',
                        'email' => 'alan@acme.test',
                        'is_active' => true,
                        'email_verified' => false,
                    ],
                ],
            ],
            'mfa.challenge' => ['code' => '123456'],
            'mfa.confirmSetup' => ['code' => '123456'],
            'mfa.disable' => ['code' => '123456'],
            'mfa.regenerateRecoveryCodes' => ['code' => '123456'],
            'organizations.store' => [
                'name' => 'Acme Inc.',
                'slug' => 'acme',
                'billing_email' => 'billing@acme.test',
            ],
            'applications.store' => [
                'name' => 'Acme Dashboard',
                'application_type' => 'web',
                'description' => 'Customer portal',
                'redirect_uris' => ['https://app.acme.test/auth/callback'],
                'grant_types' => ['authorization_code', 'refresh_token'],
                'is_confidential' => true,
                'is_first_party' => true,
            ],
            'applications.update' => [
                'name' => 'Acme Dashboard',
                'description' => 'Customer portal',
                'redirect_uris' => ['https://app.acme.test/auth/callback'],
                'primary_color' => '#0F766E',
                'background_color' => '#F4F7F6',
                'login_background_image_url' => null,
                'login_headline' => 'Welcome back',
                'login_description' => 'Sign in to continue to Acme.',
                'login_button_label' => 'Continue',
                'show_signup_link' => true,
                'show_forgot_password_link' => true,
                'default_locale' => 'en',
                'allow_locale_switch' => true,
                'allow_theme_switch' => true,
                'login_layout' => 'centered',
                'login_theme' => 'light',
                'login_theme_preset' => 'azodik',
                'password_policy' => [
                    'min_length' => 12,
                    'require_mixed_case' => true,
                    'require_numbers' => true,
                    'require_symbols' => true,
                ],
                'security_policy' => [
                    'mfa_required' => false,
                    'session_lifetime_minutes' => 120,
                    'single_device' => false,
                ],
                'login_methods' => [
                    'password' => true,
                    'passkey' => true,
                    'email_otp' => true,
                ],
                'terms_url' => 'https://acme.test/terms',
                'privacy_url' => 'https://acme.test/privacy',
                'require_legal_accept' => true,
            ],
            'member.invite' => ['email' => 'grace@acme.test', 'role_id' => ApiExampleValues::ROLE_ID],
            'member.updateRole' => ['role_id' => ApiExampleValues::ROLE_ID],
            'roles.store' => [
                'name' => 'Support',
                'description' => 'Read-only support agents',
                'permissions' => ['members.read', 'audit_logs.read'],
            ],
            'roles.update' => [
                'name' => 'Support lead',
                'description' => 'Support agents with invitation permissions',
                'permissions' => ['members.read', 'members.invite', 'audit_logs.read'],
            ],
            'domain.store' => [
                'organization_id' => ApiExampleValues::ORG_ID,
                'host' => 'auth.acme.test',
            ],
            'organizations.update' => [
                'subdomain' => 'acme',
            ],
            'invitation.update' => [
                'status' => 'accepted',
            ],
            'emailProvider.upsert' => [
                'driver' => 'smtp',
                'from_address' => 'no-reply@acme.test',
                'from_name' => 'Acme',
                'is_active' => true,
                'credentials' => [
                    'host' => 'smtp.postmarkapp.com',
                    'port' => 587,
                    'username' => 'smtp-username',
                    'password' => 'smtp-password',
                    'encryption' => 'tls',
                ],
            ],
            'emailTemplate.update' => [
                'subject' => 'Welcome to {{ app_name }}',
                'body_html' => '<p>Welcome {{ user_name }}!</p>',
                'body_text' => 'Welcome {{ user_name }}!',
                'is_active' => true,
            ],
            'billing.checkout' => ['plan_slug' => 'growth'],
            'billing.previewChange' => ['plan_slug' => 'scale'],
            'oidcSettings.storeSigningKey' => [
                'private_key' => "-----BEGIN PRIVATE KEY-----\nMIIEv...\n-----END PRIVATE KEY-----",
                'kid' => 'key-2026-01',
            ],
            'socialProvider.upsert' => [
                'organization_id' => ApiExampleValues::ORG_ID,
                'provider' => 'google',
                'client_id' => '1234567890.apps.googleusercontent.com',
                'client_secret' => 'google-client-secret',
                'enabled' => true,
                'scopes' => ['openid', 'email', 'profile'],
            ],
            'ssoConnection.store' => [
                'organization_id' => ApiExampleValues::ORG_ID,
                'name' => 'Acme Okta',
                'issuer' => 'https://acme.okta.com',
                'client_id' => 'okta-client-id',
                'client_secret' => 'okta-client-secret',
                'scopes' => ['openid', 'email', 'profile'],
                'email_domains' => ['acme.test'],
                'enabled' => true,
                'discover' => true,
            ],
            'ssoConnection.update' => [
                'name' => 'Acme Okta',
                'issuer' => 'https://acme.okta.com',
                'client_id' => 'okta-client-id',
                'client_secret' => 'okta-client-secret',
                'scopes' => ['openid', 'email', 'profile'],
                'email_domains' => ['acme.test'],
                'enabled' => true,
            ],
            'ssoConnection.discover' => [
                'organization_id' => ApiExampleValues::ORG_ID,
                'issuer' => 'https://acme.okta.com',
            ],
            'apiKey.store' => [
                'name' => 'CI deployment',
                'scope' => 'organization',
                'access' => 'read_write',
                'expires_at' => '2026-12-31T23:59:59Z',
            ],
        ];
    }
}
