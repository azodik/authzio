<?php

use Dedoc\Scramble\OpenApiVersion;
use Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy;
use Dedoc\Scramble\Support\Generator\SecurityScheme;

return [
    'api_path' => 'api',

    'api_domain' => null,

    'export_path' => 'api.json',

    'cache' => [
        'key' => 'scramble.openapi',
        'store' => 'file',
    ],

    'openapi_version' => OpenApiVersion::V3_1,

    'info' => [
        'version' => env('API_VERSION', '0.0.3'),

        'description' => implode("\n\n", [
            'REST API for managing your Authzio account, organizations, applications, service accounts, end users, webhooks, SSO/SCIM provisioning, imports/exports, and runtime configuration.',
            'All endpoints are served under `/api/v1` (OAuth 2.1 and OpenID Connect protocol endpoints live under `/api/oauth`). Requests and responses are JSON unless noted otherwise. Every API response includes an `X-Request-Id` header that can be used to correlate the request with usage traces and audit logs.',
            '### Authentication',
            'Authenticated endpoints accept an API key as a Bearer token: `Authorization: Bearer azk_...`. Create organization-scoped or application-scoped keys through the organization API keys endpoints. Keys can be read/write or read-only, rotated without downtime, and every request is traced for usage and billing. Organization keys can access that organization; application keys can only manage the assigned application.',
            'In this reference, open **Auth Required** on any request, enter your API key, and then use **Test** to send the request.',
            '### Usage, exports, and end-user management',
            'Use `GET /api/v1/organizations/{org_id}/usage` for plan usage and billable API counts, `GET /api/v1/organizations/{org_id}/usage/requests` for filterable request traces, and the matching `export` endpoints for CSV downloads. End users can be managed at the organization level or inside a specific application, including create, update, bulk actions, password reset, MFA reset, session revocation, CSV import, and CSV export.',
            '### Platform operations',
            'Service accounts provide organization-owned machine identities with scoped, rotatable bearer tokens. Mutating requests accept an `Idempotency-Key` header and replay the original response safely. Organization export/import supports dry runs and queued imports, with job status under `import-jobs`. Webhooks are signed, retryable, and testable. Enterprise SSO supports OIDC and SAML 2.0 connections with email-domain routing and role mappings. SCIM 2.0 provides user and group provisioning, discovery documents, and bulk operations.',
            'OAuth/OIDC protocol capabilities include authorization code + PKCE, client credentials, token exchange, device authorization, pushed authorization requests (PAR), dynamic client registration, JAR/JARM, DPoP, mTLS-bound tokens, introspection, revocation, and OIDC discovery/JWKS. Usage, request-trace, and audit-log endpoints accept `application_id`, `application_ids[]`, or comma-separated `application_ids`. Usage and request traces are also available under `/applications/{app_id}/...` for single-application views. Organization-scoped service-account and OAuth client-credentials tokens provide complete management access for each organization.',
            'OAuth 2.1 and OIDC endpoints authenticate with HTTP Basic client credentials or an OAuth `Bearer` access token depending on the endpoint. Public endpoints (Meta, Locales, invitation lookup, login, and registration) require no authentication.',
        ]),
    ],

    'ui' => [
        'title' => 'Authzio API reference',
    ],

    'dev_tools' => [
        'enabled' => env('SCRAMBLE_DEV_TOOLS', env('APP_DEBUG', false)),
    ],

    'renderer' => 'scalar',

    'renderers' => [
        'elements' => [
            'view' => 'scramble::docs',
            'theme' => 'light',
            'hideTryIt' => false,
            'hideSchemas' => false,
            'logo' => '',
            'tryItCredentialsPolicy' => 'include',
            'layout' => 'responsive',
            'router' => 'hash',
        ],
        'scalar' => [
            'view' => 'scramble::scalar',
            'cdn' => 'https://cdn.jsdelivr.net/npm/@scalar/api-reference',
            'theme' => 'laravel',
            'proxyUrl' => 'https://proxy.scalar.com',
            'darkMode' => false,
            'showDeveloperTools' => 'never',
            'agent' => ['disabled' => true],
            'credentials' => 'include',
            'authentication' => [
                'preferredSecurityScheme' => 'bearerAuth',
            ],
            'customCss' => ".t-doc__sidebar::before { content: ''; display: block; height: 36px; margin: 14px 16px 6px; background: url('/images/logo-full.svg') no-repeat left center / 128px auto; }",
        ],
        'fabric' => [
            'view' => 'scramble::fabric',
        ],
    ],

    'servers' => null,

    'enum_cases_description_strategy' => 'description',

    'enum_cases_names_strategy' => false,

    'enum_cases_auto_description_strategy' => false,

    'flatten_deep_query_parameters' => true,

    'middleware' => [
        'web',
    ],

    'extensions' => [],

    'security_strategy' => [
        MiddlewareAuthSecurityStrategy::class,
        [
            'middleware' => ['auth', 'auth:*'],
            'scheme' => SecurityScheme::http('bearer', 'API key')
                ->as('bearerAuth')
                ->setDescription('Authzio API key. Create one from the organization API keys endpoints.')
                ->default(),
        ],
    ],
];
