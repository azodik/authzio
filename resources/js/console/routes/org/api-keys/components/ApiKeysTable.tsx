import { useMemo, useState } from 'react';
import { DateRangePicker } from '@/components/DateRangePicker';
import { ListFilterBar, ListPagination, ListSearchInput } from '@/components/ListControls';
import { SearchableSelect } from '@/components/SearchableSelect';
import { useViewMode, ViewModeToggle } from '@/components/ViewModeToggle';
import { useI18n } from '@/hooks/useI18n';
import { cx, tableContainerClass, tableHeadRowClass } from '@/lib/ui';
import type { OAuthClient } from '@/types';
import type { ApiKey } from '../types';

const PAGE_SIZE = 8;

export function ApiKeysTable({
    apiKeys,
    applications,
    canWrite,
    onRevoke,
    onRotate,
}: {
    apiKeys: ApiKey[];
    applications: OAuthClient[];
    canWrite: boolean;
    onRevoke: (key: ApiKey) => void;
    onRotate: (key: ApiKey) => void;
}) {
    const { t } = useI18n();
    const [viewMode, setViewMode] = useViewMode('console.api-keys.view');
    const [query, setQuery] = useState('');
    const [scopeFilter, setScopeFilter] = useState('');
    const [accessFilter, setAccessFilter] = useState('');
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');
    const [page, setPage] = useState(1);

    function applicationName(id: string | null): string {
        if (!id) {
            return '—';
        }
        return applications.find((app) => app.id === id)?.name ?? id;
    }

    function scopeLabel(key: ApiKey): string {
        return key.scope === 'application'
            ? `${t('console.page.api_keys.scope_application')} · ${applicationName(key.application_id)}`
            : t('console.page.api_keys.scope_organization');
    }

    function accessLabel(key: ApiKey): string {
        return key.access === 'read_only'
            ? t('console.page.api_keys.access_read_only')
            : t('console.page.api_keys.access_read_write');
    }

    function lastUsedLabel(key: ApiKey): string {
        return key.last_used_at
            ? new Date(key.last_used_at).toLocaleString()
            : t('console.page.api_keys.never');
    }

    function expiresLabel(key: ApiKey): string {
        return key.expires_at
            ? new Date(key.expires_at).toLocaleString()
            : t('console.page.api_keys.no_expiry');
    }

    const filtered = useMemo(() => {
        const needle = query.trim().toLowerCase();
        return apiKeys.filter((key) => {
            const matchesQuery =
                needle === '' ||
                `${key.name} #${key.id} ${key.scope} ${key.access} ${key.application_id ?? ''}`
                    .toLowerCase()
                    .includes(needle);
            const matchesScope = scopeFilter === '' || key.scope === scopeFilter;
            const matchesAccess = accessFilter === '' || key.access === accessFilter;
            const created = key.created_at?.slice(0, 10) ?? '';
            const matchesFrom = dateFrom === '' || (created !== '' && created >= dateFrom);
            const matchesTo = dateTo === '' || (created !== '' && created <= dateTo);
            return matchesQuery && matchesScope && matchesAccess && matchesFrom && matchesTo;
        });
    }, [apiKeys, query, scopeFilter, accessFilter, dateFrom, dateTo]);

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
                    value={scopeFilter}
                    onChange={(value) => {
                        setScopeFilter(value);
                        setPage(1);
                    }}
                    options={[
                        { value: '', label: t('console.common.all_scopes') },
                        {
                            value: 'organization',
                            label: t('console.page.api_keys.scope_organization'),
                        },
                        {
                            value: 'application',
                            label: t('console.page.api_keys.scope_application'),
                        },
                    ]}
                    ariaLabel={t('console.page.api_keys.scope')}
                    className="w-full sm:w-44"
                />
                <SearchableSelect
                    value={accessFilter}
                    onChange={(value) => {
                        setAccessFilter(value);
                        setPage(1);
                    }}
                    options={[
                        { value: '', label: t('console.common.all_access') },
                        {
                            value: 'read_write',
                            label: t('console.page.api_keys.access_read_write'),
                        },
                        {
                            value: 'read_only',
                            label: t('console.page.api_keys.access_read_only'),
                        },
                    ]}
                    ariaLabel={t('console.page.api_keys.access')}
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
                                    {t('console.page.api_keys.access')}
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
                            {visible.map((key) => (
                                <tr key={key.id} className="transition-colors hover:bg-fog/40">
                                    <td className="px-4 py-3">
                                        <p className="font-medium text-ink">{key.name}</p>
                                        <p className="text-xs text-ink-soft/60">#{key.id}</p>
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft/70">
                                        {scopeLabel(key)}
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft/70">
                                        {accessLabel(key)}
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft/70">
                                        {lastUsedLabel(key)}
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft/70">
                                        {expiresLabel(key)}
                                    </td>
                                    <td className="px-4 py-3 text-right">
                                        {canWrite ? (
                                            <div className="flex justify-end gap-3">
                                                <button
                                                    type="button"
                                                    className="text-sm text-teal hover:opacity-80"
                                                    onClick={() => onRotate(key)}
                                                >
                                                    {t('console.page.api_keys.rotate')}
                                                </button>
                                                <button
                                                    type="button"
                                                    className="text-sm text-danger hover:opacity-80"
                                                    onClick={() => onRevoke(key)}
                                                >
                                                    {t('console.page.api_keys.revoke')}
                                                </button>
                                            </div>
                                        ) : null}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {visible.map((key) => (
                        <article
                            key={key.id}
                            className="flex flex-col rounded-xl border border-mist bg-paper-elevated p-4 shadow-card ring-1 ring-ink/5"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <h3 className="min-w-0 truncate font-medium text-ink">
                                    {key.name}
                                </h3>
                                <span className="shrink-0 font-mono text-xs text-ink-soft/55">
                                    #{key.id}
                                </span>
                            </div>
                            <dl className="mt-4 space-y-2 text-xs">
                                <div className="flex justify-between gap-3">
                                    <dt className="shrink-0 text-ink-soft/55">
                                        {t('console.page.api_keys.scope')}
                                    </dt>
                                    <dd className="min-w-0 truncate text-right text-ink-soft/80">
                                        {scopeLabel(key)}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-3">
                                    <dt className="shrink-0 text-ink-soft/55">
                                        {t('console.page.api_keys.access')}
                                    </dt>
                                    <dd className="text-right text-ink-soft/80">
                                        {accessLabel(key)}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-3">
                                    <dt className="shrink-0 text-ink-soft/55">
                                        {t('console.page.api_keys.last_used')}
                                    </dt>
                                    <dd className="text-right text-ink-soft/80">
                                        {lastUsedLabel(key)}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-3">
                                    <dt className="shrink-0 text-ink-soft/55">
                                        {t('console.page.api_keys.expires')}
                                    </dt>
                                    <dd className="text-right text-ink-soft/80">
                                        {expiresLabel(key)}
                                    </dd>
                                </div>
                            </dl>
                            {canWrite ? (
                                <div className="mt-4 flex items-center justify-end gap-3 border-t border-mist pt-3 text-sm">
                                    <button
                                        type="button"
                                        className="text-teal hover:opacity-80"
                                        onClick={() => onRotate(key)}
                                    >
                                        {t('console.page.api_keys.rotate')}
                                    </button>
                                    <button
                                        type="button"
                                        className="text-danger hover:opacity-80"
                                        onClick={() => onRevoke(key)}
                                    >
                                        {t('console.page.api_keys.revoke')}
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
