@extends('layouts.marketing')

@section('title', 'Authzio — Open-source identity provider with API tracing and OIDC')
@section('meta_description', 'Open-source identity and access management with OAuth 2.1, OpenID Connect, passkeys, MFA, enterprise SSO, scoped API keys, request tracing, and end-user lifecycle management. Self-host free or use Authzio Cloud.')
@section('og_title', 'Authzio — Identity infrastructure you can see and own')
@section('og_description', 'OAuth 2.1, OpenID Connect, passkeys, MFA, SSO, and API usage tracing in one fast, open-source identity platform.')
@section('canonical', url('/'))
@section('og_image_alt', 'Authzio console showing organization overview and API usage analytics')

@push('head')
<script type="application/ld+json">
{!! json_encode($softwareSchema, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) !!}
</script>
@endpush

@section('content')
<section class="relative overflow-hidden border-b border-mist">
    <div class="mkt-hero-plane absolute inset-0" aria-hidden="true"></div>
    <div class="mkt-hero-grid absolute inset-0 opacity-40" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -right-24 top-24 h-80 w-80 rounded-full bg-teal/10 blur-3xl" aria-hidden="true"></div>

    <div class="mkt-shell relative grid gap-14 py-16 lg:grid-cols-[1.05fr_0.95fr] lg:items-center lg:py-24">
        <div>
            <p class="inline-flex items-center gap-2 rounded-full border border-teal/20 bg-teal/5 px-3 py-1.5 text-xs font-semibold tracking-wide text-teal-deep">
                <span class="size-1.5 rounded-full bg-teal" aria-hidden="true"></span>
                Authzio 0.0.3 · SSO, SCIM, service accounts, and import/export
            </p>

            <h1 class="reveal mt-6 max-w-3xl font-display text-4xl font-extrabold leading-[1.06] tracking-tight text-ink sm:text-5xl lg:text-[3.7rem]">
                Identity infrastructure that stays <span class="text-teal">fast, visible,</span> and yours.
            </h1>
            <p class="reveal reveal-delay-1 mt-6 max-w-xl text-lg leading-relaxed text-ink-soft/80">
                Ship OAuth 2.1 and OpenID Connect without a black box. Authzio gives you hosted login, passkeys, MFA, SAML and OIDC enterprise SSO, SCIM provisioning, service accounts, signed webhooks, request-level usage tracing, and end-user lifecycle management in one platform.
            </p>

            <div class="reveal reveal-delay-2 mt-9 flex flex-wrap items-center gap-3.5">
                <a href="{{ route('console') }}" class="mkt-btn-primary">
                    Start free
                </a>
                <a href="{{ route('docs') }}" class="mkt-btn-secondary">
                    Read the docs
                </a>
                <a href="{{ route('demo') }}" class="inline-flex items-center gap-1.5 px-2 py-3 text-sm font-medium text-ink-soft/70 transition-colors hover:text-ink">
                    Explore the live demo
                    <span aria-hidden="true">→</span>
                </a>
            </div>

            <dl class="reveal reveal-delay-3 mt-11 grid max-w-xl grid-cols-3 gap-4 border-t border-mist pt-6">
                <div>
                    <dt class="text-[0.7rem] font-semibold tracking-[0.16em] text-ink-soft/55 uppercase">Protocol</dt>
                    <dd class="mt-1 font-display text-xl font-semibold text-ink">OIDC</dd>
                    <p class="mt-0.5 text-xs text-ink-soft/60">OAuth 2.1 · PKCE · JWKS</p>
                </div>
                <div>
                    <dt class="text-[0.7rem] font-semibold tracking-[0.16em] text-ink-soft/55 uppercase">Observability</dt>
                    <dd class="mt-1 font-display text-xl font-semibold text-ink">Request trace</dd>
                    <p class="mt-0.5 text-xs text-ink-soft/60">Latency · status · billing</p>
                </div>
                <div>
                    <dt class="text-[0.7rem] font-semibold tracking-[0.16em] text-ink-soft/55 uppercase">Lifecycle</dt>
                    <dd class="mt-1 font-display text-xl font-semibold text-ink">End users</dd>
                    <p class="mt-0.5 text-xs text-ink-soft/60">Create · import · export</p>
                </div>
            </dl>
        </div>

        <figure class="mkt-screen reveal reveal-delay-2 relative">
            <div class="flex items-center gap-1.5 border-b border-mist bg-paper-elevated px-4 py-3">
                <span class="size-2.5 rounded-full bg-danger/70" aria-hidden="true"></span>
                <span class="size-2.5 rounded-full bg-amber-400/80" aria-hidden="true"></span>
                <span class="size-2.5 rounded-full bg-teal/70" aria-hidden="true"></span>
                <span class="ml-3 truncate rounded-md bg-fog px-2 py-1 font-mono text-[10px] text-ink-soft/60">console · overview</span>
            </div>
            <div class="aspect-[16/10] overflow-hidden bg-paper">
                <img
                    src="{{ asset('images/screenshots/console-overview.png') }}"
                    alt="Authzio console overview with organization metrics, sign-in chart, top applications, and recent activity"
                    width="1440"
                    height="900"
                    class="h-full w-full object-cover object-top dark:hidden"
                    loading="eager"
                    decoding="async"
                >
                <img
                    src="{{ asset('images/screenshots/console-overview-dark.png') }}"
                    alt=""
                    width="1440"
                    height="900"
                    class="hidden h-full w-full object-cover object-top dark:block"
                    loading="eager"
                    decoding="async"
                    aria-hidden="true"
                >
            </div>
        </figure>
    </div>
