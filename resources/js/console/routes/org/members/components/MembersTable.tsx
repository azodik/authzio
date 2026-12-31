import { Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { DateRangePicker } from '@/components/DateRangePicker';
import { EmptyState } from '@/components/EmptyState';
import { ListFilterBar, ListPagination, ListSearchInput } from '@/components/ListControls';
import { SearchableSelect } from '@/components/SearchableSelect';
import { useViewMode, ViewModeToggle } from '@/components/ViewModeToggle';
import { useI18n } from '@/hooks/useI18n';
import type { OrganizationMember, Role } from '@/types';

const PAGE_SIZE = 8;

type Props = {
    members: OrganizationMember[];
    roles: Role[];
    canManageRoles: boolean;
    canRemove: boolean;
    busy: boolean;
    onChangeRole: (memberId: string, roleId: string) => void;
    onRemove: (memberId: string) => void;
};

export function MembersTable({
    members,
    roles,
    canManageRoles,
    canRemove,
    busy,
    onChangeRole,
    onRemove,
}: Props) {
    const { t } = useI18n();
    const [viewMode, setViewMode] = useViewMode('console.members.view');
    const [query, setQuery] = useState('');
    const [roleFilter, setRoleFilter] = useState('');
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');
    const [page, setPage] = useState(1);

    const filtered = useMemo(() => {
        const needle = query.trim().toLowerCase();
        return members.filter((member) => {
            const matchesQuery =
                needle === '' ||
                `${member.user.name} ${member.user.email} ${member.role.name}`
                    .toLowerCase()
                    .includes(needle);
            const memberRoleId = member.role_id || member.role.id;
            const matchesRole = roleFilter === '' || memberRoleId === roleFilter;
            const joined = member.joined_at?.slice(0, 10) ?? '';
            const matchesFrom = dateFrom === '' || (joined !== '' && joined >= dateFrom);
            const matchesTo = dateTo === '' || (joined !== '' && joined <= dateTo);
            return matchesQuery && matchesRole && matchesFrom && matchesTo;
        });
    }, [members, query, roleFilter, dateFrom, dateTo]);

    const totalPages = Math.max(1, Math.ceil(filtered.length / PAGE_SIZE));
    const currentPage = Math.min(page, totalPages);
    const visible = filtered.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);

    if (members.length === 0) {
        return (
            <EmptyState
                title={t('console.page.members.empty_title')}
                description={t('console.page.members.empty_description')}
            />
        );
    }

    const roleOptions = roles.map((role) => ({ value: role.id, label: role.name }));

    function roleControl(member: OrganizationMember, owner: boolean) {
        if (canManageRoles && !owner) {
            return (
                <SearchableSelect
                    size="sm"
                    value={member.role_id || member.role.id}
                    disabled={busy}
                    onChange={(value) => onChangeRole(member.id, value)}
                    options={roleOptions}
                    ariaLabel={t('console.common.role')}
                    className="w-40"
                />
            );
        }
        return <span>{member.role.name}</span>;
    }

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
                    value={roleFilter}
                    onChange={(value) => {
                        setRoleFilter(value);
                        setPage(1);
                    }}
                    options={[{ value: '', label: t('console.common.all_roles') }, ...roleOptions]}
                    ariaLabel={t('console.common.role')}
                    className="w-full sm:w-44"
                />
                <DateRangePicker
                    from={dateFrom}
                    to={dateTo}
                    onChange={(from, to) => {
                        setDateFrom(from);
                        setDateTo(to);
                        setPage(1);
                    }}
                    ariaLabel={t('console.common.date_range')}
                    className="w-full sm:w-56"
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
                                    {t('console.common.name')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.common.email')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.common.role')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.page.settings.mfa')}
                                </th>
                                <th className="px-4 py-3 font-medium" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-mist">
                            {visible.map((member) => {
                                const owner =
                                    member.role.is_owner === true || member.role.slug === 'owner';
                                return (
                                    <tr
                                        key={member.id}
                                        className="transition-colors hover:bg-fog/40"
                                    >
                                        <td className="px-4 py-3 font-medium text-ink">
                                            {member.user.name}
                                        </td>
                                        <td className="px-4 py-3 text-ink-soft/70">
                                            {member.user.email}
                                        </td>
                                        <td className="px-4 py-3 text-ink-soft/70">
                                            {roleControl(member, owner)}
                                        </td>
                                        <td className="px-4 py-3 text-ink-soft/70">
                                            {member.user.mfa_enabled
                                                ? t('console.common.on')
                                                : t('console.common.off')}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            {!owner && canRemove && (
                                                <button
                                                    type="button"
                                                    disabled={busy}
                                                    onClick={() => onRemove(member.id)}
                                                    className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/65 transition-colors hover:bg-danger/10 hover:text-danger disabled:opacity-50"
                                                    aria-label={`Remove ${member.user.name}`}
                                                >
                                                    <Trash2 className="size-4" strokeWidth={1.75} />
                                                </button>
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {visible.map((member) => {
                        const owner = member.role.is_owner === true || member.role.slug === 'owner';
                        const initial = (
                            member.user.name?.trim().charAt(0) ||
                            member.user.email.charAt(0) ||
                            '?'
                        ).toUpperCase();
                        return (
                            <article
                                key={member.id}
                                className="flex flex-col rounded-xl border border-mist bg-paper-elevated p-4 shadow-card ring-1 ring-ink/5"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div className="flex min-w-0 items-center gap-3">
                                        <span className="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-teal/10 font-display text-sm font-semibold text-teal">
                                            {initial}
                                        </span>
                                        <div className="min-w-0">
                                            <h3 className="truncate font-medium text-ink">
                                                {member.user.name}
                                            </h3>
                                            <p className="truncate text-xs text-ink-soft/65">
                                                {member.user.email}
                                            </p>
                                        </div>
                                    </div>
                                    {!owner && canRemove && (
                                        <button
                                            type="button"
                                            disabled={busy}
                                            onClick={() => onRemove(member.id)}
                                            className="inline-flex size-8 shrink-0 items-center justify-center rounded-lg text-ink-soft/65 transition-colors hover:bg-danger/10 hover:text-danger disabled:opacity-50"
                                            aria-label={`Remove ${member.user.name}`}
                                        >
                                            <Trash2 className="size-4" strokeWidth={1.75} />
                                        </button>
                                    )}
                                </div>

                                <div className="mt-4 flex items-center justify-between gap-3 border-t border-mist pt-3">
                                    <div className="text-xs text-ink-soft/55">
                                        {t('console.page.settings.mfa')}:{' '}
                                        <span className="font-medium text-ink-soft/80">
                                            {member.user.mfa_enabled
                                                ? t('console.common.on')
                                                : t('console.common.off')}
                                        </span>
                                    </div>
                                    <div className="text-sm text-ink-soft/75">
                                        {roleControl(member, owner)}
                                    </div>
                                </div>
                            </article>
                        );
                    })}
                </div>
            )}

            <ListPagination page={currentPage} totalPages={totalPages} onPageChange={setPage} />
        </div>
    );
}
