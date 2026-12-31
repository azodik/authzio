@extends('layouts.docs')

@section('docs')
<section class="docs-index-hero">
    <p class="docs-eyebrow">Authzio Docs · v{{ \App\Support\BuildInfo::version() }}</p>
    <h1>Everything you need to run Authzio</h1>
    <p class="lead">
        Guides for installing Authzio, signing people in with care, connecting your apps with OAuth&nbsp;2.1 and OpenID Connect, and running the console — self-hosted or on Authzio Cloud.
    </p>
    <div class="docs-index-actions">
        <a href="{{ route('docs', ['page' => 'installation']) }}" class="mkt-btn-primary">Quickstart guide</a>
        <a href="{{ route('docs', ['page' => 'api']) }}" class="mkt-btn-secondary">API reference</a>
    </div>
</section>

<section class="docs-index-section">
    <div class="docs-section-head">
        <p class="docs-eyebrow">Start here</p>
        <h2>Get Authzio running</h2>
        <p>Three steps from a blank machine to a working identity provider.</p>
    </div>
    <div class="docs-start-grid">
        <a href="{{ route('docs', ['page' => 'installation']) }}" class="docs-card group">
            <span class="docs-card-icon">01</span>
            <h3>Install Authzio</h3>
            <p>Requirements, Herd or plain PHP setup, migrations, and your first console login.</p>
            <span class="docs-card-link">Installation <span aria-hidden="true">→</span></span>
        </a>
        <a href="{{ route('docs', ['page' => 'configuration']) }}" class="docs-card group">
            <span class="docs-card-icon">02</span>
            <h3>Configure it</h3>
            <p>Environment variables, domains, mail delivery, and local E2E / Mailpit workflows.</p>
            <span class="docs-card-link">Configuration <span aria-hidden="true">→</span></span>
        </a>
        <a href="{{ route('docs', ['page' => 'docker']) }}" class="docs-card group">
            <span class="docs-card-icon">03</span>
            <h3>Deploy with Docker</h3>
            <p>Compose services, persistent volumes, workers, and production hardening notes.</p>
            <span class="docs-card-link">Docker <span aria-hidden="true">→</span></span>
        </a>
    </div>
</section>

<section class="docs-index-section">
    <div class="docs-section-head">
        <p class="docs-eyebrow">Explore the platform</p>
        <h2>Guides by area</h2>
        <p>Go deeper into the console, authentication flows, and the API behind them.</p>
    </div>
    <div class="docs-guide-grid">
        <div class="docs-card docs-card-static">
            <span class="docs-card-icon">A</span>
            <h3>Product &amp; console</h3>
            <p>Model organizations, applications, members, login methods, and cloud usage.</p>
            <ul class="docs-card-links">
                <li><a href="{{ route('docs', ['page' => 'console']) }}">Console overview</a></li>
                <li><a href="{{ route('docs', ['page' => 'authentication']) }}">User authentication</a></li>
                <li><a href="{{ route('docs', ['page' => 'oauth-oidc']) }}">OAuth &amp; OIDC</a></li>
                <li><a href="{{ route('docs', ['page' => 'organizations']) }}">Organizations &amp; RBAC</a></li>
                <li><a href="{{ route('docs', ['page' => 'billing']) }}">Billing &amp; MAU</a></li>
            </ul>
        </div>
        <div class="docs-card docs-card-static">
            <span class="docs-card-icon">B</span>
            <h3>Build &amp; integrate</h3>
            <p>Wire your application to Authzio with protocol endpoints, keys, and API tokens.</p>
            <ul class="docs-card-links">
                <li><a href="{{ route('docs', ['page' => 'api']) }}">REST API reference</a></li>
                <li><a href="{{ route('docs', ['page' => 'quickstarts']) }}">Quickstarts</a></li>
                <li><a href="{{ route('docs', ['page' => 'oauth-oidc']) }}">OAuth 2.1 &amp; OIDC setup</a></li>
                <li><a href="{{ route('docs', ['page' => 'configuration']) }}">Environment configuration</a></li>
                <li><a href="{{ route('docs', ['page' => 'installation']) }}">Local installation</a></li>
            </ul>
        </div>
        <div class="docs-card docs-card-static">
            <span class="docs-card-icon">C</span>
            <h3>Community &amp; help</h3>
            <p>Find answers, report problems, and read the policies behind the service.</p>
            <ul class="docs-card-links">
                <li><a href="{{ route('docs', ['page' => 'faq']) }}">Frequently asked questions</a></li>
                <li><a href="{{ route('docs', ['page' => 'support']) }}">Issues &amp; support</a></li>
                <li><a href="{{ route('privacy') }}">Privacy Policy</a></li>
                <li><a href="{{ route('terms') }}">Terms of Service</a></li>
                <li><a href="{{ route('cookies') }}">Cookie Policy</a></li>
            </ul>
        </div>
    </div>
</section>

<section class="docs-api-banner">
    <div>
        <p class="docs-eyebrow">Developers</p>
        <h2>Build against the REST API</h2>
        <p>
            Every endpoint lives under <code>/api/v1</code>, with OAuth/OIDC protocol routes under <code>/api/oauth</code>.
            Authenticate with an organization- or application-scoped key sent as a Bearer token.
        </p>
        <div class="docs-api-example"><code>Authorization: Bearer azk_...</code></div>
    </div>
    <a href="{{ route('docs', ['page' => 'api']) }}" class="mkt-btn-primary shrink-0">Open API reference</a>
</section>

<section class="docs-support-strip">
    <div>
        <h2>Still stuck?</h2>
        <p>Search existing reports or open a new issue on GitHub — source is available at <a href="https://github.com/azodik/authzio" rel="noopener">github.com/azodik/authzio</a>.</p>
    </div>
    <div class="docs-support-actions">
        <a href="https://github.com/azodik/authzio/issues" class="mkt-btn-secondary">GitHub Issues</a>
        <a href="https://github.com/sponsors/azodik" class="docs-text-link">Sponsor Azodik</a>
    </div>
</section>
@endsection
