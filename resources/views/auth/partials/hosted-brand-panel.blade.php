@php($backgroundImage = $client->login_background_image_url ?? null)
<aside class="brand @if ($backgroundImage) brand--image @endif" aria-hidden="false" @if ($backgroundImage) style="background-image: linear-gradient(180deg, rgba(4, 20, 18, 0.64), rgba(4, 20, 18, 0.3)), url('{{ $backgroundImage }}');" @endif>
    <div class="brand-top">
        @if ($client->logo_url)
            <div class="brand-mark"><img src="{{ $client->logo_url }}" alt=""></div>
        @else
            <div class="brand-mark">{{ strtoupper(substr($client->name, 0, 1)) }}</div>
        @endif
        <h2>{{ $client->name }}</h2>
        <p>{{ $brandDescription ?? ($client->login_description ?: __('Sign in to continue to your account securely.')) }}</p>
    </div>
    <div class="brand-bottom">{{ __('Hosted authentication') }}</div>
</aside>
