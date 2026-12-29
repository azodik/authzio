import type { UserPreferences } from '../../types';

export function applyThemeClass(theme: UserPreferences['theme']): void {
    const root = document.documentElement;
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const dark = theme === 'dark' || (theme === 'system' && prefersDark);
    root.classList.toggle('dark', dark);
    root.style.colorScheme = dark ? 'dark' : 'light';

    try {
        localStorage.setItem('authzio-theme', theme);
    } catch {
        /* ignore quota / private mode */
    }
}

export const localeLabels: Record<string, string> = {
    en: 'English',
    fr: 'Français',
    de: 'Deutsch',
    es: 'Español',
    hi: 'हिन्दी',
};
