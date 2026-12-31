import { useQuery } from '@tanstack/react-query';
import { Link } from 'react-router';
import { EmptyState } from '@/components/EmptyState';
import { PageHeader } from '@/components/PageHeader';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { useWorkspacePaths } from '@/hooks/useWorkspacePaths';
import { apiGet } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { EmailProviderForm } from './components/EmailProviderForm';
import { EmailUsageCard } from './components/EmailUsageCard';
import type { ProviderResponse } from './types';

export function EmailProviderPage() {
    const organization = useActiveOrganization();
    const paths = useWorkspacePaths();
    const { t } = useI18n();

    const providerQuery = useQuery({
        queryKey: organization
            ? queryKeys.org(organization.id).emailProvider()
            : ['org', 'email-provider', 'disabled'],
        enabled: Boolean(organization),
        queryFn: () => apiGet<ProviderResponse>(orgApiPath(organization!.id, 'email-provider')),
    });
    const data = providerQuery.data ?? null;
    const allowsCustom = data?.entitlements.allows_custom_email_provider ?? false;

    if (!organization) {
        return (
            <EmptyState
                title={t('console.common.need_org_title')}
                description={t('console.page.email_provider.need_org_description')}
            />
        );
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.email_provider.title')}
                description={t('console.page.email_provider.description')}
            />

            {providerQuery.error && (
                <p className="mb-4 text-sm text-danger" role="alert">
                    {providerQuery.error.message || t('console.page.email_provider.load_failed')}
                </p>
            )}

            {data ? (
                <EmailUsageCard
                    usage={data.usage}
                    todayLabel={t('console.common.today')}
                    monthLabel={t('console.common.this_month')}
                    pausedLabel={t('console.page.email_provider.paused')}
                />
            ) : null}

            {!allowsCustom ? (
                <div className="rounded-xl border border-mist bg-fog px-5 py-4 text-sm text-ink-soft/75">
                    {t('console.page.email_provider.free_banner')}{' '}
                    <Link to={paths.billing} className="font-medium text-teal hover:text-teal-deep">
                        {t('console.common.view_billing')}
                    </Link>
                </div>
            ) : (
                <EmailProviderForm organizationId={organization.id} data={data} />
            )}
        </div>
    );
}
