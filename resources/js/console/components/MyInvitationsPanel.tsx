import { useCallback, useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router';
import { useI18n } from '../hooks/useI18n';
import { ApiError, apiGet, apiPatch } from '../lib/api';
import { orgPath } from '../lib/paths';
import { btnPrimaryClass, cx } from '../lib/ui';
import type { OrganizationInvitation } from '../types';
import { useWorkspace } from '../workspace/WorkspaceContext';

function roleLabel(role: OrganizationInvitation['role']): string {
    return role.name;
}

type MyInvitationsPanelProps = {
    /** Compact banner vs full section on Organizations. */
    variant?: 'section' | 'banner';
};

export function MyInvitationsPanel({ variant = 'section' }: MyInvitationsPanelProps) {
    const navigate = useNavigate();
    const { t, locale } = useI18n();
    const { refresh, setOrganizationId } = useWorkspace();
    const [invites, setInvites] = useState<OrganizationInvitation[]>([]);
    const [error, setError] = useState<string | null>(null);
    const [acceptingId, setAcceptingId] = useState<string | null>(null);

    const load = useCallback(async (): Promise<void> => {
        const response = await apiGet<{ data: OrganizationInvitation[] }>(
            '/api/v1/users/me/invitations',
        );
        setInvites(response.data);
    }, []);

    useEffect(() => {
        void load().catch((err: unknown) => {
            setError(
                err instanceof ApiError ? err.message : t('console.page.invitations.load_failed'),
            );
        });
    }, [load, t]);

    async function onAccept(invite: OrganizationInvitation): Promise<void> {
        if (invite.token === undefined || invite.token === '') {
            setError(t('console.page.invitations.missing_link'));
            return;
        }

        setAcceptingId(invite.id);
        setError(null);

        try {
            const response = await apiPatch<{ organization_id: string }>(
                `/api/v1/invitations/${invite.token}`,
                { status: 'accepted' },
            );
            setOrganizationId(response.organization_id);
            await refresh();
            setInvites((current) => current.filter((row) => row.id !== invite.id));
            navigate(orgPath(response.organization_id), { replace: true });
        } catch (err) {
            setError(
                err instanceof ApiError ? err.message : t('console.page.invitations.accept_failed'),
            );
        } finally {
            setAcceptingId(null);
        }
    }

    if (invites.length === 0 && error === null) {
        return null;
    }

    const list = (
        <ul className="divide-y divide-fog overflow-hidden rounded-xl border border-mist bg-paper-elevated shadow-card">
            {invites.map((invite) => (
                <li
                    key={invite.id}
                    className="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div className="text-sm">
                        <p className="font-medium text-ink">
                            {invite.organization?.name ??
                                t('console.page.invitations.organization_fallback')}
                        </p>
                        <p className="mt-0.5 text-ink-soft/60">
                            {t('console.page.invitations.meta_role', {
                                role: roleLabel(invite.role),
                            })}
                            {invite.inviter?.name
                                ? ` · ${t('console.page.invitations.meta_inviter', { name: invite.inviter.name })}`
                                : ''}
                            {' · '}
                            {t('console.page.invitations.meta_expires', {
                                date: new Date(invite.expires_at).toLocaleDateString(locale),
                            })}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <button
                            type="button"
                            disabled={acceptingId === invite.id || !invite.token}
                            onClick={() => {
                                void onAccept(invite);
                            }}
                            className={cx(
                                btnPrimaryClass,
                                'px-3.5 py-2 text-sm font-semibold text-paper',
                            )}
                        >
                            {acceptingId === invite.id
                                ? t('console.page.invitations.accepting')
                                : t('console.page.invitations.accept')}
                        </button>
                        {invite.token ? (
                            <Link
                                to={`/invites/${invite.token}`}
                                className="rounded-lg border border-mist px-3.5 py-2 text-sm font-medium text-ink transition-colors hover:border-teal hover:bg-fog"
                            >
                                {t('console.page.invitations.view')}
                            </Link>
                        ) : null}
                    </div>
                </li>
            ))}
        </ul>
    );

    if (variant === 'banner') {
        return (
            <div className="mb-6 rounded-xl border border-teal/30 bg-teal/5 p-4">
                <p className="text-sm font-medium text-ink">
                    {t('console.page.invitations.banner_title')}
                </p>
                {error !== null ? (
                    <p className="mt-2 text-sm text-danger" role="alert">
                        {error}
                    </p>
                ) : null}
                <div className="mt-3">{list}</div>
            </div>
        );
    }

    return (
        <section className="mb-10">
            <h2 className="mb-3 font-display text-base font-semibold text-ink">
                {t('console.page.invitations.title')}
            </h2>
            <p className="mb-3 text-sm text-ink-soft/60">
                {t('console.page.invitations.description')}
            </p>
            {error !== null ? (
                <p className="mb-3 text-sm text-danger" role="alert">
                    {error}
                </p>
            ) : null}
            {list}
        </section>
    );
}
