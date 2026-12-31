import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useDemoPolicy } from '@/hooks/useDemoPolicy';
import { useI18n } from '@/hooks/useI18n';
import { apiDelete, apiGet } from '@/lib/api';
import { toastError, toastSuccess } from '@/lib/toast';
import type { LinkedAccount, LinkedAccountsResponse } from './types';

export function LinkedAccountsSection() {
    const { t } = useI18n();
    const demo = useDemoPolicy();
    const linkedLocked = demo.isDenied('auth.linked_accounts');
    const queryClient = useQueryClient();

    const linkedAccountsQuery = useQuery({
        queryKey: ['auth', 'linked-accounts'],
        queryFn: () => apiGet<LinkedAccountsResponse>('/api/v1/auth/linked-accounts'),
    });
    const unlinkMutation = useMutation({
        mutationFn: (provider: string) =>
            apiDelete<{ message: string; accounts: LinkedAccount[] }>(
                `/api/v1/auth/linked-accounts/${provider}`,
            ),
        onSuccess: (response) => {
            toastSuccess(response.message);
            void queryClient.invalidateQueries({ queryKey: ['auth', 'linked-accounts'] });
        },
        onError: (error) => toastError(error, t('console.page.settings.unlink_failed')),
    });

    const data = linkedAccountsQuery.data;
    if ((data?.accounts.length ?? 0) === 0 && !data?.providers.google && !data?.providers.github) {
        return null;
    }

    return (
        <section className="rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
            <h2 className="font-display text-base font-semibold text-ink">
                {t('console.page.settings.linked_accounts')}
            </h2>
            <p className="mt-2 text-sm text-ink-soft/65">
                {t('console.page.settings.linked_accounts_desc')}
            </p>
            <ul className="mt-5 space-y-3">
                {(data?.accounts ?? []).map((account) => (
                    <li
                        key={account.provider}
                        className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-mist bg-paper px-4 py-3"
                    >
                        <div>
                            <p className="text-sm font-medium text-ink">{account.label}</p>
                            <p className="text-xs text-ink-soft/65">
                                {account.linked
                                    ? (account.provider_email ??
                                      t('console.page.settings.linked_connected'))
                                    : t('console.common.not_enabled')}
                            </p>
                        </div>
                        {account.linked ? (
                            <button
                                type="button"
                                disabled={
                                    linkedLocked || !account.can_unlink || unlinkMutation.isPending
                                }
                                onClick={() => unlinkMutation.mutate(account.provider)}
                                className="rounded-lg border border-danger/40 px-3 py-2 text-sm text-danger transition-colors hover:bg-danger/5 disabled:opacity-50"
                            >
                                {t('console.page.settings.linked_disconnect')}
                            </button>
                        ) : account.enabled ? (
                            <a
                                href={`/console/auth/${account.provider}/redirect?intent=link`}
                                className={`rounded-lg border border-mist px-3 py-2 text-sm font-medium text-ink transition-colors hover:bg-fog ${
                                    linkedLocked ? 'pointer-events-none opacity-50' : ''
                                }`}
                                aria-disabled={linkedLocked}
                            >
                                {t('console.page.settings.linked_connect')}
                            </a>
                        ) : null}
                    </li>
                ))}
            </ul>
        </section>
    );
}
