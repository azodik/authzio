import { Plus } from 'lucide-react';
import { useState } from 'react';
import { useNavigate } from 'react-router';
import { useI18n } from '../../hooks/useI18n';
import { appPath, orgPath } from '../../lib/paths';
import { useWorkspace } from '../../workspace/WorkspaceContext';
import { CreateAppPanel } from './CreateAppPanel';
import { CreateOrgPanel } from './CreateOrgPanel';
import { MenuItem, SwitcherMenu } from './SwitcherMenu';

export function WorkspaceSwitchers() {
    const navigate = useNavigate();
    const {
        organizations,
        organization,
        applications,
        entitlements,
        setOrganizationId,
        setApplicationId,
        refresh,
    } = useWorkspace();
    const { t } = useI18n();

    const [creatingOrg, setCreatingOrg] = useState(false);
    const [creatingApp, setCreatingApp] = useState(false);
    const canCreateApp = entitlements?.can_create_application ?? true;

    return (
        <div className="space-y-4 border-b border-mist px-3 py-4">
            <div>
                <SwitcherMenu
                    label={t('console.switcher.organization')}
                    triggerLabel={organization?.name ?? ''}
                    emptyLabel={t('console.switcher.select_org')}
                >
                    {organizations.map((org) => (
                        <MenuItem
                            key={org.id}
                            active={organization?.id === org.id}
                            onSelect={() => {
                                setCreatingOrg(false);
                                setOrganizationId(org.id);
                                navigate(orgPath(org.id));
                            }}
                        >
                            {org.name}
                        </MenuItem>
                    ))}
                    <button
                        type="button"
                        onClick={(event) => {
                            event.stopPropagation();
                            setCreatingOrg(true);
                            setCreatingApp(false);
                        }}
                        className="flex w-full items-center gap-2 border-t border-mist px-3 py-2.5 text-left text-sm font-medium text-teal hover:bg-fog/80"
                    >
                        <Plus className="size-3.5" strokeWidth={2} />
                        {t('console.switcher.create_org')}
                    </button>
                </SwitcherMenu>
                {creatingOrg ? (
                    <CreateOrgPanel
                        onCancel={() => setCreatingOrg(false)}
                        onCreated={(org) => {
                            setCreatingOrg(false);
                            setOrganizationId(org.id);
                            void refresh().then(() => navigate(orgPath(org.id)));
                        }}
                    />
                ) : null}
            </div>

            <div>
                <SwitcherMenu
                    label={t('console.switcher.application')}
                    triggerLabel=""
                    emptyLabel={t('console.switcher.open_app')}
                >
                    {applications.map((app) => (
                        <MenuItem
                            key={app.id}
                            active={false}
                            onSelect={() => {
                                setCreatingApp(false);
                                setApplicationId(app.id);
                                if (organization) {
                                    navigate(appPath(organization.id, app.id));
                                }
                            }}
                        >
                            {app.name}
                        </MenuItem>
                    ))}
                    {applications.length === 0 ? (
                        <p className="px-3 py-2 text-xs text-ink-soft/65">
                            {t('console.switcher.no_apps')}
                        </p>
                    ) : null}
                    <button
                        type="button"
                        disabled={!organization || !canCreateApp}
                        onClick={(event) => {
                            event.stopPropagation();
                            if (!organization || !canCreateApp) {
                                return;
                            }
                            setCreatingApp(true);
                            setCreatingOrg(false);
                        }}
                        className="flex w-full items-center gap-2 border-t border-mist px-3 py-2.5 text-left text-sm font-medium text-teal hover:bg-fog/80 disabled:cursor-not-allowed disabled:text-ink-soft/35 disabled:hover:bg-transparent"
                    >
                        <Plus className="size-3.5" strokeWidth={2} />
                        {t('console.switcher.create_app')}
                    </button>
                </SwitcherMenu>
                {creatingApp && organization ? (
                    <CreateAppPanel
                        organizationId={organization.id}
                        onCancel={() => setCreatingApp(false)}
                        onCreated={(clientId) => {
                            setCreatingApp(false);
                            setApplicationId(clientId);
                            void refresh().then(() => navigate(appPath(organization.id, clientId)));
                        }}
                    />
                ) : null}
                {entitlements?.is_free ? (
                    <p className="mt-2 text-[11px] leading-snug text-ink-soft/60">
                        {t('console.switcher.free_limit', {
                            used: entitlements.application_count,
                            limit: entitlements.application_limit ?? 1,
                        })}
                        {!canCreateApp ? ` ${t('console.switcher.upgrade_add_more')}` : ''}
                    </p>
                ) : null}
            </div>
        </div>
    );
}
