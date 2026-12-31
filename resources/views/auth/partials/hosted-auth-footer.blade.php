@if ($client->terms_url || $client->privacy_url)
    <footer class="auth-footer">
        <div class="auth-footer-links">
            @if ($client->terms_url)
                <a href="{{ $client->terms_url }}" target="_blank" rel="noreferrer">{{ __('Terms') }}</a>
            @endif
            @if ($client->privacy_url)
                <a href="{{ $client->privacy_url }}" target="_blank" rel="noreferrer">{{ __('Privacy') }}</a>
            @endif
        </div>
    </footer>
@endif
