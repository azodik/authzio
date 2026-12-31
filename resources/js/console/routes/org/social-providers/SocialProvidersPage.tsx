import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { type FormEvent, useEffect, useState } from 'react';
import { EmptyState } from '@/components/EmptyState';
import { PageHeader } from '@/components/PageHeader';
import { Skeleton } from '@/components/Skeleton';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { apiGet, apiPost } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { toastError, toastSuccess } from '@/lib/toast';
import type { SocialProviderKey } from '@/types';
import { SocialProviderCard } from './components/SocialProviderCard';
import type { ProviderDraft, SocialProviderRow } from './types';

export function SocialProvidersPage() {
    const organization = useActiveOrganization();
    const { t } = useI18n();
    const [copied, setCopied] = useState<string | null>(null);
    const [expanded, setExpanded] = useState<string | null>(null);
    const [drafts, setDrafts] = useState<Record<string, ProviderDraft>>({});

    const queryClient = useQueryClient();
    const providersQuery = useQuery({
        queryKey: organization
            ? queryKeys.org(organization.id).socialProviders()
            : ['org', 'social-providers', 'disabled'],
        enabled: Boolean(organization),
        queryFn: () =>
            apiGet<{ data: SocialProviderRow[] }>(orgApiPath(organization!.id, 'social-providers')),
    });
    const providers = providersQuery.data?.data ?? [];
    useEffect(() => {
        if (!providersQuery.data) return;
        const response = providersQuery.data;
        setDrafts(
            Object.fromEntries(
                response.data.map((provider) => [
                    provider.provider,
                    {
                        client_id: provider.client_id ?? '',
                        client_secret: '',
                        enabled: provider.enabled,
                    },
                ]),
            ),
        );
        setExpanded((current) => current ?? response.data.find((p) => p.enabled)?.provider ?? null);
    }, [providersQuery.data]);
    const saveProvider = useMutation({
        mutationFn: (payload: {
            provider: SocialProviderKey;
            client_id: string;
            client_secret: string | null;
            enabled: boolean;
        }) =>
            apiPost(orgApiPath(organization!.id, 'social-providers'), {
                organization_id: organization!.id,
                ...payload,
            }),
        onError: (error) => toastError(error, t('console.page.social.save_failed')),
    });

    async function copyCallback(url: string, provider: string): Promise<void> {
        try {
            await navigator.clipboard.writeText(url);
            setCopied(provider);
            window.setTimeout(() => setCopied(null), 2000);
        } catch {
            toastError(new Error(t('console.page.social.copy_failed')));
        }
    }

    async function onSave(
        event: FormEvent<HTMLFormElement>,
        provider: SocialProviderRow,
    ): Promise<void> {
        event.preventDefault();
        if (!organization) {
            return;
        }

        const draft = drafts[provider.provider];
        if (!draft) {
            return;
        }

        try {
            await saveProvider.mutateAsync({
                provider: provider.provider,
                client_id: draft.client_id.trim(),
                client_secret: draft.client_secret.trim() || null,
                enabled: draft.enabled,
            });
            toastSuccess(t('console.page.social.saved', { label: provider.label }));
            await queryClient.invalidateQueries({
                queryKey: queryKeys.org(organization.id).socialProviders(),
            });
        } catch {
            // Mutation reports the error.
        }
    }

    if (!organization) {
        return (
            <EmptyState
                title={t('console.common.need_org_title')}
                description={t('console.page.social.need_org_description')}
            />
        );
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.social.title')}
                description={t('console.page.social.description')}
            />

            {providersQuery.error && (
                <p className="mb-4 text-sm text-danger" role="alert">
                    {providersQuery.error.message || t('console.page.social.load_failed')}
                </p>
            )}

            <div className="grid gap-4 lg:grid-cols-2">
                {providersQuery.isLoading ? (
                    <>
                        <Skeleton className="h-28 rounded-xl" />
                        <Skeleton className="h-28 rounded-xl" />
                    </>
                ) : null}
                {providers.map((provider) => {
                    const draft = drafts[provider.provider] ?? {
                        client_id: '',
                        client_secret: '',
                        enabled: false,
                    };
                    return (
                        <SocialProviderCard
                            key={provider.provider}
                            provider={provider}
                            draft={draft}
                            expanded={expanded === provider.provider}
                            copied={copied === provider.provider}
                            saving={
                                saveProvider.isPending &&
                                saveProvider.variables?.provider === provider.provider
                            }
                            onToggle={() =>
                                setExpanded((current) =>
                                    current === provider.provider ? null : provider.provider,
                                )
                            }
                            onCopy={() => {
                                void copyCallback(provider.callback_url, provider.provider);
                            }}
                            onDraftChange={(patch) =>
                                setDrafts((current) => ({
                                    ...current,
                                    [provider.provider]: { ...draft, ...patch },
                                }))
                            }
                            onSave={(event) => {
                                void onSave(event, provider);
                            }}
                        />
                    );
                })}
            </div>
        </div>
    );
}
