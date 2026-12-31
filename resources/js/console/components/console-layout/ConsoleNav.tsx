import type { LucideIcon } from 'lucide-react';
import {
    Activity,
    ArrowDownUp,
    ArrowLeft,
    Bot,
    Building2,
    CreditCard,
    FileText,
    Globe,
    KeyRound,
    LayoutDashboard,
    Mail,
    Send,
    Settings,
    Shield,
    UserPlus,
    Users,
    Webhook,
} from 'lucide-react';
import { Link, NavLink } from 'react-router';
import { useI18n } from '../../hooks/useI18n';
import { useWorkspacePaths } from '../../hooks/useWorkspacePaths';
import { ACCOUNT_PATHS, orgPath } from '../../lib/paths';
import { cx } from '../../lib/ui';
import { useWorkspace } from '../../workspace/WorkspaceContext';

export type NavItem = {
    to: string;
    label: string;
    icon: LucideIcon;
    end?: boolean;
    permission?: string;
};

export type AppMode = {
    orgId: string;
    appId: string;
    appName: string;
};

function navClassName(isActive: boolean): string {
    return cx(
        'relative flex min-h-10 items-center gap-2 rounded-lg px-2.5 py-2 text-[13px] transition-colors',
        isActive
            ? 'bg-fog font-medium text-ink before:absolute before:top-1/2 before:left-0 before:h-5 before:w-[3px] before:-translate-y-1/2 before:rounded-full before:bg-teal'
            : 'text-ink-soft/70 hover:bg-fog/70 hover:text-ink',
    );
}

export function NavSection({
    title,
    items,
    onNavigate,
}: {
    title: string;
    items: NavItem[];
    onNavigate?: () => void;
}) {
    if (items.length === 0) {
        return null;
    }

    return (
        <div className="px-3 pb-4">
            <p className="mb-1.5 px-2.5 text-[11px] font-semibold tracking-wider text-ink-soft/65 uppercase">
                {title}
            </p>
            <nav className="flex flex-col gap-1" aria-label={title}>
                {items.map((item) => (
                    <NavLink
                        key={`${item.to}:${item.label}`}
                        to={item.to}
                        end={item.end}
                        onClick={onNavigate}
                        className={({ isActive }) => navClassName(isActive)}
                    >
                        <item.icon className="size-4 shrink-0 opacity-80" strokeWidth={1.75} />
                        {item.label}
                    </NavLink>
                ))}
            </nav>
        </div>
    );
}

function filterByPermission(items: NavItem[], can: (permission: string) => boolean): NavItem[] {
    return items.filter((item) => item.permission === undefined || can(item.permission));
}

/** Always-visible account-level links. */
export function GlobalNav({ onNavigate }: { onNavigate?: () => void }) {
    const paths = useWorkspacePaths();
    const { t } = useI18n();

    return (
        <NavSection
            title={t('console.section.account')}
            items={[
                { to: paths.organizations, label: t('console.nav.organizations'), icon: Building2 },
                { to: paths.settings, label: t('console.nav.settings'), icon: Settings },
            ]}
            onNavigate={onNavigate}
        />
    );
}

/** Organization menus — only when an org is selected and we are not deep in an app. */
export function OrganizationNav({ onNavigate }: { onNavigate?: () => void }) {
    const paths = useWorkspacePaths();
    const { can } = useWorkspace();
    const { t } = useI18n();

    const people = filterByPermission(
        [
            {
                to: paths.members,
                label: t('console.nav.members'),
                icon: UserPlus,
                permission: 'members.read',
            },
            {
                to: paths.roles,
                label: t('console.nav.roles'),
                icon: Shield,
                permission: 'roles.read',
            },
            {
                to: paths.users,
                label: t('console.nav.users'),
                icon: Users,
                permission: 'end_users.read',
            },
        ],
        can,
    );

    const workspace = filterByPermission(
        [
            {
                to: paths.overview,
                label: t('console.nav.overview'),
                icon: LayoutDashboard,
                end: true,
            },
            {
                to: paths.usage,
                label: t('console.nav.usage'),
                icon: Activity,
                permission: 'usage.read',
            },
            {
                to: paths.applications,
                label: t('console.nav.applications'),
                icon: KeyRound,
                permission: 'applications.read',
            },
        ],
        can,
    );

    const configure = filterByPermission(
        [
            {
                to: paths.domains,
                label: t('console.nav.domains'),
                icon: Globe,
                permission: 'domains.read',
            },
            {
                to: paths.emailTemplates,
                label: t('console.nav.email_templates'),
                icon: Mail,
                permission: 'email_templates.read',
            },
            {
                to: paths.emailProvider,
                label: t('console.nav.email_provider'),
                icon: Send,
                permission: 'email_provider.read',
            },
            {
                to: paths.socialProviders,
                label: t('console.nav.social'),
                icon: Globe,
                permission: 'social_providers.read',
            },
            {
                to: paths.sso,
                label: t('console.nav.sso'),
                icon: Shield,
                permission: 'sso.read',
            },
            {
                to: paths.billing,
                label: t('console.nav.billing'),
                icon: CreditCard,
                permission: 'billing.read',
            },
            {
                to: paths.auditLogs,
                label: t('console.nav.audit'),
                icon: FileText,
                permission: 'audit_logs.read',
            },
            {
                to: paths.apiKeys,
                label: t('console.nav.api_keys'),
                icon: KeyRound,
                permission: 'settings.write',
            },
            {
                to: paths.serviceAccounts,
                label: t('console.nav.service_accounts'),
                icon: Bot,
                permission: 'settings.write',
            },
            {
                to: paths.webhooks,
                label: t('console.nav.webhooks'),
                icon: Webhook,
                permission: 'settings.write',
            },
            {
                to: paths.importExport,
                label: t('console.nav.import_export'),
                icon: ArrowDownUp,
                permission: 'settings.write',
            },
        ],
        can,
    );

    return (
        <>
            <NavSection
                title={t('console.section.organization')}
                items={workspace}
                onNavigate={onNavigate}
            />
            <NavSection
                title={t('console.section.people')}
                items={people}
                onNavigate={onNavigate}
            />
            <NavSection
                title={t('console.section.configure')}
                items={configure}
                onNavigate={onNavigate}
            />
        </>
    );
}

