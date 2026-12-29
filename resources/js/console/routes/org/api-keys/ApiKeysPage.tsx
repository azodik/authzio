import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Copy, KeyRound, Plus } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { ConfirmDeleteDialog } from '@/components/ConfirmDeleteDialog';
import { EmptyState } from '@/components/EmptyState';
import { PageHeader } from '@/components/PageHeader';
import { SkeletonRows } from '@/components/Skeleton';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { apiDelete, apiGet, apiPost } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { toastError, toastSuccess } from '@/lib/toast';
import {
    btnPrimaryClass,
    btnSecondaryClass,
    cardClass,
    cx,
    inputClass,
    tableContainerClass,
    tableHeadRowClass,
} from '@/lib/ui';
import { useWorkspace } from '@/workspace/WorkspaceContext';

type ApiKey = {
    id: number;
    name: string;
    scope: 'organization' | 'application';
    application_id: string | null;
    abilities: string[];
    last_used_at: string | null;
    expires_at: string | null;
    created_at: string | null;
};

type ApiKeysResponse = {
    data: ApiKey[];
};

type CreateApiKeyResponse = {
    data: ApiKey;
    token: string;
    warning: string;
};

export function ApiKeysPage() {
    const organization = useActiveOrganization();
    const { can, applications } = useWorkspace();
    const { t } = useI18n();
    const queryClient = useQueryClient();
    const [showCreate, setShowCreate] = useState(false);
    const [name, setName] = useState('');
    const [scope, setScope] = useState<'organization' | 'application'>('organization');
    const [applicationId, setApplicationId] = useState('');
    const [createdToken, setCreatedToken] = useState<string | null>(null);
    const [revokeTarget, setRevokeTarget] = useState<ApiKey | null>(null);

    const apiKeysQuery = useQuery({
        queryKey: organization
            ? queryKeys.org(organization.id).apiKeys()
            : ['org', 'api-keys', 'disabled'],
        enabled: Boolean(organization),
        queryFn: () => apiGet<ApiKeysResponse>(orgApiPath(organization!.id, 'api-keys')),
    });

    const apiKeys = apiKeysQuery.data?.data ?? [];
    const canWrite = can('settings.write');

    const createKey = useMutation({
        mutationFn: (payload: {
            name: string;
            scope: 'organization' | 'application';
            application_id?: string;
        }) => apiPost<CreateApiKeyResponse>(orgApiPath(organization!.id, 'api-keys'), payload),
        onSuccess: (response) => {
            setCreatedToken(response.token);
            setShowCreate(false);
            setName('');
            setScope('organization');
            setApplicationId('');
            void queryClient.invalidateQueries({
                queryKey: queryKeys.org(organization!.id).apiKeys(),
            });
            toastSuccess(t('console.page.api_keys.created'));
        },
        onError: (error) => toastError(error, t('console.page.api_keys.create_failed')),
    });

    const revokeKey = useMutation({
        mutationFn: (id: number) => apiDelete(orgApiPath(organization!.id, `api-keys/${id}`)),
        onSuccess: () => {
            setRevokeTarget(null);
            void queryClient.invalidateQueries({
                queryKey: queryKeys.org(organization!.id).apiKeys(),
            });
            toastSuccess(t('console.page.api_keys.revoked'));
        },
        onError: (error) => toastError(error, t('console.page.api_keys.revoke_failed')),
    });

    if (!organization) {
        return (
            <EmptyState
                title={t('console.common.need_org_title')}
                description={t('console.page.api_keys.need_org_description')}
            />
        );
    }

    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        const payload: {
            name: string;
            scope: 'organization' | 'application';
            application_id?: string;
        } = { name: name.trim(), scope };

        if (scope === 'application' && applicationId !== '') {
            payload.application_id = applicationId;
        }

        createKey.mutate(payload);
    }

    async function copyToken(): Promise<void> {
        if (!createdToken) {
            return;
        }

        try {
            await navigator.clipboard.writeText(createdToken);
            toastSuccess(t('console.page.api_keys.copied'));
        } catch {
            toastError(null, t('console.page.api_keys.copy_failed'));
        }
    }

    function applicationName(id: string | null): string {
        if (!id) {
            return '—';
        }

        return applications.find((app) => app.id === id)?.name ?? id;
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.api_keys.title')}
                description={t('console.page.api_keys.description')}
                action={
                    canWrite ? (
                        <button
                            type="button"
                            className={cx(
                                btnPrimaryClass,
                                'inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium text-white',
                            )}
                            onClick={() => setShowCreate((value) => !value)}
                        >
                            <Plus className="size-4" />
                            {t('console.page.api_keys.create')}
                        </button>
                    ) : undefined
                }
            />

            {createdToken ? (
                <div className="mb-6 rounded-xl border border-teal/30 bg-teal/5 p-4">
                    <p className="text-sm font-medium text-ink">
                        {t('console.page.api_keys.token_once')}
                    </p>
                    <p className="mt-1 text-xs text-ink-soft/70">
                        {t('console.page.api_keys.token_warning')}
                    </p>
                    <div className="mt-3 flex flex-wrap items-center gap-2">
                        <code className="min-w-0 flex-1 overflow-x-auto rounded-lg border border-mist bg-paper px-3 py-2 text-xs text-ink">
                            {createdToken}
                        </code>
                        <button
                            type="button"
                            className={cx(
                                btnSecondaryClass,
                                'inline-flex items-center gap-1.5 px-3 py-2 text-sm',
                            )}
                            onClick={() => void copyToken()}
                        >
                            <Copy className="size-4" />
                            {t('console.common.copy')}
                        </button>
                        <button
                            type="button"
                            className="text-sm text-ink-soft/60 hover:text-ink"
                            onClick={() => setCreatedToken(null)}
                        >
                            {t('console.page.api_keys.dismiss')}
                        </button>
                    </div>
                </div>
            ) : null}

            {showCreate && canWrite ? (
                <form onSubmit={submit} className={cx(cardClass, 'mb-6 space-y-4')}>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <label className="text-sm">
                            <span className="mb-1.5 block font-medium text-ink">
                                {t('console.page.api_keys.name')}
                            </span>
                            <input
                                name="name"
                                value={name}
                                onChange={(event) => setName(event.target.value)}
                                required
                                maxLength={120}
                                placeholder={t('console.page.api_keys.name_placeholder')}
                                className={cx(inputClass, 'w-full px-3 py-2.5')}
                            />
                        </label>
                        <label className="text-sm">
                            <span className="mb-1.5 block font-medium text-ink">
                                {t('console.page.api_keys.scope')}
                            </span>
                            <select
                                name="scope"
                                value={scope}
                                onChange={(event) =>
                                    setScope(event.target.value as 'organization' | 'application')
                                }
                                className={cx(inputClass, 'w-full px-3 py-2.5')}
                            >
                                <option value="organization">
                                    {t('console.page.api_keys.scope_organization')}
                                </option>
                                <option value="application">
                                    {t('console.page.api_keys.scope_application')}
                                </option>
                            </select>
                        </label>
                    </div>

                    {scope === 'application' ? (
                        <label className="block text-sm">
                            <span className="mb-1.5 block font-medium text-ink">
                                {t('console.page.api_keys.application')}
                            </span>
                            <select
                                name="applicationId"
                                value={applicationId}
                                onChange={(event) => setApplicationId(event.target.value)}
                                required
                                className={cx(inputClass, 'w-full px-3 py-2.5')}
                            >
                                <option value="">
                                    {t('console.page.api_keys.application_placeholder')}
                                </option>
                                {applications
                                    .filter((app) => !app.revoked_at)
                                    .map((app) => (
                                        <option key={app.id} value={app.id}>
                                            {app.name}
                                        </option>
                                    ))}
                            </select>
                        </label>
                    ) : null}

                    <div className="flex justify-end gap-2">
                        <button
                            type="button"
                            className={cx(btnSecondaryClass, 'px-3.5 py-2 text-sm font-medium')}
                            onClick={() => setShowCreate(false)}
                        >
                            {t('console.common.cancel')}
                        </button>
                        <button
                            type="submit"
                            disabled={createKey.isPending}
                            className={cx(
                                btnPrimaryClass,
                                'px-3.5 py-2 text-sm font-medium text-white',
                            )}
                        >
                            {createKey.isPending
                                ? t('console.page.api_keys.creating')
                                : t('console.page.api_keys.create')}
                        </button>
                    </div>
                </form>
            ) : null}

            {apiKeysQuery.isLoading ? (
                <SkeletonRows rows={4} />
            ) : apiKeys.length === 0 ? (
                <EmptyState
                    icon={KeyRound}
                    title={t('console.page.api_keys.empty_title')}
                    description={t('console.page.api_keys.empty_description')}
                />
            ) : (
                <div className={tableContainerClass}>
                    <table className="w-full text-left text-sm">
                        <thead className={cx('border-b border-mist', tableHeadRowClass)}>
                            <tr>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.page.api_keys.name')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.page.api_keys.scope')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.page.api_keys.last_used')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.page.api_keys.expires')}
                                </th>
                                <th className="px-4 py-3 font-medium" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-mist">
                            {apiKeys.map((key) => (
                                <tr key={key.id} className="transition-colors hover:bg-fog/40">
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-ink">{key.name}</p>
                                        <p className="text-xs text-ink-soft/60">#{key.id}</p>
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft/70">
                                        {key.scope === 'application'
                                            ? `${t('console.page.api_keys.scope_application')} · ${applicationName(key.application_id)}`
                                            : t('console.page.api_keys.scope_organization')}
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft/70">
                                        {key.last_used_at
                                            ? new Date(key.last_used_at).toLocaleString()
                                            : t('console.page.api_keys.never')}
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft/70">
                                        {key.expires_at
                                            ? new Date(key.expires_at).toLocaleString()
                                            : t('console.page.api_keys.no_expiry')}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {canWrite ? (
                                            <button
                                                type="button"
                                                className="text-sm text-danger hover:opacity-80"
                                                onClick={() => setRevokeTarget(key)}
                                            >
                                                {t('console.page.api_keys.revoke')}
                                            </button>
                                        ) : null}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <ConfirmDeleteDialog
                open={revokeTarget !== null}
                title={t('console.page.api_keys.revoke_title')}
                description={t('console.page.api_keys.revoke_description')}
                confirmLabel={t('console.page.api_keys.revoke')}
                pending={revokeKey.isPending}
                onCancel={() => setRevokeTarget(null)}
                onConfirm={() => {
                    if (revokeTarget) {
                        revokeKey.mutate(revokeTarget.id);
                    }
                }}
            />
        </div>
    );
}
