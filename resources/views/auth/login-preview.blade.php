<!DOCTYPE html>
<html lang="{{ $locale ?? 'en' }}" class="{{ $theme_class ?? 'theme-light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $preview_view === 'signup' ? __('Create account') : ($preview_view === 'forgot' ? __('Forgot password') : ($client->login_headline ?: __('Sign in'))) }} — {{ $client->name }}</title>
    <style>
        :root {
            --primary: {{ $client->primary_color ?: '#0F766E' }};
            --bg: {{ $client->background_color ?: '#F3F4F6' }};
        }
    </style>
    @include('auth.partials.hosted-login-styles')
</head>
<body>
@php
    $showPassword = $methods['password'] ?? true;
    $showOtp = $methods['email_otp'] ?? false;
    $showPasskey = $methods['passkey'] ?? false;
    $methodCount = (int) $showPassword + (int) $showOtp + (int) $showPasskey;
    $defaultPanel = $showPassword ? 'password' : ($showOtp ? 'otp' : 'passkey');
    $view = $preview_view ?? 'login';
    $loginUrl = route('login.preview', ['organization' => $organization->id, 'oauthClient' => $client, 'view' => 'login']);
    $signupUrl = route('login.preview', ['organization' => $organization->id, 'oauthClient' => $client, 'view' => 'signup']);
    $forgotUrl = route('login.preview', ['organization' => $organization->id, 'oauthClient' => $client, 'view' => 'forgot']);
