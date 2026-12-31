import { Settings2, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import { Link } from 'react-router';
import { DateRangePicker } from '@/components/DateRangePicker';
import { ListFilterBar, ListPagination, ListSearchInput } from '@/components/ListControls';
import { SearchableSelect } from '@/components/SearchableSelect';
import { useViewMode, ViewModeToggle } from '@/components/ViewModeToggle';
import { useI18n } from '@/hooks/useI18n';
import type { OAuthClient } from '@/types';

const PAGE_SIZE = 9;

type ApplicationsTableProps = {
    clients: OAuthClient[];
    appHome: (applicationId: string) => string;
    onSelect: (applicationId: string) => void;
    onRevoke: (applicationId: string) => void;
};

export function ApplicationsTable({
    clients,
    appHome,
    onSelect,
    onRevoke,
}: ApplicationsTableProps) {
    const { t } = useI18n();
    const [viewMode, setViewMode] = useViewMode('console.applications.view');
    const [query, setQuery] = useState('');
    const [typeFilter, setTypeFilter] = useState('');
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');
    const [page, setPage] = useState(1);

    const typeOptions = useMemo(
        () =>
            Array.from(new Set(clients.map((client) => client.application_type)))
                .sort()
                .map((type) => ({ value: type, label: type })),
        [clients],
    );

    const filtered = useMemo(() => {
        const needle = query.trim().toLowerCase();
        return clients.filter((client) => {
            const matchesQuery =
                needle === '' ||
                `${client.name} ${client.description ?? ''} ${client.id} ${client.application_type}`
                    .toLowerCase()
                    .includes(needle);
            const matchesType = typeFilter === '' || client.application_type === typeFilter;
            const created = client.created_at.slice(0, 10);
            const matchesFrom = dateFrom === '' || created >= dateFrom;
            const matchesTo = dateTo === '' || created <= dateTo;
            return matchesQuery && matchesType && matchesFrom && matchesTo;
        });
    }, [clients, query, typeFilter, dateFrom, dateTo]);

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
                    value={typeFilter}
                    onChange={(value) => {
                        setTypeFilter(value);
                        setPage(1);
                    }}
                    options={[{ value: '', label: t('console.common.all_types') }, ...typeOptions]}
                    ariaLabel={t('console.common.type')}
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
                                    {t('console.common.type')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.page.applications.client_id')}
                                </th>
                                <th className="px-4 py-3 font-medium">
                                    {t('console.page.applications.branding')}
                                </th>
                                <th className="px-4 py-3 font-medium" />
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-mist">
                            {visible.map((client) => (
                                <tr key={client.id} className="transition-colors hover:bg-fog/40">
                                    <td className="px-4 py-3">
                                        <Link
                                            to={appHome(client.id)}
                                            className="font-medium text-ink hover:text-teal"
                                            onClick={() => onSelect(client.id)}
                                        >
                                            {client.name}
                                        </Link>
                                        {client.description !== null && (
                                            <p className="text-xs text-ink-soft/65">
                                                {client.description}
                                            </p>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 capitalize text-ink-soft/70">
                                        {client.application_type}
                                    </td>
                                    <td className="px-4 py-3 font-mono text-xs text-ink-soft/70">
                                        {client.id}
                                    </td>
                                    <td className="px-4 py-3">
                                        <span
                                            className="inline-block size-3 rounded border border-mist"
                                            style={{
                                                backgroundColor: client.primary_color || '#0F766E',
                                            }}
                                            title={client.primary_color || undefined}
                                        />
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        <Link
                                            to={appHome(client.id)}
                                            onClick={() => onSelect(client.id)}
                                            className="mr-3 inline-flex items-center gap-1 text-ink-soft/60 hover:text-ink"
                                            aria-label={`Configure ${client.name}`}
                                        >
                                            <Settings2 className="size-4" strokeWidth={1.75} />
                                        </Link>
                                        <button
                                            type="button"
                                            onClick={() => onRevoke(client.id)}
                                            className="inline-flex items-center gap-1 text-ink-soft/60 hover:text-danger"
                                            aria-label={`Revoke ${client.name}`}
                                        >
                                            <Trash2 className="size-4" strokeWidth={1.75} />
                                        </button>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {visible.map((client) => (
                        <article
                            key={client.id}
                            className="flex flex-col rounded-xl border border-mist bg-paper-elevated p-4 shadow-card ring-1 ring-ink/5"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <Link
                                        to={appHome(client.id)}
                                        className="block truncate font-medium text-ink hover:text-teal"
                                        onClick={() => onSelect(client.id)}
                                    >
                                        {client.name}
                                    </Link>
                                    {client.description !== null && (
                                        <p className="mt-0.5 line-clamp-2 text-xs text-ink-soft/65">
                                            {client.description}
                                        </p>
                                    )}
                                </div>
                                <span
                                    className="inline-block size-5 shrink-0 rounded-md border border-mist"
                                    style={{
                                        backgroundColor: client.primary_color || '#0F766E',
                                    }}
                                    title={client.primary_color || undefined}
                                />
                            </div>

                            <div className="mt-3 flex flex-wrap items-center gap-2">
                                <span className="rounded-full border border-mist bg-fog px-2 py-0.5 text-xs capitalize text-ink-soft/75">
                                    {client.application_type}
                                </span>
                                <span className="font-mono text-[11px] text-ink-soft/55">
                                    {client.id}
                                </span>
                            </div>

                            <div className="mt-4 flex items-center justify-between gap-2 border-t border-mist pt-3">
                                <Link
                                    to={appHome(client.id)}
                                    onClick={() => onSelect(client.id)}
                                    className="inline-flex items-center gap-1.5 text-sm font-medium text-teal hover:text-teal-deep"
                                >
                                    <Settings2 className="size-4" strokeWidth={1.75} />
                                    {t('console.common.edit')}
                                </Link>
                                <button
                                    type="button"
                                    onClick={() => onRevoke(client.id)}
                                    className="inline-flex items-center gap-1.5 text-sm text-ink-soft/60 transition-colors hover:text-danger"
                                    aria-label={`Revoke ${client.name}`}
                                >
                                    <Trash2 className="size-4" strokeWidth={1.75} />
                                    {t('console.common.remove')}
                                </button>
                            </div>
                        </article>
                    ))}
                </div>
            )}

            <ListPagination page={currentPage} totalPages={totalPages} onPageChange={setPage} />
        </div>
    );
}
