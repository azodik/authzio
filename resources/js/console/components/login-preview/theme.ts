import { findLoginThemePreset } from './themePresets';
import type { LoginPreviewProps, PreviewTheme, PreviewView } from './types';

type Translate = (key: string, replacements?: Record<string, string | number>) => string;

export function resolvePreviewTheme(props: LoginPreviewProps): PreviewTheme {
    const dark = props.loginTheme === 'dark';
    const preset = findLoginThemePreset(props.loginThemePreset);
    const presetTokens = preset.tokens;
    const tokens = Object.fromEntries(
        Object.entries(props.themeTokens ?? {}).map(([key, value]) => [
            key.replace(/^--/, ''),
            value,
        ]),
    );
    const pickToken = (name: string, fallback: string): string => {
        const value = tokens[name];
        if (typeof value === 'string') {
            return value;
        }
        if (value && typeof value === 'object') {
            const themeValue = dark ? value.dark : value.light;
            return typeof themeValue === 'string' && themeValue !== '' ? themeValue : fallback;
        }
        return fallback;
    };
    const primary = pickToken(
        'primary',
        dark ? preset.primaryDark : props.primaryColor || preset.primary,
    );
    const background = pickToken(
        'bg',
        dark ? preset.backgroundDark : props.backgroundColor || preset.background,
    );
    const ink = pickToken('ink', presetTokens.ink[dark ? 'dark' : 'light']);
    const muted = pickToken('muted', presetTokens.muted[dark ? 'dark' : 'light']);
    const faint = pickToken('faint', presetTokens.faint[dark ? 'dark' : 'light']);
    const line = pickToken('line', presetTokens.line[dark ? 'dark' : 'light']);
    const field = pickToken('field', presetTokens.field[dark ? 'dark' : 'light']);
    const paper = pickToken('paper', presetTokens.paper[dark ? 'dark' : 'light']);
    const shadowCard = dark
        ? '0 1px 2px rgba(0, 0, 0, 0.5), 0 20px 48px -20px rgba(0, 0, 0, 0.7)'
        : '0 1px 2px rgba(16, 24, 40, 0.05), 0 16px 40px -20px rgba(16, 24, 40, 0.22)';

    return {
        dark,
        primary,
        background,
        ink,
        muted,
        faint,
        line,
        field,
        paper,
        shadowCard,
        inputStyle: { border: `1px solid ${line}`, background: field, color: ink },
        linkStyle: { color: primary },
    };
}

export function moduleDescription(view: PreviewView, description: string, t: Translate): string {
    if (view === 'forgot') {
        return t('console.page.login_preview.mod_forgot');
    }
    if (view === 'signup') {
        return t('console.page.login_preview.mod_signup');
    }
    return description || t('console.page.login_preview.mod_signin');
}
