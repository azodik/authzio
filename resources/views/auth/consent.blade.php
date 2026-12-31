<!DOCTYPE html>
<html lang="{{ $locale ?? 'en' }}" class="{{ $theme_class ?? 'theme-light' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Authorize access') }} — {{ $client->name }}</title>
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
    $scopeDescriptions = [
        'openid' => __('Sign you in with your Authzio account'),
        'profile' => __('Read your basic profile, including your name'),
        'email' => __('Read your email address and verification status'),
        'offline_access' => __('Keep you signed in with refresh tokens'),
    ];
@endphp
<div class="{{ $layout_class ?? 'layout layout--form-right' }}">
    @include('auth.partials.hosted-brand-panel', [
        'brandDescription' => __('Review what this application is requesting.'),
    ])
    <main class="main">
        <div class="form-wrap">
            @include('auth.partials.hosted-mobile-brand')
            @include('auth.partials.locale-switcher')
            @include('auth.partials.hosted-app-context')

            <h1>{{ __('Authorize :app', ['app' => $client->name]) }}</h1>
            <p class="lede">
                {{ __('Signed in as :email. This application is requesting access to your account.', ['email' => $user->email]) }}
            </p>

            @if ($errors->any())
                <p class="alert error" role="alert">{{ $errors->first() }}</p>
            @endif

            <div class="permissions">
                @foreach ($scopes as $scope)
                    <div class="permission">
                        <span class="permission-check" aria-hidden="true">✓</span>
                        <span>
                            <strong>{{ $scope }}</strong>
                            <span class="hint">{{ $scopeDescriptions[$scope] ?? __('Access your account') }}</span>
                        </span>
                    </div>
                @endforeach
            </div>

            <form method="post" action="{{ route('oauth.consent.submit') }}">
                @csrf
                <button class="primary" type="submit" name="decision" value="approve">{{ __('Allow access') }}</button>
                <button class="ghost" type="submit" name="decision" value="deny" formnovalidate>{{ __('Deny') }}</button>
            </form>
        </div>
        @include('auth.partials.hosted-auth-footer')
    </main>
</div>
@include('auth.partials.hosted-auth-scripts')
</body>
</html>