</section>

<section class="border-b border-mist bg-paper-elevated">
    <div class="mkt-shell flex flex-wrap items-center justify-between gap-4 py-5 text-xs font-medium tracking-wide text-ink-soft/60 sm:gap-8">
        <span>PHP 8.5 · Laravel 13 · React console</span>
        <span class="hidden h-4 w-px bg-mist sm:block" aria-hidden="true"></span>
        <span>Self-host under MIT or run Authzio Cloud</span>
        <span class="hidden h-4 w-px bg-mist sm:block" aria-hidden="true"></span>
        <span>Designed for teams that need to audit every call</span>
    </div>
</section>

<section class="border-b border-mist bg-paper">
    <div class="mkt-shell py-16 sm:py-20 lg:py-28">
        <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr] lg:items-end">
            <div>
                <p class="mkt-kicker">Product tour</p>
                <h2 class="mkt-title mt-3">One console for identity, access, and API health.</h2>
            </div>
            <p class="mkt-lede lg:mt-0">
                Operate every organization from the same workspace. Configure applications, invite teammates, manage end users, and see the exact API traffic your billing is based on.
            </p>
        </div>

        <div class="mt-16 grid gap-6 lg:grid-cols-2">
            <article class="overflow-hidden rounded-2xl border border-mist bg-paper-elevated shadow-card">
                <div class="p-6 sm:p-8">
                    <p class="mkt-kicker">API usage &amp; billing</p>
                    <h3 class="mt-2 font-display text-2xl font-semibold tracking-tight text-ink">
                        Every request leaves a trace.
                    </h3>
                    <p class="mt-3 text-[0.95rem] leading-relaxed text-ink-soft/75">
                        Filter requests by application, API key, method, status class, or path. Export CSV for reconciliation. Successful requests are marked billable so usage and invoices always agree.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-2 text-xs font-medium text-ink-soft/70">
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">Request ID header</span>
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">Latency &amp; errors</span>
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">CSV export</span>
                    </div>
                </div>
                <div class="border-t border-mist bg-fog/40 p-4 sm:p-6">
                    <div class="aspect-[16/10] overflow-hidden rounded-xl border border-mist bg-paper shadow-card">
                        <img
                            src="{{ asset('images/screenshots/console-usage.png') }}"
                            alt="Authzio usage page showing API requests, billable requests, error rate, latency, top applications, and request traces"
                            width="1440"
                            height="900"
                            class="h-full w-full object-cover object-top dark:hidden"
                            loading="lazy"
                            decoding="async"
                        >
                        <img
                            src="{{ asset('images/screenshots/console-usage-dark.png') }}"
                            alt=""
                            width="1440"
                            height="900"
                            class="hidden h-full w-full object-cover object-top dark:block"
                            loading="lazy"
                            decoding="async"
                            aria-hidden="true"
                        >
                    </div>
                </div>
            </article>

            <article class="overflow-hidden rounded-2xl border border-mist bg-paper-elevated shadow-card">
                <div class="p-6 sm:p-8">
                    <p class="mkt-kicker">End-user lifecycle</p>
                    <h3 class="mt-2 font-display text-2xl font-semibold tracking-tight text-ink">
                        Create, import, and manage users in seconds.
                    </h3>
                    <p class="mt-3 text-[0.95rem] leading-relaxed text-ink-soft/75">
                        Create application users manually or import a CSV. Update profiles, verify emails, reset passwords, revoke application sessions, and export filtered users when your team needs them.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-2 text-xs font-medium text-ink-soft/70">
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">Workspace-wide or per app</span>
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">Policy-aware passwords</span>
                        <span class="rounded-full border border-mist bg-fog px-2.5 py-1">Pagination &amp; search</span>
                    </div>
                </div>
                <div class="border-t border-mist bg-fog/40 p-4 sm:p-6">
                    <div class="aspect-[16/10] overflow-hidden rounded-xl border border-mist bg-paper shadow-card">
                        <img
                            src="{{ asset('images/screenshots/console-users.png') }}"
                            alt="Authzio end-user management table with filters, add-user controls, import, export, and pagination"
                            width="1440"
                            height="900"
                            class="h-full w-full object-cover object-top dark:hidden"
                            loading="lazy"
                            decoding="async"
                        >
                        <img
                            src="{{ asset('images/screenshots/console-users-dark.png') }}"
                            alt=""
                            width="1440"
                            height="900"
                            class="hidden h-full w-full object-cover object-top dark:block"
                            loading="lazy"
                            decoding="async"
                            aria-hidden="true"
                        >
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

