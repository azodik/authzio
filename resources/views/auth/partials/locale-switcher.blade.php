@php
    $languageNames = [
        'en' => 'English',
        'fr' => 'Français',
        'de' => 'Deutsch',
        'es' => 'Español',
        'hi' => 'हिन्दी',
    ];
@endphp
@if (($allow_locale_switch ?? false) && count($available_locales ?? []) > 1)
    <div class="form-chrome">
        <label class="locale-switch">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="M3 12h18"></path>
                <path d="M12 3a14 14 0 0 1 0 18a14 14 0 0 1 0-18Z"></path>
            </svg>
            <span class="sr-only">{{ __('Language') }}</span>
            <select id="hosted-locale" aria-label="{{ __('Language') }}">
                @foreach ($available_locales as $code)
                    <option value="{{ $code }}" @selected(($locale ?? 'en') === $code)>{{ $languageNames[$code] ?? strtoupper($code) }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <script>
        (() => {
            const select = document.getElementById('hosted-locale');
            if (!select) return;
            select.addEventListener('change', () => {
                const url = new URL(window.location.href);
                url.searchParams.set('ui_locales', select.value);
                window.location.assign(url.toString());
            });
        })();
    </script>
@endif
