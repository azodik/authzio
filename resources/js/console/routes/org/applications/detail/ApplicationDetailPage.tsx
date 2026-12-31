import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import {
    ArrowLeft,
    Check,
    ExternalLink,
    Eye,
    FileText,
    KeyRound,
    Lock,
    LogIn,
    type LucideIcon,
    Mail,
    Settings,
    ShieldCheck,
} from 'lucide-react';
import { type FormEvent, useEffect, useState } from 'react';
import { Link, useParams } from 'react-router';
import { LoginBoxPreview } from '@/components/login-preview/LoginBoxPreview';
import { findLoginThemePreset } from '@/components/login-preview/themePresets';
import { Skeleton } from '@/components/Skeleton';
import { useI18n } from '@/hooks/useI18n';
import { useWorkspacePaths } from '@/hooks/useWorkspacePaths';
import { apiDelete, apiGet, apiPut, apiUpload } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, btnSecondaryClass, cx } from '@/lib/ui';
import type { SocialProviderKey } from '@/types';
import { useWorkspace } from '@/workspace/WorkspaceContext';
import { LoginSection } from './components/ApplicationSections';
import { AuthSection, EmailSection } from './components/AuthEmailSections';
import {
    type ApplicationDraft,
    type ApplicationResponse,
    applicationPayload,
    draftFromResponse,
    type SetApplicationDraft,
} from './components/applicationEditor';
import { PolicySection } from './components/PolicySections';

type Tab = 'login' | 'auth' | 'password' | 'security' | 'legal' | 'email' | 'settings';
const tabs: { id: Tab; labelKey: string; icon: LucideIcon }[] = [
    { id: 'login', labelKey: 'console.page.app_detail.tab_login', icon: LogIn },
    { id: 'auth', labelKey: 'console.page.app_detail.tab_auth', icon: ShieldCheck },
    { id: 'password', labelKey: 'console.page.app_detail.tab_password', icon: KeyRound },
    { id: 'security', labelKey: 'console.page.app_detail.tab_security', icon: Lock },
    { id: 'legal', labelKey: 'console.page.app_detail.tab_legal', icon: FileText },
    { id: 'email', labelKey: 'console.page.app_detail.tab_email', icon: Mail },
    { id: 'settings', labelKey: 'console.page.app_detail.tab_settings', icon: Settings },
];

