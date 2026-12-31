import { useMemo } from 'react';
import { ACCOUNT_PATHS, appPath, orgPath } from '../lib/paths';
import { useWorkspace } from '../workspace/WorkspaceContext';

export function useWorkspacePaths() {
    const { organization, application } = useWorkspace();
    const orgId = organization?.id ?? null;
    const appId = application?.id ?? null;

    return useMemo(() => {
        const account = {
            organizations: ACCOUNT_PATHS.organizations,
            settings: ACCOUNT_PATHS.settings,
        };

        if (!orgId) {
            return {
                orgId: null as string | null,
                appId: null as string | null,
                overview: ACCOUNT_PATHS.organizations,
                applications: ACCOUNT_PATHS.organizations,
                members: ACCOUNT_PATHS.organizations,
                roles: ACCOUNT_PATHS.organizations,
                domains: ACCOUNT_PATHS.organizations,
                emailTemplates: ACCOUNT_PATHS.organizations,
                emailProvider: ACCOUNT_PATHS.organizations,
                socialProviders: ACCOUNT_PATHS.organizations,
                sso: ACCOUNT_PATHS.organizations,
                billing: ACCOUNT_PATHS.organizations,
                users: ACCOUNT_PATHS.organizations,
                auditLogs: ACCOUNT_PATHS.organizations,
                apiKeys: ACCOUNT_PATHS.organizations,
                usage: ACCOUNT_PATHS.organizations,
                serviceAccounts: ACCOUNT_PATHS.organizations,
                webhooks: ACCOUNT_PATHS.organizations,
                importExport: ACCOUNT_PATHS.organizations,
                ...account,
                appHome: (_id: string): string => ACCOUNT_PATHS.organizations,
                appOidc: (_id: string): string => ACCOUNT_PATHS.organizations,
                appUsers: (_id: string): string => ACCOUNT_PATHS.organizations,
                appUsage: (_id: string): string => ACCOUNT_PATHS.organizations,
                appAuditLogs: (_id: string): string => ACCOUNT_PATHS.organizations,
                appSso: (_id: string): string => ACCOUNT_PATHS.organizations,
                appSocialProviders: (_id: string): string => ACCOUNT_PATHS.organizations,
                appEmailTemplates: (_id: string): string => ACCOUNT_PATHS.organizations,
                appEmailProvider: (_id: string): string => ACCOUNT_PATHS.organizations,
                appApiKeys: (_id: string): string => ACCOUNT_PATHS.organizations,
                appWebhooks: (_id: string): string => ACCOUNT_PATHS.organizations,
                currentApp: null as string | null,
                currentAppOidc: null as string | null,
            };
        }

        return {
            orgId,
            appId,
            overview: orgPath(orgId),
            applications: orgPath(orgId, 'apps'),
            members: orgPath(orgId, 'members'),
            roles: orgPath(orgId, 'roles'),
            domains: orgPath(orgId, 'domains'),
            emailTemplates: orgPath(orgId, 'email-templates'),
            emailProvider: orgPath(orgId, 'email-provider'),
            socialProviders: orgPath(orgId, 'social-providers'),
            sso: orgPath(orgId, 'sso'),
            billing: orgPath(orgId, 'billing'),
            users: orgPath(orgId, 'users'),
            auditLogs: orgPath(orgId, 'audit-logs'),
            apiKeys: orgPath(orgId, 'api-keys'),
            usage: orgPath(orgId, 'usage'),
            serviceAccounts: orgPath(orgId, 'service-accounts'),
            webhooks: orgPath(orgId, 'webhooks'),
            importExport: orgPath(orgId, 'import-export'),
            ...account,
            appHome: (id: string): string => appPath(orgId, id),
            appOidc: (id: string): string => appPath(orgId, id, 'oidc'),
            appUsers: (id: string): string => appPath(orgId, id, 'users'),
            appUsage: (id: string): string => appPath(orgId, id, 'usage'),
            appAuditLogs: (id: string): string => appPath(orgId, id, 'audit-logs'),
            appSso: (id: string): string => appPath(orgId, id, 'sso'),
            appSocialProviders: (id: string): string => appPath(orgId, id, 'social-providers'),
            appEmailTemplates: (id: string): string => appPath(orgId, id, 'email-templates'),
            appEmailProvider: (id: string): string => appPath(orgId, id, 'email-provider'),
            appApiKeys: (id: string): string => appPath(orgId, id, 'api-keys'),
            appWebhooks: (id: string): string => appPath(orgId, id, 'webhooks'),
            currentApp: appId ? appPath(orgId, appId) : null,
            currentAppOidc: appId ? appPath(orgId, appId, 'oidc') : null,
        };
    }, [orgId, appId]);
}
