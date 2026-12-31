@extends('layouts.docs')

@section('docs')
<h1>Console</h1>
<p class="lead">
    The Authzio console is where operators manage organizations, applications, members, and settings that shape how people sign in.
</p>

<h2>Open the console</h2>
<p>After install: <code>/console</code> on your Authzio host.</p>

<h2>Navigation (Global → Org → App)</h2>
<p>Exactly one sidebar mode at a time:</p>
<ul>
    <li><strong>Global</strong> — <code>/console/organizations</code>, <code>/console/settings</code> (account)</li>
    <li><strong>Organization</strong> — <code>/console/&#123;orgId&#125;/…</code> (Back to account + org menus)</li>
    <li><strong>Application</strong> — <code>/console/&#123;orgId&#125;/&#123;appId&#125;</code> (Back to organization + app menus)</li>
</ul>

<h2>Typical path</h2>
<ol>
    <li>Register / sign in (verify email if prompted)</li>
    <li>Create an organization (or accept an invite from email / <strong>Invitations for you</strong>)</li>
    <li>Invite members and assign roles</li>
    <li>Create an application (OAuth client)</li>
    <li>Configure login, domains, email, and OIDC</li>
    <li>Watch Billing for MAU on that organization</li>
</ol>

<h2>What you manage</h2>
<ul>
    <li><strong>Organizations</strong> — tenants that own apps, domains, and billing; also lists invitations addressed to you</li>
    <li><strong>Members &amp; invites</strong> — pending invites (resend / revoke), invitation history, and active members</li>
    <li><strong>Roles &amp; permissions</strong> — RBAC with permission groups</li>
    <li><strong>Applications</strong> — OAuth clients, branding, login methods, policies</li>
    <li><strong>End-users</strong> — people who signed into your apps</li>
    <li><strong>Domains</strong> — Authzio subdomain and custom hosts (paid)</li>
    <li><strong>Email templates &amp; delivery</strong> — transactional mail</li>
    <li><strong>OIDC / JWKS</strong> — signing keys and discovery for the org issuer</li>
    <li><strong>Social login</strong> — Google / GitHub credentials for the org</li>
    <li><strong>Enterprise SSO</strong> — OIDC and SAML 2.0 IdP connections, email-domain routing, and role mappings</li>
    <li><strong>Service accounts</strong> — organization-owned machine identities with scoped, rotatable API tokens</li>
    <li><strong>Webhooks</strong> — signed event endpoints, delivery history, test deliveries, and retries</li>
    <li><strong>Import &amp; export</strong> — back up or migrate organization configuration, apps, roles, users, SSO, templates, domains, and webhooks</li>
    <li><strong>API keys</strong> — organization or application scope, read-only mode, expiry, and rotation</li>
    <li><strong>Billing</strong> — plan, MAU usage, upgrades/downgrades, and checkout (cloud)</li>
    <li><strong>Account settings</strong> — profile, theme, active sessions, and authenticator MFA (TOTP + recovery codes)</li>
</ul>

<h2>Application sidebar</h2>
<p>
    Opening an application keeps the sidebar in application context. The application section includes
    <strong>Settings &amp; login</strong>, <strong>End-users</strong> (scoped to the selected app), and <strong>OIDC</strong>.
    A shared <strong>Organization</strong> section links to Enterprise SSO, Social login, Email templates,
    API keys, and Webhooks, with items filtered by the current member’s permissions. <strong>Usage</strong> and
    <strong>Audit logs</strong> are application-scoped in this mode and load only the selected application’s data.
</p>

<h2>Application editor</h2>
<p>
    The application page opens with a summary header showing the application badge, type, and hosted-login
    status. Icon tabs switch between <strong>Login experience</strong>, <strong>Authentication</strong>,
    <strong>Password policy</strong>, <strong>Security</strong>, <strong>Legal</strong>,
    <strong>Email preview</strong>, and <strong>Settings</strong>. The login experience editor includes a framed
    live preview that follows the selected layout, theme preset, colors, logo, and background image. A sticky
    action bar keeps save actions visible while editing long sections.
</p>

<h2>Import and export</h2>
<p>
    <strong>Import &amp; export</strong> under the organization sidebar downloads a portable JSON snapshot and imports a
    previous export. Secrets are excluded from exports and must be re-entered after import. Use the sample JSON
    download to inspect the accepted structure. Import responses include created/updated/skipped counts and per-record errors.
</p>

<h2>Demo login</h2>
<p>
    Optional shared demo account: see <a href="{{ route('demo') }}">Try the demo</a>.
    That page links to <code>/console/login?demo=1</code> so the demo email is pre-filled.
    Ordinary console login does not auto-fill demo credentials.
</p>

<div class="callout">
    Free: 1 app; managed JWKS; Authzio subdomain; Authzio mail caps.
    Starter ($5): up to 5 apps, custom domains, email edits, BYO email.
    Growth ($20): unlimited apps, OIDC enterprise SSO.
    Scale ($99): custom JWKS import, onboarding / SLA options.
</div>

<p>
    Console registration requires accepting the
    <a href="{{ route('privacy') }}">Privacy Policy</a> and
    <a href="{{ route('terms') }}">Terms of Service</a>.
</p>
@endsection