/** Application menus — when URL is /:orgId/:appId. */
export function ApplicationNav({
    orgId,
    appId,
    appName,
    onNavigate,
}: {
    orgId: string;
    appId: string;
    appName: string;
    onNavigate?: () => void;
}) {
    const paths = useWorkspacePaths();
    const { can } = useWorkspace();
    const { t } = useI18n();

    const appItems: NavItem[] = [
        {
            to: paths.appHome(appId),
            label: t('console.nav.app_settings'),
            icon: Settings,
            end: true,
        },
        ...(can('end_users.read')
            ? [
                  {
                      to: paths.appUsers(appId),
                      label: t('console.nav.users'),
                      icon: Users,
                  },
              ]
            : []),
        ...(can('usage.read')
            ? [
                  {
                      to: paths.appUsage(appId),
                      label: t('console.nav.usage'),
                      icon: Activity,
                  },
              ]
            : []),
        ...(can('audit_logs.read')
            ? [
                  {
                      to: paths.appAuditLogs(appId),
                      label: t('console.nav.audit'),
                      icon: FileText,
                  },
              ]
            : []),
        { to: paths.appOidc(appId), label: t('console.nav.oidc'), icon: Shield },
    ];

    const sharedItems: NavItem[] = filterByPermission(
        [
            {
                to: paths.appSso(appId),
                label: t('console.nav.sso'),
                icon: Globe,
                permission: 'sso.read',
            },
            {
                to: paths.appSocialProviders(appId),
                label: t('console.nav.social'),
                icon: Users,
                permission: 'social_providers.read',
            },
            {
                to: paths.appEmailTemplates(appId),
                label: t('console.nav.email_templates'),
                icon: Mail,
                permission: 'email_templates.read',
            },
            {
                to: paths.appApiKeys(appId),
                label: t('console.nav.api_keys'),
                icon: KeyRound,
                permission: 'settings.write',
            },
            {
                to: paths.appWebhooks(appId),
                label: t('console.nav.webhooks'),
                icon: Webhook,
                permission: 'settings.write',
            },
        ],
        can,
    );

    return (
        <div className="flex flex-col pb-4">
            <div className="border-b border-mist px-3 pb-3">
                <Link
                    to={orgPath(orgId)}
                    onClick={onNavigate}
                    className="flex items-center gap-1.5 rounded-lg px-2.5 py-2 text-[12px] font-medium text-ink-soft/65 transition-colors hover:text-teal"
                >
                    <ArrowLeft className="size-3.5" strokeWidth={2} />
                    {t('console.nav.back_org')}
                </Link>
            </div>

            <div className="px-3 pt-4 pb-2">
                <p className="mb-1 px-2.5 text-[11px] font-semibold tracking-wider text-ink-soft/65 uppercase">
                    {t('console.section.application')}
                </p>
                <p className="truncate px-2.5 text-sm font-semibold text-ink">{appName}</p>
            </div>

            <NavSection
                title={t('console.section.configure_app')}
                items={appItems}
                onNavigate={onNavigate}
            />
            <NavSection
                title={t('console.section.organization')}
                items={sharedItems}
                onNavigate={onNavigate}
            />
        </div>
    );
}

/** Organization menus — org context without an open app. */
export function OrganizationChrome({ onNavigate }: { onNavigate?: () => void }) {
    const { t } = useI18n();

    return (
        <div className="border-b border-mist px-3 py-3">
            <Link
                to={ACCOUNT_PATHS.organizations}
                onClick={onNavigate}
                className="flex w-full items-center gap-2 rounded-lg px-2.5 py-2.5 text-[13px] font-medium text-ink-soft/70 transition-colors hover:bg-fog/70 hover:text-teal"
            >
                <ArrowLeft className="size-4 shrink-0" strokeWidth={2} />
                {t('console.nav.back_account')}
            </Link>
        </div>
    );
}
