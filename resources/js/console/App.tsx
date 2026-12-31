import { lazy, Suspense } from 'react';
import { Route, Routes } from 'react-router';
import { AuthProvider } from '@/auth/AuthContext';
import { RequireAuth } from '@/auth/RequireAuth';
import { ConsoleLayout } from '@/components/console-layout/ConsoleLayout';
import { useI18n } from '@/hooks/useI18n';
import { WorkspaceProvider } from '@/workspace/WorkspaceContext';
import { WorkspaceUrlSync } from '@/workspace/WorkspaceUrlSync';

const OnboardingPage = lazy(() =>
    import('@/routes/account/onboarding/OnboardingPage').then((m) => ({
        default: m.OnboardingPage,
    })),
);
const OrganizationsPage = lazy(() =>
    import('@/routes/account/organizations/OrganizationsPage').then((m) => ({
        default: m.OrganizationsPage,
    })),
);
const SettingsPage = lazy(() =>
    import('@/routes/account/settings/SettingsPage').then((m) => ({ default: m.SettingsPage })),
);
const WorkspaceHomeRedirect = lazy(() =>
    import('@/routes/account/workspace-home/WorkspaceHomeRedirect').then((m) => ({
        default: m.WorkspaceHomeRedirect,
    })),
);
const AcceptInvitePage = lazy(() =>
    import('@/routes/auth/accept-invite/AcceptInvitePage').then((m) => ({
        default: m.AcceptInvitePage,
    })),
);
const ForgotPasswordPage = lazy(() =>
    import('@/routes/auth/forgot-password/ForgotPasswordPage').then((m) => ({
        default: m.ForgotPasswordPage,
    })),
);
const LoginPage = lazy(() =>
    import('@/routes/auth/login/LoginPage').then((m) => ({ default: m.LoginPage })),
);
const MfaChallengePage = lazy(() =>
    import('@/routes/auth/mfa/MfaChallengePage').then((m) => ({ default: m.MfaChallengePage })),
);
const RegisterPage = lazy(() =>
    import('@/routes/auth/register/RegisterPage').then((m) => ({ default: m.RegisterPage })),
);
const ResetPasswordPage = lazy(() =>
    import('@/routes/auth/reset-password/ResetPasswordPage').then((m) => ({
        default: m.ResetPasswordPage,
    })),
);
const VerifyEmailPage = lazy(() =>
    import('@/routes/auth/verify-email/VerifyEmailPage').then((m) => ({
        default: m.VerifyEmailPage,
    })),
);
const NotFoundPage = lazy(() =>
    import('@/routes/NotFoundPage').then((m) => ({ default: m.NotFoundPage })),
);
const ApiKeysPage = lazy(() =>
    import('@/routes/org/api-keys/ApiKeysPage').then((m) => ({ default: m.ApiKeysPage })),
);
const ApplicationsPage = lazy(() =>
    import('@/routes/org/applications/ApplicationsPage').then((m) => ({
        default: m.ApplicationsPage,
    })),
);
const ApplicationDetailPage = lazy(() =>
    import('@/routes/org/applications/detail/ApplicationDetailPage').then((m) => ({
        default: m.ApplicationDetailPage,
    })),
);
const OidcPage = lazy(() =>
    import('@/routes/org/applications/oidc/OidcPage').then((m) => ({ default: m.OidcPage })),
);
const AuditLogsPage = lazy(() =>
    import('@/routes/org/audit-logs/AuditLogsPage').then((m) => ({ default: m.AuditLogsPage })),
);
const BillingPage = lazy(() =>
    import('@/routes/org/billing/BillingPage').then((m) => ({ default: m.BillingPage })),
);
const DomainsPage = lazy(() =>
    import('@/routes/org/domains/DomainsPage').then((m) => ({ default: m.DomainsPage })),
);
const EmailProviderPage = lazy(() =>
    import('@/routes/org/email-provider/EmailProviderPage').then((m) => ({
        default: m.EmailProviderPage,
    })),
);
const EmailTemplatesPage = lazy(() =>
    import('@/routes/org/email-templates/EmailTemplatesPage').then((m) => ({
        default: m.EmailTemplatesPage,
    })),
);
const MembersPage = lazy(() =>
    import('@/routes/org/members/MembersPage').then((m) => ({ default: m.MembersPage })),
);
const OverviewPage = lazy(() =>
    import('@/routes/org/overview/OverviewPage').then((m) => ({ default: m.OverviewPage })),
);
const RolesPage = lazy(() =>
    import('@/routes/org/roles/RolesPage').then((m) => ({ default: m.RolesPage })),
);
const SocialProvidersPage = lazy(() =>
    import('@/routes/org/social-providers/SocialProvidersPage').then((m) => ({
        default: m.SocialProvidersPage,
    })),
);
const SsoPage = lazy(() =>
    import('@/routes/org/sso/SsoPage').then((m) => ({ default: m.SsoPage })),
);
const UsersPage = lazy(() =>
    import('@/routes/org/users/UsersPage').then((m) => ({ default: m.UsersPage })),
);
const UsagePage = lazy(() =>
    import('@/routes/org/usage/UsagePage').then((m) => ({ default: m.UsagePage })),
);
const ServiceAccountsPage = lazy(() =>
    import('@/routes/org/service-accounts/ServiceAccountsPage').then((m) => ({
        default: m.ServiceAccountsPage,
    })),
);
const WebhooksPage = lazy(() =>
    import('@/routes/org/webhooks/WebhooksPage').then((m) => ({ default: m.WebhooksPage })),
);
const ImportExportPage = lazy(() =>
    import('@/routes/org/import-export/ImportExportPage').then((m) => ({
        default: m.ImportExportPage,
    })),
);

