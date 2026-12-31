import { History, Mail } from 'lucide-react';
import { useMemo, useState } from 'react';
import { DateRangePicker } from '@/components/DateRangePicker';
import { EmptyState } from '@/components/EmptyState';
import { ListFilterBar, ListPagination, ListSearchInput } from '@/components/ListControls';
import { SearchableSelect } from '@/components/SearchableSelect';
import { useViewMode, ViewModeToggle } from '@/components/ViewModeToggle';
import { useI18n } from '@/hooks/useI18n';
import type { InvitationStatus, OrganizationInvitation } from '@/types';

function status(invite: OrganizationInvitation): InvitationStatus {
    if (invite.status) return invite.status;
    if (invite.accepted_at) return 'accepted';
    if (invite.revoked_at) return 'revoked';
    return new Date(invite.expires_at).getTime() < Date.now() ? 'expired' : 'pending';
}

type Props = {
    title: string;
    invitations: OrganizationInvitation[];
    history?: boolean;
    canManage?: boolean;
    busyId?: string;
    onResend?: (id: string) => void;
    onRevoke?: (id: string) => void;
};

export function InvitationsList({
    title,
    invitations,
    history = false,
    canManage = false,
    busyId,
    onResend,
    onRevoke,
}: Props) {
    const { t } = useI18n();
    const [viewMode, setViewMode] = useViewMode(
        history ? 'console.members.history.view' : 'console.members.invitations.view',
    );
    const [query, setQuery] = useState('');
    const [roleFilter, setRoleFilter] = useState('');
    const [statusFilter, setStatusFilter] = useState('');
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');
    const [page, setPage] = useState(1);

    const roleOptions = useMemo(() => {
        const seen = new Map<string, string>();
        invitations.forEach((invite) => {
            seen.set(invite.role.id, invite.role.name);
        });
        return [...seen.entries()].map(([value, label]) => ({ value, label }));
    }, [invitations]);

    const statuses: InvitationStatus[] = history ? ['accepted', 'revoked'] : ['pending', 'expired'];

    const filtered = useMemo(() => {
        const needle = query.trim().toLowerCase();
        return invitations.filter((invite) => {
            const inviteStatus = status(invite);
            const matchesQuery =
                needle === '' ||
                `${invite.email} ${invite.role.name} ${inviteStatus}`
                    .toLowerCase()
                    .includes(needle);
            const matchesRole = roleFilter === '' || invite.role.id === roleFilter;
            const matchesStatus = statusFilter === '' || inviteStatus === statusFilter;
            const relevantDate = (
                history
                    ? (invite.accepted_at ??
                      invite.revoked_at ??
                      invite.updated_at ??
                      invite.created_at)
                    : invite.created_at
            ).slice(0, 10);
            const matchesFrom = dateFrom === '' || relevantDate >= dateFrom;
            const matchesTo = dateTo === '' || relevantDate <= dateTo;
            return matchesQuery && matchesRole && matchesStatus && matchesFrom && matchesTo;
        });
    }, [invitations, query, roleFilter, statusFilter, dateFrom, dateTo, history]);

    const pageSize = 8;
    const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    const currentPage = Math.min(page, totalPages);
    const visible = filtered.slice((currentPage - 1) * pageSize, currentPage * pageSize);

    return (
        <section className="mb-10">
            <div className="mb-3">
                <h2 className="font-display text-base font-semibold text-ink">{title}</h2>
            </div>
            {invitations.length > 0 ? (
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
                        options={[
                            { value: '', label: t('console.common.all_roles') },
                            ...roleOptions,
                        ]}
                        ariaLabel={t('console.common.role')}
                        className="w-full sm:w-44"
                    />
                    <SearchableSelect
                        value={statusFilter}
                        onChange={(value) => {
                            setStatusFilter(value);
                            setPage(1);
                        }}
                        options={[
                            { value: '', label: t('console.common.all_statuses') },
                            ...statuses.map((item) => ({
                                value: item,
                                label: t(`console.page.members.status.${item}`),
                            })),
                        ]}
                        ariaLabel={t('console.common.status')}
                        className="w-full sm:w-40"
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
            ) : null}
            {invitations.length === 0 ? (
                <EmptyState
                    icon={history ? History : Mail}
                    title={
                        history
                            ? t('console.page.members.no_history')
                            : t('console.page.members.no_invites')
                    }
                    description={
                        history
                            ? t('console.page.members.no_history_description')
                            : t('console.page.members.no_invites_description')
                    }
                />
            ) : filtered.length === 0 ? (
                <p className="rounded-xl border border-dashed border-mist px-4 py-8 text-center text-sm text-ink-soft/65">
                    {t('console.common.no_matching_items')}
                </p>
            ) : viewMode === 'table' ? (
                <div className="overflow-x-auto rounded-xl border border-mist bg-paper-elevated shadow-card">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-mist bg-fog/60 text-xs uppercase tracking-wide text-ink-soft/70">
                            <tr>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.common.email')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.common.role')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.common.status')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {history
                                        ? t('console.page.members.updated')
                                        : t('console.common.expires')}
                                </th>
                                {!history && <th className="px-4 py-3 font-medium" />}
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-mist">
                            {visible.map((invite) => {
                                const updated =
                                    invite.accepted_at ??
                                    invite.revoked_at ??
                                    invite.updated_at ??
                                    invite.created_at;
                                return (
                                    <tr
                                        key={invite.id}
                                        className="transition-colors hover:bg-fog/40"
                                    >
                                        <td className="px-4 py-3 text-ink">{invite.email}</td>
                                        <td className="px-4 py-3 text-ink-soft/70">
                                            {invite.role.name}
                                        </td>
                                        <td className="px-4 py-3 capitalize text-ink-soft/70">
                                            {t(`console.page.members.status.${status(invite)}`)}
                                        </td>
                                        <td className="px-4 py-3 text-ink-soft/70">
                                            {new Date(
                                                history ? updated : invite.expires_at,
                                            ).toLocaleString()}
                                        </td>
                                        {!history && (
                                            <td className="px-4 py-3 text-right">
                                                {canManage && (
                                                    <div className="flex justify-end gap-3">
                                                        <button
                                                            type="button"
                                                            disabled={busyId === invite.id}
                                                            onClick={() => onResend?.(invite.id)}
                                                            className="text-sm font-medium text-teal disabled:opacity-50"
                                                        >
                                                            {t('console.page.members.resend')}
                                                        </button>
                                                        <button
                                                            type="button"
                                                            disabled={busyId === invite.id}
                                                            onClick={() => onRevoke?.(invite.id)}
                                                            className="text-sm text-ink-soft/60 hover:text-danger disabled:opacity-50"
                                                        >
                                                            {t('console.common.revoke')}
                                                        </button>
                                                    </div>
                                                )}
                                            </td>
                                        )}
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {visible.map((invite) => {
                        const updated =
                            invite.accepted_at ??
                            invite.revoked_at ??
                            invite.updated_at ??
                            invite.created_at;
                        return (
                            <article
                                key={invite.id}
                                className="flex flex-col rounded-xl border border-mist bg-paper-elevated p-4 shadow-card ring-1 ring-ink/5"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <p className="truncate font-medium text-ink">
                                            {invite.email}
                                        </p>
                                        <p className="mt-0.5 text-xs text-ink-soft/65">
                                            {invite.role.name}
                                        </p>
                                    </div>
                                    <span className="shrink-0 rounded-full border border-mist bg-fog px-2 py-0.5 text-xs capitalize text-ink-soft/70">
                                        {t(`console.page.members.status.${status(invite)}`)}
                                    </span>
                                </div>
                                <p className="mt-3 text-xs text-ink-soft/60">
                                    {history
                                        ? t('console.page.members.updated')
                                        : t('console.common.expires')}
                                    :{' '}
                                    {new Date(
                                        history ? updated : invite.expires_at,
                                    ).toLocaleString()}
                                </p>
                                {!history && canManage ? (
                                    <div className="mt-4 flex justify-end gap-3 border-t border-mist pt-3 text-sm">
                                        <button
                                            type="button"
                                            disabled={busyId === invite.id}
                                            onClick={() => onResend?.(invite.id)}
                                            className="font-medium text-teal disabled:opacity-50"
                                        >
                                            {t('console.page.members.resend')}
                                        </button>
                                        <button
                                            type="button"
                                            disabled={busyId === invite.id}
                                            onClick={() => onRevoke?.(invite.id)}
                                            className="text-ink-soft/60 hover:text-danger disabled:opacity-50"
                                        >
                                            {t('console.common.revoke')}
                                        </button>
                                    </div>
                                ) : null}
                            </article>
                        );
                    })}
                </div>
            )}

            {invitations.length > 0 ? (
                <ListPagination page={currentPage} totalPages={totalPages} onPageChange={setPage} />
            ) : null}
        </section>
    );
}
