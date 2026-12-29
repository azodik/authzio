import { Link } from 'react-router';
import { useI18n } from '@/hooks/useI18n';
import { useWorkspacePaths } from '@/hooks/useWorkspacePaths';
import type { OverviewTopApplication } from '@/types';

type TopApplicationsProps = {
    applications: OverviewTopApplication[];
};

export function TopApplications({ applications }: TopApplicationsProps) {
    const { t } = useI18n();
    const paths = useWorkspacePaths();

    if (applications.length === 0) {
        return (
            <p className="mt-5 text-sm text-ink-soft/65">
                {t('console.page.overview.top_apps_empty')}
            </p>
        );
    }

    const max = Math.max(...applications.map((app) => app.count), 1);

    return (
        <ul className="mt-5 space-y-4">
            {applications.map((app) => (
                <li key={app.id}>
                    <Link to={paths.appHome(app.id)} className="group block">
                        <div className="flex items-center justify-between gap-3 text-sm">
                            <span className="font-medium text-ink transition-colors group-hover:text-teal">
                                {app.name}
                            </span>
                            <span className="tabular-nums text-ink-soft/60">{app.count}</span>
                        </div>
                        <div className="mt-1.5 h-2 overflow-hidden rounded-full bg-fog">
                            <div
                                className="h-full rounded-full bg-teal/70 transition-[width]"
                                style={{ width: `${Math.max((app.count / max) * 100, 4)}%` }}
                            />
                        </div>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
