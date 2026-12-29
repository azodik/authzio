import { useI18n } from '@/hooks/useI18n';
import { formatRelativeTime } from '@/lib/relativeTime';
import type { OverviewActivityItem } from '@/types';

type RecentActivityProps = {
    items: OverviewActivityItem[];
};

export function RecentActivity({ items }: RecentActivityProps) {
    const { t, locale } = useI18n();

    if (items.length === 0) {
        return (
            <p className="mt-5 text-sm text-ink-soft/65">
                {t('console.page.overview.activity_empty')}
            </p>
        );
    }

    return (
        <ul className="mt-2 divide-y divide-fog">
            {items.map((item) => {
                const actor = item.actor?.name ?? item.actor?.email ?? null;
                const detail = [actor, item.subject].filter(Boolean).join(' · ');

                return (
                    <li key={item.id} className="flex items-start justify-between gap-3 py-3">
                        <div className="min-w-0">
                            <p className="truncate text-sm font-medium text-ink">{item.action}</p>
                            {detail !== '' ? (
                                <p className="mt-0.5 truncate text-xs text-ink-soft/65">{detail}</p>
                            ) : null}
                        </div>
                        <time
                            dateTime={item.created_at}
                            title={new Date(item.created_at).toLocaleString(locale)}
                            className="shrink-0 text-xs text-ink-soft/65"
                        >
                            {formatRelativeTime(item.created_at, locale)}
                        </time>
                    </li>
                );
            })}
        </ul>
    );
}
