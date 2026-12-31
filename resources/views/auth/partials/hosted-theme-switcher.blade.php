@if ($allow_theme_switch ?? false)
    <div class="theme-switch" data-theme-switch>
        <button
            type="button"
            class="locale-trigger theme-trigger"
            id="hosted-theme"
            data-theme-trigger
            aria-haspopup="listbox"
            aria-expanded="false"
            aria-label="{{ __('console.theme') }}"
        >
            <span class="theme-trigger-icon" aria-hidden="true">
                <svg data-theme-icon="light" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                <svg data-theme-icon="dark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M20.5 14.5A8.5 8.5 0 019.5 3.5a7 7 0 1011 11z"/></svg>
                <svg data-theme-icon="system" class="is-visible" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
            </span>
            <span data-theme-label>{{ __('console.theme.system') }}</span>
        </button>
        <div class="locale-menu theme-menu" data-theme-menu role="listbox" aria-label="{{ __('console.theme') }}" hidden>
            <button type="button" class="locale-option theme-option" role="option" data-theme-option="light" aria-selected="false">
                <span class="theme-option-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
                    {{ __('console.theme.light') }}
                </span>
                <svg class="locale-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4.5 4.5L19 7"/></svg>
            </button>
            <button type="button" class="locale-option theme-option" role="option" data-theme-option="dark" aria-selected="false">
                <span class="theme-option-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.5 14.5A8.5 8.5 0 019.5 3.5a7 7 0 1011 11z"/></svg>
                    {{ __('console.theme.dark') }}
                </span>
                <svg class="locale-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4.5 4.5L19 7"/></svg>
            </button>
            <button type="button" class="locale-option theme-option" role="option" data-theme-option="system" aria-selected="false">
                <span class="theme-option-label">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>
                    {{ __('console.theme.system') }}
                </span>
                <svg class="locale-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4.5 4.5L19 7"/></svg>
            </button>
        </div>
    </div>
@endif
