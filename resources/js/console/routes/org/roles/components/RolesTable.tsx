import { useMemo, useState } from 'react';
import { ListFilterBar, ListPagination, ListSearchInput } from '@/components/ListControls';
import { SearchableSelect } from '@/components/SearchableSelect';
import { useViewMode, ViewModeToggle } from '@/components/ViewModeToggle';
import { useI18n } from '@/hooks/useI18n';
import type { Role } from '@/types';

const PAGE_SIZE = 8;

type RolesTableProps = {
    roles: Role[];
    canWrite: boolean;
    onEdit: (role: Role) => void;
};

export function RolesTable({ roles, canWrite, onEdit }: RolesTableProps) {
    const { t } = useI18n();
    const [viewMode, setViewMode] = useViewMode('console.roles.view');
    const [query, setQuery] = useState('');
    const [kindFilter, setKindFilter] = useState('');
    const [page, setPage] = useState(1);

    function kindLabel(role: Role): string {
        if (role.is_owner) {
            return t('console.page.roles.kind_owner');
        }
        if (role.is_system) {
            return t('console.page.roles.kind_system');
        }
        return t('console.page.roles.kind_custom');
    }

    function permissionLabel(role: Role): string {
        return role.is_owner
            ? t('console.page.roles.permissions_all')
            : String(role.permissions?.length ?? 0);
    }

    const filtered = useMemo(() => {
        const needle = query.trim().toLowerCase();
        return roles.filter((role) => {
            const kind = role.is_owner ? 'owner' : role.is_system ? 'system' : 'custom';
            const matchesQuery =
                needle === '' ||
                `${role.name} ${role.description ?? ''} ${role.slug} ${kind}`
                    .toLowerCase()
                    .includes(needle);
            const matchesKind = kindFilter === '' || kind === kindFilter;
            return matchesQuery && matchesKind;
        });
    }, [roles, query, kindFilter]);

    const totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
    const currentPage = Math.min(page, totalPages);
    const visible = filtered.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);

    return (
        <div>
            <ListFilterBar actions={<ViewModeToggle value={viewMode} onChange={setViewMode} />}>
                <ListSearchInput
                    value={query}
                    onChange={(value) => {
                        setQuery(value);
                        setPage(1);
                    }}
                    placeholder={`${t('console.common.search')}…`}
                    className="min-w-[220px] flex-1"
                />
                <SearchableSelect
                    value={kindFilter}
                    onChange={(value) => {
                        setKindFilter(value);
                        setPage(1);
                    }}
                    options={[
                        { value: '', label: t('console.common.all_kinds') },
                        { value: 'owner', label: t('console.page.roles.kind_owner') },
                        { value: 'system', label: t('console.page.roles.kind_system') },
                        { value: 'custom', label: t('console.page.roles.kind_custom') },
                    ]}
                    ariaLabel={t('console.common.type')}
                    className="w-full sm:w-44"
                />
            </ListFilterBar>

            {visible.length === 0 ? (
                <p className="rounded-xl border border-dashed border-mist px-4 py-8 text-center text-sm text-ink-soft/65">
                    {t('console.common.no_matching_items')}
                </p>
            ) : viewMode === 'table' ? (
                <div className="overflow-x-auto rounded-xl border border-mist bg-paper-elevated shadow-card">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-mist bg-fog/60 text-xs uppercase tracking-wide text-ink-soft/70">
                            <tr>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.common.role')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.common.members')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.page.roles.col_permissions')}
                                </th>
                                <th className="px-4 py-3 font-medium" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-mist">
                            {visible.map((role) => (
                                <tr key={role.id} className="transition-colors hover:bg-fog/40">
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-ink">{role.name}</p>
                                        <p className="text-xs text-ink-soft/65">
                                            {kindLabel(role)}
                                            {role.description ? ` · ${role.description}` : ''}
                                        </p>
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft/70">
                                        {role.members_count ?? 0}
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft/70">
                                        {permissionLabel(role)}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {canWrite && !role.is_owner ? (
                                            <button
                                                type="button"
                                                onClick={() => onEdit(role)}
                                                className="text-sm text-teal hover:text-teal-deep"
                                            >
                                                {t('console.common.edit')}
                                            </button>
                                        ) : null}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {visible.map((role) => (
                        <article
                            key={role.id}
                            className="flex flex-col rounded-xl border border-mist bg-paper-elevated p-4 shadow-card ring-1 ring-ink/5"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <h3 className="min-w-0 truncate font-medium text-ink">
                                    {role.name}
                                </h3>
                                <span className="shrink-0 rounded-full border border-mist bg-fog px-2 py-0.5 text-xs text-ink-soft/70">
                                    {kindLabel(role)}
                                </span>
                            </div>
                            {role.description ? (
                                <p className="mt-2 line-clamp-2 text-xs text-ink-soft/65">
                                    {role.description}
                                </p>
                            ) : null}
                            <dl className="mt-4 grid grid-cols-2 gap-3 border-t border-mist pt-3 text-xs">
                                <div>
                                    <dt className="text-ink-soft/55">
                                        {t('console.common.members')}
                                    </dt>
                                    <dd className="mt-0.5 font-medium text-ink tabular-nums">
                                        {role.members_count ?? 0}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-ink-soft/55">
                                        {t('console.page.roles.col_permissions')}
                                    </dt>
                                    <dd className="mt-0.5 font-medium text-ink tabular-nums">
                                        {permissionLabel(role)}
                                    </dd>
                                </div>
                            </dl>
                            {canWrite && !role.is_owner ? (
                                <div className="mt-4 flex justify-end border-t border-mist pt-3">
                                    <button
                                        type="button"
                                        onClick={() => onEdit(role)}
                                        className="text-sm font-medium text-teal hover:text-teal-deep"
                                    >
                                        {t('console.common.edit')}
                                    </button>
                                </div>
                            ) : null}
                        </article>
                    ))}
                </div>
            )}

            <ListPagination page={currentPage} totalPages={totalPages} onPageChange={setPage} />
        </div>
    );
}
