import { RotateCcw } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { SearchableSelect } from '@/components/SearchableSelect';
import { useI18n } from '@/hooks/useI18n';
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
    const { t } = useI18n();
    const [tokenText, setTokenText] = useState(() =>
        JSON.stringify(draft.loginThemeTokens, null, 2),
    );
    const [tokenError, setTokenError] = useState<string | null>(null);
    const previousPreset = useRef(draft.loginThemePreset);

    useEffect(() => {
        if (previousPreset.current === draft.loginThemePreset) {
            return;
        }
        previousPreset.current = draft.loginThemePreset;
        setTokenText(JSON.stringify(draft.loginThemeTokens, null, 2));
        setTokenError(null);
    }, [draft.loginThemePreset, draft.loginThemeTokens]);

    function onTokenTextChange(next: string): void {
        setTokenText(next);
        try {
            const parsed = JSON.parse(next) as unknown;
            if (parsed === null || typeof parsed !== 'object' || Array.isArray(parsed)) {
                setTokenError(t('console.page.app_login.theme_tokens_object_error'));
                return;
            }
            setTokenError(null);
            setDraft({
                ...draft,
                loginThemeTokens: parsed as ApplicationDraft['loginThemeTokens'],
            });
        } catch {
            setTokenError(t('console.page.app_login.theme_tokens_invalid_json'));
        }
    }

    function resetTokens(): void {
        setTokenError(null);
        setTokenText(JSON.stringify(defaultLoginThemeTokens, null, 2));
        setDraft({ ...draft, loginThemeTokens: { ...defaultLoginThemeTokens } });
    }

    return (
        <>
            <LoginField label={t('console.page.app_login.custom_theme_tokens')}>
                <div className="flex flex-wrap items-start justify-between gap-2">
                    <p className="max-w-md text-xs leading-relaxed text-ink-soft/70">
                        {t('console.page.app_login.theme_tokens_help')}
                    </p>
                    <button
                        type="button"
                        onClick={resetTokens}
                        className="inline-flex items-center gap-1.5 rounded-lg border border-mist px-2.5 py-1.5 text-xs font-semibold text-ink-soft/80 transition-colors hover:bg-fog hover:text-ink"
                    >
                        <RotateCcw className="size-3.5" />
                        {t('console.page.app_login.reset_defaults')}
                    </button>
                </div>
                <textarea
                    name="tokens"
                    value={tokenText}
                    onChange={(event) => onTokenTextChange(event.target.value)}
                    spellCheck={false}
                    aria-label={t('console.page.app_login.theme_tokens_json')}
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
                        {t('console.page.app_login.example')}{' '}
                        <code className="font-mono">
                            {
                                '{ "primary": "#0F766E", "paper": { "light": "#FFFFFF", "dark": "#151C19" } }'
                            }
                        </code>
                    </p>
                )}
            </LoginField>
            <LoginField label={t('console.page.app_login.headline')}>
                <input
                    name="headline"
                    value={draft.headline}
                    onChange={(event) => setDraft({ ...draft, headline: event.target.value })}
                    className={inputClass}
                />
            </LoginField>
            <LoginField label={t('console.page.app_login.supporting_text')}>
                <textarea
                    name="loginDescription"
                    value={draft.loginDescription}
                    onChange={(event) =>
                        setDraft({ ...draft, loginDescription: event.target.value })
                    }
                    className={inputClass}
                />
            </LoginField>
            <LoginField label={t('console.page.app_login.button_label')}>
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
                {t('console.page.app_login.show_signup_link')}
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
                {t('console.page.app_login.show_forgot_link')}
            </label>
            <LoginField label={t('console.page.app_login.default_locale')}>
                <SearchableSelect
                    name="defaultLocale"
                    value={draft.defaultLocale}
                    onChange={(value) => setDraft({ ...draft, defaultLocale: value })}
                    options={['en', 'fr', 'de', 'es', 'hi'].map((locale) => ({
                        value: locale,
                        label: locale,
                    }))}
                    ariaLabel={t('console.page.app_login.default_locale')}
                    buttonClassName={inputClass}
                />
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
                {t('console.page.app_login.allow_locale_switch')}
            </label>
            <label className="flex gap-2 text-sm">
                <input
                    name="allowThemeSwitch"
                    type="checkbox"
                    checked={draft.allowThemeSwitch}
                    onChange={(event) =>
                        setDraft({ ...draft, allowThemeSwitch: event.target.checked })
                    }
                />
                {t('console.page.app_login.allow_theme_switch')}
            </label>
        </>
    );
}
