import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Copy, KeyRound, Plus } from 'lucide-react';
import { useState } from 'react';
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
import { btnPrimaryClass, btnSecondaryClass, cx } from '@/lib/ui';
import { useWorkspace } from '@/workspace/WorkspaceContext';
import { ApiKeysTable } from './components/ApiKeysTable';
import { CreateApiKeyForm } from './components/CreateApiKeyForm';
import type { ApiKey, ApiKeysResponse, CreateApiKeyResponse } from './types';

export function ApiKeysPage() {
    const organization = useActiveOrganization();
    const { can, applications } = useWorkspace();
    const { t } = useI18n();
    const queryClient = useQueryClient();
    const [showCreate, setShowCreate] = useState(false);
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
            access: 'read_write' | 'read_only';
            application_id?: string;
        }) => apiPost<CreateApiKeyResponse>(orgApiPath(organization!.id, 'api-keys'), payload),
        onSuccess: (response) => {
            setCreatedToken(response.token);
            setShowCreate(false);
            void queryClient.invalidateQueries({
                queryKey: queryKeys.org(organization!.id).apiKeys(),
            });
            toastSuccess(t('console.page.api_keys.created'));
        },
        onError: (error) => toastError(error, t('console.page.api_keys.create_failed')),
    });

    const rotateKey = useMutation({
        mutationFn: (id: number) =>
            apiPost<CreateApiKeyResponse>(orgApiPath(organization!.id, `api-keys/${id}/rotate`)),
        onSuccess: (response) => {
            setCreatedToken(response.token);
            void queryClient.invalidateQueries({
                queryKey: queryKeys.org(organization!.id).apiKeys(),
            });
            toastSuccess(t('console.page.api_keys.rotated'));
        },
        onError: (error) => toastError(error, t('console.page.api_keys.rotate_failed')),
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
                <CreateApiKeyForm
                    applications={applications}
                    pending={createKey.isPending}
                    onCreate={(payload) => createKey.mutate(payload)}
                    onCancel={() => setShowCreate(false)}
                />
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
                <ApiKeysTable
                    apiKeys={apiKeys}
                    applications={applications}
                    canWrite={canWrite}
                    onRevoke={setRevokeTarget}
                    onRotate={(key) => rotateKey.mutate(key.id)}
                />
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
