@extends('layouts.marketing')

@section('title', 'Try Authzio demo — live OIDC console')
@section('meta_description', 'Explore Authzio’s open-source identity console with a shared demo. Try login customization, browse OIDC settings, and tour usage, end users, and applications without installing.')
@section('og_title', 'Try the Authzio demo console')
@section('og_description', 'Sign in with shared demo credentials and explore organizations, applications, end users, usage, and OIDC settings. Session changes are temporary; identity and domains stay locked.')
@section('canonical', route('demo'))

@section('content')
<section class="mkt-surface relative overflow-hidden border-b border-mist">
    <div class="pointer-events-none absolute -left-24 top-16 h-80 w-80 rounded-full bg-teal/10 blur-3xl" aria-hidden="true"></div>
    <div class="mkt-shell relative grid gap-12 py-16 sm:py-20 lg:grid-cols-[0.86fr_1.14fr] lg:items-center lg:gap-16 lg:py-24">
        <div>
            <p class="inline-flex items-center gap-2 rounded-full border border-teal/20 bg-teal/5 px-3 py-1.5 text-xs font-semibold tracking-wide text-teal-deep">
                <span class="size-1.5 rounded-full bg-teal" aria-hidden="true"></span>
                Live demo · read-only console
            </p>

            <h1 class="mt-6 font-display text-4xl font-bold leading-[1.08] tracking-tight text-ink sm:text-5xl">
                Explore Authzio before you deploy.
            </h1>
            <p class="mt-5 max-w-xl text-base leading-relaxed text-ink-soft/75 sm:text-lg">
                Use the shared demo account to inspect organizations, applications, end users, usage traces, OIDC settings, SSO, service accounts, webhooks, import/export, and API keys. Edits that are allowed apply only to your demo session.
            </p>

            <div class="mt-8 rounded-2xl border border-mist bg-paper p-5 shadow-card sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-semibold tracking-[0.16em] text-ink-soft/55 uppercase">Demo credentials</p>
                    <span class="rounded-full border border-teal/20 bg-teal/5 px-2.5 py-1 text-[11px] font-semibold text-teal-deep">Read-only</span>
                </div>
                <dl class="mt-4 space-y-4 text-sm">
                    <div class="flex flex-col gap-1 border-b border-mist pb-4 sm:flex-row sm:items-center sm:justify-between">
                        <dt class="text-ink-soft/60">Email</dt>
                        <dd class="font-mono text-sm font-medium text-ink sm:text-base">{{ $demoEmail }}</dd>
                    </div>
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <dt class="text-ink-soft/60">Password</dt>
                        <dd class="font-mono text-sm font-medium text-ink sm:text-base">{{ $demoPassword }}</dd>
                    </div>
                </dl>
                <a href="{{ url('/console/login?demo=1') }}" class="mkt-btn-primary mt-6 w-full">
                    Open console login
                </a>
            </div>

            <p class="mt-4 max-w-md text-xs leading-relaxed text-ink-soft/55">
                Shared with other visitors. Do not enter real secrets or production data while signed in as demo.
            </p>

            <div class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-xs font-medium text-ink-soft/60">
                <span class="inline-flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-teal" aria-hidden="true"></span> No install required</span>
                <span class="inline-flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-teal" aria-hidden="true"></span> Session-scoped edits</span>
                <span class="inline-flex items-center gap-1.5"><span class="size-1.5 rounded-full bg-teal" aria-hidden="true"></span> Light &amp; dark themes</span>
            </div>
        </div>

        <figure class="mkt-screen">
            <div class="flex items-center gap-1.5 border-b border-mist bg-paper-elevated px-4 py-3">
                <span class="size-2.5 rounded-full bg-danger/70" aria-hidden="true"></span>
                <span class="size-2.5 rounded-full bg-amber-400/80" aria-hidden="true"></span>
                <span class="size-2.5 rounded-full bg-teal/70" aria-hidden="true"></span>
                <span class="ml-3 truncate rounded-md bg-fog px-2 py-1 font-mono text-[10px] text-ink-soft/60">console · interactive tour</span>
            </div>
            <div class="aspect-[16/10] overflow-hidden bg-paper">
                <img
                    src="{{ asset('images/demo/console-tour-light.gif') }}"
                    alt="Authzio demo console tour showing overview, usage analytics, end-user management, and applications"
                    width="960"
                    height="600"
                    class="h-full w-full object-cover object-top dark:hidden"
                    loading="eager"
                    decoding="async"
                >
                <img
                    src="{{ asset('images/demo/console-tour-dark.gif') }}"
                    alt=""
                    width="960"
                    height="600"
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
    <div class="mkt-shell grid gap-6 py-16 sm:py-20 lg:grid-cols-3 lg:py-24">
        <article class="rounded-2xl border border-mist bg-paper p-6 shadow-card sm:p-7">
            <p class="mkt-kicker">Try it</p>
            <h2 class="mt-2 font-display text-xl font-semibold tracking-tight text-ink">Explore the workspace</h2>
            <ul class="mt-5 space-y-3 text-[0.95rem] leading-relaxed text-ink-soft/75">
                <li>Browse organizations, applications, OIDC settings, members, and roles.</li>
                <li>Open account settings, preferences, and the console theme switch.</li>
                <li>Inspect the new usage page, API request traces, and end-user management views.</li>
            </ul>
        </article>

        <article class="rounded-2xl border border-mist bg-paper p-6 shadow-card sm:p-7">
            <p class="mkt-kicker">Session-only edits</p>
            <h2 class="mt-2 font-display text-xl font-semibold tracking-tight text-ink">Customize and preview</h2>
            <ul class="mt-5 space-y-3 text-[0.95rem] leading-relaxed text-ink-soft/75">
                <li>Try login layout, theme, branding, and email template edits for the current session.</li>
                <li>Open live login previews for the demo applications.</li>
                <li>Changes are temporary and reset when your demo session ends.</li>
            </ul>
        </article>

        <article class="rounded-2xl border border-mist bg-paper p-6 shadow-card sm:p-7">
            <p class="mkt-kicker">Locked by policy</p>
            <h2 class="mt-2 font-display text-xl font-semibold tracking-tight text-ink">Safe for everyone</h2>
            <ul class="mt-5 space-y-3 text-[0.95rem] leading-relaxed text-ink-soft/75">
                <li>Password, profile, avatar, MFA, and account security changes.</li>
                <li>Custom domain creation, verification, and deletion.</li>
                <li>Billing checkout, hosted OAuth login, and identity changes as demo.</li>
            </ul>
        </article>
    </div>
</section>

<section class="bg-paper">
    <div class="mkt-shell flex flex-col gap-5 py-12 sm:flex-row sm:items-center sm:justify-between">
        <p class="max-w-xl text-sm leading-relaxed text-ink-soft/65">
            Ready for your own instance? Create a free account or follow the docs to run Authzio yourself.
        </p>
        <div class="flex flex-wrap gap-3">
            <a href="{{ url('/console/register') }}" class="mkt-btn-primary">Create a free account</a>
            <a href="{{ route('docs', ['page' => 'installation']) }}" class="mkt-btn-secondary">Installation guide</a>
        </div>
    </div>
</section>
@endsection
