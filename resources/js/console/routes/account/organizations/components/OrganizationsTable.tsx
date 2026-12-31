import { Pencil, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { DateRangePicker } from '@/components/DateRangePicker';
import { ListFilterBar, ListPagination, ListSearchInput } from '@/components/ListControls';
import { useViewMode, ViewModeToggle } from '@/components/ViewModeToggle';
import { useI18n } from '@/hooks/useI18n';
import { cx } from '@/lib/ui';
import type { Organization } from '@/types';

export function OrganizationsTable({
    organizations,
    activeId,
    onOpen,
    onEdit,
    onDelete,
}: {
    organizations: Organization[];
    activeId: string | null;
    onOpen: (org: Organization) => void;
    onEdit: (org: Organization) => void;
    onDelete: (org: Organization) => void;
}) {
    const { t } = useI18n();
    const [viewMode, setViewMode] = useViewMode('console.organizations.view');
    const [query, setQuery] = useState('');
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');
    const [page, setPage] = useState(1);

    const filtered = useMemo(() => {
        const needle = query.trim().toLowerCase();
        if (needle === '') {
            return organizations;
        }
        return organizations.filter((org) => {
            const matchesQuery = `${org.name} ${org.slug}`.toLowerCase().includes(needle);
            const created = org.created_at?.slice(0, 10) ?? '';
            const matchesFrom = dateFrom === '' || (created !== '' && created >= dateFrom);
            const matchesTo = dateTo === '' || (created !== '' && created <= dateTo);
            return matchesQuery && matchesFrom && matchesTo;
        });
    }, [organizations, query, dateFrom, dateTo]);

    const pageSize = 8;
    const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
    const currentPage = Math.min(page, totalPages);
    const visible = filtered.slice((currentPage - 1) * pageSize, currentPage * pageSize);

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
                                    {t('console.common.slug')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.common.created')}
                                </th>
                                <th className="px-4 py-3 font-medium"> </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-mist">
                            {visible.map((org) => {
                                const active = activeId === org.id;
                                return (
                                    <tr
                                        key={org.id}
                                        className="cursor-pointer transition-colors hover:bg-fog/70"
                                        onClick={() => onOpen(org)}
                                        onKeyDown={(event) => {
                                            if (event.key === 'Enter' || event.key === ' ') {
                                                event.preventDefault();
                                                onOpen(org);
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
                                            <div className="flex items-center justify-end gap-1">
                                                <button
                                                    type="button"
                                                    aria-label={t('console.common.edit')}
                                                    className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/60 transition-colors hover:bg-fog hover:text-ink"
                                                    onClick={(event) => {
                                                        event.stopPropagation();
                                                        onEdit(org);
                                                    }}
                                                >
                                                    <Pencil className="size-4" strokeWidth={1.75} />
                                                </button>
                                                <button
                                                    type="button"
                                                    aria-label={t('console.common.delete')}
                                                    className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/60 transition-colors hover:bg-danger/10 hover:text-danger"
                                                    onClick={(event) => {
                                                        event.stopPropagation();
                                                        onDelete(org);
                                                    }}
                                                >
                                                    <Trash2 className="size-4" strokeWidth={1.75} />
                                                </button>
                                                <button
                                                    type="button"
                                                    className="inline-flex h-8 items-center justify-center rounded-lg px-2.5 text-sm font-medium text-teal transition-colors hover:bg-teal/10 hover:text-teal-deep"
                                                    onClick={(event) => {
                                                        event.stopPropagation();
                                                        onOpen(org);
                                                    }}
                                                >
                                                    {t('console.common.open')}
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {visible.map((org) => {
                        const active = activeId === org.id;
                        return (
                            <article
                                key={org.id}
                                className={cx(
                                    'flex flex-col rounded-xl border bg-paper-elevated p-4 shadow-card ring-1 transition-colors',
                                    active
                                        ? 'border-teal/40 ring-teal/15'
                                        : 'border-mist ring-ink/5 hover:border-ink/15',
                                )}
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div className="min-w-0">
                                        <h3 className="truncate font-medium text-ink">
                                            {org.name}
                                        </h3>
                                        <p className="mt-0.5 truncate font-mono text-xs text-ink-soft/60">
                                            {org.slug}
                                        </p>
                                    </div>
                                    {active ? (
                                        <span className="shrink-0 rounded-full bg-teal/10 px-2 py-0.5 text-[0.68rem] font-medium text-teal">
                                            {t('console.common.last_opened')}
                                        </span>
                                    ) : null}
                                </div>

                                <p className="mt-3 text-xs text-ink-soft/55">
                                    {t('console.common.created')}:{' '}
                                    {org.created_at
                                        ? new Date(org.created_at).toLocaleDateString()
                                        : '—'}
                                </p>

                                <div className="mt-4 flex items-center justify-between gap-2 border-t border-mist pt-3">
                                    <button
                                        type="button"
                                        className="inline-flex h-8 items-center justify-center rounded-lg px-2.5 text-sm font-medium text-teal transition-colors hover:bg-teal/10 hover:text-teal-deep"
                                        onClick={(event) => {
                                            event.stopPropagation();
                                            onOpen(org);
                                        }}
                                    >
                                        {t('console.common.open')}
                                    </button>
                                    <div className="flex items-center gap-1">
                                        <button
                                            type="button"
                                            aria-label={t('console.common.edit')}
                                            className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/60 transition-colors hover:bg-fog hover:text-ink"
                                            onClick={(event) => {
                                                event.stopPropagation();
                                                onEdit(org);
                                            }}
                                        >
                                            <Pencil className="size-4" strokeWidth={1.75} />
                                        </button>
                                        <button
                                            type="button"
                                            aria-label={t('console.common.delete')}
                                            className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/60 transition-colors hover:bg-danger/10 hover:text-danger"
                                            onClick={(event) => {
                                                event.stopPropagation();
                                                onDelete(org);
                                            }}
                                        >
                                            <Trash2 className="size-4" strokeWidth={1.75} />
                                        </button>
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
