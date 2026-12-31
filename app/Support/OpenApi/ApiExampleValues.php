<?php

namespace App\Support\OpenApi;

class ApiExampleValues
{
    public const ORG_ID = '5f0d6a2e-8c3b-4c1d-9e6f-1a2b3c4d5e6f';

    public const ROLE_ID = '3f6c2a9d-8b1e-4f5a-9c7d-1a2b3c4d5e6f';

    public const CLIENT_ID = '9c1e7b3a-5d2f-4a90-b8c6-7e2f4a1b3c5d';

    /**
     * @return array<string, mixed>
     */
    public function user(): array
    {
        return [
            'id' => 1,
            'uuid' => 'd1e2f3a4-b5c6-4d7e-8f9a-0b1c2d3e4f5a',
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'avatar_url' => null,
            'email_verified_at' => '2026-01-15T10:30:00Z',
            'preferred_locale' => 'en',
            'theme' => 'system',
            'is_active' => true,
            'is_demo' => false,
            'mfa_enabled' => true,
            'mfa_confirmed_at' => '2026-01-15T10:30:00Z',
            'last_login_at' => '2026-01-15T10:30:00Z',
            'last_login_ip' => '203.0.113.10',
            'created_at' => '2026-01-01T09:00:00Z',
            'updated_at' => '2026-01-15T10:30:00Z',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function organization(): array
    {
        return [
            'id' => self::ORG_ID,
            'name' => 'Acme Inc.',
            'slug' => 'acme',
            'subdomain' => 'acme',
            'primary_domain' => 'auth.acme.test',
            'billing_email' => 'billing@acme.test',
            'is_demo' => false,
            'settings' => [],
            'created_at' => '2026-01-01T09:00:00Z',
            'updated_at' => '2026-01-15T10:30:00Z',
            'deleted_at' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function role(): array
    {
        return [
            'id' => self::ROLE_ID,
            'organization_id' => self::ORG_ID,
            'name' => 'Admin',
            'slug' => 'admin',
            'description' => 'Full access to the organization',
            'is_owner' => false,
            'is_system' => true,
            'created_at' => '2026-01-01T09:00:00Z',
            'updated_at' => '2026-01-01T09:00:00Z',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function application(): array
    {
        return [
            'id' => self::CLIENT_ID,
            'organization_id' => self::ORG_ID,
            'user_id' => 1,
            'name' => 'Acme Dashboard',
            'application_type' => 'web',
            'description' => 'Customer portal',
            'logo_url' => null,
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
            'redirect_uris' => ['https://app.acme.test/auth/callback'],
            'grant_types' => ['authorization_code', 'refresh_token'],
            'is_confidential' => true,
            'is_first_party' => true,
            'revoked_at' => null,
            'created_at' => '2026-01-15T10:30:00Z',
            'updated_at' => '2026-01-15T10:30:00Z',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function entitlements(): array
    {
        return [
            'plan_slug' => 'growth',
            'plan_name' => 'Growth',
            'is_free' => false,
            'application_limit' => 10,
            'application_count' => 1,
            'can_create_application' => true,
            'allows_custom_domains' => true,
            'allows_email_customization' => true,
            'allows_login_customization' => true,
            'allows_custom_jwks' => false,
            'allows_custom_email_provider' => true,
            'allows_sso' => true,
        ];
    }
}
