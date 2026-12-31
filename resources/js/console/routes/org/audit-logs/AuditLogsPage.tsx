import { keepPreviousData, useQuery } from '@tanstack/react-query';
import { Download, FileText, RefreshCw } from 'lucide-react';
import { useMemo, useState } from 'react';
import { useParams } from 'react-router';
import { DateRangePicker } from '@/components/DateRangePicker';
import { EmptyState } from '@/components/EmptyState';
import { ListFilterBar, ListSearchInput } from '@/components/ListControls';
import { PageHeader } from '@/components/PageHeader';
import { SearchableSelect } from '@/components/SearchableSelect';
import { SkeletonRows } from '@/components/Skeleton';
import { useViewMode, ViewModeToggle } from '@/components/ViewModeToggle';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { apiDownload, apiGet } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { btnPrimaryClass, btnSecondaryClass, cx, inputClass } from '@/lib/ui';
import type { AuditLog, PaginatedMeta } from '@/types';

type AuditResponse = {
    data: AuditLog[];
    meta: PaginatedMeta;
};

export function AuditLogsPage() {
    const organization = useActiveOrganization();
    const { appId } = useParams<{ appId: string }>();
    const { t } = useI18n();
    const [action, setAction] = useState('');
    const [q, setQ] = useState('');
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');
    const [perPage, setPerPage] = useState('25');
    const [page, setPage] = useState(1);
    const [exporting, setExporting] = useState(false);
    const [viewMode, setViewMode] = useViewMode('console.audit-logs.view');

    const orgId = organization?.id ?? '';
    const auditBase = 'audit-logs';
    const params = useMemo(() => {
        const query = new URLSearchParams();
        query.set('page', String(page));
        query.set('per_page', perPage);
        if (appId) {
            query.set('application_id', appId);
        }
        if (action.trim() !== '') {
            query.set('action', action.trim());
        }
        if (q.trim() !== '') {
            query.set('q', q.trim());
        }
        if (dateFrom !== '') {
            query.set('date_from', dateFrom);
        }
        if (dateTo !== '') {
            query.set('date_to', dateTo);
        }
        return query;
    }, [page, perPage, action, q, dateFrom, dateTo, appId]);

    const { data, error, isLoading, isFetching, refetch } = useQuery({
        queryKey: organization
            ? queryKeys.org(organization.id).auditLogs({
                  ...Object.fromEntries(params),
                  application_id: appId ?? '',
              })
            : ['org', 'audit-logs', 'disabled'],
        enabled: Boolean(organization),
        queryFn: () =>
            apiGet<AuditResponse>(orgApiPath(orgId, `${auditBase}?${params.toString()}`)),
        placeholderData: keepPreviousData,
    });
    const logs = data?.data ?? [];
    const meta = data?.meta;

    if (!organization) {
        return (
            <EmptyState
                title={t('console.common.need_org_title')}
                description={t('console.page.audit.need_org_description')}
            />
        );
    }

    async function exportCsv(): Promise<void> {
        setExporting(true);
        try {
            const query = new URLSearchParams();
            if (appId) {
                query.set('application_id', appId);
            }
            if (action.trim() !== '') {
                query.set('action', action.trim());
            }
            if (q.trim() !== '') {
                query.set('q', q.trim());
            }
            if (dateFrom !== '') {
                query.set('date_from', dateFrom);
            }
            if (dateTo !== '') {
                query.set('date_to', dateTo);
            }
            await apiDownload(
                orgApiPath(orgId, `${auditBase}/export?${query.toString()}`),
                appId ? `audit-logs-${appId}.csv` : 'audit-logs.csv',
            );
        } finally {
            setExporting(false);
        }
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.audit.title')}
                description={t('console.page.audit.description')}
                action={
                    <button
                        type="button"
                        className={cx(
                            btnPrimaryClass,
                            'inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium text-white',
                        )}
                        onClick={() => void exportCsv()}
                        disabled={exporting}
                    >
                        <Download className="size-4" />
                        {exporting ? t('console.common.exporting') : t('console.page.audit.export')}
                    </button>
                }
            />

            <ListFilterBar
                actions={
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            className={cx(btnSecondaryClass, 'px-3 py-2 text-sm')}
                            onClick={() => void refetch()}
                            aria-label={t('console.common.refresh')}
                        >
                            <RefreshCw className={cx('size-4', isFetching && 'animate-spin')} />
                        </button>
                        <ViewModeToggle value={viewMode} onChange={setViewMode} />
                    </div>
                }
            >
                <ListSearchInput
                    value={q}
                    onChange={(value) => {
                        setQ(value);
                        setPage(1);
                    }}
                    placeholder={t('console.page.audit.search_placeholder')}
                    className="min-w-[220px] flex-1"
                />
                <label className="relative w-full sm:w-40">
                    <span className="sr-only">{t('console.page.audit.filter_action')}</span>
                    <input
                        name="action"
                        value={action}
                        onChange={(event) => {
                            setAction(event.target.value);
                            setPage(1);
                        }}
                        placeholder={t('console.page.audit.filter_action')}
                        aria-label={t('console.page.audit.filter_action')}
                        className={cx(inputClass, 'w-full px-3 py-2.5 text-sm')}
                    />
                </label>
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
                <SearchableSelect
                    name="per_page"
                    value={perPage}
                    onChange={(value) => {
                        setPerPage(value);
                        setPage(1);
                    }}
                    options={['10', '25', '50', '100'].map((value) => ({
                        value,
                        label: value,
                    }))}
                    ariaLabel={t('console.page.audit.per_page')}
                    className="w-full sm:w-28"
                />
            </ListFilterBar>

            {error && (
                <p className="mb-4 text-sm text-danger" role="alert">
                    {error.message || t('console.page.audit.load_error')}
                </p>
            )}

            {isLoading ? (
                <SkeletonRows rows={6} />
            ) : logs.length === 0 ? (
                <EmptyState
                    icon={FileText}
                    title={t('console.page.audit.empty_title')}
                    description={t('console.page.audit.empty_description')}
                />
            ) : (
                <>
                    {viewMode === 'table' ? (
                        <div className="overflow-x-auto rounded-xl border border-mist bg-paper-elevated shadow-card">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-mist bg-fog/60 text-xs uppercase tracking-wide text-ink-soft/70">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            {t('console.page.audit.col_when')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('console.page.audit.col_action')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('console.page.audit.col_actor')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('console.page.audit.col_resource')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('console.page.audit.col_ip')}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-mist">
                                    {logs.map((log) => (
                                        <tr
                                            key={log.id}
                                            className="transition-colors hover:bg-fog/40"
                                        >
                                            <td className="whitespace-nowrap px-4 py-3 text-ink-soft/70">
                                                {new Date(log.created_at).toLocaleString()}
                                            </td>
                                            <td className="px-4 py-3 font-medium text-ink">
                                                {log.action}
                                            </td>
                                            <td className="px-4 py-3 text-ink-soft/70">
                                                {log.actor?.email ?? '—'}
                                            </td>
                                            <td className="max-w-[260px] truncate px-4 py-3 font-mono text-xs text-ink-soft/65">
                                                {log.resource_type
                                                    ? `${log.resource_type.split('\\').at(-1) ?? log.resource_type}${log.resource_id ? ` · ${log.resource_id}` : ''}`
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-3 text-ink-soft/70">
                                                {log.ip_address ?? '—'}
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            {logs.map((log) => (
                                <article
                                    key={log.id}
                                    className="flex flex-col rounded-xl border border-mist bg-paper-elevated p-4 shadow-card ring-1 ring-ink/5"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <h3 className="min-w-0 break-words font-medium text-ink">
                                            {log.action}
                                        </h3>
                                        <span className="shrink-0 text-xs text-ink-soft/55">
                                            #{log.id}
                                        </span>
                                    </div>
                                    <p className="mt-1 text-xs text-ink-soft/65">
                                        {new Date(log.created_at).toLocaleString()}
                                    </p>
                                    <dl className="mt-4 space-y-2 text-xs">
                                        <div className="flex justify-between gap-3">
                                            <dt className="text-ink-soft/55">
                                                {t('console.page.audit.col_actor')}
                                            </dt>
                                            <dd className="truncate text-ink-soft/80">
                                                {log.actor?.email ?? '—'}
                                            </dd>
                                        </div>
                                        <div className="flex justify-between gap-3">
                                            <dt className="shrink-0 text-ink-soft/55">
                                                {t('console.page.audit.col_resource')}
                                            </dt>
                                            <dd className="min-w-0 truncate font-mono text-ink-soft/80">
                                                {log.resource_type
                                                    ? `${log.resource_type.split('\\').at(-1) ?? log.resource_type}${log.resource_id ? ` · ${log.resource_id}` : ''}`
                                                    : '—'}
                                            </dd>
                                        </div>
                                        <div className="flex justify-between gap-3">
                                            <dt className="text-ink-soft/55">
                                                {t('console.page.audit.col_ip')}
                                            </dt>
                                            <dd className="font-mono text-ink-soft/80">
                                                {log.ip_address ?? '—'}
                                            </dd>
                                        </div>
                                    </dl>
                                </article>
                            ))}
                        </div>
                    )}

                    {meta ? (
                        <div className="mt-3 flex flex-wrap items-center justify-between gap-3 text-sm text-ink-soft/70">
                            <p>
                                {t('console.page.audit.pagination_summary', {
                                    from: meta.from ?? 0,
                                    to: meta.to ?? 0,
                                    total: meta.total,
                                })}
                            </p>
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    className={cx(btnSecondaryClass, 'px-3 py-1.5 text-sm')}
                                    disabled={meta.current_page <= 1}
                                    onClick={() => setPage((value) => Math.max(1, value - 1))}
                                >
                                    {t('console.common.previous')}
                                </button>
                                <span className="text-xs">
                                    {meta.current_page} / {meta.last_page}
                                </span>
                                <button
                                    type="button"
                                    className={cx(btnSecondaryClass, 'px-3 py-1.5 text-sm')}
                                    disabled={meta.current_page >= meta.last_page}
                                    onClick={() => setPage((value) => value + 1)}
                                >
                                    {t('console.common.next')}
                                </button>
                            </div>
                        </div>
                    ) : null}
                </>
            )}
        </div>
    );
}
