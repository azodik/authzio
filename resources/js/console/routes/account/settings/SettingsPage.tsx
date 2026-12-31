import { useQueryClient } from '@tanstack/react-query';
import { Link2, MonitorSmartphone, ShieldCheck, UserRound } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useSearchParams } from 'react-router';
import { PageHeader } from '@/components/PageHeader';
import { useDemoPolicy } from '@/hooks/useDemoPolicy';
import { useI18n } from '@/hooks/useI18n';
import { toastError, toastSuccess } from '@/lib/toast';
import { cx } from '@/lib/ui';
import { AccountSection } from './AccountSection';
import { AuthenticatorSection } from './AuthenticatorSection';
import { LinkedAccountsSection } from './LinkedAccountsSection';
import { PasswordSection } from './PasswordSection';
import { SessionsSection } from './SessionsSection';

type SettingsTab = 'account' | 'security' | 'sessions' | 'connections';

const tabs = [
    { id: 'account', labelKey: 'console.page.settings.account', icon: UserRound },
    { id: 'security', labelKey: 'console.page.settings.security', icon: ShieldCheck },
    { id: 'sessions', labelKey: 'console.page.settings.sessions', icon: MonitorSmartphone },
    { id: 'connections', labelKey: 'console.page.settings.linked_accounts', icon: Link2 },
] as const satisfies {
    id: SettingsTab;
    labelKey: string;
    icon: typeof UserRound;
}[];

function isSettingsTab(value: string | null): value is SettingsTab {
    return (
        value === 'account' ||
        value === 'security' ||
        value === 'sessions' ||
        value === 'connections'
    );
}

export function SettingsPage() {
    const { t } = useI18n();
    const demo = useDemoPolicy();
    const queryClient = useQueryClient();
    const [searchParams, setSearchParams] = useSearchParams();
    const [tab, setTab] = useState<SettingsTab>(() => {
        const current = searchParams.get('tab');
        return isSettingsTab(current) ? current : 'account';
    });
    const locked =
        demo.isDenied('auth.avatar') ||
        demo.isDenied('auth.mfa') ||
        demo.isDenied('auth.linked_accounts');

    useEffect(() => {
        const linked = searchParams.get('linked');
        const error = searchParams.get('error');
        if (linked) {
            toastSuccess(
                t('console.page.settings.linked_success', {
                    provider: linked === 'github' ? 'GitHub' : 'Google',
                }),
            );
            void queryClient.invalidateQueries({ queryKey: ['auth', 'linked-accounts'] });
            const next = new URLSearchParams(searchParams);
            next.delete('linked');
            setSearchParams(next, { replace: true });
        }
        if (error === 'demo_linked') {
            toastError(new Error(t('console.page.settings.linked_demo')));
            const next = new URLSearchParams(searchParams);
            next.delete('error');
            setSearchParams(next, { replace: true });
        } else if (
            error === 'link_failed' ||
            error === 'not_configured' ||
            error === 'oauth_failed'
        ) {
            const message = searchParams.get('message');
            toastError(
                new Error(
                    message && message !== '' ? message : t('console.auth.error_oauth_failed'),
                ),
            );
            const next = new URLSearchParams(searchParams);
            next.delete('error');
            next.delete('message');
            setSearchParams(next, { replace: true });
        }
    }, [searchParams, setSearchParams, t, queryClient]);

    function selectTab(nextTab: SettingsTab): void {
        setTab(nextTab);
        const next = new URLSearchParams(searchParams);
        if (nextTab === 'account') {
            next.delete('tab');
        } else {
            next.set('tab', nextTab);
        }
        setSearchParams(next, { replace: true });
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.settings.title')}
                description={t('console.page.settings.description')}
            />

            <div className="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
                <nav
                    aria-label={t('console.page.settings.title')}
                    className="h-fit rounded-2xl border border-mist bg-paper-elevated p-2 shadow-card lg:sticky lg:top-6"
                >
                    <div className="flex gap-1 overflow-x-auto lg:flex-col">
                        {tabs.map((item) => {
                            const Icon = item.icon;
                            const active = tab === item.id;
                            return (
                                <button
                                    key={item.id}
                                    type="button"
                                    onClick={() => selectTab(item.id)}
                                    aria-current={active ? 'page' : undefined}
                                    className={cx(
                                        'inline-flex shrink-0 items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm transition-colors',
                                        active
                                            ? 'bg-teal/10 font-semibold text-teal'
                                            : 'text-ink-soft/70 hover:bg-fog hover:text-ink',
                                    )}
                                >
                                    <Icon className="size-4" strokeWidth={1.75} />
                                    <span className="whitespace-nowrap">{t(item.labelKey)}</span>
                                </button>
                            );
                        })}
                    </div>
                </nav>

                <div className="min-w-0 space-y-5">
                    {locked && (
                        <p className="rounded-xl border border-mist bg-fog px-4 py-3 text-sm text-ink-soft/70">
                            {t('console.page.settings.demo_locked')}
                        </p>
                    )}
                    {tab === 'account' ? <AccountSection /> : null}
                    {tab === 'security' ? (
                        <>
                            <PasswordSection />
                            <AuthenticatorSection />
                        </>
                    ) : null}
                    {tab === 'sessions' ? <SessionsSection /> : null}
                    {tab === 'connections' ? <LinkedAccountsSection /> : null}
                </div>
            </div>
        </div>
    );
}
