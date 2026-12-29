import { Building2, LayoutDashboard, Settings } from 'lucide-react';
import type { ReactNode } from 'react';
import { useI18n } from '../../hooks/useI18n';
import { useWorkspacePaths } from '../../hooks/useWorkspacePaths';
import { Skeleton } from '../Skeleton';
import { WorkspaceSwitchers } from '../workspace-switchers/WorkspaceSwitchers';
import {
    ApplicationNav,
    type AppMode,
    GlobalNav,
    NavSection,
    OrganizationChrome,
    OrganizationNav,
} from './ConsoleNav';

export type { AppMode } from './ConsoleNav';

export type SidebarMode = 'global' | 'org' | 'app' | 'onboarding' | 'boot';

export function SidebarNavigation({
    mode,
    appMode,
    onNavigate,
}: {
    mode: SidebarMode;
    appMode: AppMode | null;
    onNavigate?: () => void;
}) {
    const { t } = useI18n();
    const paths = useWorkspacePaths();

    if (mode === 'boot') {
        return (
            <div className="space-y-3 px-5 py-4">
                <Skeleton className="h-9 w-full rounded-lg" />
                <Skeleton className="h-9 w-full rounded-lg" />
                <Skeleton className="h-9 w-3/4 rounded-lg" />
            </div>
        );
    }

    if (mode === 'onboarding') {
        return (
            <div className="flex flex-col gap-4 px-3 pb-4 pt-1">
                <p className="px-2.5 text-sm leading-relaxed text-ink-soft/65">
                    {t('console.onboarding_hint')}
                </p>
                <NavSection
                    title={t('console.context.get_started')}
                    items={[
                        {
                            to: '/',
                            label: t('console.nav.home'),
                            icon: LayoutDashboard,
                            end: true,
                        },
                        {
                            to: '/onboarding',
                            label: t('console.switcher.create_org'),
                            icon: Building2,
                        },
                        {
                            to: paths.settings,
                            label: t('console.nav.settings'),
                            icon: Settings,
                        },
                    ]}
                    onNavigate={onNavigate}
                />
            </div>
        );
    }

    if (mode === 'app' && appMode) {
        return (
            <ApplicationNav
                orgId={appMode.orgId}
                appId={appMode.appId}
                appName={appMode.appName}
                onNavigate={onNavigate}
            />
        );
    }

    if (mode === 'org') {
        return (
            <>
                <OrganizationChrome onNavigate={onNavigate} />
                <div className="pt-3">
                    <WorkspaceSwitchers />
                </div>
                <OrganizationNav onNavigate={onNavigate} />
            </>
        );
    }

    return <GlobalNav onNavigate={onNavigate} />;
}

function SidebarShell({ children, footer }: { children: ReactNode; footer?: ReactNode }) {
    return (
        <>
            <div className="flex h-14 shrink-0 items-center gap-2.5 border-b border-mist px-4">
                <a
                    href="/"
                    className="flex items-center gap-2.5 text-ink"
                    aria-label="Authzio home"
                >
                    <span className="inline-flex size-7 items-center justify-center rounded-md bg-teal">
                        <img
                            src="/images/logo-mark.svg"
                            alt=""
                            className="size-5"
                            width={40}
                            height={40}
                        />
                    </span>
                    <span className="font-display text-[15px] font-bold tracking-tight">
                        Authzio
                    </span>
                </a>
            </div>
            <div className="flex min-h-0 flex-1 flex-col overflow-y-auto">{children}</div>
            {footer}
        </>
    );
}

export function ConsoleSidebar({
    mode,
    appMode,
    footer,
    onNavigate,
}: {
    mode: SidebarMode;
    appMode: AppMode | null;
    footer?: ReactNode;
    onNavigate?: () => void;
}) {
    return (
        <SidebarShell footer={footer}>
            <SidebarNavigation mode={mode} appMode={appMode} onNavigate={onNavigate} />
        </SidebarShell>
    );
}
