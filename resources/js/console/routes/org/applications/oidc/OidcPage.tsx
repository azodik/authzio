import { useQuery } from '@tanstack/react-query';
import { useEffect } from 'react';
import { Link, useParams } from 'react-router';
import { EmptyState } from '@/components/EmptyState';
import { PageHeader } from '@/components/PageHeader';
import { SkeletonRows } from '@/components/Skeleton';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { useWorkspacePaths } from '@/hooks/useWorkspacePaths';
import { apiGet } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import type { OidcSettings } from '@/types';
import { useWorkspace } from '@/workspace/WorkspaceContext';
import { OidcIssuerSection } from './components/OidcIssuerSection';
import { OidcSigningKeysSection } from './components/OidcSigningKeysSection';

export function OidcPage() {
    const { appId: clientId } = useParams<{ appId?: string }>();
    const organization = useActiveOrganization();
    const { application, setApplicationId, applications } = useWorkspace();
    const paths = useWorkspacePaths();
    const { t } = useI18n();

    const activeApp =
        (clientId ? applications.find((item) => item.id === clientId) : null) ?? application;

    useEffect(() => {
        if (clientId) {
            setApplicationId(clientId);
        }
    }, [clientId, setApplicationId]);

    const settingsQuery = useQuery({
        queryKey:
            organization && activeApp
                ? queryKeys.org(organization.id).oidc(activeApp.id)
                : ['org', 'oidc', 'disabled'],
        enabled: Boolean(organization && activeApp),
        queryFn: () => apiGet<OidcSettings>(orgApiPath(organization!.id, 'oidc')),
    });
    const settings = settingsQuery.data ?? null;

    if (!organization) {
        return (
            <EmptyState
                title={t('console.common.need_org_title')}
                description={t('console.page.oidc.need_org_description')}
            />
        );
    }

    if (!activeApp) {
        return (
            <EmptyState
                title={t('console.page.oidc.select_app_title')}
                description={t('console.page.oidc.select_app_description')}
            />
        );
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.oidc.title')}
                description={`Issuer endpoints and JWKS for ${organization.name}, with client ${activeApp.name}.`}
            />

            <div className="mb-6 rounded-xl border border-mist bg-fog/50 p-4 text-sm text-ink-soft/75">
                <p>
                    <span className="font-medium text-ink">Client ID:</span>{' '}
                    <code className="font-mono text-xs">{activeApp.id}</code>
                </p>
                <p className="mt-2">
                    Configure login branding in{' '}
                    <Link
                        to={paths.appHome(activeApp.id)}
                        className="font-medium text-teal hover:text-teal-deep"
                    >
                        Settings &amp; login
                    </Link>
                    . Signing keys are shared across applications in this organization.
                </p>
            </div>

            {settingsQuery.error && (
                <p className="mb-4 text-sm text-danger" role="alert">
                    {settingsQuery.error.message || 'Failed to load OIDC settings.'}
                </p>
            )}

            {settings === null ? (
                <SkeletonRows rows={5} />
            ) : (
                <>
                    <OidcIssuerSection settings={settings} activeApp={activeApp} />
                    <OidcSigningKeysSection
                        organizationId={organization.id}
                        activeAppId={activeApp.id}
                        settings={settings}
                    />
                </>
            )}
        </div>
    );
}
