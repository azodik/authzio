<?php

namespace App\Support;

class MarketingContent
{
    /**
     * @return list<array{slug: string, title: string, group: string}>
     */
    public static function docsNav(): array
    {
        return [
            ['slug' => 'index', 'title' => 'Introduction', 'group' => 'Start'],
            ['slug' => 'installation', 'title' => 'Installation', 'group' => 'Start'],
            ['slug' => 'configuration', 'title' => 'Configuration', 'group' => 'Start'],
            ['slug' => 'docker', 'title' => 'Docker', 'group' => 'Start'],
            ['slug' => 'console', 'title' => 'Console', 'group' => 'Product'],
            ['slug' => 'authentication', 'title' => 'User authentication', 'group' => 'Product'],
            ['slug' => 'oauth-oidc', 'title' => 'OAuth & OIDC', 'group' => 'Product'],
            ['slug' => 'organizations', 'title' => 'Organizations', 'group' => 'Product'],
            ['slug' => 'billing', 'title' => 'Billing & MAU', 'group' => 'Product'],
            ['slug' => 'api', 'title' => 'API reference', 'group' => 'Developers'],
            ['slug' => 'quickstarts', 'title' => 'Quickstarts', 'group' => 'Developers'],
            ['slug' => 'faq', 'title' => 'FAQ', 'group' => 'Community'],
            ['slug' => 'support', 'title' => 'Issues & support', 'group' => 'Community'],
        ];
    }

    /**
     * SEO copy per docs page (title segment + meta description).
     *
     * @return array<string, array{title: string, description: string}>
     */
    public static function docsSeo(): array
    {
        return [
            'index' => [
                'title' => 'Authzio documentation — open-source identity provider',
                'description' => 'Learn Authzio: self-hosted OAuth 2.1 and OpenID Connect, organizations, RBAC, passkeys, MFA, and Authzio Cloud MAU billing.',
            ],
            'installation' => [
                'title' => 'Install Authzio — self-hosted identity provider',
                'description' => 'Install Authzio on Laravel with Composer or Docker. Requirements, first boot, and how to open the console.',
            ],
            'configuration' => [
                'title' => 'Configure Authzio — env, domains, mail',
                'description' => 'Configure Authzio environment variables, domain root, mailers, and production settings for OIDC and hosted login.',
            ],
            'docker' => [
                'title' => 'Run Authzio with Docker',
                'description' => 'Deploy Authzio with Docker Compose: PostgreSQL, Redis, workers, and production hardening tips.',
            ],
            'console' => [
                'title' => 'Authzio console — orgs, apps, and access',
                'description' => 'Use the Authzio console to manage organizations, OAuth applications, end users, invitations, roles, usage traces, API keys, service accounts, webhooks, import/export, and OIDC settings.',
            ],
            'authentication' => [
                'title' => 'User authentication — email, passkeys, MFA',
                'description' => 'Configure email OTP, passwords, passkeys, social login, and OIDC enterprise SSO in Authzio.',
            ],
            'oauth-oidc' => [
                'title' => 'OAuth 2.1 & OpenID Connect with Authzio',
                'description' => 'Set up OAuth 2.1 and OpenID Connect clients, redirect URIs, scopes, and discovery endpoints in Authzio.',
            ],
            'organizations' => [
                'title' => 'Organizations & RBAC in Authzio',
                'description' => 'Model multi-tenant organizations, member invitations (resend, revoke, history), roles, and permissions with Authzio RBAC.',
            ],
            'billing' => [
                'title' => 'Authzio Cloud billing & MAU',
                'description' => 'Authzio Cloud MAU plans from Free through Scale, upgrades, Free at period end, invoices, and alerts.',
            ],
            'quickstarts' => [
                'title' => 'Authzio quickstarts — React, Laravel, Node, Python',
                'description' => 'Copy-paste quickstarts for connecting React, Laravel, Node, and Python applications to Authzio with OAuth 2.1 and OpenID Connect.',
            ],
            'api' => [
                'title' => 'Authzio REST API reference',
                'description' => 'Interactive OpenAPI reference for the Authzio REST API: authentication, organizations, applications, service accounts, end-user management, usage tracing, audit logs, webhooks, SCIM, SSO, imports/exports, and OAuth/OIDC endpoints.',
            ],
            'faq' => [
                'title' => 'Authzio FAQ — billing, MAU, SSO, invitations, self-hosting',
                'description' => 'Answers about Authzio Cloud plans, MAU limits, team invitations, enterprise SSO, legal pages, and free self-hosting.',
            ],
            'support' => [
                'title' => 'Authzio support & GitHub issues',
                'description' => 'How to report bugs, ask questions, and contact Azodik for security-sensitive Authzio findings.',
            ],
        ];
    }

    /**
     * @return list<array{slug: string, title: string, route: string}>
     */
    public static function legalNav(): array
    {
        return [
            ['slug' => 'privacy', 'title' => 'Privacy Policy', 'route' => 'privacy'],
            ['slug' => 'terms', 'title' => 'Terms of Service', 'route' => 'terms'],
            ['slug' => 'cookies', 'title' => 'Cookie Policy', 'route' => 'cookies'],
        ];
    }

    /**
     * @return array<string, array{title: string, meta_title: string, description: string}>
     */
    public static function legalSeo(): array
    {
        return [
            'privacy' => [
                'title' => 'Privacy Policy',
                'meta_title' => 'Privacy Policy — Authzio',
                'description' => 'How Azodik Consulting Private Limited collects and uses information for Authzio and Authzio Cloud.',
            ],
            'terms' => [
                'title' => 'Terms of Service',
                'meta_title' => 'Terms of Service — Authzio',
                'description' => 'Terms for using Authzio websites, open-source software, and Authzio Cloud.',
            ],
            'cookies' => [
                'title' => 'Cookie Policy',
                'meta_title' => 'Cookie Policy — Authzio',
                'description' => 'How Authzio uses cookies and similar technologies on marketing pages and Authzio Cloud.',
            ],
        ];
    }
}
