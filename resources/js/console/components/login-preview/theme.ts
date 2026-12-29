import type { LoginPreviewProps, PreviewTheme, PreviewView } from './types';

export function resolvePreviewTheme(props: LoginPreviewProps): PreviewTheme {
    const dark = props.loginTheme === 'dark';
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
    const primary = pickToken('primary', props.primaryColor || '#0F766E');
    const background = pickToken('bg', props.backgroundColor || '#F3F4F6');
    const ink = pickToken('ink', dark ? '#EDF2EF' : '#111827');
    const muted = pickToken('muted', dark ? '#A8B3AC' : '#5B6572');
    const faint = pickToken('faint', dark ? '#7A8680' : '#8B95A1');
    const line = pickToken('line', dark ? '#2A3531' : '#E5E7EB');
    const field = pickToken('field', dark ? '#1C2622' : '#F9FAFB');
    const paper = pickToken('paper', dark ? '#151C19' : '#FFFFFF');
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

export function moduleDescription(view: PreviewView, description: string): string {
    if (view === 'forgot') {
        return 'Reset your password to get back into your account.';
    }
    if (view === 'signup') {
        return 'Create your account to get started.';
    }
    return description || 'Sign in to continue to your account securely.';
}
