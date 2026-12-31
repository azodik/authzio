import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Building2, Plus } from 'lucide-react';
import { useState } from 'react';
import { useNavigate } from 'react-router';
import { ConfirmDeleteDialog } from '@/components/ConfirmDeleteDialog';
import { EmptyState } from '@/components/EmptyState';
import { MyInvitationsPanel } from '@/components/MyInvitationsPanel';
import { PageHeader } from '@/components/PageHeader';
import { useI18n } from '@/hooks/useI18n';
import { apiDelete, apiGet, apiPatch, apiPost } from '@/lib/api';
import { orgPath } from '@/lib/paths';
import { queryKeys } from '@/lib/queryKeys';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, cx } from '@/lib/ui';
import type { Organization } from '@/types';
import { useWorkspace } from '@/workspace/WorkspaceContext';
import { CreateOrganizationForm, EditOrganizationForm } from './components/OrganizationForms';
import { OrganizationsTable } from './components/OrganizationsTable';

export function OrganizationsPage() {
    const navigate = useNavigate();
    const { t } = useI18n();
    const { organization, setOrganizationId, refresh, domainRoot } = useWorkspace();
    const [showForm, setShowForm] = useState(false);
    const [editingOrg, setEditingOrg] = useState<Organization | null>(null);
    const [deleteTarget, setDeleteTarget] = useState<Organization | null>(null);
    const queryClient = useQueryClient();

    const organizationsQuery = useQuery({
        queryKey: queryKeys.account.organizations(),
        queryFn: () => apiGet<{ data: Organization[] }>('/api/v1/organizations'),
    });
    const organizations = organizationsQuery.data?.data ?? [];
    const createOrganization = useMutation({
        mutationFn: (payload: { name: string; slug: string }) =>
            apiPost<{ data: Organization }>('/api/v1/organizations', payload),
        onError: (error) => toastError(error, t('console.page.organizations.create_failed')),
    });
    const updateOrganization = useMutation({
        mutationFn: (payload: { id: string; name: string; billing_email: string | null }) =>
            apiPatch<{ data: Organization }>(`/api/v1/organizations/${payload.id}`, {
                name: payload.name,
                billing_email: payload.billing_email,
            }),
        onError: (error) => toastError(error, t('console.page.organizations.update_failed')),
    });
    const deleteOrganization = useMutation({
        mutationFn: (id: string) => apiDelete(`/api/v1/organizations/${id}`),
        onError: (error) => toastError(error, t('console.page.organizations.delete_failed')),
    });

    async function onUpdate(payload: {
        name: string;
        billing_email: string | null;
    }): Promise<void> {
        if (!editingOrg) {
            return;
        }
        try {
            await updateOrganization.mutateAsync({ id: editingOrg.id, ...payload });
            setEditingOrg(null);
            await queryClient.invalidateQueries({ queryKey: queryKeys.account.organizations() });
            await refresh();
            toastSuccess(t('console.page.organizations.updated'));
        } catch {
            // Mutation reports the error.
        }
    }

    async function onDelete(): Promise<void> {
        if (!deleteTarget) {
            return;
        }
        const target = deleteTarget;
        try {
            await deleteOrganization.mutateAsync(target.id);
            setDeleteTarget(null);
            await queryClient.invalidateQueries({ queryKey: queryKeys.account.organizations() });
            await refresh();
            if (organization?.id === target.id) {
                navigate('/organizations');
            }
            toastSuccess(t('console.page.organizations.deleted'));
        } catch {
            // Mutation reports the error.
        }
    }

    async function onCreate(payload: { name: string; slug: string }): Promise<void> {
        try {
            const response = await createOrganization.mutateAsync(payload);
            setShowForm(false);
            await queryClient.invalidateQueries({ queryKey: queryKeys.account.organizations() });
            setOrganizationId(response.data.id);
            await refresh();
            toastSuccess(t('console.page.organizations.created'));
            navigate(orgPath(response.data.id));
        } catch {
            // Mutation reports the error.
        }
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.organizations.title')}
                description={t('console.page.organizations.description')}
                action={
                    <button
                        type="button"
                        onClick={() => setShowForm((value) => !value)}
                        className={cx(
                            btnPrimaryClass,
                            'inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium text-paper',
                        )}
                    >
                        <Plus className="size-4" strokeWidth={1.75} />
                        {t('console.page.organizations.new')}
                    </button>
                }
            />

            {organizationsQuery.error && (
                <p className="mb-4 text-sm text-danger" role="alert">
                    {organizationsQuery.error.message ||
                        t('console.page.organizations.load_failed')}
                </p>
            )}

            <MyInvitationsPanel />

            {editingOrg && (
                <EditOrganizationForm
                    organization={editingOrg}
                    pending={updateOrganization.isPending}
                    onSave={(payload) => void onUpdate(payload)}
                    onCancel={() => setEditingOrg(null)}
                />
            )}

            {showForm && (
                <CreateOrganizationForm
                    pending={createOrganization.isPending}
                    domainRoot={domainRoot}
                    onCreate={(payload) => void onCreate(payload)}
                />
            )}

            {organizations.length === 0 ? (
                <EmptyState
                    icon={Building2}
                    title={t('console.page.organizations.empty')}
                    description={t('console.page.organizations.empty_description')}
                    action={
                        <button
                            type="button"
                            onClick={() => setShowForm(true)}
                            className={cx(
                                btnPrimaryClass,
                                'inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-paper',
                            )}
                        >
                            <Plus className="size-4" strokeWidth={2} />
                            {t('console.page.organizations.new')}
                        </button>
                    }
                />
            ) : (
                <OrganizationsTable
                    organizations={organizations}
                    activeId={organization?.id ?? null}
                    onOpen={(org) => {
                        setOrganizationId(org.id);
                        navigate(orgPath(org.id));
                    }}
                    onEdit={setEditingOrg}
                    onDelete={setDeleteTarget}
                />
            )}

            <ConfirmDeleteDialog
                open={deleteTarget !== null}
                title={t('console.page.organizations.delete_title')}
                description={`This will permanently delete ${deleteTarget?.name ?? 'this organization'}.`}
                confirmLabel={t('console.common.delete')}
                pending={deleteOrganization.isPending}
                onCancel={() => setDeleteTarget(null)}
                onConfirm={() => {
                    void onDelete();
                }}
            />
        </div>
    );
}