<section id="features" class="border-b border-mist bg-paper-elevated">
    <div class="mkt-shell py-16 sm:py-20 lg:py-28">
        <div class="max-w-2xl">
            <p class="mkt-kicker">Everything in one platform</p>
            <h2 class="mkt-title mt-3">Built for real authentication workloads.</h2>
            <p class="mkt-lede">
                Standards at the protocol layer, security at the API layer, and operational clarity for every team that runs identity.
            </p>
        </div>

        <div class="mt-14 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ([
                ['icon' => 'shield', 'title' => 'OAuth 2.1 & OpenID Connect', 'body' => 'Authorization code with PKCE, refresh rotation, client credentials, discovery, JWKS, UserInfo, introspection, and revocation.'],
                ['icon' => 'key', 'title' => 'Scoped API keys', 'body' => 'Organization or application scope, read/write or read-only access, expiry, rotation, and per-key rate limiting.'],
                ['icon' => 'users', 'title' => 'Organizations & RBAC', 'body' => 'Multi-tenant organizations with invitations, roles, permissions, domains, and member lifecycle management.'],
                ['icon' => 'activity', 'title' => 'API usage & traceability', 'body' => 'Every API call receives a request ID and a persisted trace with latency, status, application, key, and billable flag.'],
                ['icon' => 'lock', 'title' => 'Passkeys, MFA & SSO', 'body' => 'Passwords, email OTP, WebAuthn passkeys, TOTP recovery codes, social login, and OIDC or SAML 2.0 enterprise SSO with SCIM provisioning.'],
                ['icon' => 'file', 'title' => 'Audit, service accounts & exports', 'body' => 'Service accounts with scoped tokens, filterable audit trails, end-user and API exports, organization import/export, and signed retryable webhooks.'],
            ] as $feature)
                <article class="group rounded-2xl border border-mist bg-paper p-6 shadow-card transition hover:-translate-y-0.5 hover:border-teal/30 hover:shadow-pop sm:p-7">
                    <span class="inline-flex size-10 items-center justify-center rounded-xl bg-teal/10 text-teal-deep" aria-hidden="true">
                        @switch($feature['icon'])
                            @case('shield')
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6l-7-3Z"/><path d="m9 12 2 2 4-4"/></svg>
                                @break
                            @case('key')
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><circle cx="8" cy="15" r="4"/><path d="m11 12 8-8 3 3-3 3-2-2-3 3"/></svg>
                                @break
                            @case('users')
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M16 19v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1"/><circle cx="9.5" cy="7" r="3.5"/><path d="M21 19v-1a4 4 0 0 0-3-3.87M16.5 3.6a3.5 3.5 0 0 1 0 6.8"/></svg>
                                @break
                            @case('activity')
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M3 12h4l2.5-7 5 14L17 12h4"/></svg>
                                @break
                            @case('lock')
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>
                                @break
                            @default
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Z"/><path d="M14 3v6h6M8 13h8M8 17h5"/></svg>
                        @endswitch
                    </span>
                    <h3 class="mt-4 font-display text-lg font-semibold tracking-tight text-ink sm:text-xl">
                        {{ $feature['title'] }}
                    </h3>
                    <p class="mt-3 text-[0.95rem] leading-relaxed text-ink-soft/70">
                        {{ $feature['body'] }}
                    </p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="relative overflow-hidden border-b border-mist bg-paper-elevated text-ink">
    <div class="pointer-events-none absolute inset-0 opacity-25" aria-hidden="true">
        <div class="absolute -left-20 top-10 h-72 w-72 rounded-full bg-teal/20 blur-3xl"></div>
        <div class="absolute -right-20 bottom-0 h-80 w-80 rounded-full bg-amber-300/20 blur-3xl"></div>
    </div>
    <div class="mkt-shell relative grid gap-12 py-16 sm:py-20 lg:grid-cols-2 lg:items-center lg:py-24">
        <div>
            <p class="font-sans text-sm font-medium tracking-wide text-teal">Developer-first by default</p>
            <h2 class="mt-3 font-display text-3xl font-bold tracking-tight text-balance text-ink sm:text-4xl">
                Integrate once. Trace everything.
            </h2>
            <p class="mt-5 max-w-xl text-base leading-relaxed text-ink-soft/75 sm:text-lg">
                Use scoped keys from the console, call the REST API, and read the request ID straight from the response. The same call appears in usage analytics with latency, status, and billing classification.
            </p>
            <ul class="mt-8 space-y-3 text-sm text-ink-soft/80">
                @foreach ([
                    'Create read-only keys for CI and internal dashboards',
                    'Rotate keys and client secrets without exposing old credentials',
                    'Export usage and audit data as CSV for billing or reviews',
                ] as $item)
                    <li class="flex gap-3">
                        <span class="mt-2 size-1.5 shrink-0 rounded-full bg-teal" aria-hidden="true"></span>
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('docs', ['page' => 'api']) }}" class="mkt-btn-secondary mt-9">
                Explore the API reference
            </a>
        </div>

        <figure class="overflow-hidden rounded-2xl border border-mist bg-paper shadow-card">
            <div class="flex items-center justify-between border-b border-mist px-5 py-3 text-xs text-ink-soft/60">
                <span class="font-mono">terminal · trace a request</span>
                <span class="inline-flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-emerald-500"></span> 200 OK</span>
            </div>
            <pre class="overflow-x-auto p-5 font-mono text-[13px] leading-relaxed text-ink-soft/80"><code><span class="text-ink-soft/45"># create a scoped read-only key</span>
