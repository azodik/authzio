import { RotateCcw } from 'lucide-react';
import { useState } from 'react';
import { cx } from '@/lib/ui';
import {
    type ApplicationDraft,
    defaultLoginThemeTokens,
    type SetApplicationDraft,
} from './applicationEditor';
import { loginInputClass as inputClass, LoginField } from './LoginField';

export function LoginContentSection({
    draft,
    setDraft,
}: {
    draft: ApplicationDraft;
    setDraft: SetApplicationDraft;
}) {
    const [tokenText, setTokenText] = useState(() =>
        JSON.stringify(draft.loginThemeTokens, null, 2),
    );
    const [tokenError, setTokenError] = useState<string | null>(null);

    function onTokenTextChange(next: string): void {
        setTokenText(next);
        try {
            const parsed = JSON.parse(next) as unknown;
            if (parsed === null || typeof parsed !== 'object' || Array.isArray(parsed)) {
                setTokenError('Theme tokens must be a JSON object.');
                return;
            }
            setTokenError(null);
            setDraft({
                ...draft,
                loginThemeTokens: parsed as ApplicationDraft['loginThemeTokens'],
            });
        } catch {
            setTokenError('Invalid JSON. Fix the syntax to apply these tokens.');
        }
    }

    function resetTokens(): void {
        setTokenError(null);
        setTokenText(JSON.stringify(defaultLoginThemeTokens, null, 2));
        setDraft({ ...draft, loginThemeTokens: { ...defaultLoginThemeTokens } });
    }

    return (
        <>
            <LoginField label="Custom theme tokens (JSON)">
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <p className="max-w-md text-xs leading-relaxed text-ink-soft/70">
                        CSS custom properties for the hosted login, without the{' '}
                        <code className="font-mono">--</code> prefix. Each value is a string or{' '}
                        <code className="font-mono">{'{ light, dark }'}</code>. Defaults are
                        pre-filled; edit only what you want to override.
                    </p>
                    <button
                        type="button"
                        onClick={resetTokens}
                        className="inline-flex items-center gap-1.5 rounded-lg border border-mist px-2.5 py-1.5 text-xs font-semibold text-ink-soft/80 transition-colors hover:bg-fog hover:text-ink"
                    >
                        <RotateCcw className="size-3.5" />
                        Reset to defaults
                    </button>
                </div>
                <textarea
                    name="tokens"
                    value={tokenText}
                    onChange={(event) => onTokenTextChange(event.target.value)}
                    spellCheck={false}
                    aria-label="Theme tokens JSON"
                    className={cx(
                        inputClass,
                        'mt-2 min-h-56 w-full resize-y font-mono text-xs leading-relaxed',
                        tokenError !== null ? 'border-danger' : '',
                    )}
                />
                {tokenError !== null ? (
                    <p className="mt-1.5 text-xs text-danger" role="alert">
                        {tokenError}
                    </p>
                ) : (
                    <p className="mt-1.5 text-xs text-ink-soft/60">
                        Example:{' '}
                        <code className="font-mono">
                            {
                                '{ "primary": "#0F766E", "paper": { "light": "#FFFFFF", "dark": "#151C19" } }'
                            }
                        </code>
                    </p>
                )}
            </LoginField>
            <LoginField label="Headline">
                <input
                    name="headline"
                    value={draft.headline}
                    onChange={(event) => setDraft({ ...draft, headline: event.target.value })}
                    className={inputClass}
                />
            </LoginField>
            <LoginField label="Supporting text">
                <textarea
                    name="loginDescription"
                    value={draft.loginDescription}
                    onChange={(event) =>
                        setDraft({ ...draft, loginDescription: event.target.value })
                    }
                    className={inputClass}
                />
            </LoginField>
            <LoginField label="Button label">
                <input
                    name="buttonLabel"
                    value={draft.buttonLabel}
                    onChange={(event) => setDraft({ ...draft, buttonLabel: event.target.value })}
                    className={inputClass}
                />
            </LoginField>
            <label className="flex gap-2 text-sm">
                <input
                    name="showSignupLink"
                    type="checkbox"
                    checked={draft.showSignupLink}
                    onChange={(event) =>
                        setDraft({ ...draft, showSignupLink: event.target.checked })
                    }
                />
                Show sign-up link
            </label>
            <label className="flex gap-2 text-sm">
                <input
                    name="showForgotPasswordLink"
                    type="checkbox"
                    checked={draft.showForgotPasswordLink}
                    onChange={(event) =>
                        setDraft({ ...draft, showForgotPasswordLink: event.target.checked })
                    }
                />
                Show forgot password link
            </label>
            <LoginField label="Default locale">
                <select
                    name="defaultLocale"
                    value={draft.defaultLocale}
                    onChange={(event) => setDraft({ ...draft, defaultLocale: event.target.value })}
                    className={inputClass}
                >
                    {['en', 'fr', 'de', 'es', 'hi'].map((locale) => (
                        <option key={locale}>{locale}</option>
                    ))}
                </select>
            </LoginField>
            <label className="flex gap-2 text-sm">
                <input
                    name="allowLocaleSwitch"
                    type="checkbox"
                    checked={draft.allowLocaleSwitch}
                    onChange={(event) =>
                        setDraft({ ...draft, allowLocaleSwitch: event.target.checked })
                    }
                />
                Allow users to switch locale
            </label>
        </>
    );
}
