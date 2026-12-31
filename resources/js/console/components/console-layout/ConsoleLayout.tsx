import { X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Link, Outlet, useLocation, useParams } from 'react-router';
import { useAuth } from '../../auth/AuthContext';
import { useI18n } from '../../hooks/useI18n';
import { ApiError, apiPatch } from '../../lib/api';
import { readBuildInfo } from '../../lib/buildInfo';
import { isGlobalPath } from '../../lib/paths';
import type { AuthUser, UserPreferences } from '../../types';
import { useWorkspace } from '../../workspace/WorkspaceContext';
import { Skeleton } from '../Skeleton';
import { ConsoleHeader } from './ConsoleHeader';
import { ConsoleSidebar, type SidebarMode, SidebarNavigation } from './ConsoleSidebar';
import { applyThemeClass } from './consoleTheme';

export function ConsoleLayout() {
    const { user, refresh: refreshAuth } = useAuth();
    const {
        organization,
        application,
        loading,
        error,
        organizations,
        locales,
        userPreferences,
        setUserPreferences,
    } = useWorkspace();
    const { t } = useI18n();
    const location = useLocation();
    const params = useParams<{ orgId?: string; appId?: string }>();
    const [menuOpen, setMenuOpen] = useState(false);
    const [prefsError, setPrefsError] = useState<string | null>(null);

    const urlAppId = params.appId ?? null;

    const appMode =
        params.orgId && urlAppId
            ? {
                  orgId: params.orgId,
                  appId: urlAppId,
                  appName: application?.name ?? t('console.context.application'),
              }
            : null;

    const hasOrganization = organizations.length > 0 || organization !== null;
    const onGlobalRoute = isGlobalPath(location.pathname);
    const onHomeIndex = location.pathname === '/' || location.pathname === '';
    const storedOrgHint =
        typeof window !== 'undefined'
            ? window.localStorage.getItem('authzio.active_organization_id')
            : null;

    let sidebarMode: SidebarMode = 'global';
    if (appMode) {
        sidebarMode = 'app';
    } else if (params.orgId && !onGlobalRoute) {
        sidebarMode = 'org';
    } else if (loading && onHomeIndex && storedOrgHint) {
        // Returning user with a remembered org — avoid flashing account nav before redirect.
        sidebarMode = 'boot';
    } else if (
        location.pathname === '/onboarding' ||
        onHomeIndex ||
        (!hasOrganization && !loading && !onGlobalRoute)
    ) {
        // No org (or still resolving home): get-started sidebar, not Organizations/Settings.
        sidebarMode = 'onboarding';
    } else if (!hasOrganization && !loading && onGlobalRoute) {
        // Account routes without an org still use a get-started-oriented chrome.
        sidebarMode = 'onboarding';
    }

    const contextLabel =
        sidebarMode === 'app'
            ? t('console.context.application')
            : sidebarMode === 'org'
              ? t('console.context.organization')
              : sidebarMode === 'onboarding' || sidebarMode === 'boot'
                ? t('console.context.get_started')
                : t('console.section.account');

    const crumb =
        sidebarMode === 'app'
            ? (application?.name ?? t('console.context.application'))
            : sidebarMode === 'org'
              ? (organization?.name ?? t('console.context.organization'))
              : sidebarMode === 'onboarding' || sidebarMode === 'boot'
                ? t('console.context.get_started')
                : t('console.section.account');

    const pathname = location.pathname;
    useEffect(() => {
        if (pathname === '') {
            return;
        }
        setMenuOpen(false);
    }, [pathname]);

    useEffect(() => {
        applyThemeClass(userPreferences.theme);

        if (userPreferences.theme !== 'system') {
            return;
        }

        const media = window.matchMedia('(prefers-color-scheme: dark)');
        const onChange = (): void => {
            applyThemeClass('system');
        };
        media.addEventListener('change', onChange);
        return () => media.removeEventListener('change', onChange);
    }, [userPreferences.theme]);

    useEffect(() => {
        if (!menuOpen) {
            return;
        }

        const onKeyDown = (event: KeyboardEvent): void => {
            if (event.key === 'Escape') {
                setMenuOpen(false);
            }
        };

        window.addEventListener('keydown', onKeyDown);
        document.body.style.overflow = 'hidden';

        return () => {
            window.removeEventListener('keydown', onKeyDown);
            document.body.style.overflow = '';
        };
    }, [menuOpen]);

    async function updatePreferences(patch: Partial<UserPreferences>): Promise<void> {
        const previous = userPreferences;
        setUserPreferences(patch);
        setPrefsError(null);

        if (patch.theme !== undefined) {
            applyThemeClass(patch.theme);
        }

        try {
            await apiPatch<{ user: AuthUser }>('/api/v1/auth/preferences', patch);
            await refreshAuth();
        } catch (err) {
            setUserPreferences(previous);
            if (previous.theme !== undefined) {
                applyThemeClass(previous.theme);
            }
            setPrefsError(
                err instanceof ApiError
                    ? err.message
                    : t('console.page.settings.preferences_failed'),
            );
        }
    }

    const buildInfo = readBuildInfo();
    const buildLabel =
        buildInfo.build.toLowerCase() === 'dev'
            ? t('console.build_dev', { version: buildInfo.version })
            : t('console.build_label', {
                  version: buildInfo.version,
                  build: buildInfo.build,
              });

    const sidebarFooter = (
        <div className="shrink-0 border-t border-mist px-4 py-3">
            <p
                className="truncate text-[10px] text-ink-soft/65"
                title={
                    buildInfo.commit !== 'unknown'
                        ? `${buildLabel} · ${buildInfo.commit}`
                        : buildLabel
                }
            >
                {buildLabel}
            </p>
        </div>
    );

    return (
        <div className="min-h-screen bg-paper md:pl-64">
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-[60] focus:rounded-lg focus:bg-paper-elevated focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-ink focus:shadow-pop focus:ring-2 focus:ring-teal/40 focus:outline-none"
            >
                {t('console.skip_to_content')}
            </a>
            {/* Fixed desktop sidebar */}
            <aside className="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-mist bg-paper-elevated md:flex">
                <ConsoleSidebar
                    mode={sidebarMode}
                    appMode={appMode}
                    footer={sidebarFooter}
                    onNavigate={() => setMenuOpen(false)}
                />
            </aside>

            {menuOpen ? (
                <div
                    className="fixed inset-0 z-50 md:hidden"
                    role="dialog"
                    aria-modal="true"
                    aria-label={t('console.menu')}
                >
                    <button
                        type="button"
                        className="absolute inset-0 bg-ink/40 backdrop-blur-sm"
                        aria-label={t('console.menu')}
                        onClick={() => setMenuOpen(false)}
                    />
                    <div className="relative flex h-full w-[min(100%,18rem)] flex-col bg-paper-elevated shadow-overlay">
                        <div className="flex h-14 shrink-0 items-center justify-between border-b border-mist px-4">
                            <span className="font-display text-sm font-bold tracking-tight text-ink">
                                {t('console.menu')}
                            </span>
                            <button
                                type="button"
                                className="inline-flex size-10 items-center justify-center text-ink-soft/60 hover:text-ink"
                                aria-label={t('console.menu')}
                                onClick={() => setMenuOpen(false)}
                            >
                                <X className="size-5" strokeWidth={1.75} />
                            </button>
                        </div>
                        <div className="flex min-h-0 flex-1 flex-col overflow-y-auto">
                            <SidebarNavigation
                                mode={sidebarMode}
                                appMode={appMode}
                                onNavigate={() => setMenuOpen(false)}
                            />
                        </div>
                        {sidebarFooter}
                    </div>
                </div>
            ) : null}

            <div className="flex min-h-screen min-w-0 flex-col">
                <ConsoleHeader
                    crumb={crumb}
                    contextLabel={contextLabel}
                    menuOpen={menuOpen}
                    onOpenMenu={() => setMenuOpen(true)}
                    userPreferences={userPreferences}
                    locales={locales}
                    onUpdatePreferences={updatePreferences}
                />

                {user?.is_demo ? (
                    <div
                        className="border-b border-teal/20 bg-teal/[0.08] px-4 py-2.5 text-sm text-ink sm:px-6"
                        role="status"
                    >
                        {t('console.demo_banner')}
                    </div>
                ) : null}

                {user && user.email_verified_at == null ? (
                    <div className="border-b border-sand/40 bg-sand/15 px-4 py-2.5 text-sm text-ink sm:px-6">
                        {t('console.verify_banner')}{' '}
                        <Link
                            to="/verify-email"
                            className="font-medium text-teal hover:text-teal-deep"
                        >
                            {t('console.verify_link')}
                        </Link>
                    </div>
                ) : null}

                {error !== null || prefsError !== null ? (
                    <div className="border-b border-danger/20 bg-danger/5 px-4 py-2.5 text-sm text-danger sm:px-6">
                        {error ?? prefsError}
                    </div>
                ) : null}

                <main id="main-content" className="flex-1 overflow-auto">
                    <div
                        key={location.pathname}
                        className="reveal mx-auto w-full max-w-6xl p-4 sm:p-6 lg:p-8"
                    >
                        {loading ? (
                            <div className="space-y-4">
                                <Skeleton className="h-8 w-48" />
                                <Skeleton className="h-24 rounded-xl" />
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Skeleton className="h-28 rounded-xl" />
                                    <Skeleton className="h-28 rounded-xl" />
                                </div>
                            </div>
                        ) : (
                            <Outlet />
                        )}
                    </div>
                </main>
            </div>
        </div>
    );
}
