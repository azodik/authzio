@php
    $languageNames = [
        'en' => 'English',
        'fr' => 'Français',
        'de' => 'Deutsch',
        'es' => 'Español',
        'hi' => 'हिन्दी',
    ];
    $showLocaleSwitch = ($allow_locale_switch ?? false) && count($available_locales ?? []) > 1;
    $showThemeSwitch = $allow_theme_switch ?? false;
@endphp
@if ($showLocaleSwitch || $showThemeSwitch)
    <div class="form-chrome">
        @if ($showLocaleSwitch)
            <div class="locale-switch" data-locale-switch>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M3 12h18"></path>
                    <path d="M12 3a14 14 0 0 1 0 18a14 14 0 0 1 0-18Z"></path>
                </svg>
                <button
                    type="button"
                    class="locale-trigger"
                    id="hosted-locale"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-label="{{ __('Language') }}"
                >
                    <span data-locale-label>{{ $languageNames[$locale ?? 'en'] ?? strtoupper($locale ?? 'en') }}</span>
                </button>
                <div class="locale-menu" data-locale-menu hidden>
                    <div class="locale-search-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path stroke-linecap="round" d="m20 20-3.5-3.5"></path>
                        </svg>
                        <input
                            type="search"
                            class="locale-search"
                            placeholder="{{ __('Search…') }}"
                            aria-label="{{ __('Language') }}"
                            autocomplete="off"
                            data-locale-search
                        >
                    </div>
                    <div class="locale-options" role="listbox" aria-label="{{ __('Language') }}">
                        @foreach ($available_locales as $code)
                            <button
                                type="button"
                                class="locale-option"
                                role="option"
                                data-locale-option
                                data-value="{{ $code }}"
                                aria-selected="{{ ($locale ?? 'en') === $code ? 'true' : 'false' }}"
                            >
                                <span>{{ $languageNames[$code] ?? strtoupper($code) }}</span>
                                <svg class="locale-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4.5 4.5L19 7"></path>
                                </svg>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
        @include('auth.partials.hosted-theme-switcher')
    </div>
    @if ($showLocaleSwitch)
        <script>
            (() => {
                const root = document.querySelector('[data-locale-switch]');
                if (!root) return;
                const trigger = root.querySelector('.locale-trigger');
                const menu = root.querySelector('[data-locale-menu]');
                const search = root.querySelector('[data-locale-search]');
                const options = Array.from(root.querySelectorAll('[data-locale-option]'));
                if (!trigger || !menu || !search) return;

                const close = () => {
                    menu.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                };
                const open = () => {
                    menu.hidden = false;
                    trigger.setAttribute('aria-expanded', 'true');
                    search.value = '';
                    options.forEach((option) => {
                        option.hidden = false;
                    });
                    search.focus();
                };
                trigger.addEventListener('click', () => {
                    if (menu.hidden) {
                        open();
                    } else {
                        close();
                    }
                });
                search.addEventListener('input', () => {
                    const query = search.value.trim().toLowerCase();
                    options.forEach((option) => {
                        option.hidden = query !== '' && !option.textContent.toLowerCase().includes(query);
                    });
                });
                options.forEach((option) => {
                    option.addEventListener('click', () => {
                        const url = new URL(window.location.href);
                        url.searchParams.set('ui_locales', option.dataset.value);
                        window.location.assign(url.toString());
                    });
                });
                document.addEventListener('pointerdown', (event) => {
                    if (!root.contains(event.target)) close();
                });
                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        close();
                        trigger.focus();
                    }
                });
            })();
        </script>
    @endif
@endif
