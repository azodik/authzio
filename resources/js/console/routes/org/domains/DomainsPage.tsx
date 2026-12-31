import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Globe, Plus } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Link } from 'react-router';
import { ConfirmDeleteDialog } from '@/components/ConfirmDeleteDialog';
import { EmptyState } from '@/components/EmptyState';
import { PageHeader } from '@/components/PageHeader';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useDemoPolicy } from '@/hooks/useDemoPolicy';
import { useI18n } from '@/hooks/useI18n';
import { useWorkspacePaths } from '@/hooks/useWorkspacePaths';
import { apiDelete, apiGet, apiPatch, apiPost, apiPut, type JsonValue } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';
import type { OrganizationDomain, PlanEntitlements } from '@/types';
import { DomainsList } from './components/DomainsList';

type DomainsResponse = {
    domains: OrganizationDomain[];
    root_domain: string;
    cname_target: string | null;
    cloudflare_saas: boolean;
    app_url: string | null;
    organization: { subdomain: string | null };
    entitlements: PlanEntitlements;
};

export function DomainsPage() {
    const organization = useActiveOrganization();
    const paths = useWorkspacePaths();
    const { t } = useI18n();
    const demo = useDemoPolicy();
    const domainsLocked = demo.isDenied('domain.mutate');
    const orgId = organization?.id;
    const queryClient = useQueryClient();
    const [subdomain, setSubdomain] = useState('');
    const [customHost, setCustomHost] = useState('');
    const [removeTarget, setRemoveTarget] = useState<OrganizationDomain | null>(null);
    const query = useQuery({
        queryKey: orgId ? queryKeys.org(orgId).domains() : ['org', 'domains', 'disabled'],
        enabled: Boolean(orgId),
        queryFn: () => apiGet<DomainsResponse>(orgApiPath(orgId!, 'domains')),
    });
    const refresh = () =>
        queryClient.invalidateQueries({ queryKey: queryKeys.org(orgId!).domains() });
    const mutation = useMutation({
        mutationFn: ({
            method,
            path,
            body,
        }: {
            method: 'post' | 'put' | 'patch' | 'delete';
            path: string;
            body?: JsonValue;
        }) => {
            const url = orgApiPath(orgId!, path);
            if (method === 'post') return apiPost(url, body);
            if (method === 'put') return apiPut(url, body);
            if (method === 'patch') return apiPatch(url, body);
            return apiDelete(url);
        },
        onSuccess: () => {
            void refresh();
            setRemoveTarget(null);
            toastSuccess(t('console.page.domains.update_success'));
        },
        onError: (error) => toastError(error, t('console.page.domains.update_failed')),
    });
    const data = query.data;
    const currentSubdomain = subdomain || data?.organization.subdomain || organization?.slug || '';

    function saveSubdomain(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        mutation.mutate({
            method: 'patch',
            path: '',
            body: { subdomain: currentSubdomain.trim() },
        });
    }
    function addCustom(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        mutation.mutate(
            {
                method: 'post',
                path: 'domains',
                body: { organization_id: orgId!, host: customHost.trim() },
            },
            { onSuccess: () => setCustomHost('') },
        );
    }
    if (!organization) {
        return (
            <EmptyState
                title={t('console.common.need_org_title')}
                description={t('console.page.domains.need_org_description')}
            />
        );
    }

    const canCustom = data?.entitlements.allows_custom_domains ?? false;
    return (
        <div>
            <PageHeader
                title={t('console.page.domains.title')}
                description={t('console.page.domains.description')}
            />
            {query.isError && (
                <p className="mb-4 text-sm text-danger" role="alert">
                    {t('console.page.domains.load_failed')}
                </p>
            )}
            {domainsLocked && (
                <p className="mb-4 rounded-xl border border-mist bg-fog px-4 py-3 text-sm text-ink-soft/70">
                    {t('console.page.domains.demo_locked')}
                </p>
            )}
            {!canCustom && !domainsLocked && (
                <p className="mb-4 rounded-xl border border-mist bg-fog px-4 py-3 text-sm text-ink-soft/70">
                    {t('console.page.domains.custom_required')}{' '}
                    <Link to={paths.billing} className="text-teal">
                        {t('console.common.upgrade')}
                    </Link>
                </p>
            )}
            <fieldset
                disabled={domainsLocked || mutation.isPending}
                className="min-w-0 border-0 p-0"
            >
                {data?.app_url && (
                    <div className="mb-6 flex gap-3 rounded-xl border border-mist bg-fog p-4">
                        <Globe className="size-4 text-teal" />
                        <div>
                            <p className="text-sm font-medium">
                                {t('console.page.domains.primary_host')}
                            </p>
                            <a href={data.app_url} className="font-mono text-sm text-teal">
                                {data.app_url}
                            </a>
                        </div>
                    </div>
                )}
                <section className="mb-10 rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
                    <h2 className="font-display font-semibold">
                        {t('console.page.domains.subdomain_heading')}
                    </h2>
                    <p className="mt-1 text-sm text-ink-soft/65">
                        {t('console.page.domains.subdomain_hint')}
                    </p>
                    <form
                        onSubmit={saveSubdomain}
                        className="mt-5 flex flex-col gap-3 sm:flex-row sm:items-end"
                    >
                        <label className="flex-1 text-sm">
                            <span className="mb-1.5 block font-medium">
                                {t('console.page.domains.subdomain_label')}
                            </span>
                            <div className="flex overflow-hidden rounded-lg border border-mist bg-paper transition-colors focus-within:border-teal focus-within:ring-2 focus-within:ring-teal/30">
                                <input
                                    name="subdomain"
                                    required
                                    value={currentSubdomain}
                                    onChange={(event) => setSubdomain(event.target.value)}
                                    className="min-w-0 flex-1 bg-transparent px-3 py-2.5 outline-none"
                                />
                                <span className="border-l border-mist px-3 py-2.5 text-ink-soft/60">
                                    .{data?.root_domain ?? ''}
                                </span>
                            </div>
                        </label>
                        <button
                            type="submit"
                            disabled={mutation.isPending}
                            className={cx(
                                btnPrimaryClass,
                                'px-4 py-2.5 text-sm font-semibold text-paper',
                            )}
                        >
                            {t('console.page.domains.save_subdomain')}
                        </button>
                    </form>
                </section>
                <section className="mb-10 rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
                    <h2 className="font-display font-semibold">
                        {t('console.page.domains.custom_heading')}
                    </h2>
                    <p className="mt-1 text-sm text-ink-soft/65">
                        {t('console.page.domains.custom_hint')}
                    </p>
                    {canCustom ? (
                        <form onSubmit={addCustom} className="mt-5 flex gap-3">
                            <input
                                name="customHost"
                                required
                                value={customHost}
                                onChange={(event) => setCustomHost(event.target.value)}
                                placeholder={t('console.page.domains.email_placeholder')}
                                className={cx(inputClass, 'flex-1 px-3 py-2.5')}
                            />
                            <button
                                type="submit"
                                disabled={mutation.isPending}
                                className={cx(
                                    btnPrimaryClass,
                                    'inline-flex items-center gap-2 px-4 text-paper',
                                )}
                            >
                                <Plus className="size-4" />
                                {t('console.page.domains.add')}
                            </button>
                        </form>
                    ) : (
                        <p className="mt-5 text-sm text-ink-soft/65">
                            {t('console.page.domains.upgrade_hint')}
                        </p>
                    )}
                </section>
                <DomainsList
                    domains={data?.domains ?? []}
                    isLoading={query.isLoading}
                    cnameTarget={data?.cname_target ?? null}
                    cloudflareSaas={data?.cloudflare_saas ?? false}
                    onVerify={(domain) =>
                        mutation.mutate({
                            method: 'post',
                            path: `domains/${domain.id}/verify`,
                        })
                    }
                    onRemove={setRemoveTarget}
                />
            </fieldset>

            <ConfirmDeleteDialog
                open={removeTarget !== null}
                title={t('console.page.domains.remove_title')}
                description={t('console.page.domains.remove_body', {
                    host: removeTarget?.host ?? '',
                })}
                confirmLabel={t('console.common.remove')}
                pending={mutation.isPending && mutation.variables?.method === 'delete'}
                onCancel={() => setRemoveTarget(null)}
                onConfirm={() => {
                    if (!removeTarget) {
                        return;
                    }
                    mutation.mutate({
                        method: 'delete',
                        path: `domains/${removeTarget.id}`,
                    });
                }}
            />
        </div>
    );
}