export function ApplicationDetailPage() {
    const { orgId, appId } = useParams<{ orgId: string; appId: string }>();
    const { setApplicationId, organization } = useWorkspace();
    const paths = useWorkspacePaths();
    const { t } = useI18n();
    const resolvedOrgId = orgId ?? organization?.id;
    const queryClient = useQueryClient();
    const [tab, setTab] = useState<Tab>('login');
    const [draft, setDraft] = useState<ApplicationDraft | null>(null);
    const [selectedEmailId, setSelectedEmailId] = useState<string | null>(null);
    const query = useQuery({
        queryKey:
            resolvedOrgId && appId
                ? queryKeys.org(resolvedOrgId).application(appId)
                : ['application', 'disabled'],
        enabled: Boolean(resolvedOrgId && appId),
        queryFn: () =>
            apiGet<ApplicationResponse>(orgApiPath(resolvedOrgId!, `applications/${appId}`)),
    });
    const socialProvidersQuery = useQuery({
        queryKey: resolvedOrgId
            ? queryKeys.org(resolvedOrgId).socialProviders()
            : ['org', 'social-providers', 'disabled'],
        enabled: Boolean(resolvedOrgId),
        queryFn: () =>
            apiGet<{
                data: {
                    provider: SocialProviderKey;
                    label: string;
                    configured: boolean;
                    enabled: boolean;
                }[];
            }>(orgApiPath(resolvedOrgId!, 'social-providers')),
    });
    useEffect(() => {
        if (appId) setApplicationId(appId);
    }, [appId, setApplicationId]);
    useEffect(() => {
        if (!query.data) return;
        setDraft(draftFromResponse(query.data));
        setSelectedEmailId(query.data.email_templates[0]?.id ?? null);
    }, [query.data]);

    const save = useMutation({
        mutationFn: (next: ApplicationDraft) =>
            apiPut<{
                data: ApplicationResponse['data'];
                preview_url: string;
                demo_soft?: boolean;
            }>(orgApiPath(resolvedOrgId!, `applications/${appId}`), applicationPayload(next)),
        onSuccess: (response) => {
            queryClient.setQueryData<ApplicationResponse>(
                queryKeys.org(resolvedOrgId!).application(appId!),
                (current) =>
                    current
                        ? { ...current, data: response.data, preview_url: response.preview_url }
                        : current,
            );
            toastSuccess(
                response.demo_soft
                    ? t('console.demo_soft_saved')
                    : t('console.page.applications.saved'),
            );
        },
        onError: (error) => toastError(error, t('console.page.app_detail.save_failed')),
    });
    const logo = useMutation({
        mutationFn: async ({ action, file }: { action: 'upload' | 'remove'; file?: File }) => {
            const path = orgApiPath(resolvedOrgId!, `applications/${appId}/logo`);
            if (action === 'remove')
                return apiDelete<{ data: ApplicationResponse['data']; preview_url: string }>(path);
            const form = new FormData();
            form.append('logo', file!);
            return apiUpload<{ data: ApplicationResponse['data']; preview_url: string }>(
                path,
                form,
            );
        },
        onSuccess: (response) => {
            setDraft((current) =>
                current ? { ...current, logoUrl: response.data.logo_url ?? '' } : current,
            );
            void queryClient.invalidateQueries({
                queryKey: queryKeys.org(resolvedOrgId!).application(appId!),
            });
            toastSuccess(t('console.page.app_detail.logo_updated'));
        },
        onError: (error) => toastError(error, t('console.page.app_detail.logo_update_failed')),
    });
    const backgroundImage = useMutation({
        mutationFn: async ({ action, file }: { action: 'upload' | 'remove'; file?: File }) => {
            const path = orgApiPath(resolvedOrgId!, `applications/${appId}/background-image`);
            if (action === 'remove')
                return apiDelete<{ data: ApplicationResponse['data']; preview_url: string }>(path);
            const form = new FormData();
            form.append('background_image', file!);
            return apiUpload<{ data: ApplicationResponse['data']; preview_url: string }>(
                path,
                form,
            );
        },
        onSuccess: (response) => {
            setDraft((current) =>
                current
                    ? {
                          ...current,
                          backgroundImageUrl: response.data.login_background_image_url ?? '',
                      }
                    : current,
            );
            void queryClient.invalidateQueries({
                queryKey: queryKeys.org(resolvedOrgId!).application(appId!),
            });
            toastSuccess(t('console.page.app_detail.background_updated'));
        },
        onError: (error) =>
            toastError(error, t('console.page.app_detail.background_update_failed')),
    });
    function submit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        if (draft) save.mutate(draft);
    }
    if (query.isPending || !draft)
        return (
            <div className="space-y-4">
                <Skeleton className="h-8 w-64" />
                <Skeleton className="h-10 w-full max-w-lg" />
                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(360px,480px)]">
                    <Skeleton className="h-80 rounded-xl" />
                    <Skeleton className="h-80 rounded-xl" />
                </div>
            </div>
        );
    if (query.isError || !query.data)
        return <p className="text-sm text-danger">{t('console.page.app_detail.load_failed')}</p>;
    const {
        data: client,
        entitlements,
        preview_url: previewUrl,
        email_templates: templates,
    } = query.data;
    const updateDraft: SetApplicationDraft = (value) => {
        setDraft((current) => {
            if (current === null) return current;
            return typeof value === 'function' ? value(current) : value;
        });
    };
    const socialProviders = (socialProvidersQuery.data?.data ?? [])
        .filter(
            (provider) =>
                provider.enabled &&
                provider.configured &&
                draft.loginMethods[provider.provider] === true,
        )
        .map(({ provider, label }) => ({ provider, label }));

    const presetLabel = findLoginThemePreset(draft.loginThemePreset).label;
    const appInitial = (draft.name || client.name).trim().charAt(0).toUpperCase() || 'A';
    const logoUrl = draft.logoUrl || client.logo_url || '';

    return (
        <div className="pb-10">
            <Link
                to={paths.applications}
                className="mb-4 inline-flex items-center gap-1.5 text-sm text-ink-soft/65 transition-colors hover:text-ink"
            >
                <ArrowLeft className="size-4" />
                {t('console.nav.applications')}
            </Link>

            <section className="relative overflow-hidden rounded-2xl border border-mist bg-paper-elevated p-6 shadow-card sm:p-7">
                <div
                    className="pointer-events-none absolute -top-28 right-0 size-72 rounded-full bg-teal/5 blur-3xl"
                    aria-hidden="true"
                />
                <div className="relative flex flex-wrap items-start justify-between gap-6">
                    <div className="flex min-w-0 items-start gap-4">
                        <div className="grid size-14 shrink-0 place-items-center overflow-hidden rounded-2xl border border-mist bg-fog shadow-sm">
                            {logoUrl ? (
                                <img src={logoUrl} alt="" className="size-full object-contain" />
                            ) : (
                                <span className="font-display text-xl font-bold text-teal">
                                    {appInitial}
                                </span>
                            )}
                        </div>
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="font-display text-2xl font-bold tracking-tight text-ink sm:text-[1.75rem]">
                                    {client.name}
                                </h1>
                                <span className="rounded-full border border-teal/25 bg-teal/10 px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wide text-teal">
                                    {client.application_type.toUpperCase()}
                                </span>
                            </div>
                            <p className="mt-1.5 max-w-2xl text-sm leading-relaxed text-ink-soft/70">
                                {t('console.page.app_detail.description', {
                                    type: client.application_type.toUpperCase(),
                                })}
                            </p>
                            <div className="mt-3 flex flex-wrap items-center gap-2 text-xs text-ink-soft/60">
                                <span className="inline-flex items-center gap-1.5 rounded-full border border-mist bg-fog px-2.5 py-1">
                                    <span
                                        className="size-1.5 rounded-full bg-success"
                                        aria-hidden="true"
                                    />
                                    {t('console.page.app_detail.live_preview')}
                                </span>
                                <span className="inline-flex items-center gap-1.5 rounded-full border border-mist bg-fog px-2.5 py-1">
                                    {presetLabel} · {t(`console.theme.${draft.loginTheme}`)}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div className="flex flex-col items-end gap-3">
                        {previewUrl ? (
                            <a
                                href={previewUrl}
                                target="_blank"
                                rel="noreferrer"
                                className={cx(
                                    btnSecondaryClass,
                                    'inline-flex items-center gap-2 px-3.5 py-2 text-sm text-ink',
                                )}
                            >
                                <ExternalLink className="size-4" />
                                {t('console.page.app_detail.full_page_preview')}
                            </a>
                        ) : null}
                    </div>
                </div>
            </section>
            {entitlements.is_free && (
                <p className="mt-4 rounded-xl border border-mist bg-fog px-4 py-3 text-sm">
                    {t('console.page.app_detail.free_plan_notice')}
                </p>
            )}
            <div className="my-6 flex gap-1 overflow-x-auto rounded-2xl border border-mist bg-paper-elevated p-1.5 shadow-card">
                {tabs.map((item) => {
                    const Icon = item.icon;
                    return (
                        <button
                            type="button"
                            key={item.id}
                            onClick={() => setTab(item.id)}
                            className={cx(
                                'inline-flex shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-sm transition-colors',
                                tab === item.id
                                    ? 'bg-teal/10 font-semibold text-teal shadow-sm'
                                    : 'text-ink-soft/65 hover:bg-fog hover:text-ink',
                            )}
                        >
                            <Icon className="size-4" strokeWidth={1.75} />
                            {t(item.labelKey)}
                        </button>
                    );
                })}
            </div>
            <form
                onSubmit={submit}
                className="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(380px,480px)]"
            >
                <div className="space-y-6">
                    {tab === 'login' && (
                        <LoginSection
                            draft={draft}
                            setDraft={updateDraft}
                            uploading={logo.isPending}
                            onUpload={(file) => logo.mutate({ action: 'upload', file })}
                            onRemove={() => logo.mutate({ action: 'remove' })}
                            uploadingBackground={backgroundImage.isPending}
                            onUploadBackground={(file) =>
                                backgroundImage.mutate({ action: 'upload', file })
                            }
                            onRemoveBackground={() => backgroundImage.mutate({ action: 'remove' })}
                        />
                    )}
                    {tab === 'auth' && (
                        <AuthSection
                            draft={draft}
                            setDraft={updateDraft}
                            socialPath={paths.socialProviders}
                        />
                    )}
                    {(['password', 'security', 'legal', 'settings'] as const).includes(
                        tab as 'password' | 'security' | 'legal' | 'settings',
                    ) && (
                        <PolicySection
                            kind={tab as 'password' | 'security' | 'legal' | 'settings'}
                            draft={draft}
                            setDraft={updateDraft}
                        />
                    )}
                    {tab === 'email' && (
                        <EmailSection
                            templates={templates}
                            selectedId={selectedEmailId}
                            onSelect={setSelectedEmailId}
                            emailPath={paths.emailTemplates}
                        />
                    )}
                    <div className="sticky bottom-4 z-10 flex justify-end rounded-2xl border border-mist bg-paper-elevated/95 p-3 shadow-overlay backdrop-blur">
                        <button
                            type="submit"
                            disabled={save.isPending}
                            className={cx(
                                btnPrimaryClass,
                                'inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-paper',
                            )}
                        >
                            <Check className="size-4" />
                            {save.isPending
                                ? t('console.common.saving')
                                : t('console.common.save_changes')}
                        </button>
                    </div>
                </div>
                <aside className="xl:sticky xl:top-6 xl:self-start">
                    <div className="overflow-hidden rounded-2xl border border-mist bg-paper-elevated shadow-card">
                        <div className="flex items-center justify-between gap-3 border-b border-mist px-4 py-3">
                            <div className="flex items-center gap-2">
                                <span className="grid size-7 place-items-center rounded-lg bg-teal/10 text-teal">
                                    <Eye className="size-3.5" />
                                </span>
                                <p className="text-xs font-semibold uppercase tracking-wide text-ink-soft/70">
                                    {t('console.page.app_detail.live_preview')}
                                </p>
                            </div>
                            <div className="flex items-center gap-1.5" aria-hidden="true">
                                <span className="size-2 rounded-full bg-mist" />
                                <span className="size-2 rounded-full bg-mist" />
                                <span className="size-2 rounded-full bg-mist" />
                            </div>
                        </div>
                        <div className="bg-fog/50 p-3">
                            <div className="overflow-x-auto rounded-xl border border-mist bg-paper shadow-sm">
                                <LoginBoxPreview
                                    appName={draft.name || client.name}
                                    logoUrl={draft.logoUrl}
                                    primaryColor={draft.primaryColor}
                                    backgroundColor={draft.backgroundColor}
                                    backgroundImageUrl={draft.backgroundImageUrl}
                                    headline={draft.headline}
                                    description={draft.loginDescription}
                                    buttonLabel={draft.buttonLabel}
                                    showSignupLink={draft.showSignupLink}
                                    showForgotPasswordLink={draft.showForgotPasswordLink}
                                    loginLayout={draft.loginLayout}
                                    loginTheme={draft.loginTheme}
                                    loginThemePreset={draft.loginThemePreset}
                                    termsUrl={draft.termsUrl}
                                    privacyUrl={draft.privacyUrl}
                                    requireLegalAccept={draft.requireLegalAccept}
                                    passwordPolicy={draft.passwordPolicy}
                                    securityPolicy={draft.securityPolicy}
                                    loginMethods={draft.loginMethods}
                                    socialProviders={socialProviders}
                                    themeTokens={draft.loginThemeTokens}
                                />
                            </div>
                        </div>
                    </div>
                </aside>
            </form>
        </div>
    );
}
