import { useQueryClient } from '@tanstack/react-query';
import { useEffect } from 'react';
import { useSearchParams } from 'react-router';
import { PageHeader } from '@/components/PageHeader';
import { useDemoPolicy } from '@/hooks/useDemoPolicy';
import { useI18n } from '@/hooks/useI18n';
import { toastError, toastSuccess } from '@/lib/toast';
import { AccountSection } from './AccountSection';
import { AuthenticatorSection } from './AuthenticatorSection';
import { LinkedAccountsSection } from './LinkedAccountsSection';

export function SettingsPage() {
    const { t } = useI18n();
    const demo = useDemoPolicy();
    const queryClient = useQueryClient();
    const [searchParams, setSearchParams] = useSearchParams();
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

    return (
        <div>
            <PageHeader
                title={t('console.page.settings.title')}
                description={t('console.page.settings.description')}
            />

            <div className="max-w-2xl space-y-6">
                {locked && (
                    <p className="rounded-xl border border-mist bg-fog px-4 py-3 text-sm text-ink-soft/70">
                        {t('console.page.settings.demo_locked')}
                    </p>
                )}
                <AccountSection />
                <LinkedAccountsSection />
                <AuthenticatorSection />
            </div>
        </div>
    );
}
