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
        'version' => env('API_VERSION', '0.0.2'),

        'description' => implode("\n\n", [
            'REST API for managing your Authzio account, organizations, applications, and runtime configuration.',
            'All endpoints are served under `/api/v1` (OAuth 2.1 and OpenID Connect protocol endpoints live under `/api/oauth`). Requests and responses are JSON unless noted otherwise.',
            '### Authentication',
            'Authenticated endpoints accept an API key as a Bearer token: `Authorization: Bearer azk_...`. Create organization-scoped or application-scoped keys through the organization API keys endpoints. Organization keys can access that organization; application keys can only manage the assigned application.',
            'In this reference, open **Auth Required** on any request, enter your API key, and then use **Test** to send the request.',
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
