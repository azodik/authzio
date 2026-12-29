import { RotateCcw } from 'lucide-react';
import { type ReactNode, useState } from 'react';
import { inputClass as baseInputClass, cx } from '@/lib/ui';
import {
    type ApplicationDraft,
    defaultLoginThemeTokens,
    type SetApplicationDraft,
} from './applicationEditor';

const inputClass = cx(baseInputClass, 'w-full px-3 py-2.5 text-sm');
function Field({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="block text-sm">
            <span className="mb-1.5 block font-medium">{label}</span>
            {children}
        </div>
    );
}

export function LoginSection({
    draft,
    setDraft,
    uploading,
    onUpload,
    onRemove,
}: {
    draft: ApplicationDraft;
    setDraft: SetApplicationDraft;
    uploading: boolean;
    onUpload: (file: File) => void;
    onRemove: () => void;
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
        <section className="rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
            <h2 className="font-display text-lg font-semibold">Login web UI</h2>
            <div className="mt-5 space-y-4">
                <Field label="Logo">
                    <div className="flex items-center gap-3">
                        {draft.logoUrl && (
                            <img
                                src={draft.logoUrl}
                                alt=""
                                className="size-12 rounded-lg border border-mist object-contain"
                            />
                        )}
                        <label className="cursor-pointer rounded-lg border border-mist px-3 py-2 transition-colors hover:bg-fog">
                            {uploading ? 'Uploading…' : 'Upload image'}
                            <input
                                name="logoFile"
                                type="file"
                                accept="image/png,image/jpeg,image/gif,image/webp"
                                className="sr-only"
                                disabled={uploading}
                                onChange={(event) => {
                                    const file = event.target.files?.[0];
                                    if (file) onUpload(file);
                                }}
                            />
                        </label>
                        {draft.logoUrl && (
                            <button
                                type="button"
                                onClick={onRemove}
                                className="text-sm text-danger"
                            >
                                Remove
                            </button>
                        )}
                    </div>
                    <input
                        name="logoUrl"
                        value={draft.logoUrl}
                        onChange={(event) => setDraft({ ...draft, logoUrl: event.target.value })}
                        className={`${inputClass} mt-2`}
                    />
                </Field>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Primary color">
                        <input
                            name="primaryColor"
                            type="color"
                            value={draft.primaryColor}
                            onChange={(event) =>
                                setDraft({ ...draft, primaryColor: event.target.value })
                            }
                            className="h-10 w-full"
                        />
                    </Field>
                    <Field label="Background color">
                        <input
                            name="backgroundColor"
                            type="color"
                            value={draft.backgroundColor}
                            onChange={(event) =>
                                setDraft({ ...draft, backgroundColor: event.target.value })
                            }
                            className="h-10 w-full"
                        />
                    </Field>
                </div>
                <Field label="Layout">
                    <div className="grid gap-2 sm:grid-cols-3">
                        {(
                            [
                                { value: 'centered', label: 'Centered' },
                                { value: 'form_right', label: 'Form on right' },
                                { value: 'form_left', label: 'Form on left' },
                            ] as const
                        ).map((option) => {
                            const selected = draft.loginLayout === option.value;
                            return (
                                <label
                                    key={option.value}
                                    className={`flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2.5 text-sm transition-colors ${
                                        selected
                                            ? 'border-teal bg-teal/5 font-medium'
                                            : 'border-mist hover:bg-fog/60'
                                    }`}
                                >
                                    <input
                                        type="radio"
                                        name="login_layout"
                                        value={option.value}
                                        checked={selected}
                                        onChange={() =>
                                            setDraft((current) => ({
                                                ...current,
                                                loginLayout: option.value,
                                            }))
                                        }
                                    />
                                    {option.label}
                                </label>
                            );
                        })}
                    </div>
                </Field>
                <Field label="Theme">
                    <div className="grid gap-2 sm:grid-cols-2">
                        {(
                            [
                                { value: 'light', label: 'Light' },
                                { value: 'dark', label: 'Dark' },
                            ] as const
                        ).map((option) => {
                            const selected = draft.loginTheme === option.value;
                            return (
                                <label
                                    key={option.value}
                                    className={`flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2.5 text-sm transition-colors ${
                                        selected
                                            ? 'border-teal bg-teal/5 font-medium'
                                            : 'border-mist hover:bg-fog/60'
                                    }`}
                                >
                                    <input
                                        type="radio"
                                        name="login_theme"
                                        value={option.value}
                                        checked={selected}
                                        onChange={() =>
                                            setDraft((current) => ({
                                                ...current,
                                                loginTheme: option.value,
                                            }))
                                        }
                                    />
                                    {option.label}
                                </label>
                            );
                        })}
                    </div>
                </Field>
                <Field label="Custom theme tokens (JSON)">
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
                </Field>
                <Field label="Headline">
                    <input
                        name="headline"
                        value={draft.headline}
                        onChange={(event) => setDraft({ ...draft, headline: event.target.value })}
                        className={inputClass}
                    />
                </Field>
                <Field label="Supporting text">
                    <textarea
                        name="loginDescription"
                        value={draft.loginDescription}
                        onChange={(event) =>
                            setDraft({ ...draft, loginDescription: event.target.value })
                        }
                        className={inputClass}
                    />
                </Field>
                <Field label="Button label">
                    <input
                        name="buttonLabel"
                        value={draft.buttonLabel}
                        onChange={(event) =>
                            setDraft({ ...draft, buttonLabel: event.target.value })
                        }
                        className={inputClass}
                    />
                </Field>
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
                <Field label="Default locale">
                    <select
                        name="defaultLocale"
                        value={draft.defaultLocale}
                        onChange={(event) =>
                            setDraft({ ...draft, defaultLocale: event.target.value })
                        }
                        className={inputClass}
                    >
                        {['en', 'fr', 'de', 'es', 'hi'].map((locale) => (
                            <option key={locale}>{locale}</option>
                        ))}
                    </select>
                </Field>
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
            </div>
        </section>
    );
}
