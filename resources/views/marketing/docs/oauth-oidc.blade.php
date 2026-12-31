@extends('layouts.docs')

@section('docs')
<h1>OAuth &amp; OpenID Connect</h1>
<p class="lead">
    Connect your products as OAuth clients. Authzio issues tokens for people (authorization code + PKCE) and for services (client credentials).
</p>

<h2>Issuer</h2>
<p>
    Each <strong>organization</strong> is an OIDC issuer. The issuer URL follows the organization host —
    Authzio subdomain or a verified custom domain.
    <strong>Applications are OAuth clients under that issuer</strong>; they do not receive a separate issuer URL.
</p>

<h2>Endpoints</h2>
<table>
    <thead>
        <tr><th>Endpoint</th><th>Path</th></tr>
    </thead>
    <tbody>
        <tr><td>Discovery</td><td><code>GET /.well-known/openid-configuration</code></td></tr>
        <tr><td>JWKS</td><td><code>GET /.well-known/jwks.json</code></td></tr>
        <tr><td>Authorize</td><td><code>GET/POST /oauth/authorize</code></td></tr>
        <tr><td>Token</td><td><code>POST /api/oauth/token</code></td></tr>
        <tr><td>UserInfo</td><td><code>GET/POST /api/oauth/userinfo</code></td></tr>
        <tr><td>Revoke</td><td><code>POST /api/oauth/revoke</code></td></tr>
        <tr><td>Introspect</td><td><code>POST /api/oauth/introspect</code></td></tr>
        <tr><td>Logout</td><td><code>GET/POST /oauth/logout</code></td></tr>
        <tr><td>Pushed authorization request</td><td><code>POST /api/oauth/par</code></td></tr>
        <tr><td>Dynamic client registration</td><td><code>POST /api/oauth/register</code></td></tr>
        <tr><td>Device authorization</td><td><code>POST /api/oauth/device/authorize</code></td></tr>
        <tr><td>Session check</td><td><code>GET /oauth/check-session</code></td></tr>
    </tbody>
</table>

<h2>Flows</h2>
<ul>
    <li>Authorization code with PKCE (<code>S256</code>)</li>
    <li>Refresh tokens (<code>offline_access</code>) with rotation and reuse detection</li>
    <li>Client credentials for organization service accounts and application clients</li>
    <li>Device authorization with browser approval at <code>/oauth/device</code></li>
    <li>Pushed authorization requests (PAR) with short-lived request URIs</li>
    <li>Dynamic client registration when enabled for the organization</li>
    <li>Token exchange, JWT-secured authorization requests (JAR), and JWT response mode (JARM)</li>
    <li>DPoP proof validation and mTLS client certificate-bound access tokens</li>
    <li>Token revoke, introspect, and OIDC UserInfo</li>
    <li>RP-initiated logout through the advertised <code>end_session_endpoint</code></li>
</ul>
<p>
    Refresh tokens are rotated on every exchange. Reusing a consumed refresh token revokes the entire
    token family, including successor access and refresh tokens.
</p>

<h2>Consent</h2>
<p>
    Applications can require explicit user consent with the <code>require_consent</code> setting, or request it
    with <code>prompt=consent</code>. Authzio remembers approved scopes per user and client, and prompts again
    when an application requests a new scope.
</p>

<h2>Logout</h2>
<p>
    Send users to <code>/oauth/logout</code> with an optional <code>id_token_hint</code>,
    <code>client_id</code>, registered <code>post_logout_redirect_uri</code>, and <code>state</code>.
    Authzio validates the ID token if provided, ends the hosted session, and redirects only to a
    registered post-logout URI.
</p>
<p>
    ID tokens are signed with the active signing key. Manage algorithm selection (<code>RS256</code>,
    <code>PS256</code>, or <code>ES256</code>), rotation, activation, and retirement under console
    <strong>OIDC / JWKS</strong>. JWKS publishes active keys so clients can validate tokens during rotation.
</p>

<h2>Session and logout notifications</h2>
<p>
    OIDC discovery advertises <code>backchannel_logout_supported</code>, <code>frontchannel_logout_supported</code>,
    and <code>check_session_iframe</code>. Applications can register back-channel and front-channel logout URIs;
    Authzio sends signed logout notifications when a hosted session ends and supports
    <code>GET /oauth/check-session</code> for browser session monitoring.
</p>

<h2>Enterprise SSO and provisioning</h2>
<p>
    Organizations can configure OIDC and SAML 2.0 SSO connections, map IdP claims to user attributes and
    organization roles, and route users by email domain. SAML metadata is available at
    <code>GET /oauth/sso/&#123;connection&#125;/metadata</code>, with the ACS handled by
    <code>GET/POST /oauth/sso/&#123;connection&#125;/callback</code>. SCIM 2.0 exposes Users, Groups,
    discovery documents, and <code>POST /Bulk</code> for provisioning automation.
</p>

<h2>Hosted authorize</h2>
<p>
    End users complete sign-in on <code>/oauth/authorize</code> with the methods enabled for that application
    (password, email OTP, social, enterprise SSO, passkeys). After authentication:
</p>
<ul>
    <li>If the user has authenticator MFA enabled, they complete a TOTP / recovery-code challenge first</li>
    <li>If the app’s security policy requires MFA and the user is not enrolled, authorize fails with a clear error</li>
    <li>Authzio redirects only to a <strong>registered</strong> <code>redirect_uri</code> (unregistered URIs are rejected)</li>
</ul>
<p>
    Passkey sign-in uses <code>/oauth/passkey/options</code> then assertion verify on the authorize flow.
</p>

<h2>Applications</h2>
<p>
    Create OAuth clients in the console: redirect URIs, grant types, confidential vs public,
    branding, login methods, and security policy (e.g. require MFA). Use the live login preview while you tune UX.
    All clients in an organization share the same issuer, discovery document, and JWKS.
</p>
@endsection
