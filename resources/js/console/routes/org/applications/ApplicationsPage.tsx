import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import { Link, useNavigate } from 'react-router';
import { ConfirmDeleteDialog } from '@/components/ConfirmDeleteDialog';
import { EmptyState } from '@/components/EmptyState';
import { PageHeader } from '@/components/PageHeader';
import { SkeletonRows } from '@/components/Skeleton';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { useWorkspacePaths } from '@/hooks/useWorkspacePaths';
import { apiDelete, apiGet } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, cx } from '@/lib/ui';
import type { ApplicationTypeOption, OAuthClient, PlanEntitlements } from '@/types';
import { useWorkspace } from '@/workspace/WorkspaceContext';
import {
    ApplicationCredentialsCard,
    type CreatedCredentials,
} from './components/ApplicationCredentialsCard';
import { ApplicationsTable } from './components/ApplicationsTable';
import {
    CreateApplicationForm,
    type CreatedApplicationResponse,
} from './components/CreateApplicationForm';

export function ApplicationsPage() {
    const navigate = useNavigate();
    const organization = useActiveOrganization();
    const { setApplicationId, refresh, entitlements: workspaceEntitlements } = useWorkspace();
    const paths = useWorkspacePaths();
    const { t } = useI18n();
    const [showForm, setShowForm] = useState(false);
    const [credentials, setCredentials] = useState<CreatedCredentials | null>(null);
    const [revokeTarget, setRevokeTarget] = useState<OAuthClient | null>(null);

    const queryClient = useQueryClient();
    const applicationsQuery = useQuery({
        queryKey: organization
            ? queryKeys.org(organization.id).applications()
            : ['org', 'applications', 'disabled'],
        enabled: Boolean(organization),
        queryFn: () =>
            apiGet<{
                data: OAuthClient[];
                application_types: ApplicationTypeOption[];
                entitlements: PlanEntitlements;
            }>(orgApiPath(organization!.id, 'applications')),
    });
    const clients = applicationsQuery.data?.data ?? [];
    const types = applicationsQuery.data?.application_types ?? [];
    const entitlements = applicationsQuery.data?.entitlements ?? null;
    const revokeApplication = useMutation({
        mutationFn: (clientId: string) =>
            apiDelete(orgApiPath(organization!.id, `applications/${clientId}`)),
        onError: (error) => toastError(error, t('console.page.applications.revoke_failed')),
    });

    const canCreate =
        entitlements?.can_create_application ??
        workspaceEntitlements?.can_create_application ??
        true;

    async function onApplicationCreated(response: CreatedApplicationResponse): Promise<void> {
        if (!organization) {
            return;
        }

        setCredentials({
            client_id: response.client_id,
            client_secret: response.client_secret,
            warning: response.warning,
        });
        setShowForm(false);
        await queryClient.invalidateQueries({
            queryKey: queryKeys.org(organization.id).applications(),
        });
        setApplicationId(response.client_id);
        await refresh();
        toastSuccess(t('console.page.applications.created_toast'));
        navigate(paths.appHome(response.client_id));
    }

    async function confirmRevoke(): Promise<void> {
        if (!organization || !revokeTarget) {
            return;
        }

        try {
            await revokeApplication.mutateAsync(revokeTarget.id);
            await queryClient.invalidateQueries({
                queryKey: queryKeys.org(organization.id).applications(),
            });
            await refresh();
            setRevokeTarget(null);
            toastSuccess(t('console.page.applications.revoked'));
        } catch {
            // Mutation reports the error.
        }
    }

    if (!organization) {
        return (
            <EmptyState
                icon={Plus}
                title={t('console.common.need_org_title')}
                description={t('console.page.applications.need_org_description')}
                action={
                    <Link
                        to="/onboarding"
                        className={cx(
                            btnPrimaryClass,
                            'inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-paper',
                        )}
                    >
                        <Plus className="size-4" strokeWidth={2} />
                        {t('console.switcher.create_org')}
                    </Link>
                }
            />
        );
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.applications.title')}
                description={t('console.page.applications.description')}
                action={
                    <button
                        type="button"
                        disabled={!canCreate}
                        onClick={() => {
                            setShowForm((value) => !value);
                            setCredentials(null);
                        }}
                        className={cx(
                            btnPrimaryClass,
                            'inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium text-paper disabled:cursor-not-allowed disabled:opacity-50',
                        )}
                    >
                        <Plus className="size-4" strokeWidth={1.75} />
                        {t('console.page.applications.new')}
                    </button>
                }
            />

            {entitlements?.is_free && (
                <p className="mb-4 rounded-xl border border-mist bg-fog px-4 py-3 text-sm text-ink-soft/70">
                    {t('console.page.applications.free_plan_banner', {
                        limit: entitlements.application_limit ?? 1,
                        used: entitlements.application_count,
                    })}{' '}
                    <Link to={paths.billing} className="text-teal hover:text-teal-deep">
                        {t('console.common.view_billing')}
                    </Link>
                </p>
            )}

            {applicationsQuery.error && (
                <p className="mb-4 text-sm text-danger" role="alert">
                    {applicationsQuery.error.message || t('console.page.applications.load_failed')}
                </p>
            )}

            {credentials !== null && (
                <ApplicationCredentialsCard
                    credentials={credentials}
                    appHome={paths.appHome}
                    clientIdLabel={t('console.page.applications.client_id')}
                    clientSecretLabel={t('console.page.applications.client_secret')}
                    createdLabel={t('console.page.applications.created')}
                    configureLabel={t('console.page.applications.configure_login')}
                />
            )}

            {showForm && canCreate && (
                <CreateApplicationForm
                    organizationId={organization.id}
                    types={types}
                    onCreated={(response) => {
                        void onApplicationCreated(response);
                    }}
                    onCancel={() => setShowForm(false)}
                />
            )}

            {applicationsQuery.isLoading ? (
                <SkeletonRows rows={4} />
            ) : clients.length === 0 ? (
                <EmptyState
                    icon={Plus}
                    title={t('console.page.applications.empty_title')}
                    description={t('console.page.applications.empty_description')}
                    action={
                        canCreate ? (
                            <button
                                type="button"
                                onClick={() => setShowForm(true)}
                                className={cx(
                                    btnPrimaryClass,
                                    'inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-paper',
                                )}
                            >
                                <Plus className="size-4" strokeWidth={2} />
                                {t('console.page.applications.new')}
                            </button>
                        ) : (
                            <Link
                                to={paths.billing}
                                className={cx(
                                    btnPrimaryClass,
                                    'inline-flex px-4 py-2.5 text-sm font-semibold text-paper',
                                )}
                            >
                                {t('console.common.upgrade')}
                            </Link>
                        )
                    }
                />
            ) : (
                <ApplicationsTable
                    clients={clients}
                    appHome={paths.appHome}
                    onSelect={setApplicationId}
                    onRevoke={(clientId) => {
                        setRevokeTarget(clients.find((client) => client.id === clientId) ?? null);
                    }}
                />
            )}

            <ConfirmDeleteDialog
                open={revokeTarget !== null}
                title={t('console.page.applications.revoke_title')}
                description={t('console.page.applications.revoke_body', {
                    name: revokeTarget?.name ?? '',
                })}
                confirmLabel={t('console.common.revoke')}
                pending={revokeApplication.isPending}
                onCancel={() => setRevokeTarget(null)}
                onConfirm={() => void confirmRevoke()}
            />
        </div>
    );
}
