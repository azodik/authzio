import type { ReactNode } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { inputClass as baseInputClass, cx } from '@/lib/ui';
import type { ApplicationDraft, SetApplicationDraft } from './applicationEditor';

const inputClass = cx(baseInputClass, 'w-full px-3 py-2.5 text-sm');
function Field({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="block text-sm">
            <span className="mb-1.5 block font-medium">{label}</span>
            {children}
        </div>
    );
}
function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="rounded-2xl border border-mist bg-paper-elevated p-6 shadow-card">
            <h2 className="font-display text-lg font-semibold">{title}</h2>
            <div className="mt-5 space-y-4">{children}</div>
        </section>
    );
}

export function PolicySection({
    kind,
    draft,
    setDraft,
}: {
    kind: 'password' | 'security' | 'legal' | 'settings';
    draft: ApplicationDraft;
    setDraft: SetApplicationDraft;
}) {
    const { t } = useI18n();
    if (kind === 'password')
        return (
            <Section title={t('console.page.app_policy.password_title')}>
                <Field label={t('console.page.app_policy.minimum_length')}>
                    <input
                        name="min_length"
                        type="number"
                        min={8}
                        max={128}
                        value={draft.passwordPolicy.min_length}
                        onChange={(event) =>
                            setDraft({
                                ...draft,
                                passwordPolicy: {
                                    ...draft.passwordPolicy,
                                    min_length: Number(event.target.value),
                                },
                            })
                        }
                        className={inputClass}
                    />
                </Field>
                {(
                    [
                        ['require_mixed_case', 'console.page.app_policy.require_mixed_case'],
                        ['require_numbers', 'console.page.app_policy.require_numbers'],
                        ['require_symbols', 'console.page.app_policy.require_symbols'],
                    ] as const
                ).map(([key, labelKey]) => (
                    <label key={key} className="flex gap-2 text-sm">
                        <input
                            name={key}
                            type="checkbox"
                            checked={draft.passwordPolicy[key]}
                            onChange={(event) =>
                                setDraft({
                                    ...draft,
                                    passwordPolicy: {
                                        ...draft.passwordPolicy,
                                        [key]: event.target.checked,
                                    },
                                })
                            }
                        />
                        {t(labelKey)}
                    </label>
                ))}
            </Section>
        );
    if (kind === 'security')
        return (
            <Section title={t('console.page.app_policy.security_title')}>
                <label className="flex gap-2">
                    <input
                        name="mfa_required"
                        type="checkbox"
                        checked={draft.securityPolicy.mfa_required}
                        onChange={(event) =>
                            setDraft({
                                ...draft,
                                securityPolicy: {
                                    ...draft.securityPolicy,
                                    mfa_required: event.target.checked,
                                },
                            })
                        }
                    />
                    {t('console.page.app_policy.mfa_required')}
                </label>
                <label className="flex gap-2">
                    <input
                        name="single_device"
                        type="checkbox"
                        checked={draft.securityPolicy.single_device}
                        onChange={(event) =>
                            setDraft({
                                ...draft,
                                securityPolicy: {
                                    ...draft.securityPolicy,
                                    single_device: event.target.checked,
                                },
                            })
                        }
                    />
                    {t('console.page.app_policy.single_device')}
                </label>
                <Field label={t('console.page.app_policy.session_lifetime')}>
                    <input
                        name="session_lifetime_minutes"
                        type="number"
                        value={draft.securityPolicy.session_lifetime_minutes}
                        onChange={(event) =>
                            setDraft({
                                ...draft,
                                securityPolicy: {
                                    ...draft.securityPolicy,
                                    session_lifetime_minutes: Number(event.target.value),
                                },
                            })
                        }
                        className={inputClass}
                    />
                </Field>
            </Section>
        );
    if (kind === 'legal')
        return (
            <Section title={t('console.page.app_policy.legal_title')}>
                <Field label={t('console.page.app_policy.terms_url')}>
                    <input
                        name="termsUrl"
                        value={draft.termsUrl}
                        onChange={(event) => setDraft({ ...draft, termsUrl: event.target.value })}
                        className={inputClass}
                    />
                </Field>
                <Field label={t('console.page.app_policy.privacy_url')}>
                    <input
                        name="privacyUrl"
                        value={draft.privacyUrl}
                        onChange={(event) => setDraft({ ...draft, privacyUrl: event.target.value })}
                        className={inputClass}
                    />
                </Field>
                <label className="flex gap-2">
                    <input
                        name="requireLegalAccept"
                        type="checkbox"
                        checked={draft.requireLegalAccept}
                        onChange={(event) =>
                            setDraft({ ...draft, requireLegalAccept: event.target.checked })
                        }
                    />
                    {t('console.page.app_policy.require_legal_accept')}
                </label>
            </Section>
        );
    return (
        <Section title={t('console.page.app_policy.settings_title')}>
            <Field label={t('console.common.name')}>
                <input
                    name="name"
                    required
                    value={draft.name}
                    onChange={(event) => setDraft({ ...draft, name: event.target.value })}
                    className={inputClass}
                />
            </Field>
            <Field label={t('console.common.description')}>
                <input
                    name="description"
                    value={draft.description}
                    onChange={(event) => setDraft({ ...draft, description: event.target.value })}
                    className={inputClass}
                />
            </Field>
            <Field label={t('console.page.app_policy.redirect_uris')}>
                <textarea
                    name="redirectUris"
                    rows={4}
                    value={draft.redirectUris}
                    onChange={(event) => setDraft({ ...draft, redirectUris: event.target.value })}
                    className={inputClass}
                />
            </Field>
            <Field label={t('console.page.app_policy.post_logout_redirect_uris')}>
                <textarea
                    name="postLogoutRedirectUris"
                    rows={3}
                    value={draft.postLogoutRedirectUris}
                    onChange={(event) =>
                        setDraft({ ...draft, postLogoutRedirectUris: event.target.value })
                    }
                    className={inputClass}
                />
            </Field>
            <label className="flex gap-2">
                <input
                    name="requireConsent"
                    type="checkbox"
                    checked={draft.requireConsent}
                    onChange={(event) =>
                        setDraft({ ...draft, requireConsent: event.target.checked })
                    }
                />
                {t('console.page.app_policy.require_consent')}
            </label>
        </Section>
    );
}
