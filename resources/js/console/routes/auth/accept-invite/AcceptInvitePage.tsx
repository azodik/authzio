import { useMutation, useQuery } from '@tanstack/react-query';
import { TicketCheck } from 'lucide-react';
import { type FormEvent, useEffect } from 'react';
import { Link, useNavigate, useParams } from 'react-router';
import { useAuth } from '@/auth/AuthContext';
import { AuthLayout } from '@/components/AuthLayout';
import { Skeleton } from '@/components/Skeleton';
import { useI18n } from '@/hooks/useI18n';
import { apiGet, apiPatch } from '@/lib/api';
import { clearPendingAuthRedirect, setPendingAuthRedirect } from '@/lib/authRedirect';
import { orgPath } from '@/lib/paths';
import { toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, cx } from '@/lib/ui';

type InvitePayload = {
    email: string;
    organization: { id: string; name: string; slug: string } | null;
    role: { id: string; name: string; slug: string } | null;
    expires_at: string;
    is_pending: boolean;
};

export function AcceptInvitePage() {
    const { token } = useParams<{ token: string }>();
    const { user, loading: authLoading } = useAuth();
    const { t } = useI18n();
    const navigate = useNavigate();
    const inviteQuery = useQuery({
        queryKey: ['invitation', token],
        enabled: Boolean(token),
        queryFn: () => apiGet<{ data: InvitePayload }>(`/api/v1/invitations/${token}`),
    });
    const invite = inviteQuery.data?.data ?? null;
    const acceptInvite = useMutation({
        mutationFn: () =>
            apiPatch<{ organization_id: string }>(`/api/v1/invitations/${token}`, {
                status: 'accepted',
            }),
    });

    useEffect(() => {
        if (!token) {
            return;
        }

        // Survive register → verify-email (often another tab) → return here.
        setPendingAuthRedirect(`/invites/${token}`);
    }, [token]);

    async function onAccept(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        if (!token) {
            return;
        }

        try {
            const response = await acceptInvite.mutateAsync();
            toastSuccess(t('console.auth.invite_accept_success'));
            clearPendingAuthRedirect();
            navigate(orgPath(response.organization_id), { replace: true });
        } catch {
            // Mutation error is rendered below.
        }
    }

    return (
        <AuthLayout icon={TicketCheck} title={t('console.auth.invite_title')}>
            {(inviteQuery.error || acceptInvite.error) && (
                <p className="mt-4 text-sm text-danger" role="alert">
                    {(inviteQuery.error || acceptInvite.error)?.message ||
                        (inviteQuery.error
                            ? t('console.auth.invite_not_found')
                            : t('console.auth.invite_accept_failed'))}
                </p>
            )}
            {invite === null && !inviteQuery.error ? (
                <div className="mt-6 space-y-3">
                    <Skeleton className="h-4 w-3/4" />
                    <Skeleton className="h-4 w-1/2" />
                    <Skeleton className="h-10 w-40 rounded-lg" />
                </div>
            ) : invite ? (
                <div className="mt-6 space-y-3 text-sm">
                    <p className="text-ink-soft/70">
                        {t('console.auth.invite_join_prefix')}{' '}
                        <span className="font-medium text-ink">
                            {invite.organization?.name ?? t('console.auth.invite_org_fallback')}
                        </span>{' '}
                        {t('console.auth.invite_join_as')}{' '}
                        <span className="font-medium text-ink">
                            {invite.role?.name ?? t('console.auth.invite_role_fallback')}
                        </span>
                        .
                    </p>
                    <p className="text-ink-soft/65">
                        {t('console.auth.invite_email_label')}{' '}
                        <span className="text-ink">{invite.email}</span>
                    </p>
                    <p className="text-ink-soft/65">
                        {t('console.auth.invite_expires')}{' '}
                        {new Date(invite.expires_at).toLocaleString()}
                    </p>

                    {!invite.is_pending ? (
                        <p className="text-sm text-danger">{t('console.auth.invite_invalid')}</p>
                    ) : authLoading ? (
                        <p className="text-ink-soft/65">{t('console.auth.invite_checking')}</p>
                    ) : !user ? (
                        <div className="space-y-3 pt-2">
                            <p className="text-ink-soft/70">
                                {t('console.auth.invite_signin_prefix')}{' '}
                                <span className="font-medium text-ink">{invite.email}</span>{' '}
                                {t('console.auth.invite_signin_suffix')}
                            </p>
                            <div className="flex flex-wrap gap-3">
                                <Link
                                    to={`/login?redirect=${encodeURIComponent(`/invites/${token}`)}`}
                                    className={cx(
                                        btnPrimaryClass,
                                        'inline-flex px-4 py-3 text-sm font-semibold text-paper',
                                    )}
                                >
                                    {t('console.auth.invite_signin_accept')}
                                </Link>
                                <Link
                                    to={`/register?redirect=${encodeURIComponent(`/invites/${token}`)}&email=${encodeURIComponent(invite.email)}`}
                                    className="inline-flex rounded-lg border border-mist px-4 py-3 text-sm font-semibold text-ink transition-colors hover:border-teal hover:bg-fog"
                                >
                                    {t('console.auth.create_account')}
                                </Link>
                            </div>
                        </div>
                    ) : (
                        <form onSubmit={onAccept} className="pt-2">
                            <button
                                data-testid="accept-invitation"
                                type="submit"
                                disabled={acceptInvite.isPending}
                                className={cx(
                                    btnPrimaryClass,
                                    'w-full px-4 py-3 text-sm font-semibold text-paper',
                                )}
                            >
                                {acceptInvite.isPending
                                    ? t('console.auth.invite_accepting')
                                    : t('console.auth.invite_accept')}
                            </button>
                        </form>
                    )}
                </div>
            ) : null}
        </AuthLayout>
    );
}
