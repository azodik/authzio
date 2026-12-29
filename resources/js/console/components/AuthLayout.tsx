import type { LucideIcon } from 'lucide-react';
import { ChevronDown, Globe, KeyRound, Moon, ShieldCheck, Sun, Users } from 'lucide-react';
import type { ReactNode } from 'react';
import { setLocale, useI18n } from '@/hooks/useI18n';
import { useIsDarkMode } from '@/hooks/useTheme';

const brandFeatures = [
    { icon: ShieldCheck, labelKey: 'console.auth.brand_feature_oauth' },
    { icon: KeyRound, labelKey: 'console.auth.brand_feature_passkeys' },
    { icon: Users, labelKey: 'console.auth.brand_feature_orgs' },
] as const;

const localeLabels: Record<string, string> = {
    en: 'English',
    fr: 'Français',
    de: 'Deutsch',
    es: 'Español',
    hi: 'हिन्दी',
};

const legalLinks = [
    { href: '/terms', labelKey: 'console.auth.footer_terms' },
    { href: '/privacy', labelKey: 'console.auth.footer_privacy' },
    { href: '/cookies', labelKey: 'console.auth.footer_cookies' },
] as const;

function Wordmark({ className }: { className: string }) {
    return (
        <div className="flex items-center gap-2.5">
            <img src="/images/logo.svg" alt="" className="size-7" width={40} height={40} />
            <span className={`font-display text-xl font-bold tracking-tight ${className}`}>
                Authzio
            </span>
        </div>
    );
}

function applyThemeChoice(dark: boolean): void {
    const root = document.documentElement;
    root.classList.toggle('dark', dark);
    root.style.colorScheme = dark ? 'dark' : 'light';

    try {
        localStorage.setItem('authzio-theme', dark ? 'dark' : 'light');
    } catch {
        /* ignore quota / private mode */
    }
}

function AuthControls() {
    const { t, locale } = useI18n();
    const isDark = useIsDarkMode();

    return (
        <div className="absolute top-5 right-5 z-10 flex items-center gap-1">
            <label className="relative inline-flex h-9 items-center gap-1.5 rounded-lg px-2 text-ink-soft/60 transition-colors hover:bg-fog hover:text-ink focus-within:ring-2 focus-within:ring-teal/40 focus-within:ring-offset-1 focus-within:ring-offset-paper">
                <Globe className="size-4" strokeWidth={1.75} aria-hidden="true" />
                <span className="sr-only">{t('console.auth.select_language')}</span>
                <select
                    name="locale"
                    value={locale}
                    onChange={(event) => setLocale(event.target.value)}
                    className="cursor-pointer appearance-none bg-transparent pr-4 text-xs font-medium text-ink outline-none"
                >
                    {Object.entries(localeLabels).map(([code, label]) => (
                        <option key={code} value={code} className="bg-paper-elevated text-ink">
                            {label}
                        </option>
                    ))}
                </select>
                <ChevronDown
                    className="pointer-events-none absolute right-1 size-3.5"
                    strokeWidth={1.75}
                    aria-hidden="true"
                />
            </label>
            <button
                type="button"
                onClick={() => applyThemeChoice(!isDark)}
                aria-label={t('console.auth.toggle_theme')}
                title={t('console.auth.toggle_theme')}
                className="inline-flex size-9 items-center justify-center rounded-lg text-ink-soft/60 transition-colors hover:bg-fog hover:text-ink focus-visible:ring-2 focus-visible:ring-teal/40 focus-visible:ring-offset-1 focus-visible:ring-offset-paper focus-visible:outline-none"
            >
                {isDark ? (
                    <Sun className="size-4" strokeWidth={1.75} />
                ) : (
                    <Moon className="size-4" strokeWidth={1.75} />
                )}
            </button>
        </div>
    );
}

type AuthLayoutProps = {
    icon?: LucideIcon;
    title?: ReactNode;
    subtitle?: ReactNode;
    children: ReactNode;
};

/**
 * Split-screen shell for the standalone console auth pages (login, register, …).
 * Desktop: teal brand panel on the left, form column on the right.
 * Mobile: compact brand row above the form.
 */