<span class="text-teal">curl</span> -X POST "{{ url('/api/v1') }}/organizations/$ORG/api-keys" \
  -H "Authorization: Bearer $AUTHZIO_KEY" \
  -H "Content-Type: application/json" \
  -d '{"name":"usage-dashboard","scope":"organization","access":"read_only"}'

<span class="text-ink-soft/45"># every response exposes a traceable request id</span>
<span class="text-teal">curl</span> -i "{{ url('/api/v1') }}/organizations/$ORG/usage" \
  -H "Authorization: Bearer $READ_ONLY_KEY"

<span class="text-ink-soft/55">x-request-id: 4e8c1c8f-...</span>
<span class="text-ink-soft/55">{"data":{"usage":{"api_requests":15432,"billable_api_requests":14208}}}</code></pre>
        </figure>
    </div>
</section>

<section id="deploy" class="relative overflow-hidden border-b border-mist bg-fog/60">
    <div class="pointer-events-none absolute -right-24 top-0 h-72 w-72 rounded-full bg-teal/[0.06] blur-3xl" aria-hidden="true"></div>
    <div class="mkt-shell py-16 sm:py-20 lg:py-28">
        <div class="max-w-2xl">
            <p class="mkt-kicker">Deploy your way</p>
            <h2 class="mkt-title mt-3">Run it yourself, or let us.</h2>
            <p class="mkt-lede">
                Same Authzio either way — Laravel on your infrastructure, or Authzio Cloud with managed billing and operations.
            </p>
        </div>

        <div class="mt-14 grid gap-6 lg:grid-cols-2">
            <article class="mkt-frame flex flex-col p-7 sm:p-9">
                <p class="mkt-kicker">Self-hosted</p>
                <h3 class="mt-3 font-display text-2xl font-semibold tracking-tight text-ink">
                    Your infrastructure. MIT forever.
                </h3>
                <p class="mt-4 text-[0.95rem] leading-relaxed text-ink-soft/70">
                    Composer, Docker, or Compose. PostgreSQL and Redis. Turn off cloud billing with a single environment flag when you stay on-prem.
                </p>
                <ul class="mt-7 space-y-3 text-sm text-ink-soft/80">
                    @foreach (['PHP 8.5 · Laravel 13', 'Docker multi-arch images', 'No vendor lock-in'] as $item)
                        <li class="flex gap-3">
                            <span class="mt-[0.45rem] size-1.5 shrink-0 rounded-full bg-teal" aria-hidden="true"></span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('docs', ['page' => 'docker']) }}" class="mkt-btn-secondary mt-8 self-start">
                    Self-host guide
                </a>
            </article>

            <article class="mkt-frame flex flex-col p-7 sm:p-9">
                <p class="mkt-kicker">Authzio Cloud</p>
                <h3 class="mt-3 font-display text-2xl font-semibold tracking-tight text-ink">
                    Operations handled. Billing transparent.
                </h3>
                <p class="mt-4 text-[0.95rem] leading-relaxed text-ink-soft/70">
                    Managed infrastructure and MAU-based billing. Every API call is traced, classified, and visible in the same usage dashboard your team uses for control.
                </p>
                <ul class="mt-7 space-y-3 text-sm text-ink-soft/80">
                    @foreach (['MAU billing from Free to Scale', 'Usage and API request exports', 'Email quota alerts and plan controls'] as $item)
                        <li class="flex gap-3">
                            <span class="mt-[0.45rem] size-1.5 shrink-0 rounded-full bg-teal" aria-hidden="true"></span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
                <a href="{{ route('pricing') }}" class="mkt-btn-secondary mt-8 self-start">
                    View pricing
                </a>
            </article>
        </div>
    </div>
