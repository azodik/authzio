import { useQuery } from '@tanstack/react-query';
import { Building2, KeyRound, LogIn, Plus, UserCheck, Users } from 'lucide-react';
import { Link } from 'react-router';
import { EmptyState } from '@/components/EmptyState';
import { MyInvitationsPanel } from '@/components/MyInvitationsPanel';
import { PageHeader } from '@/components/PageHeader';
import { useI18n } from '@/hooks/useI18n';
import { useWorkspacePaths } from '@/hooks/useWorkspacePaths';
import { apiGet } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import type { OverviewAnalytics } from '@/types';
import { useWorkspace } from '@/workspace/WorkspaceContext';
import { RecentActivity } from './components/RecentActivity';
import { SignInsChart } from './components/SignInsChart';
import { StatCard } from './components/StatCard';
import { TopApplications } from './components/TopApplications';

function OverviewSkeleton() {
    return (
        <div aria-hidden="true" className="animate-pulse">
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {[0, 1, 2, 3].map((index) => (
                    <div key={index} className="h-32 rounded-xl bg-fog" />
                ))}
            </div>
            <div className="mt-6 h-72 rounded-xl bg-fog" />
            <div className="mt-6 grid gap-6 lg:grid-cols-2">
                <div className="h-64 rounded-xl bg-fog" />
                <div className="h-64 rounded-xl bg-fog" />
            </div>
        </div>
    );
}

export function OverviewPage() {
    const { organization, entitlements, applications } = useWorkspace();
    const { t } = useI18n();
    const paths = useWorkspacePaths();
    const { data, error, isPending, refetch } = useQuery({
        queryKey: organization
            ? queryKeys.org(organization.id).overviewAnalytics()
            : ['org', 'overview', 'analytics', 'disabled'],
        enabled: Boolean(organization),
        queryFn: () =>
            apiGet<{ data: OverviewAnalytics }>(orgApiPath(organization!.id, 'metrics/sign-ins')),
    });
    const analytics = data?.data ?? null;

    if (!organization) {
        return (
            <EmptyState
                icon={Building2}
                title={t('console.page.overview.need_org_title')}
                description={t('console.page.overview.need_org_description')}
                action={
                    <Link
                        to="/onboarding"
                        className="inline-flex items-center gap-2 bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground hover:bg-primary/90"
                    >
                        <Plus className="size-4" strokeWidth={2} />
                        {t('console.switcher.create_org')}
                    </Link>
                }
            />
        );
    }

    return (
        <div>
            <PageHeader
                title={organization.name}
                description={t('console.page.overview.description')}
            />

            <MyInvitationsPanel variant="banner" />

            {error ? (
                <div
                    className="mb-6 flex items-center justify-between gap-4 rounded-xl border border-danger/30 bg-danger/5 px-4 py-3"
                    role="alert"
                >
                    <p className="text-sm text-danger">
                        {error.message || t('console.page.overview.load_error')}
                    </p>
                    <button
                        type="button"
                        onClick={() => refetch()}
                        className="shrink-0 text-sm font-semibold text-teal hover:text-teal-deep"
                    >
                        {t('console.page.overview.retry')}
                    </button>
                </div>
            ) : null}

            {isPending && !analytics ? (
                <OverviewSkeleton />
            ) : analytics ? (
                <>
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        <StatCard
                            label={t('console.page.overview.stat_users')}
                            value={analytics.totals.users}
                            hint={t('console.page.overview.stat_users_hint')}
                            icon={Users}
                        />
                        <StatCard
                            label={t('console.page.overview.stat_apps')}
                            value={analytics.totals.applications}
                            hint={t('console.page.overview.stat_apps_hint')}
                            icon={KeyRound}
                        />
                        <StatCard
                            label={t('console.page.overview.stat_mau')}
                            value={analytics.active_users.mau}
                            hint={t('console.page.overview.stat_mau_hint')}
                            icon={UserCheck}
                        />
                        <StatCard
                            label={t('console.page.overview.stat_signins')}
                            value={analytics.totals.sign_ins_30d}
                            hint={t('console.page.overview.stat_signins_hint')}
                            icon={LogIn}
                        />
                    </div>

                    <section className="mt-6 rounded-xl border border-mist bg-paper-elevated p-5 shadow-card">
                        <div className="flex flex-col gap-1 sm:flex-row sm:items-baseline sm:justify-between">
                            <div>
                                <h2 className="font-display text-lg font-semibold text-ink">
                                    {t('console.page.overview.chart_heading')}
                                </h2>
                                <p className="mt-1 text-sm text-ink-soft/60">
                                    {t('console.page.overview.chart_hint')}
                                </p>
                            </div>
                            <p className="text-xs text-ink-soft/65">
                                {t('console.page.overview.active_users_summary', {
                                    dau: analytics.active_users.dau,
                                    wau: analytics.active_users.wau,
                                    mau: analytics.active_users.mau,
                                })}
                            </p>
                        </div>
                        <div className="mt-5">
                            <SignInsChart data={analytics.daily} />
                        </div>
                    </section>

                    <div className="mt-6 grid gap-6 lg:grid-cols-2">
                        <section className="rounded-xl border border-mist bg-paper-elevated p-5 shadow-card">
                            <div className="flex items-baseline justify-between gap-3">
                                <h2 className="font-display text-lg font-semibold text-ink">
                                    {t('console.page.overview.top_apps_heading')}
                                </h2>
                                <Link
                                    to={paths.applications}
                                    className="text-sm font-medium text-teal hover:text-teal-deep"
                                >
                                    {t('console.page.overview.view_all')}
                                </Link>
                            </div>
                            {applications.length === 0 ? (
                                <div className="mt-5">
                                    <EmptyState
                                        icon={KeyRound}
                                        title={t('console.page.overview.first_app_title')}
                                        description={t(
                                            'console.page.overview.first_app_description',
                                        )}
                                        action={
                                            <Link
                                                to={paths.applications}
                                                className="inline-flex items-center gap-2 bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground hover:bg-primary/90"
                                            >
                                                <Plus className="size-4" strokeWidth={2} />
                                                {t('console.switcher.create_app')}
                                            </Link>
                                        }
                                    />
                                </div>
                            ) : (
                                <TopApplications applications={analytics.top_applications} />
                            )}
                        </section>

                        <section className="rounded-xl border border-mist bg-paper-elevated p-5 shadow-card">
                            <div className="flex items-baseline justify-between gap-3">
                                <h2 className="font-display text-lg font-semibold text-ink">
                                    {t('console.page.overview.activity_heading')}
                                </h2>
                                <Link
                                    to={paths.auditLogs}
                                    className="text-sm font-medium text-teal hover:text-teal-deep"
                                >
                                    {t('console.page.overview.view_all')}
                                </Link>
                            </div>
                            <RecentActivity items={analytics.recent_activity} />
                        </section>
                    </div>
                </>
            ) : null}

            {entitlements?.is_free ? (
                <p className="mt-6 text-sm text-ink-soft/65">
                    {t('console.page.overview.free_plan', {
                        count: entitlements.application_count,
                        limit: entitlements.application_limit ?? 1,
                    })}{' '}
                    <Link to={paths.billing} className="font-medium text-teal hover:text-teal-deep">
                        {t('console.page.overview.upgrade_billing')}
                    </Link>
                </p>
            ) : null}
        </div>
    );
}
