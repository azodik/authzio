@extends('layouts.docs')

@section('docs')
<h1>User authentication</h1>
<p class="lead">
    Authzio is built around the people signing in — clear choices, branded hosted login, and verification when your product needs it.
</p>

<h2>Hosted login</h2>
<p>
    Each application can customize its headline, colors, logo, button label, signup link, legal URLs,
    layout, theme preset, background image, and language or theme switchers. End users land on your
    branded hosted authorize experience, not a generic form. Hosted pages keep the application logo and
    context visible and include a password reveal control on password fields. When
    <strong>Show signup link</strong> is enabled for an application, the hosted login page exposes a working
    account-creation form backed by the application password policy.
</p>

<h2>Hosted login appearance</h2>
<p>
    Open an application and choose <strong>Login experience</strong> in the console. The editor pairs each
    setting with a live hosted-login preview, and saves from the sticky action bar at the bottom of the page.
</p>
<ul>
    <li><strong>Layout</strong> — Centered, Form on right, or Form on left. The form-left and form-right layouts display the application branding panel on the opposite side.</li>
    <li><strong>Theme preset</strong> — Azodik, Midnight, Ocean, Forest, Sunset, Rose, or Mono. You can also set a default Light or Dark theme and provide custom CSS tokens.</li>
    <li><strong>Theme switcher</strong> — Enable <strong>Allow theme switch</strong> to show a Light, Dark, and System dropdown inside the hosted card. The choice persists per application in the browser.</li>
    <li><strong>Language switcher</strong> — Enable <strong>Allow locale switch</strong> to show the language dropdown inside the hosted card when more than one locale is available.</li>
    <li><strong>Background image</strong> — Upload an image for the branding panel in the form-left and form-right layouts, or paste an image URL. The API exposes the same value as <code>login_background_image_url</code> and dedicated background-image upload and delete endpoints.</li>
</ul>
<p>
    Layout and method changes are reflected in the live preview immediately. The hosted card stays stable when
    switching between password, email code, and passkey sign-in, and the centered layout fits within the viewport.
</p>

<h2>Sign-in methods</h2>
<table>
    <thead>
        <tr><th>Method</th><th>Notes</th></tr>
    </thead>
    <tbody>
        <tr><td>Email &amp; password</td><td>Policies for length, complexity, and reuse controls</td></tr>
        <tr><td>Google / GitHub / social</td><td>Configured under organization Social login</td></tr>
        <tr><td>Enterprise SSO (OIDC or SAML 2.0)</td><td>Growth+ — connect Okta, Entra ID, Google Workspace, and other OIDC or SAML IdPs</td></tr>
        <tr><td>Email OTP</td><td>One-time codes; useful as primary or fallback</td></tr>
        <tr><td>Passkeys</td><td>WebAuthn for phishing-resistant sign-in (options + assertion on hosted login)</td></tr>
    </tbody>
</table>
<p>
    Passwordless paths (email OTP, social, SSO, passkeys) create users without a password.
    Password sign-in remains available when enabled for the application.
</p>

<h2>User-centric options</h2>
<ul>
    <li><strong>Sync profile</strong> — keep name and avatar in step with the social provider when enabled</li>
    <li><strong>Require verified email</strong> — only continue when email is verified</li>
    <li><strong>OTP fallback</strong> — if email is missing or unverified after social login, collect and verify via OTP before issuing an authorization code</li>
</ul>

<p>Configure these per application under the <strong>Authentication</strong> tab in the console.</p>

<h2>Authenticator MFA (TOTP)</h2>
<p>
    Console users can enable an authenticator app (Google Authenticator, 1Password, Authy, etc.) under
    <strong>Account → Settings</strong> (Authenticator section). Setup shows a QR code and secret; confirmation issues
    <strong>10 recovery codes</strong> (shown once; stored hashed). Sign-in then requires a 6-digit TOTP or a recovery code.
    You can regenerate recovery codes later (invalidates previous codes).
</p>
<ul>
    <li><strong>Console</strong> — password login returns <code>mfa_required</code> until the challenge succeeds at <code>/console/mfa</code></li>
    <li><strong>Hosted apps</strong> — users with MFA enabled are challenged before an authorization code is issued</li>
    <li><strong>App policy</strong> — Application → Security → <em>Require MFA</em> blocks users who have not enrolled an authenticator</li>
</ul>
<p>
    API (authenticated console session): <code>GET/POST /api/v1/auth/mfa/*</code>
    (setup, confirm, disable, regenerate recovery codes) and
    <code>POST /api/v1/auth/mfa/challenge</code> during login.
</p>
<p>
    Configure with <code>AUTHZIO_MFA_ENABLED</code>, optional <code>AUTHZIO_MFA_ISSUER</code>
    (label shown in authenticator apps), and <code>AUTHZIO_MFA_REQUIRED_FOR_ADMINS</code>.
    Before production, run <code>php artisan authzio:launch-check</code>.
</p>

<h2>Enterprise SSO (OIDC or SAML 2.0)</h2>
<p>
    On <strong>Growth</strong> and higher, open <strong>Enterprise SSO</strong> in the console to connect an OIDC or
    SAML 2.0 identity provider. Configure the issuer or SAML metadata, client credentials or IdP certificate,
    email-domain allowlists for automatic routing, claim attribute mappings, role mappings, and just-in-time
    provisioning. Enabled connections appear on hosted login as <em>Continue with …</em>.
</p>
<p>
    Social providers (Google, GitHub, …) remain separate under <strong>Social login</strong> and are available on all plans.
</p>

<h2>SCIM provisioning</h2>
<p>
    SCIM 2.0 endpoints provision organization members and groups, including discovery documents
    (<code>ServiceProviderConfig</code>, <code>ResourceTypes</code>, and <code>Schemas</code>) and
    <code>POST /Bulk</code>. Use a scoped API key with the appropriate provisioning access; all SCIM routes are
    under <code>/api/v1/scim/v2/organizations/&#123;org_id&#125;</code>.
</p>
@endsection
