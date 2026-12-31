import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus, Shield } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/EmptyState';
import { PageHeader } from '@/components/PageHeader';
import { SkeletonRows } from '@/components/Skeleton';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { apiGet } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { btnPrimaryClass, cx } from '@/lib/ui';
import type { Permission, Role } from '@/types';
import { useWorkspace } from '@/workspace/WorkspaceContext';
import { type PermissionGroupOption, RoleForm } from './components/RoleForm';
import { RolesTable } from './components/RolesTable';

export function RolesPage() {
    const organization = useActiveOrganization();
    const { can } = useWorkspace();
    const { t } = useI18n();
    const [formTarget, setFormTarget] = useState<Role | 'create' | null>(null);
    const queryClient = useQueryClient();
    const rolesQuery = useQuery({
        queryKey: organization
            ? queryKeys.org(organization.id).roles()
            : ['org', 'roles', 'disabled'],
        enabled: Boolean(organization),
        queryFn: () =>
            apiGet<{
                data: Role[];
                permissions: Permission[];
                groups?: PermissionGroupOption[];
            }>(orgApiPath(organization!.id, 'roles')),
    });
    const roles = rolesQuery.data?.data ?? [];
    const catalog = rolesQuery.data?.permissions ?? [];
    const groupLabels = rolesQuery.data?.groups ?? [];
    const canWrite = can('roles.write');

    function onSaved(): void {
        if (!organization) {
            return;
        }
        setFormTarget(null);
        void queryClient.invalidateQueries({
            queryKey: queryKeys.org(organization.id).roles(),
        });
    }

    if (!organization) {
        return (
            <EmptyState
                title={t('console.page.roles.need_org_title')}
                description={t('console.page.roles.need_org_description')}
            />
        );
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.roles.title')}
                description={t('console.page.roles.description')}
                action={
                    canWrite ? (
                        <button
                            type="button"
                            onClick={() => setFormTarget('create')}
                            className={cx(
                                btnPrimaryClass,
                                'inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium text-paper',
                            )}
                        >
                            <Plus className="size-4" strokeWidth={1.75} />
                            {t('console.page.roles.create')}
                        </button>
                    ) : null
                }
            />

            {rolesQuery.error && (
                <p className="mb-4 text-sm text-danger" role="alert">
                    {rolesQuery.error.message || t('console.page.roles.load_failed')}
                </p>
            )}

            {formTarget !== null && canWrite && (
                <RoleForm
                    key={formTarget === 'create' ? 'create' : formTarget.id}
                    organizationId={organization.id}
                    role={formTarget === 'create' ? null : formTarget}
                    catalog={catalog}
                    groupLabels={groupLabels}
                    onSaved={onSaved}
                    onCancel={() => setFormTarget(null)}
                />
            )}

            {rolesQuery.isLoading ? (
                <SkeletonRows rows={4} />
            ) : roles.length === 0 ? (
                <EmptyState
                    icon={Shield}
                    title={t('console.page.roles.empty_title')}
                    description={t('console.page.roles.empty_description')}
                />
            ) : (
                <RolesTable roles={roles} canWrite={canWrite} onEdit={setFormTarget} />
            )}
        </div>
    );
}