</section>

<section class="border-b border-mist bg-paper">
    <div class="mkt-shell py-16 sm:py-20 lg:py-28">
        <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr] lg:items-start">
            <div>
                <p class="mkt-kicker">Questions, answered</p>
                <h2 class="mkt-title mt-3">Security and operations, without the mystery.</h2>
                <p class="mt-5 text-sm leading-relaxed text-ink-soft/70">
                    More in the <a href="{{ route('docs', ['page' => 'faq']) }}" class="mkt-link">docs FAQ</a> and <a href="{{ route('docs', ['page' => 'billing']) }}" class="mkt-link">billing guide</a>.
                </p>
            </div>
            <div class="space-y-3">
                @foreach ([
                    ['q' => 'Is self-hosting free?', 'a' => 'Yes. Self-hosting is free forever under MIT. Set AUTHZIO_BILLING_ENABLED=false when you run your own infrastructure. Authzio Cloud is optional and billed by monthly active users (MAU).'],
                    ['q' => 'Can I trace every API call for billing?', 'a' => 'Yes. Authzio records API request metadata including organization, application, API key, method, path, status, latency, response size, and billable status. Usage and trace endpoints expose filters and CSV exports.'],
                    ['q' => 'How are end users managed?', 'a' => 'Organizations can create users directly, import them from CSV, update profiles or active state, reset application passwords, and export filtered lists from the API or console.'],
                    ['q' => 'Which identity protocols are supported?', 'a' => 'OAuth 2.1 and OpenID Connect with PKCE, refresh token rotation, client credentials, discovery, JWKS, UserInfo, introspection, and revocation. Hosted login supports passwords, email OTP, passkeys, MFA, social login, and enterprise OIDC SSO.'],
                ] as $item)
                    <details class="group rounded-2xl border border-mist bg-paper shadow-card transition hover:border-teal/40 hover:shadow-pop open:bg-paper-elevated">
                        <summary class="cursor-pointer list-none px-5 py-4 font-display text-base font-semibold text-ink marker:content-none sm:px-6 [&::-webkit-details-marker]:hidden">
                            <span class="flex items-center justify-between gap-6">
                                <span>{{ $item['q'] }}</span>
                                <span class="mkt-faq-icon shrink-0 text-ink-soft/40 transition group-open:rotate-45 group-open:text-teal" aria-hidden="true">+</span>
                            </span>
                        </summary>
                        <p class="px-5 pb-5 pr-12 text-[0.95rem] leading-relaxed text-ink-soft/75 sm:px-6">
                            {{ $item['a'] }}
                        </p>
                    </details>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section class="mkt-surface relative overflow-hidden">
    <div class="pointer-events-none absolute inset-y-0 left-0 w-1 bg-teal" aria-hidden="true"></div>
    <div class="mkt-shell flex flex-col gap-10 py-16 sm:flex-row sm:items-end sm:justify-between sm:py-24">
        <div class="max-w-xl">
            <p class="font-display text-4xl font-bold tracking-tight text-ink sm:text-5xl">
                Authzio
            </p>
            <p class="mt-5 text-lg leading-relaxed text-ink-soft/75">
                Open-source identity. Cloud when you want operations handled.
            </p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('console') }}" class="mkt-btn-primary">
                Open console
            </a>
            <a href="{{ route('docs') }}" class="mkt-btn-secondary">
                Read the docs
            </a>
        </div>
    </div>
</section>
@endsection
