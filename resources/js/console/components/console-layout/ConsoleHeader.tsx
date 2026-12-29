import { Check, Languages, LogOut, Menu, Monitor, Moon, Sun } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { useAuth } from '../../auth/AuthContext';
import { useI18n } from '../../hooks/useI18n';
import { cx } from '../../lib/ui';
import type { UserPreferences } from '../../types';
import { localeLabels } from './consoleTheme';

export function ConsoleHeader({
    crumb,
    contextLabel,
    menuOpen,
    onOpenMenu,
    userPreferences,
    locales,
    onUpdatePreferences,
}: {
    crumb: string;
    contextLabel: string;
    menuOpen: boolean;
    onOpenMenu: () => void;
    userPreferences: UserPreferences;
    locales: string[];
    onUpdatePreferences: (patch: Partial<UserPreferences>) => Promise<void>;
}) {
    const { user, logout } = useAuth();
    const { t } = useI18n();
    const [localeOpen, setLocaleOpen] = useState(false);
    const [themeOpen, setThemeOpen] = useState(false);
    const headerMenusRef = useRef<HTMLDivElement>(null);
    const initial = (user?.name?.charAt(0) ?? 'U').toUpperCase();

    useEffect(() => {
        if (!localeOpen && !themeOpen) {
            return;
        }

        const onPointerDown = (event: PointerEvent): void => {
            if (!headerMenusRef.current?.contains(event.target as Node)) {
                setLocaleOpen(false);
                setThemeOpen(false);
            }
        };
        const onKeyDown = (event: KeyboardEvent): void => {
            if (event.key === 'Escape') {
                setLocaleOpen(false);
                setThemeOpen(false);
            }
        };

        document.addEventListener('pointerdown', onPointerDown);
        window.addEventListener('keydown', onKeyDown);

        return () => {
            document.removeEventListener('pointerdown', onPointerDown);
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [localeOpen, themeOpen]);

    const themeOptions = [
        { value: 'light', label: t('console.theme.light'), icon: Sun },
        { value: 'dark', label: t('console.theme.dark'), icon: Moon },
        { value: 'system', label: t('console.theme.system'), icon: Monitor },
    ] as const;
    const CurrentThemeIcon = (
        themeOptions.find((option) => option.value === userPreferences.theme) ?? themeOptions[2]
    ).icon;

    return (
        <header className="sticky top-0 z-20 border-b border-mist bg-paper/80 backdrop-blur">
            <div className="flex h-14 items-center justify-between gap-3 px-3 sm:px-6">
                <div className="flex min-w-0 items-center gap-1 md:gap-3">
                    <button
                        type="button"
                        className="inline-flex size-10 items-center justify-center rounded-lg text-ink transition-colors hover:bg-fog md:hidden"
                        aria-label={t('console.menu')}
                        aria-expanded={menuOpen}
                        onClick={onOpenMenu}
                    >
                        <Menu className="size-5" strokeWidth={1.75} />
                    </button>
                    <div className="min-w-0">
                        <p className="truncate text-[13px] font-medium text-ink">{crumb}</p>
                        <p className="hidden text-[11px] text-ink-soft/60 sm:block">
                            {contextLabel}
                        </p>
                    </div>
                </div>

                <div className="flex items-center gap-2 sm:gap-3">
                    <div ref={headerMenusRef} className="flex items-center gap-0.5">
                        <div className="relative">
                            <button
                                type="button"
                                onClick={() => {
                                    setLocaleOpen((open) => !open);
                                    setThemeOpen(false);
                                }}
                                aria-label={t('console.language')}
                                aria-haspopup="menu"
                                aria-expanded={localeOpen}
                                title={t('console.language')}
                                className="inline-flex size-9 items-center justify-center rounded-lg text-ink-soft/60 transition-colors hover:bg-fog hover:text-ink focus-visible:ring-2 focus-visible:ring-teal/40 focus-visible:outline-none"
                            >
                                <Languages className="size-4" strokeWidth={1.75} />
                            </button>
                            {localeOpen ? (
                                <div
                                    role="menu"
                                    aria-label={t('console.language')}
                                    className="absolute right-0 z-30 mt-1.5 w-44 rounded-xl border border-mist bg-paper-elevated p-1 shadow-pop"
                                >
                                    {locales.map((locale) => {
                                        const active = userPreferences.preferred_locale === locale;
                                        return (
                                            <button
                                                key={locale}
                                                type="button"
                                                role="menuitemradio"
                                                aria-checked={active}
                                                onClick={() => {
                                                    try {
                                                        localStorage.setItem(
                                                            'authzio_preferred_locale',
                                                            locale,
                                                        );
                                                    } catch {
                                                        /* ignore */
                                                    }
                                                    void onUpdatePreferences({
                                                        preferred_locale: locale,
                                                    });
                                                    setLocaleOpen(false);
                                                }}
                                                className={cx(
                                                    'flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm transition-colors',
                                                    active
                                                        ? 'bg-fog font-medium text-ink'
                                                        : 'text-ink-soft/80 hover:bg-fog/70 hover:text-ink',
                                                )}
                                            >
                                                {localeLabels[locale] ?? locale}
                                                {active ? (
                                                    <Check
                                                        className="size-3.5 text-teal"
                                                        strokeWidth={2}
                                                    />
                                                ) : null}
                                            </button>
                                        );
                                    })}
                                </div>
                            ) : null}
                        </div>
                        <div className="relative">
                            <button
                                type="button"
                                onClick={() => {
                                    setThemeOpen((open) => !open);
                                    setLocaleOpen(false);
                                }}
                                aria-label={t('console.theme')}
                                aria-haspopup="menu"
                                aria-expanded={themeOpen}
                                title={t('console.theme')}
                                className="inline-flex size-9 items-center justify-center rounded-lg text-ink-soft/60 transition-colors hover:bg-fog hover:text-ink focus-visible:ring-2 focus-visible:ring-teal/40 focus-visible:outline-none"
                            >
                                <CurrentThemeIcon className="size-4" strokeWidth={1.75} />
                            </button>
                            {themeOpen ? (
                                <div
                                    role="menu"
                                    aria-label={t('console.theme')}
                                    className="absolute right-0 z-30 mt-1.5 w-40 rounded-xl border border-mist bg-paper-elevated p-1 shadow-pop"
                                >
                                    {themeOptions.map((option) => {
                                        const OptionIcon = option.icon;
                                        const active = userPreferences.theme === option.value;
                                        return (
                                            <button
                                                key={option.value}
                                                type="button"
                                                role="menuitemradio"
                                                aria-checked={active}
                                                onClick={() => {
                                                    void onUpdatePreferences({
                                                        theme: option.value,
                                                    });
                                                    setThemeOpen(false);
                                                }}
                                                className={cx(
                                                    'flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2 text-left text-sm transition-colors',
                                                    active
                                                        ? 'bg-fog font-medium text-ink'
                                                        : 'text-ink-soft/80 hover:bg-fog/70 hover:text-ink',
                                                )}
                                            >
                                                <span className="flex items-center gap-2">
                                                    <OptionIcon
                                                        className="size-4"
                                                        strokeWidth={1.75}
                                                    />
                                                    {option.label}
                                                </span>
                                                {active ? (
                                                    <Check
                                                        className="size-3.5 text-teal"
                                                        strokeWidth={2}
                                                    />
                                                ) : null}
                                            </button>
                                        );
                                    })}
                                </div>
                            ) : null}
                        </div>
                    </div>
                    <div className="hidden text-right sm:block">
                        <p className="max-w-[14rem] truncate text-[13px] font-medium text-ink">
                            {user?.name}
                        </p>
                        <p className="max-w-[14rem] truncate text-[11px] text-ink-soft/60">
                            {user?.email}
                        </p>
                    </div>
                    <span
                        className="inline-flex size-9 items-center justify-center overflow-hidden rounded-full bg-teal text-xs font-semibold text-paper"
                        aria-hidden="true"
                    >
                        {user?.avatar_url ? (
                            <img src={user.avatar_url} alt="" className="size-full object-cover" />
                        ) : (
                            initial
                        )}
                    </span>
                    <button
                        type="button"
                        onClick={() => {
                            void logout();
                        }}
                        className="inline-flex min-h-10 min-w-10 items-center justify-center gap-1.5 rounded-lg border border-mist bg-paper px-2.5 text-sm text-ink-soft/70 shadow-sm transition-colors hover:border-ink/20 hover:bg-fog hover:text-ink"
                        aria-label={t('console.sign_out')}
                    >
                        <LogOut className="size-4" strokeWidth={1.75} />
                        <span className="hidden sm:inline">{t('console.sign_out')}</span>
                    </button>
                </div>
            </div>
        </header>
    );
}
