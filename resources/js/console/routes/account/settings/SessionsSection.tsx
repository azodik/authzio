import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { apiDelete, apiGet, apiPost } from '@/lib/api';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnSecondaryClass, cx } from '@/lib/ui';

type AccountSession = {
    id: string;
    current: boolean;
    ip_address: string | null;
    user_agent: string | null;
    device: string;
    last_active_at: string;
};

const PER_PAGE = 5;

export function SessionsSection() {
    const { t } = useI18n();
    const queryClient = useQueryClient();
    const [page, setPage] = useState(1);

    const sessionsQuery = useQuery({
        queryKey: ['auth', 'sessions'],
        queryFn: () => apiGet<{ data: AccountSession[] }>('/api/v1/auth/sessions'),
    });

    const revokeMutation = useMutation({
        mutationFn: (sessionId: string) =>
            apiDelete<{ message: string; signed_out?: boolean }>(
                `/api/v1/auth/sessions/${sessionId}`,
            ),
        onSuccess: (response) => {
            toastSuccess(response.message);
            if (response.signed_out) {
                window.location.href = '/console/login';
                return;
            }
            void queryClient.invalidateQueries({ queryKey: ['auth', 'sessions'] });
        },
        onError: (error) => toastError(error, t('console.page.settings.sessions_revoke_failed')),
    });

    const revokeOthersMutation = useMutation({
        mutationFn: () =>
            apiPost<{ message: string; revoked_count: number }>(
                '/api/v1/auth/sessions/revoke-others',
            ),
        onSuccess: (response) => {
            toastSuccess(response.message);
            void queryClient.invalidateQueries({ queryKey: ['auth', 'sessions'] });
        },
        onError: (error) =>
            toastError(error, t('console.page.settings.sessions_revoke_others_failed')),
    });

    const sessions = sessionsQuery.data?.data ?? [];
    const hasOtherSessions = sessions.some((session) => !session.current);
    const totalPages = Math.max(1, Math.ceil(sessions.length / PER_PAGE));
    const currentPage = Math.min(page, totalPages);
    const visibleSessions = sessions.slice((currentPage - 1) * PER_PAGE, currentPage * PER_PAGE);

    return (
        <section className="rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 className="font-display text-base font-semibold text-ink">
                        {t('console.page.settings.sessions')}
                    </h2>
                    <p className="mt-1 text-sm text-ink-soft/65">
                        {t('console.page.settings.sessions_description')}
                    </p>
                </div>
                {hasOtherSessions && (
                    <button
                        type="button"
                        disabled={revokeOthersMutation.isPending}
                        onClick={() => revokeOthersMutation.mutate()}
                        className="rounded-lg border border-danger/40 px-3 py-2 text-sm text-danger transition-colors hover:bg-danger/5 disabled:opacity-50"
                    >
                        {t('console.page.settings.sessions_revoke_others')}
                    </button>
                )}
            </div>

            <ul className="mt-5 space-y-3">
                {visibleSessions.map((session) => (
                    <li
                        key={session.id}
                        className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-mist bg-paper px-4 py-3"
                    >
                        <div className="min-w-0">
                            <p className="flex flex-wrap items-center gap-2 text-sm font-medium text-ink">
                                {session.device}
                                {session.current && (
                                    <span className="rounded-full bg-teal/10 px-2 py-0.5 text-[0.68rem] font-semibold text-teal">
                                        {t('console.page.settings.sessions_current')}
                                    </span>
                                )}
                            </p>
                            <p className="mt-0.5 text-xs text-ink-soft/65">
                                {session.ip_address ?? '—'} ·{' '}
                                {new Intl.DateTimeFormat(undefined, {
                                    dateStyle: 'medium',
                                    timeStyle: 'short',
                                }).format(new Date(session.last_active_at))}
                            </p>
                        </div>
                        <button
                            type="button"
                            disabled={revokeMutation.isPending}
                            onClick={() => revokeMutation.mutate(session.id)}
                            className="rounded-lg border border-mist px-3 py-2 text-sm text-ink-soft transition-colors hover:border-danger/40 hover:text-danger disabled:opacity-50"
                        >
                            {session.current
                                ? t('console.page.settings.sessions_sign_out')
                                : t('console.page.settings.sessions_revoke')}
                        </button>
                    </li>
                ))}
                {!sessionsQuery.isLoading && sessions.length === 0 && (
                    <li className="rounded-lg border border-dashed border-mist px-4 py-5 text-sm text-ink-soft/65">
                        {t('console.page.settings.sessions_empty')}
                    </li>
                )}
            </ul>

            {sessions.length > PER_PAGE ? (
                <div className="mt-4 flex items-center justify-between gap-3 border-t border-mist pt-4 text-sm text-ink-soft/70">
                    <span className="text-xs tabular-nums">
                        {currentPage} / {totalPages}
                    </span>
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            className={cx(btnSecondaryClass, 'px-3 py-1.5 text-sm')}
                            disabled={currentPage <= 1}
                            onClick={() => setPage(Math.max(1, currentPage - 1))}
                        >
                            {t('console.common.previous')}
                        </button>
                        <button
                            type="button"
                            className={cx(btnSecondaryClass, 'px-3 py-1.5 text-sm')}
                            disabled={currentPage >= totalPages}
                            onClick={() => setPage(Math.min(totalPages, currentPage + 1))}
                        >
                            {t('console.common.next')}
                        </button>
                    </div>
                </div>
            ) : null}
        </section>
    );
}
