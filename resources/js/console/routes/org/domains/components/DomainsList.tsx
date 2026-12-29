import { EmptyState } from '@/components/EmptyState';
import { SkeletonRows } from '@/components/Skeleton';
import { useI18n } from '@/hooks/useI18n';
import { btnPrimaryClass, cx } from '@/lib/ui';
import type { OrganizationDomain } from '@/types';
import { DomainVerificationPanel } from './DomainVerificationPanel';

export function DomainsList({
    domains,
    isLoading,
    cnameTarget,
    cloudflareSaas,
    onVerify,
    onRemove,
}: {
    domains: OrganizationDomain[];
    isLoading: boolean;
    cnameTarget: string | null;
    cloudflareSaas: boolean;
    onVerify: (domain: OrganizationDomain) => void;
    onRemove: (domain: OrganizationDomain) => void;
}) {
    const { t } = useI18n();

    return (
        <section>
            <h2 className="mb-3 font-display font-semibold">
                {t('console.page.domains.configured')}
            </h2>
            {isLoading ? (
                <SkeletonRows rows={3} />
            ) : domains.length === 0 ? (
                <EmptyState
                    title={t('console.page.domains.empty_title')}
                    description={t('console.page.domains.empty_description')}
                />
            ) : (
                <ul className="space-y-4">
                    {domains.map((domain) => (
                        <li
                            key={domain.id}
                            className="overflow-hidden rounded-xl border border-mist bg-paper-elevated shadow-card"
                        >
                            <div className="flex items-center justify-between border-b border-fog p-4">
                                <div>
                                    <p className="font-mono text-sm">{domain.host}</p>
                                    <p className="text-xs text-ink-soft/65">
                                        {domain.type} ·{' '}
                                        {domain.verified_at
                                            ? t('console.common.verified')
                                            : t('console.common.pending')}
                                    </p>
                                </div>
                                <div className="flex gap-2">
                                    {domain.type === 'custom' && !domain.verified_at && (
                                        <button
                                            type="button"
                                            onClick={() => onVerify(domain)}
                                            className={cx(
                                                btnPrimaryClass,
                                                'px-3 py-2 text-sm text-paper',
                                            )}
                                        >
                                            {t('console.common.verify')}
                                        </button>
                                    )}
                                    {domain.type === 'custom' && (
                                        <button
                                            type="button"
                                            onClick={() => onRemove(domain)}
                                            className="rounded-lg px-3 py-2 text-sm text-danger transition-colors hover:bg-danger/10"
                                        >
                                            {t('console.common.remove')}
                                        </button>
                                    )}
                                </div>
                            </div>
                            <div className="bg-fog/40 p-4">
                                <DomainVerificationPanel
                                    domain={domain}
                                    cnameTarget={cnameTarget}
                                    cloudflareSaas={cloudflareSaas}
                                />
                            </div>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
