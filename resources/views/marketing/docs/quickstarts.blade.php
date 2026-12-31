@extends('layouts.docs')

@section('docs')
<h1>Quickstarts</h1>
<p class="lead">
    Connect an application to Authzio with OAuth 2.1 Authorization Code + PKCE. These examples use the standard protocol endpoints, so you can use any compliant OIDC client library.
</p>

<div class="callout">
    Create an application in the console first and register your callback URL. Use the application's <code>client_id</code>; public SPA and native apps must use PKCE and must not embed a client secret.
</div>

<h2>Discovery endpoints</h2>
<ul>
    <li>OpenID configuration: <code>https://your-authzio-host/.well-known/openid-configuration</code></li>
    <li>Authorization: <code>https://your-authzio-host/oauth/authorize</code></li>
    <li>Token: <code>https://your-authzio-host/api/oauth/token</code></li>
    <li>UserInfo: <code>https://your-authzio-host/api/oauth/userinfo</code></li>
    <li>Logout: <code>https://your-authzio-host/oauth/logout</code></li>
</ul>

<h2>React / single-page app</h2>
<p>Use an OIDC client library with PKCE enabled. Configure the authority, client ID, redirect URI, and scopes from discovery.</p>
<pre><code>const config = {
  authority: 'https://your-authzio-host',
  client_id: 'YOUR_CLIENT_ID',
  redirect_uri: window.location.origin + '/callback',
  response_type: 'code',
  scope: 'openid profile email offline_access',
  post_logout_redirect_uri: window.location.origin,
};

// 1. Create a PKCE verifier + S256 challenge.
// 2. Redirect to config.authority + '/oauth/authorize' with client_id, redirect_uri, response_type, scope, state, and code_challenge.
// 3. Exchange the returned code at /api/oauth/token with the code_verifier.
// 4. Call /api/oauth/userinfo with the access token as a Bearer token.</code></pre>

<h2>Laravel</h2>
<p>Use Socialite or a generic OpenID Connect provider configuration. Register the callback URL in Authzio before adding credentials to your app.</p>
<pre><code>// composer require laravel/socialite
// Configure a generic OIDC provider using Authzio discovery endpoints.
// Redirect the user:
return Socialite::driver('authzio')
    ->scopes(['openid', 'profile', 'email'])
    ->redirect();

// Handle the callback:
$user = Socialite::driver('authzio')->user();</code></pre>

<h2>Node.js</h2>
<pre><code>import { AuthorizationCode } from 'simple-oauth2';

const client = new AuthorizationCode({
  client: {
    id: process.env.AUTHZIO_CLIENT_ID,
    secret: process.env.AUTHZIO_CLIENT_SECRET,
  },
  auth: {
    tokenHost: 'https://your-authzio-host',
    authorizePath: '/oauth/authorize',
    tokenPath: '/api/oauth/token',
  },
});

const url = client.authorizeURL({
  redirect_uri: 'https://app.example.com/callback',
  scope: 'openid profile email',
  state: crypto.randomUUID(),
});</code></pre>

<h2>Python</h2>
<pre><code># Use any OIDC client with PKCE support, for example Authlib.
from authlib.integrations.flask_client import OAuth

oauth = OAuth(app)
oauth.register(
    name='authzio',
    server_metadata_url='https://your-authzio-host/.well-known/openid-configuration',
    client_id='YOUR_CLIENT_ID',
    client_secret='YOUR_CLIENT_SECRET',
    client_kwargs={'scope': 'openid profile email'},
)</code></pre>

<h2>Verify the integration</h2>
<ol>
    <li>Sign in through the hosted authorization screen.</li>
    <li>Confirm the callback receives a <code>code</code> and matching <code>state</code>.</li>
    <li>Exchange the code at the token endpoint and verify the ID token signature using the JWKS URL.</li>
    <li>Call the UserInfo endpoint and confirm the returned <code>sub</code> matches the ID token.</li>
    <li>Test logout through the <code>end_session_endpoint</code> and confirm your app session is cleared.</li>
</ol>

<h2>Need something else?</h2>
<p>
    See the <a href="{{ route('docs', ['page' => 'oauth-oidc']) }}">OAuth &amp; OIDC guide</a> for client configuration,
    token rotation, and scopes, or use the <a href="{{ route('docs', ['page' => 'api']) }}">REST API reference</a>
    to manage users, organizations, and webhooks.
</p>
@endsection