@endphp
<div class="preview-badge">{{ __('Preview · not live') }}</div>
<div class="{{ $layout_class ?? 'layout layout--form-right' }}">
    @include('auth.partials.hosted-brand-panel', [
        'brandDescription' => $view === 'forgot'
            ? __('Reset your password to get back into your account.')
            : ($view === 'signup'
                ? __('Create your account to get started.')
                : ($client->login_description ?: __('Sign in to continue to your account securely.'))),
    ])
    <main class="main">
        <div class="form-wrap">
            @include('auth.partials.hosted-mobile-brand')
            @include('auth.partials.locale-switcher')
            @include('auth.partials.hosted-app-context')

            @if ($view === 'forgot')
                <h1>{{ __('Forgot password') }}</h1>
                <p class="lede">{{ __('Enter your email and we’ll send a reset link if an account exists.') }}</p>

                @if ($sent)
                    <p class="alert ok">{{ __('If an account exists for that email, we sent password reset instructions.') }}</p>
                    <a class="primary" href="{{ $loginUrl }}">{{ __('Back to sign in') }}</a>
                @else
                    <form method="get" action="{{ route('login.preview', ['organization' => $organization->id, 'oauthClient' => $client]) }}">
                        <input type="hidden" name="view" value="forgot">
                        <input type="hidden" name="sent" value="1">
                        <label class="field">{{ __('Email') }}
                            <input name="email" type="email" value="alex@example.com" autocomplete="username">
                        </label>
                        <button class="primary" type="submit">{{ __('Send reset link') }}</button>
                    </form>
                    <div class="footer">
                        <p class="meta"><a href="{{ $loginUrl }}">{{ __('Back to sign in') }}</a></p>
                    </div>
                @endif
            @elseif ($view === 'signup')
                <h1>{{ __('Create account') }}</h1>
                <p class="lede">{{ __('Create your :app account.', ['app' => $client->name]) }}</p>

                <form onsubmit="event.preventDefault()">
                    <label class="field">{{ __('Name') }}
                        <input name="name" type="text" value="Alex Rivera" autocomplete="name">
                    </label>
                    <label class="field">{{ __('Email') }}
                        <input name="email" type="email" value="alex@example.com" autocomplete="email">
                    </label>
                    <label class="field">{{ __('Password') }}
                        <input name="password" type="password" value="Password123!" autocomplete="new-password">
                    </label>
                    <label class="field">{{ __('Confirm password') }}
                        <input name="password_confirmation" type="password" value="Password123!" autocomplete="new-password">
                    </label>
                    @include('auth.partials.legal', ['client' => $client])
                    <button class="primary" type="submit">{{ __('Create account') }}</button>
                </form>

                <div class="footer">
                    <p class="meta">{{ __('Already have an account?') }} <a href="{{ $loginUrl }}">{{ __('Sign in') }}</a></p>
                </div>
            @else
                <h1>{{ $client->login_headline ?: __('Sign in') }}</h1>
                <p class="lede">{{ $client->login_description ?: __('Continue to :app', ['app' => $client->name]) }}</p>

                @if (count($socialProviders) > 0)
                    <div class="social">
                        @foreach ($socialProviders as $provider)
                            <a class="ghost" href="#preview" onclick="return false">@include('auth.partials.social-icon', ['provider' => $provider]){{ __('Continue with :provider', ['provider' => $provider['label']]) }}</a>
                        @endforeach
                    </div>
                    @if ($methodCount > 0)
                        <div class="divider">{{ __('or') }}</div>
                    @endif
                @endif

                @if ($methodCount > 1)
                    <div class="methods" role="tablist" aria-label="{{ __('Sign-in methods') }}">
                        @if ($showPassword)
                            <button type="button" class="{{ $defaultPanel === 'password' ? 'active' : '' }}" data-tab="password" role="tab" aria-selected="{{ $defaultPanel === 'password' ? 'true' : 'false' }}"><svg class="method-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4.5" y="10.5" width="15" height="10" rx="2"></rect><path d="M8 10.5V8a4 4 0 0 1 8 0v2.5"></path></svg>{{ __('Password') }}</button>
                        @endif
                        @if ($showOtp)
                            <button type="button" class="{{ $defaultPanel === 'otp' ? 'active' : '' }}" data-tab="otp" role="tab" aria-selected="{{ $defaultPanel === 'otp' ? 'true' : 'false' }}"><svg class="method-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="5.5" width="17" height="13" rx="2"></rect><path d="M4 7l8 6 8-6"></path></svg>{{ __('Email code') }}</button>
                        @endif
                        @if ($showPasskey)
                            <button type="button" class="{{ $defaultPanel === 'passkey' ? 'active' : '' }}" data-tab="passkey" role="tab" aria-selected="{{ $defaultPanel === 'passkey' ? 'true' : 'false' }}"><svg class="method-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="12" r="3.5"></circle><path d="M12.5 12h7M17 12v3M15 12v2"></path></svg>{{ __('Passkey') }}</button>
                        @endif
                    </div>
                @endif

                @if ($showPassword)
                    <div class="step {{ $defaultPanel === 'password' ? 'active' : '' }}" data-panel="password">
                        <form onsubmit="event.preventDefault()">
                            <label class="field">{{ __('Email') }}
                                <input name="email" type="email" value="alex@example.com" autocomplete="username">
                            </label>
                            <label class="field">{{ __('Password') }}
                                <input name="password" type="password" value="Password123!" autocomplete="current-password">
                            </label>
                            @if ($client->show_forgot_password_link ?? true)
                                <div class="row-links"><a href="{{ $forgotUrl }}">{{ __('Forgot password?') }}</a></div>
                            @endif
                            @include('auth.partials.legal', ['client' => $client])
                            <button class="primary" type="submit">{{ $client->login_button_label ?: __('Continue') }}</button>
                        </form>
                    </div>
                @endif

                @if ($showOtp)
                    <div class="step {{ $defaultPanel === 'otp' ? 'active' : '' }}" data-panel="otp">
                        <form onsubmit="event.preventDefault()">
                            <label class="field">{{ __('Email') }}
                                <input name="email" type="email" value="alex@example.com" autocomplete="username">
                            </label>
                            <p class="hint">{{ __('We’ll email you a one-time code. No password needed.') }}</p>
                            @include('auth.partials.legal', ['client' => $client])
                            <button class="primary" type="submit">{{ __('Send code') }}</button>
                        </form>
                    </div>
                @endif

                @if ($showPasskey)
                    <div class="step {{ $defaultPanel === 'passkey' ? 'active' : '' }}" data-panel="passkey">
                        <p class="hint">{{ __('Use Face ID, Touch ID, or a security key.') }}</p>
                        @include('auth.partials.legal', ['client' => $client])
                        <button class="primary" type="button">{{ __('Continue with passkey') }}</button>
                    </div>
                @endif

                @if ($methodCount === 0)
                    <p class="hint">{{ __('No sign-in methods are enabled for this application yet.') }}</p>
                @endif

                <div class="footer">
                    @if ($client->show_signup_link)
                        <p class="meta">{{ __('Need an account?') }} <a href="{{ $signupUrl }}">{{ __('Sign up') }}</a></p>
                    @endif
                </div>
            @endif
        </div>
        @include('auth.partials.hosted-auth-footer')
    </main>
</div>
<script>
(() => {
    document.querySelectorAll('[data-tab]').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-tab]').forEach((b) => {
                b.classList.remove('active');
                b.setAttribute('aria-selected', 'false');
            });
            document.querySelectorAll('[data-panel]').forEach((p) => p.classList.remove('active'));
            btn.classList.add('active');
            btn.setAttribute('aria-selected', 'true');
            document.querySelector(`[data-panel="${btn.dataset.tab}"]`)?.classList.add('active');
        });
    });
})();
</script>
@include('auth.partials.hosted-auth-scripts')
</body>
</html>