export function AuthLayout({ icon: Icon, title, subtitle, children }: AuthLayoutProps) {
    const { t } = useI18n();

    return (
        <div className="flex min-h-screen bg-paper">
            <aside className="relative hidden w-[46%] max-w-3xl flex-col overflow-hidden bg-[linear-gradient(160deg,var(--color-brand-deep)_0%,var(--color-brand)_55%,var(--color-brand-bright)_140%)] p-12 text-white lg:flex xl:p-16">
                <div
                    aria-hidden="true"
                    className="absolute inset-0 bg-[radial-gradient(ellipse_60%_50%_at_85%_8%,color-mix(in_srgb,var(--color-brand-bright)_55%,transparent),transparent_70%)]"
                />
                <div
                    aria-hidden="true"
                    className="absolute inset-0 bg-[linear-gradient(rgb(255_255_255/0.05)_1px,transparent_1px),linear-gradient(90deg,rgb(255_255_255/0.05)_1px,transparent_1px)] bg-[size:72px_72px] [mask-image:radial-gradient(ellipse_75%_70%_at_50%_40%,black_20%,transparent_78%)]"
                />
                <div
                    aria-hidden="true"
                    className="absolute -bottom-32 -left-24 size-96 rounded-full bg-[radial-gradient(circle,color-mix(in_srgb,var(--color-brand-deep)_70%,transparent),transparent_70%)]"
                />

                <div className="relative flex items-center gap-2.5">
                    <span className="inline-flex size-9 items-center justify-center rounded-lg bg-white shadow-sm">
                        <img
                            src="/images/logo.svg"
                            alt=""
                            className="size-6"
                            width={40}
                            height={40}
                        />
                    </span>
                    <span className="font-display text-xl font-bold tracking-tight">Authzio</span>
                </div>

                <div className="relative my-auto max-w-lg py-16">
                    <h1 className="font-display text-3xl font-bold leading-tight tracking-tight text-white xl:text-4xl">
                        {t('console.auth.brand_headline')}
                    </h1>
                    <p className="mt-4 text-[15px] leading-relaxed text-white/70">
                        {t('console.auth.brand_sub')}
                    </p>
                    <ul className="mt-10 space-y-4">
                        {brandFeatures.map(({ icon: FeatureIcon, labelKey }) => (
                            <li
                                key={labelKey}
                                className="flex items-center gap-3 text-sm font-medium text-white/85"
                            >
                                <span className="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/10 ring-1 ring-white/15 ring-inset">
                                    <FeatureIcon className="size-4" strokeWidth={1.75} />
                                </span>
                                {t(labelKey)}
                            </li>
                        ))}
                    </ul>
                </div>
            </aside>

            <main className="relative flex min-h-screen flex-1 flex-col overflow-y-auto">
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute inset-x-0 top-0 h-[28rem] bg-[radial-gradient(ellipse_70%_60%_at_50%_0%,color-mix(in_srgb,var(--color-teal)_6%,transparent),transparent_70%)]"
                />
                <AuthControls />
                <div className="relative flex flex-1 flex-col items-center justify-center px-4 py-10 sm:px-8">
                    <div className="reveal w-full max-w-md">
                        <div className="mb-8 lg:hidden">
                            <Wordmark className="text-ink" />
                        </div>
                        <div className="relative rounded-2xl border border-mist bg-gradient-to-b from-paper-elevated to-paper p-8 shadow-overlay ring-1 ring-ink/5 sm:p-10">
                            <span
                                aria-hidden="true"
                                className="pointer-events-none absolute inset-x-10 top-0 h-px bg-gradient-to-r from-transparent via-ink/10 to-transparent"
                            />
                            {(Icon || title || subtitle) && (
                                <header>
                                    {Icon ? (
                                        <span className="mb-6 inline-flex size-10 items-center justify-center rounded-xl bg-teal/10 text-teal ring-1 ring-teal/15">
                                            <Icon className="size-5" strokeWidth={1.75} />
                                        </span>
                                    ) : null}
                                    {title ? (
                                        <h1 className="font-display text-2xl font-bold tracking-tight text-ink">
                                            {title}
                                        </h1>
                                    ) : null}
                                    {subtitle ? (
                                        <p className="mt-2 text-sm text-ink-soft/65">{subtitle}</p>
                                    ) : null}
                                </header>
                            )}
                            {children}
                        </div>
                        <footer className="mt-6 flex items-center justify-center gap-1.5 text-xs text-ink-soft/65">
                            {legalLinks.map((link, index) => (
                                <span key={link.href} className="flex items-center gap-1.5">
                                    {index > 0 ? <span aria-hidden="true">·</span> : null}
                                    <a
                                        href={link.href}
                                        target="_blank"
                                        rel="noopener"
                                        className="transition-colors hover:text-ink"
                                    >
                                        {t(link.labelKey)}
                                    </a>
                                </span>
                            ))}
                        </footer>
                    </div>
                </div>
            </main>
        </div>
    );
}
