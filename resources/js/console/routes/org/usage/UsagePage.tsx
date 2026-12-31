import { keepPreviousData, useQuery } from '@tanstack/react-query';
import {
    Activity,
    AlertTriangle,
    Clock,
    Download,
    FileSearch,
    Gauge,
    RefreshCw,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import { useParams } from 'react-router';
import { DateRangePicker } from '@/components/DateRangePicker';
import { EmptyState } from '@/components/EmptyState';
import { MonthPicker } from '@/components/MonthPicker';
import { PageHeader } from '@/components/PageHeader';
import { SearchableSelect } from '@/components/SearchableSelect';
import { SkeletonRows } from '@/components/Skeleton';
import { useViewMode, ViewModeToggle } from '@/components/ViewModeToggle';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { apiDownload, apiGet } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import {
    btnPrimaryClass,
    btnSecondaryClass,
    cx,
    inputClass,
    tableContainerClass,
    tableHeadRowClass,
} from '@/lib/ui';
import type { ApiRequestTraceResponse, OAuthClient, UsageSummary } from '@/types';
import { useWorkspace } from '@/workspace/WorkspaceContext';
import { StatCard } from '../overview/components/StatCard';

const STATUS_CLASSES = ['2xx', '3xx', '4xx', '5xx'] as const;
const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'] as const;

function formatNumber(value: number): string {
    return new Intl.NumberFormat().format(value);
}

function formatLatency(value: number): string {
    return value >= 1000 ? `${(value / 1000).toFixed(2)}s` : `${value}ms`;
}

function currentMonth(): string {
    return new Date().toISOString().slice(0, 7);
}

function statusTone(status: number): string {
    if (status >= 500) {
        return 'bg-danger/10 text-danger';
    }
    if (status >= 400) {
        return 'bg-amber-500/10 text-amber-700';
    }
    return 'bg-teal/10 text-teal-deep';
}

function RequestsChart({ daily }: { daily: UsageSummary['daily'] }) {
    const { t } = useI18n();
    const max = Math.max(1, ...daily.map((point) => point.api_requests));

    return (
        <div
            className="flex h-44 items-end gap-1"
            role="img"
            aria-label={t('console.page.usage.chart_aria')}
        >
            {daily.map((point) => (
                <div
                    key={point.date}
                    className="group relative flex h-full flex-1 items-end"
                    title={t('console.page.usage.point_aria', {
                        date: point.date,
                        requests: point.api_requests,
                        errors: point.api_errors,
                    })}
                >
                    <div
                        className="w-full rounded-t bg-teal/80 transition-colors group-hover:bg-teal"
                        style={{ height: `${Math.max(4, (point.api_requests / max) * 100)}%` }}
                    />
                </div>
            ))}
        </div>
    );
}

export function UsagePage() {
    const organization = useActiveOrganization();
    const { appId } = useParams<{ appId: string }>();
    const { applications, can } = useWorkspace();
    const { t } = useI18n();
    const [month, setMonth] = useState(currentMonth());
    const [applicationId, setApplicationId] = useState('');
    const [statusClass, setStatusClass] = useState('');
    const [method, setMethod] = useState('');
    const [path, setPath] = useState('');
    const [requestDateFrom, setRequestDateFrom] = useState('');
    const [requestDateTo, setRequestDateTo] = useState('');
    const [page, setPage] = useState(1);
    const [exporting, setExporting] = useState(false);
    const [viewMode, setViewMode] = useViewMode('console.usage.requests.view');

    const canViewUsage = can('usage.read');
    const orgId = organization?.id ?? '';
    const usageBase = appId ? `applications/${appId}/usage` : 'usage';

    const summaryQuery = useQuery({
        queryKey: organization
            ? queryKeys.org(organization.id).usage({ month, application_id: appId ?? '' })
            : ['org', 'usage', 'disabled'],
        enabled: Boolean(organization) && canViewUsage,
        queryFn: () =>
            apiGet<{ data: UsageSummary }>(orgApiPath(orgId, `${usageBase}?month=${month}`)),
        placeholderData: keepPreviousData,
    });

    const requestParams = useMemo(() => {
        const params = new URLSearchParams();
        params.set('page', String(page));
        params.set('per_page', '20');
        params.set('date_from', requestDateFrom !== '' ? requestDateFrom : `${month}-01`);
        if (requestDateTo !== '') {
            params.set('date_to', requestDateTo);
        }
        if (!appId && applicationId !== '') {
            params.set('application_id', applicationId);
        }
        if (statusClass !== '') {
            params.set('status_class', statusClass);
        }
        if (method !== '') {
            params.set('method', method);
        }
        if (path.trim() !== '') {
            params.set('path', path.trim());
        }
        return params;
    }, [
        page,
        month,
        applicationId,
        statusClass,
        method,
        path,
        requestDateFrom,
        requestDateTo,
        appId,
    ]);

    const requestsQuery = useQuery({
        queryKey: organization
            ? queryKeys.org(organization.id).usageRequests({
                  ...Object.fromEntries(requestParams),
                  application_id: appId ?? '',
              })
            : ['org', 'usage', 'requests', 'disabled'],
        enabled: Boolean(organization) && canViewUsage,
        queryFn: () =>
            apiGet<ApiRequestTraceResponse>(
                orgApiPath(orgId, `${usageBase}/requests?${requestParams.toString()}`),
            ),
        placeholderData: keepPreviousData,
    });

    const summary = summaryQuery.data?.data ?? null;
    const requests = requestsQuery.data?.data ?? [];
    const meta = requestsQuery.data?.meta;

    if (!organization) {
        return (
            <EmptyState
                icon={Activity}
                title={t('console.common.need_org_title')}
                description={t('console.page.usage.need_org_description')}
            />
        );
    }

    if (!canViewUsage) {
        return (
            <EmptyState
                icon={Gauge}
                title={t('console.page.usage.forbidden_title')}
                description={t('console.page.usage.forbidden_description')}
            />
        );
    }

    async function exportRequests(): Promise<void> {
        setExporting(true);
        try {
            const params = new URLSearchParams(requestParams);
            params.delete('page');
            params.delete('per_page');
            await apiDownload(
                orgApiPath(orgId, `${usageBase}/requests/export?${params.toString()}`),
                appId ? `api-requests-${appId}-${month}.csv` : `api-requests-${month}.csv`,
            );
        } finally {
            setExporting(false);
        }
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.usage.title')}
                description={t('console.page.usage.description')}
                action={
                    <button
                        type="button"
                        className={cx(
                            btnPrimaryClass,
                            'inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium text-white',
                        )}
                        onClick={() => void exportRequests()}
                        disabled={exporting}
                    >
                        <Download className="size-4" />
                        {exporting
                            ? t('console.common.exporting')
                            : t('console.page.usage.export_requests')}
                    </button>
                }
            />

            <div className="mb-6 grid gap-3 rounded-xl border border-mist bg-paper-elevated p-4 shadow-card sm:grid-cols-2 lg:grid-cols-5">
                <div className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.usage.month')}
                    </span>
                    <MonthPicker
                        value={month}
                        onChange={(value) => {
                            setMonth(value);
                            setPage(1);
                        }}
                        ariaLabel={t('console.page.usage.month')}
                    />
                </div>
                {!appId ? (
                    <div className="text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t('console.common.application')}
                        </span>
                        <SearchableSelect
                            name="application"
                            value={applicationId}
                            onChange={(value) => {
                                setApplicationId(value);
                                setPage(1);
                            }}
                            placeholder={t('console.page.users.all_apps')}
                            options={[
                                { value: '', label: t('console.page.users.all_apps') },
                                ...applications.map((app: OAuthClient) => ({
                                    value: app.id,
                                    label: app.name,
                                })),
                            ]}
                            ariaLabel={t('console.common.application')}
                        />
                    </div>
                ) : null}
                <div className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.usage.status')}
                    </span>
                    <SearchableSelect
                        name="status_class"
                        value={statusClass}
                        onChange={(value) => {
                            setStatusClass(value);
                            setPage(1);
                        }}
                        options={[
                            { value: '', label: t('console.common.all') },
                            ...STATUS_CLASSES.map((status) => ({
                                value: status,
                                label: status,
                            })),
                        ]}
                        ariaLabel={t('console.page.usage.status')}
                    />
                </div>
                <div className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.usage.method')}
                    </span>
                    <SearchableSelect
                        name="method"
                        value={method}
                        onChange={(value) => {
                            setMethod(value);
                            setPage(1);
                        }}
                        options={[
                            { value: '', label: t('console.common.all') },
                            ...METHODS.map((value) => ({ value, label: value })),
                        ]}
                        ariaLabel={t('console.page.usage.method')}
                    />
                </div>
                <label className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.usage.path')}
                    </span>
                    <div className="flex gap-2">
                        <input
                            name="path"
                            value={path}
                            onChange={(event) => {
                                setPath(event.target.value);
                                setPage(1);
                            }}
                            placeholder={t('console.page.usage.path_placeholder')}
                            className={cx(inputClass, 'min-w-0 flex-1 px-3 py-2.5')}
                        />
                        <button
                            type="button"
                            className={cx(btnSecondaryClass, 'px-3 py-2 text-sm')}
                            onClick={() => void requestsQuery.refetch()}
                            aria-label={t('console.common.refresh')}
                        >
                            <RefreshCw className="size-4" />
                        </button>
                    </div>
                </label>
            </div>

            {summaryQuery.error ? (
                <p className="mb-4 text-sm text-danger" role="alert">
                    {summaryQuery.error.message || t('console.page.usage.load_error')}
                </p>
            ) : null}

            {summary ? (
                <>
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <StatCard
                            label={t('console.page.usage.stat_requests')}
                            value={formatNumber(summary.usage.api_requests)}
                            hint={t('console.page.usage.stat_requests_hint')}
                            icon={Activity}
                        />
                        <StatCard
                            label={t('console.page.usage.stat_billable')}
                            value={formatNumber(summary.usage.billable_api_requests)}
                            hint={t('console.page.usage.stat_billable_hint')}
                            icon={Gauge}
                        />
                        <StatCard
                            label={t('console.page.usage.stat_error_rate')}
                            value={`${summary.usage.error_rate}%`}
                            hint={t('console.page.usage.stat_error_rate_hint', {
                                count: summary.usage.error_requests,
                            })}
                            icon={AlertTriangle}
                        />
                        <StatCard
                            label={t('console.page.usage.stat_latency')}
                            value={formatLatency(summary.usage.average_latency_ms)}
                            hint={t('console.page.usage.stat_latency_hint')}
                            icon={Clock}
                        />
                    </div>

                    <div className="mt-6 grid gap-6 lg:grid-cols-3">
                        <section className="rounded-xl border border-mist bg-paper-elevated p-5 shadow-card lg:col-span-2">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h2 className="font-display text-lg font-semibold text-ink">
                                        {t('console.page.usage.chart_title')}
                                    </h2>
                                    <p className="mt-1 text-sm text-ink-soft/65">
                                        {t('console.page.usage.chart_description')}
                                    </p>
                                </div>
                                <span className="text-xs font-medium text-ink-soft/65">
                                    {summary.period.month}
                                </span>
                            </div>
                            <div className="mt-6">
                                <RequestsChart daily={summary.daily} />
                            </div>
                            <div className="mt-3 flex justify-between text-xs text-ink-soft/60">
                                <span>{summary.daily[0]?.date ?? ''}</span>
                                <span>{summary.daily.at(-1)?.date ?? ''}</span>
                            </div>
                        </section>

                        <section className="rounded-xl border border-mist bg-paper-elevated p-5 shadow-card">
                            <h2 className="font-display text-lg font-semibold text-ink">
                                {t('console.page.usage.plan_usage_title')}
                            </h2>
                            <p className="mt-1 text-sm text-ink-soft/65">
                                {t('console.page.usage.plan_usage_description', {
                                    plan: summary.plan.name,
                                })}
                            </p>
                            <dl className="mt-5 space-y-3 text-sm">
                                <div className="flex items-center justify-between gap-4">
                                    <dt className="text-ink-soft/70">
                                        {t('console.page.usage.monthly_active')}
                                    </dt>
                                    <dd className="font-medium text-ink tabular-nums">
                                        {formatNumber(summary.usage.mau)}
                                    </dd>
                                </div>
                                <div className="flex items-center justify-between gap-4">
                                    <dt className="text-ink-soft/70">
                                        {t('console.page.usage.authentications')}
                                    </dt>
                                    <dd className="font-medium text-ink tabular-nums">
                                        {formatNumber(summary.usage.authentications)}
                                    </dd>
                                </div>
                                <div className="flex items-center justify-between gap-4">
                                    <dt className="text-ink-soft/70">
                                        {t('console.page.usage.tokens_issued')}
                                    </dt>
                                    <dd className="font-medium text-ink tabular-nums">
                                        {formatNumber(summary.usage.tokens_issued)}
                                    </dd>
                                </div>
                                <div className="flex items-center justify-between gap-4">
                                    <dt className="text-ink-soft/70">
                                        {t('console.page.usage.users_created')}
                                    </dt>
                                    <dd className="font-medium text-ink tabular-nums">
                                        {formatNumber(summary.usage.users_created)}
                                    </dd>
                                </div>
                            </dl>
                        </section>
                    </div>

                    <div className="mt-6 grid gap-6 lg:grid-cols-2">
                        <section className="rounded-xl border border-mist bg-paper-elevated p-5 shadow-card">
                            <h2 className="font-display text-lg font-semibold text-ink">
                                {t('console.page.usage.top_applications')}
                            </h2>
                            <div className="mt-4 space-y-2">
                                {summary.top_applications.length === 0 ? (
                                    <p className="text-sm text-ink-soft/60">
                                        {t('console.page.usage.no_activity')}
                                    </p>
                                ) : (
                                    summary.top_applications.map((app) => (
                                        <div
                                            key={app.id}
                                            className="flex items-center justify-between gap-4 rounded-lg bg-fog/50 px-3 py-2"
                                        >
                                            <span className="truncate text-sm text-ink">
                                                {app.name}
                                            </span>
                                            <span className="text-sm font-medium text-ink-soft/70 tabular-nums">
                                                {formatNumber(app.requests)}
                                            </span>
                                        </div>
                                    ))
                                )}
                            </div>
                        </section>

                        <section className="rounded-xl border border-mist bg-paper-elevated p-5 shadow-card">
                            <h2 className="font-display text-lg font-semibold text-ink">
                                {t('console.page.usage.top_endpoints')}
                            </h2>
                            <div className="mt-4 space-y-2">
                                {summary.top_endpoints.length === 0 ? (
                                    <p className="text-sm text-ink-soft/60">
                                        {t('console.page.usage.no_activity')}
                                    </p>
                                ) : (
                                    summary.top_endpoints.map((endpoint) => (
                                        <div
                                            key={`${endpoint.method}:${endpoint.endpoint}`}
                                            className="flex items-center justify-between gap-4 rounded-lg bg-fog/50 px-3 py-2"
                                        >
                                            <span className="min-w-0 truncate text-sm text-ink">
                                                <span className="mr-2 font-mono text-[11px] text-teal-deep">
                                                    {endpoint.method}
                                                </span>
                                                {endpoint.endpoint}
                                            </span>
                                            <span className="shrink-0 text-xs text-ink-soft/65 tabular-nums">
                                                {formatNumber(endpoint.requests)} ·{' '}
                                                {formatLatency(endpoint.average_latency_ms)}
                                            </span>
                                        </div>
                                    ))
                                )}
                            </div>
                        </section>
                    </div>
                </>
            ) : summaryQuery.isLoading ? (
                <SkeletonRows rows={6} />
            ) : null}

            <section className="mt-6">
                <div className="mb-3 flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 className="font-display text-lg font-semibold text-ink">
                            {t('console.page.usage.requests_title')}
                        </h2>
                        <p className="mt-1 text-sm text-ink-soft/65">
                            {t('console.page.usage.requests_description')}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <DateRangePicker
                            from={requestDateFrom}
                            to={requestDateTo}
                            onChange={(from, to) => {
                                setRequestDateFrom(from);
                                setRequestDateTo(to);
                                setPage(1);
                            }}
                            ariaLabel={t('console.common.date_range')}
                            className="w-56"
                        />
                        {requests.length > 0 ? (
                            <ViewModeToggle value={viewMode} onChange={setViewMode} />
                        ) : null}
                    </div>
                </div>

                {requestsQuery.error ? (
                    <p className="mb-4 text-sm text-danger" role="alert">
                        {requestsQuery.error.message || t('console.page.usage.load_error')}
                    </p>
                ) : null}

                {requestsQuery.isLoading && requests.length === 0 ? (
                    <SkeletonRows rows={5} />
                ) : requests.length === 0 ? (
                    <EmptyState
                        icon={FileSearch}
                        title={t('console.page.usage.requests_empty_title')}
                        description={t('console.page.usage.requests_empty_description')}
                    />
                ) : (
                    <>
                        {viewMode === 'table' ? (
                            <div className={tableContainerClass}>
                                <table className="w-full text-left text-sm">
                                    <thead
                                        className={cx('border-b border-mist', tableHeadRowClass)}
                                    >
                                        <tr>
                                            <th className="px-4 py-3 font-medium">
                                                {t('console.page.usage.col_time')}
                                            </th>
                                            <th className="px-4 py-3 font-medium">
                                                {t('console.page.usage.col_request')}
                                            </th>
                                            <th className="px-4 py-3 font-medium">
                                                {t('console.page.usage.col_status')}
                                            </th>
                                            <th className="px-4 py-3 font-medium">
                                                {t('console.page.usage.col_latency')}
                                            </th>
                                            <th className="px-4 py-3 font-medium">
                                                {t('console.page.usage.col_application')}
                                            </th>
                                            <th className="px-4 py-3 font-medium">
                                                {t('console.page.usage.col_key')}
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y divide-mist">
                                        {requests.map((request) => (
                                            <tr
                                                key={request.id}
                                                className="transition-colors hover:bg-fog/40"
                                            >
                                                <td className="whitespace-nowrap px-4 py-3 text-xs text-ink-soft/70">
                                                    {request.occurred_at
                                                        ? new Date(
                                                              request.occurred_at,
                                                          ).toLocaleString()
                                                        : '—'}
                                                </td>
                                                <td className="px-4 py-3">
                                                    <div className="flex items-center gap-2">
                                                        <span className="rounded bg-fog px-1.5 py-0.5 font-mono text-[11px] font-semibold text-ink-soft/80">
                                                            {request.method}
                                                        </span>
                                                        <span className="max-w-[280px] truncate font-mono text-xs text-ink-soft/70">
                                                            {request.path}
                                                        </span>
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3">
                                                    <span
                                                        className={cx(
                                                            'rounded-full px-2 py-0.5 text-xs font-medium',
                                                            statusTone(request.status_code),
                                                        )}
                                                    >
                                                        {request.status_code}
                                                    </span>
                                                </td>
                                                <td className="px-4 py-3 text-ink-soft/70 tabular-nums">
                                                    {formatLatency(request.latency_ms)}
                                                </td>
                                                <td className="px-4 py-3 text-ink-soft/70">
                                                    {request.application?.name ?? '—'}
                                                </td>
                                                <td className="px-4 py-3 text-ink-soft/70">
                                                    {request.api_key_id
                                                        ? `#${request.api_key_id}`
                                                        : '—'}
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        ) : (
                            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                {requests.map((request) => (
                                    <article
                                        key={request.id}
                                        className="flex flex-col rounded-xl border border-mist bg-paper-elevated p-4 shadow-card ring-1 ring-ink/5"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="flex min-w-0 items-center gap-2">
                                                <span className="shrink-0 rounded bg-fog px-1.5 py-0.5 font-mono text-[11px] font-semibold text-ink-soft/80">
                                                    {request.method}
                                                </span>
                                                <span className="min-w-0 truncate font-mono text-xs text-ink-soft/75">
                                                    {request.path}
                                                </span>
                                            </div>
                                            <span
                                                className={cx(
                                                    'shrink-0 rounded-full px-2 py-0.5 text-xs font-medium',
                                                    statusTone(request.status_code),
                                                )}
                                            >
                                                {request.status_code}
                                            </span>
                                        </div>
                                        <p className="mt-2 text-xs text-ink-soft/60">
                                            {request.occurred_at
                                                ? new Date(request.occurred_at).toLocaleString()
                                                : '—'}
                                        </p>
                                        <dl className="mt-4 grid grid-cols-2 gap-3 border-t border-mist pt-3 text-xs">
                                            <div>
                                                <dt className="text-ink-soft/55">
                                                    {t('console.page.usage.col_latency')}
                                                </dt>
                                                <dd className="mt-0.5 font-medium text-ink tabular-nums">
                                                    {formatLatency(request.latency_ms)}
                                                </dd>
                                            </div>
                                            <div className="min-w-0">
                                                <dt className="text-ink-soft/55">
                                                    {t('console.page.usage.col_application')}
                                                </dt>
                                                <dd className="mt-0.5 truncate font-medium text-ink">
                                                    {request.application?.name ?? '—'}
                                                </dd>
                                            </div>
                                            <div className="min-w-0">
                                                <dt className="text-ink-soft/55">
                                                    {t('console.page.usage.col_key')}
                                                </dt>
                                                <dd className="mt-0.5 font-medium text-ink">
                                                    {request.api_key_id
                                                        ? `#${request.api_key_id}`
                                                        : '—'}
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
                                    {t('console.page.usage.pagination_summary', {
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
            </section>
        </div>
    );
}