function RouteFallback() {
    const { t } = useI18n();
    return (
        <div
            className="grid min-h-screen place-items-center bg-paper text-sm text-ink-soft"
            role="status"
            aria-live="polite"
        >
            {t('console.common.loading')}
        </div>
    );
}

export function App() {
    return (
        <AuthProvider>
            <Suspense fallback={<RouteFallback />}>
                <Routes>
                    <Route path="/login" element={<LoginPage />} />
                    <Route path="/mfa" element={<MfaChallengePage />} />
                    <Route path="/register" element={<RegisterPage />} />
                    <Route path="/forgot-password" element={<ForgotPasswordPage />} />
                    <Route path="/reset-password" element={<ResetPasswordPage />} />
                    <Route path="/invites/:token" element={<AcceptInvitePage />} />
                    <Route path="/verify-email" element={<VerifyEmailPage />} />

                    <Route element={<RequireAuth />}>
                        <Route
                            element={
                                <WorkspaceProvider>
                                    <ConsoleLayout />
                                </WorkspaceProvider>
                            }
                        >
                            <Route index element={<WorkspaceHomeRedirect />} />
                            <Route path="onboarding" element={<OnboardingPage />} />
                            <Route path="organizations" element={<OrganizationsPage />} />
                            <Route path="settings" element={<SettingsPage />} />

                            <Route path="org/:orgId" element={<WorkspaceUrlSync />}>
                                <Route index element={<OverviewPage />} />
                                <Route path="apps" element={<ApplicationsPage />} />
                                <Route path="apps/:appId" element={<ApplicationDetailPage />} />
                                <Route path="apps/:appId/oidc" element={<OidcPage />} />
                                <Route path="apps/:appId/users" element={<UsersPage />} />
                                <Route path="apps/:appId/usage" element={<UsagePage />} />
                                <Route path="apps/:appId/audit-logs" element={<AuditLogsPage />} />
                                <Route path="apps/:appId/sso" element={<SsoPage />} />
                                <Route
                                    path="apps/:appId/social-providers"
                                    element={<SocialProvidersPage />}
                                />
                                <Route
                                    path="apps/:appId/email-templates"
                                    element={<EmailTemplatesPage />}
                                />
                                <Route
                                    path="apps/:appId/email-provider"
                                    element={<EmailProviderPage />}
                                />
                                <Route path="apps/:appId/api-keys" element={<ApiKeysPage />} />
                                <Route path="apps/:appId/webhooks" element={<WebhooksPage />} />
                                <Route path="members" element={<MembersPage />} />
                                <Route path="roles" element={<RolesPage />} />
                                <Route path="domains" element={<DomainsPage />} />
                                <Route path="email-templates" element={<EmailTemplatesPage />} />
                                <Route path="email-provider" element={<EmailProviderPage />} />
                                <Route path="social-providers" element={<SocialProvidersPage />} />
                                <Route path="sso" element={<SsoPage />} />
                                <Route path="billing" element={<BillingPage />} />
                                <Route path="users" element={<UsersPage />} />
                                <Route path="usage" element={<UsagePage />} />
                                <Route path="audit-logs" element={<AuditLogsPage />} />
                                <Route path="api-keys" element={<ApiKeysPage />} />
                                <Route path="service-accounts" element={<ServiceAccountsPage />} />
                                <Route path="webhooks" element={<WebhooksPage />} />
                                <Route path="import-export" element={<ImportExportPage />} />
                                <Route path="*" element={<NotFoundPage />} />
                            </Route>
                        </Route>
                    </Route>

                    <Route path="*" element={<NotFoundPage standalone />} />
                </Routes>
            </Suspense>
        </AuthProvider>
    );
}
