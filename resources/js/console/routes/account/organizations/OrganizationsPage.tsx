import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Building2, Pencil, Plus, Trash2 } from 'lucide-react';
import { type FormEvent, useEffect, useState } from 'react';
import { useNavigate } from 'react-router';
import { ConfirmDeleteDialog } from '@/components/ConfirmDeleteDialog';
import { EmptyState } from '@/components/EmptyState';
import { MyInvitationsPanel } from '@/components/MyInvitationsPanel';
import { PageHeader } from '@/components/PageHeader';
import { useI18n } from '@/hooks/useI18n';
import { apiDelete, apiGet, apiPatch, apiPost } from '@/lib/api';
import { orgPath } from '@/lib/paths';
import { queryKeys } from '@/lib/queryKeys';
import { toOrgSlug } from '@/lib/slug';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';
import type { Organization } from '@/types';
import { useWorkspace } from '@/workspace/WorkspaceContext';

export function OrganizationsPage() {
    const navigate = useNavigate();
    const { t } = useI18n();
    const { organization, setOrganizationId, refresh, domainRoot } = useWorkspace();
    const [name, setName] = useState('');
    const [slug, setSlug] = useState('');
    const [slugTouched, setSlugTouched] = useState(false);
    const [showForm, setShowForm] = useState(false);
    const [editingOrg, setEditingOrg] = useState<Organization | null>(null);
    const [editName, setEditName] = useState('');
    const [editBillingEmail, setEditBillingEmail] = useState('');
    const [deleteTarget, setDeleteTarget] = useState<Organization | null>(null);
    const queryClient = useQueryClient();

    useEffect(() => {
        if (!slugTouched) {
            setSlug(toOrgSlug(name));
        }
    }, [name, slugTouched]);

    const organizationsQuery = useQuery({
        queryKey: queryKeys.account.organizations(),
        queryFn: () => apiGet<{ data: Organization[] }>('/api/v1/organizations'),
    });
    const organizations = organizationsQuery.data?.data ?? [];
    const createOrganization = useMutation({
        mutationFn: (payload: { name: string; slug: string }) =>
            apiPost<{ data: Organization }>('/api/v1/organizations', payload),
        onError: (error) => toastError(error, 'Failed to create organization.'),
    });

    const updateOrganization = useMutation({
        mutationFn: (payload: { id: string; name: string; billing_email: string | null }) =>
            apiPatch<{ data: Organization }>(`/api/v1/organizations/${payload.id}`, {
                name: payload.name,
                billing_email: payload.billing_email,
            }),
        onError: (error) => toastError(error, 'Failed to update organization.'),
    });
    const deleteOrganization = useMutation({
        mutationFn: (id: string) => apiDelete(`/api/v1/organizations/${id}`),
        onError: (error) => toastError(error, 'Failed to delete organization.'),
    });

    function startEdit(org: Organization): void {
        setEditingOrg(org);
        setEditName(org.name);
        setEditBillingEmail(org.billing_email ?? '');
    }

    async function onUpdate(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        if (!editingOrg) {
            return;
        }
        try {
            await updateOrganization.mutateAsync({
                id: editingOrg.id,
                name: editName.trim(),
                billing_email: editBillingEmail.trim() || null,
            });
            setEditingOrg(null);
            await queryClient.invalidateQueries({ queryKey: queryKeys.account.organizations() });
            await refresh();
            toastSuccess('Organization updated.');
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
            toastSuccess('Organization deleted.');
        } catch {
            // Mutation reports the error.
        }
    }

    async function onCreate(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        const normalizedSlug = toOrgSlug(slug);
        if (normalizedSlug.length < 2) {
            toastError(new Error(t('console.page.organizations.slug_invalid')));
            return;
        }

        try {
            const response = await createOrganization.mutateAsync({
                name: name.trim(),
                slug: normalizedSlug,
            });
            setName('');
            setSlug('');
            setSlugTouched(false);
            setShowForm(false);
            await queryClient.invalidateQueries({ queryKey: queryKeys.account.organizations() });
            setOrganizationId(response.data.id);
            await refresh();
            toastSuccess('Organization created.');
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
                    {organizationsQuery.error.message || 'Failed to load organizations.'}
                </p>
            )}

            <MyInvitationsPanel />

            {editingOrg && (
                <form
                    onSubmit={onUpdate}
                    className="mb-6 flex flex-col gap-3 rounded-xl border border-mist bg-paper-elevated p-4 shadow-card sm:flex-row sm:items-end"
                >
                    <label className="flex-1 text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t('console.common.name')}
                        </span>
                        <input
                            name="editName"
                            required
                            value={editName}
                            onChange={(event) => setEditName(event.target.value)}
                            className={cx(inputClass, 'w-full px-3 py-2')}
                        />
                    </label>
                    <label className="flex-1 text-sm">
                        <span className="mb-1.5 block font-medium text-ink">Billing email</span>
                        <input
                            name="editBillingEmail"
                            type="email"
                            value={editBillingEmail}
                            onChange={(event) => setEditBillingEmail(event.target.value)}
                            className={cx(inputClass, 'w-full px-3 py-2')}
                        />
                    </label>
                    <button
                        type="button"
                        onClick={() => setEditingOrg(null)}
                        className="px-3 py-2 text-sm text-ink-soft/70 hover:text-ink"
                    >
                        {t('console.common.cancel')}
                    </button>
                    <button
                        type="submit"
                        disabled={updateOrganization.isPending}
                        className={cx(
                            btnPrimaryClass,
                            'px-4 py-2 text-sm font-semibold text-paper',
                        )}
                    >
                        {updateOrganization.isPending
                            ? t('console.common.saving')
                            : t('console.common.save')}
                    </button>
                </form>
            )}

            {showForm && (
                <form
                    onSubmit={onCreate}
                    className="mb-6 flex flex-col gap-3 rounded-xl border border-mist bg-paper-elevated p-4 shadow-card sm:flex-row sm:items-end"
                >
                    <label className="flex-1 text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t('console.common.name')}
                        </span>
                        <input
                            name="name"
                            required
                            value={name}
                            onChange={(event) => setName(event.target.value)}
                            className={cx(inputClass, 'w-full px-3 py-2')}
                        />
                    </label>
                    <label className="flex-1 text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t('console.common.slug')}
                        </span>
                        <input
                            name="slug"
                            required
                            value={slug}
                            onChange={(event) => {
                                setSlugTouched(true);
                                setSlug(toOrgSlug(event.target.value));
                            }}
                            pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                            minLength={2}
                            maxLength={63}
                            className={cx(inputClass, 'w-full px-3 py-2 font-mono')}
                        />
                        <span className="mt-1 block text-xs text-ink-soft/65">
                            {t('console.page.organizations.slug_hint', {
                                host: `${slug || 'acme'}.${domainRoot}`,
                            })}
                        </span>
                    </label>
                    <button
                        type="submit"
                        disabled={createOrganization.isPending || slug.length < 2}
                        className={cx(
                            btnPrimaryClass,
                            'px-4 py-2 text-sm font-semibold text-paper',
                        )}
                    >
                        {createOrganization.isPending
                            ? t('console.common.creating')
                            : t('console.common.create')}
                    </button>
                </form>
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
                <div className="overflow-x-auto rounded-xl border border-mist bg-paper-elevated shadow-card">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-mist bg-fog/60 text-xs uppercase tracking-wide text-ink-soft/70">
                            <tr>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.common.name')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.common.slug')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.common.created')}
                                </th>
                                <th className="px-4 py-3 font-medium"> </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-mist">
                            {organizations.map((org) => {
                                const active = organization?.id === org.id;
                                function openOrganization(): void {
                                    setOrganizationId(org.id);
                                    navigate(orgPath(org.id));
                                }
                                return (
                                    <tr
                                        key={org.id}
                                        className="cursor-pointer transition-colors hover:bg-fog/70"
                                        onClick={openOrganization}
                                        onKeyDown={(event) => {
                                            if (event.key === 'Enter' || event.key === ' ') {
                                                event.preventDefault();
                                                openOrganization();
                                            }
                                        }}
                                        tabIndex={0}
                                        aria-label={`${t('console.common.open')} ${org.name}`}
                                    >
                                        <td className="px-4 py-3 font-medium text-ink">
                                            {org.name}
                                            {active ? (
                                                <span className="ml-2 text-xs font-normal text-ink-soft/60">
                                                    {t('console.common.last_opened')}
                                                </span>
                                            ) : null}
                                        </td>
                                        <td className="px-4 py-3 text-ink-soft/70">{org.slug}</td>
                                        <td className="px-4 py-3 text-ink-soft/70">
                                            {org.created_at
                                                ? new Date(org.created_at).toLocaleDateString()
                                                : '—'}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <div className="flex items-center justify-end gap-2">
                                                <button
                                                    type="button"
                                                    aria-label={t('console.common.edit')}
                                                    className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/60 transition-colors hover:bg-fog hover:text-ink"
                                                    onClick={(event) => {
                                                        event.stopPropagation();
                                                        startEdit(org);
                                                    }}
                                                >
                                                    <Pencil className="size-4" />
                                                </button>
                                                <button
                                                    type="button"
                                                    aria-label={t('console.common.delete')}
                                                    className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/60 transition-colors hover:bg-danger/10 hover:text-danger"
                                                    onClick={(event) => {
                                                        event.stopPropagation();
                                                        setDeleteTarget(org);
                                                    }}
                                                >
                                                    <Trash2 className="size-4" />
                                                </button>
                                                <span className="min-h-10 px-3 text-sm font-medium text-teal">
                                                    {t('console.common.open')}
                                                </span>
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            )}

            <ConfirmDeleteDialog
                open={deleteTarget !== null}
                title="Delete organization"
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
