import { useI18n } from '@/hooks/useI18n';
import { cx, tableContainerClass, tableHeadRowClass } from '@/lib/ui';
import type { OAuthClient } from '@/types';
import type { ApiKey } from '../types';

export function ApiKeysTable({
    apiKeys,
    applications,
    canWrite,
    onRevoke,
}: {
    apiKeys: ApiKey[];
    applications: OAuthClient[];
    canWrite: boolean;
    onRevoke: (key: ApiKey) => void;
}) {
    const { t } = useI18n();

    function applicationName(id: string | null): string {
        if (!id) {
            return '—';
        }
        return applications.find((app) => app.id === id)?.name ?? id;
    }

    return (
        <div className={tableContainerClass}>
            <table className="w-full text-left text-sm">
                <thead className={cx('border-b border-mist', tableHeadRowClass)}>
                    <tr>
                        <th className="px-4 py-3 font-medium">{t('console.page.api_keys.name')}</th>
                        <th className="px-4 py-3 font-medium">
                            {t('console.page.api_keys.scope')}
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
                    {apiKeys.map((key) => (
                        <tr key={key.id} className="transition-colors hover:bg-fog/40">
                            <td className="px-4 py-3">
                                <p className="font-medium text-ink">{key.name}</p>
                                <p className="text-xs text-ink-soft/60">#{key.id}</p>
                            </td>
                            <td className="px-4 py-3 text-ink-soft/70">
                                {key.scope === 'application'
                                    ? `${t('console.page.api_keys.scope_application')} · ${applicationName(key.application_id)}`
                                    : t('console.page.api_keys.scope_organization')}
                            </td>
                            <td className="px-4 py-3 text-ink-soft/70">
                                {key.last_used_at
                                    ? new Date(key.last_used_at).toLocaleString()
                                    : t('console.page.api_keys.never')}
                            </td>
                            <td className="px-4 py-3 text-ink-soft/70">
                                {key.expires_at
                                    ? new Date(key.expires_at).toLocaleString()
                                    : t('console.page.api_keys.no_expiry')}
                            </td>
                            <td className="px-4 py-3 text-right">
                                {canWrite ? (
                                    <button
                                        type="button"
                                        className="text-sm text-danger hover:opacity-80"
                                        onClick={() => onRevoke(key)}
                                    >
                                        {t('console.page.api_keys.revoke')}
                                    </button>
                                ) : null}
                            </td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}
