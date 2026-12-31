import type { ReactNode } from 'react';
import { Link } from 'react-router';
import { EmailPreviewPane } from '@/components/EmailPreviewPane';
import { useI18n } from '@/hooks/useI18n';
import { emailTemplateLabel } from '@/lib/emailTemplateLabel';
import { SOCIAL_PROVIDER_OPTIONS } from '@/types';
import type {
    ApplicationDraft,
    EmailTemplateSummary,
    SetApplicationDraft,
} from './applicationEditor';

function Section({ title, children }: { title: string; children: ReactNode }) {
    return (
        <section className="rounded-2xl border border-mist bg-paper-elevated p-6 shadow-card">
            <h2 className="font-display text-lg font-semibold">{title}</h2>
            <div className="mt-5 space-y-4">{children}</div>
        </section>
    );
}

export function AuthSection({
    draft,
    setDraft,
    socialPath,
}: {
    draft: ApplicationDraft;
    setDraft: SetApplicationDraft;
    socialPath: string;
}) {
    const { t } = useI18n();
    const methods = [
        ['password', 'console.page.app_auth.method_password'],
        ['passkey', 'console.page.app_auth.method_passkey'],
        ['email_otp', 'console.page.app_auth.method_email_otp'],
    ] as const;
    const profile = [
        ['sync_profile', 'console.page.app_auth.option_sync_profile'],
        ['require_verified_email', 'console.page.app_auth.option_require_verified_email'],
        [
            'allow_unverified_email_with_otp',
            'console.page.app_auth.option_allow_unverified_email_with_otp',
        ],
    ] as const;
    return (
        <Section title={t('console.page.app_auth.login_methods')}>
            <p className="text-sm text-ink-soft/65">
                {t('console.page.app_auth.configure_oauth_prefix')}{' '}
                <Link to={socialPath} className="text-teal">
                    {t('console.page.social.title')}
                </Link>
                .
            </p>
            {[
                ...methods,
                ...SOCIAL_PROVIDER_OPTIONS.map(({ key, label }) => [key, label] as const),
            ].map(([key, label]) => (
                <label key={key} className="flex gap-2 text-sm">
                    <input
                        name={key}
                        type="checkbox"
                        checked={draft.loginMethods[key]}
                        onChange={(event) =>
                            setDraft({
                                ...draft,
                                loginMethods: {
                                    ...draft.loginMethods,
                                    [key]: event.target.checked,
                                },
                            })
                        }
                    />
                    {methods.some(([methodKey]) => methodKey === key) ? t(label) : label}
                </label>
            ))}
            {profile.map(([key, labelKey]) => (
                <label key={key} className="flex gap-2 text-sm">
                    <input
                        name={key}
                        type="checkbox"
                        checked={draft.loginMethods[key]}
                        onChange={(event) =>
                            setDraft({
                                ...draft,
                                loginMethods: {
                                    ...draft.loginMethods,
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
}

export function EmailSection({
    templates,
    selectedId,
    onSelect,
    emailPath,
}: {
    templates: EmailTemplateSummary[];
    selectedId: string | null;
    onSelect: (id: string) => void;
    emailPath: string;
}) {
    const { t } = useI18n();
    const selected = templates.find((template) => template.id === selectedId);
    return (
        <Section title={t('console.page.app_email.preview_title')}>
            <div className="flex flex-wrap gap-2">
                {templates.map((template) => (
                    <button
                        type="button"
                        key={template.id}
                        onClick={() => onSelect(template.id)}
                        className={[
                            'rounded-full border px-3 py-1.5 text-sm transition-colors hover:bg-fog hover:border-ink/20',
                            selectedId === template.id ? 'border-teal bg-fog' : 'border-mist',
                        ].join(' ')}
                    >
                        {emailTemplateLabel(template.slug, template.name, t)}
                    </button>
                ))}
            </div>
            {selected && (
                <EmailPreviewPane
                    subject={selected.preview_subject}
                    html={selected.preview_html}
                    iframeClassName="h-[min(65vh,34rem)]"
                />
            )}
            <Link to={emailPath} className="text-sm text-teal">
                {t('console.page.app_email.open_templates')}
            </Link>
        </Section>
    );
}
