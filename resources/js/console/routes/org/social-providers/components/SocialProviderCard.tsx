import { Check, Copy } from 'lucide-react';
import type { FormEvent } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';
import type { ProviderDraft, SocialProviderRow } from '../types';

export function SocialProviderCard({
    provider,
    draft,
    expanded,
    copied,
    saving,
    onToggle,
    onCopy,
    onDraftChange,
    onSave,
}: {
    provider: SocialProviderRow;
    draft: ProviderDraft;
    expanded: boolean;
    copied: boolean;
    saving: boolean;
    onToggle: () => void;
    onCopy: () => void;
    onDraftChange: (patch: Partial<ProviderDraft>) => void;
    onSave: (event: FormEvent<HTMLFormElement>) => void;
}) {
    const { t } = useI18n();
    const statusLabel = draft.enabled
        ? t('console.common.enabled')
        : provider.configured
          ? t('console.page.social.status_configured')
          : t('console.page.social.status_not_configured');

    return (
        <div className="overflow-hidden rounded-xl border border-mist bg-paper-elevated shadow-card transition-shadow">
            <button
                type="button"
                onClick={onToggle}
                className="flex w-full items-start justify-between gap-3 px-5 py-4 text-left"
            >
                <div>
                    <h2 className="font-display text-lg font-semibold text-ink">
                        {provider.label}
                    </h2>
                    <p className="mt-1 text-sm text-ink-soft/65">
                        {t(`console.page.social.provider_description.${provider.provider}`)}
                    </p>
                </div>
                <span
                    className={cx(
                        'shrink-0 rounded-full px-2.5 py-1 text-xs font-medium',
                        draft.enabled ? 'bg-teal/15 text-teal-deep' : 'bg-fog text-ink-soft/70',
                    )}
                >
                    {statusLabel}
                </span>
            </button>

            {expanded && (
                <form onSubmit={onSave} className="border-t border-fog px-5 py-5">
                    <div className="flex flex-wrap items-center gap-2">
                        <code className="min-w-0 flex-1 truncate rounded-lg bg-fog px-2.5 py-1.5 font-mono text-[11px] text-ink-soft/70">
                            {provider.callback_url}
                        </code>
                        <button
                            type="button"
                            onClick={onCopy}
                            className="inline-flex items-center gap-1.5 rounded-lg border border-mist px-2.5 py-1.5 text-xs font-medium text-ink transition-colors hover:bg-fog"
                        >
                            {copied ? (
                                <Check className="size-3.5 text-success" />
                            ) : (
                                <Copy className="size-3.5" />
                            )}
                            {t('console.common.copy')}
                        </button>
                    </div>

                    <label className="mt-5 flex items-center gap-2 text-sm text-ink">
                        <input
                            name="enabled"
                            type="checkbox"
                            checked={draft.enabled}
                            onChange={(event) => onDraftChange({ enabled: event.target.checked })}
                        />
                        {t('console.common.enabled')}
                    </label>

                    <div className="mt-4 grid gap-4">
                        <label className="text-sm">
                            <span className="mb-1.5 block font-medium text-ink">
                                {t('console.page.social.client_id')}
                            </span>
                            <input
                                name="client_id"
                                required
                                value={draft.client_id}
                                onChange={(event) =>
                                    onDraftChange({ client_id: event.target.value })
                                }
                                className={cx(inputClass, 'w-full px-3 py-2.5')}
                            />
                        </label>
                        <label className="text-sm">
                            <span className="mb-1.5 block font-medium text-ink">
                                {t('console.page.social.client_secret')}
                                {provider.has_client_secret
                                    ? ` ${t('console.page.social.secret_keep')}`
                                    : ''}
                            </span>
                            <input
                                name="client_secret"
                                type="password"
                                value={draft.client_secret}
                                onChange={(event) =>
                                    onDraftChange({ client_secret: event.target.value })
                                }
                                className={cx(inputClass, 'w-full px-3 py-2.5')}
                            />
                        </label>
                    </div>

                    <button
                        type="submit"
                        disabled={saving}
                        className={cx(
                            btnPrimaryClass,
                            'mt-5 px-4 py-2.5 text-sm font-semibold text-paper',
                        )}
                    >
                        {saving ? t('console.common.saving') : t('console.common.save_changes')}
                    </button>
                </form>
            )}
        </div>
    );
}
