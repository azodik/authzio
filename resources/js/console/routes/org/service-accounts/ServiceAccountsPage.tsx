import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { EmptyState } from '@/components/EmptyState';
import { PageHeader } from '@/components/PageHeader';
import { SkeletonRows } from '@/components/Skeleton';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { apiDelete, apiGet, apiPost } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, btnSecondaryClass, cardClass, cx, inputClass } from '@/lib/ui';

type ServiceAccount = {
    id: string;
    name: string;
    description: string | null;
    is_active: boolean;
    active_tokens_count: number;
};

type Token = {
    id: string;
    name: string;
    token_prefix: string | null;
    scopes: string[];
    last_used_at: string | null;
    expires_at: string | null;
    revoked_at: string | null;
    is_active: boolean;
};

export function ServiceAccountsPage() {
    const organization = useActiveOrganization();
    const { t } = useI18n();
    const queryClient = useQueryClient();
    const orgId = organization?.id ?? '';
    const [name, setName] = useState('');
    const [description, setDescription] = useState('');
    const [tokenAccount, setTokenAccount] = useState<ServiceAccount | null>(null);
    const [tokenName, setTokenName] = useState('');
    const [scopes, setScopes] = useState<string[]>(['end_users.read']);
    const [newToken, setNewToken] = useState<{ token: string; name: string } | null>(null);

    const query = useQuery({
        queryKey: ['org', orgId, 'service-accounts'],
        enabled: Boolean(orgId),
        queryFn: () =>
            apiGet<{ data: ServiceAccount[]; scopes: string[] }>(
                orgApiPath(orgId, 'service-accounts'),
            ),
    });
    const tokensQuery = useQuery({
        queryKey: ['org', orgId, 'service-accounts', tokenAccount?.id, 'tokens'],
        enabled: Boolean(orgId && tokenAccount),
        queryFn: () =>
            apiGet<{ data: Token[] }>(
                orgApiPath(orgId, `service-accounts/${tokenAccount?.id}/tokens`),
            ),
    });

    if (!organization) {
        return (
            <EmptyState
                title={t('console.common.need_org_title')}
                description={t('console.page.service_accounts.need_org')}
            />
        );
    }

    const invalidate = () =>
        void queryClient.invalidateQueries({
            queryKey: ['org', orgId, 'service-accounts'],
        });

    async function createAccount(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        try {
            await apiPost(orgApiPath(orgId, 'service-accounts'), { name, description });
            setName('');
            setDescription('');
            invalidate();
            toastSuccess(t('console.page.service_accounts.created'));
        } catch (error) {
            toastError(error, t('console.page.service_accounts.create_failed'));
        }
    }

    async function createToken(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!tokenAccount) return;
        try {
            const response = await apiPost<{ token: string; data: Token }>(
                orgApiPath(orgId, `service-accounts/${tokenAccount.id}/tokens`),
                { name: tokenName, scopes },
            );
            setNewToken({ token: response.token, name: tokenName });
            setTokenName('');
            void tokensQuery.refetch();
        } catch (error) {
            toastError(error, t('console.page.service_accounts.token_create_failed'));
        }
    }

    async function revokeToken(id: string) {
        if (!tokenAccount) return;
        try {
            await apiDelete(orgApiPath(orgId, `service-accounts/${tokenAccount.id}/tokens/${id}`));
            void tokensQuery.refetch();
            toastSuccess(t('console.page.service_accounts.token_revoked'));
        } catch (error) {
            toastError(error, t('console.page.service_accounts.token_revoke_failed'));
        }
    }

    async function removeAccount(id: string) {
        try {
            await apiDelete(orgApiPath(orgId, `service-accounts/${id}`));
            if (tokenAccount?.id === id) setTokenAccount(null);
            invalidate();
            toastSuccess(t('console.page.service_accounts.deleted'));
        } catch (error) {
            toastError(error, t('console.page.service_accounts.delete_failed'));
        }
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.service_accounts.title')}
                description={t('console.page.service_accounts.description')}
            />
            {newToken ? (
                <div className="mb-4 rounded-xl border border-teal/30 bg-teal/5 p-4 text-sm">
                    <p className="font-medium text-ink">
                        {t('console.page.service_accounts.token_for', { name: newToken.name })}
                    </p>
                    <code className="mt-2 block overflow-x-auto rounded-lg bg-paper p-2 text-xs">
                        {newToken.token}
                    </code>
                </div>
            ) : null}
            <form
                onSubmit={(event) => void createAccount(event)}
                className={cx(cardClass, 'mb-6 grid gap-3 sm:grid-cols-[1fr_1.5fr_auto]')}
            >
                <input
                    required
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    placeholder={t('console.page.service_accounts.name_placeholder')}
                    className={cx(inputClass, 'px-3 py-2.5')}
                />
                <input
                    value={description}
                    onChange={(event) => setDescription(event.target.value)}
                    placeholder={t('console.page.service_accounts.description_placeholder')}
                    className={cx(inputClass, 'px-3 py-2.5')}
                />
                <button
                    type="submit"
                    className={cx(
                        btnPrimaryClass,
                        'inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm',
                    )}
                >
                    <Plus className="size-4" /> {t('console.page.service_accounts.create_account')}
                </button>
            </form>
            {query.isLoading ? <SkeletonRows rows={4} /> : null}
            {query.error ? (
                <p className="mb-4 text-sm text-danger">
                    {t('console.page.service_accounts.load_failed')}
                </p>
            ) : null}
            {!query.isLoading && (query.data?.data.length ?? 0) === 0 ? (
                <EmptyState
                    title={t('console.page.service_accounts.empty_title')}
                    description={t('console.page.service_accounts.empty_description')}
                />
            ) : (
                <div className="space-y-4">
                    {(query.data?.data ?? []).map((account) => (
                        <div key={account.id} className={cx(cardClass, 'p-4')}>
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p className="font-medium text-ink">{account.name}</p>
                                    <p className="text-xs text-ink-soft/65">
                                        {account.description ||
                                            t('console.page.service_accounts.default_description')}
                                    </p>
                                </div>
                                <div className="flex items-center gap-2">
                                    <button
                                        type="button"
                                        className={cx(btnSecondaryClass, 'px-3 py-1.5 text-xs')}
                                        onClick={() => {
                                            setTokenAccount(account);
                                            setNewToken(null);
                                        }}
                                    >
                                        {t('console.page.service_accounts.manage_tokens')}
                                    </button>
                                    <button
                                        type="button"
                                        className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/60 hover:bg-danger/10 hover:text-danger"
                                        onClick={() => void removeAccount(account.id)}
                                        aria-label={t('console.page.service_accounts.delete_aria', {
                                            name: account.name,
                                        })}
                                    >
                                        <Trash2 className="size-4" />
                                    </button>
                                </div>
                            </div>
                            {tokenAccount?.id === account.id ? (
                                <div className="mt-4 border-t border-mist pt-4">
                                    <form
                                        onSubmit={(event) => void createToken(event)}
                                        className="grid gap-3 sm:grid-cols-[1fr_auto]"
                                    >
                                        <input
                                            required
                                            value={tokenName}
                                            onChange={(event) => setTokenName(event.target.value)}
                                            placeholder={t(
                                                'console.page.service_accounts.token_name',
                                            )}
                                            className={cx(inputClass, 'px-3 py-2')}
                                        />
                                        <button
                                            type="submit"
                                            className={cx(btnPrimaryClass, 'px-4 py-2 text-xs')}
                                        >
                                            {t('console.page.service_accounts.create_token')}
                                        </button>
                                        <div className="sm:col-span-2">
                                            <p className="mb-1.5 text-xs font-medium text-ink">
                                                {t('console.page.service_accounts.scopes')}
                                            </p>
                                            <div className="flex flex-wrap gap-2">
                                                {(query.data?.scopes ?? []).map((scope) => (
                                                    <label
                                                        key={scope}
                                                        className="inline-flex items-center gap-1.5 rounded-full border border-mist bg-fog px-2.5 py-1 text-xs"
                                                    >
                                                        <input
                                                            type="checkbox"
                                                            checked={scopes.includes(scope)}
                                                            onChange={(event) =>
                                                                setScopes((current) =>
                                                                    event.target.checked
                                                                        ? [...current, scope]
                                                                        : current.filter(
                                                                              (item) =>
                                                                                  item !== scope,
                                                                          ),
                                                                )
                                                            }
                                                        />
                                                        {scope}
                                                    </label>
                                                ))}
                                            </div>
                                        </div>
                                    </form>
                                    <div className="mt-4 space-y-2">
                                        {(tokensQuery.data?.data ?? []).map((token) => (
                                            <div
                                                key={token.id}
                                                className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-mist bg-fog/40 px-3 py-2 text-xs"
                                            >
                                                <span>
                                                    {token.name} · {token.scopes.join(', ')}
                                                </span>
                                                <span className="flex items-center gap-2 text-ink-soft/60">
                                                    {token.is_active
                                                        ? t('console.page.email_provider.active')
                                                        : t(
                                                              'console.page.service_accounts.revoked',
                                                          )}
                                                    {token.is_active ? (
                                                        <button
                                                            type="button"
                                                            className="text-danger"
                                                            onClick={() =>
                                                                void revokeToken(token.id)
                                                            }
                                                        >
                                                            {t('console.common.revoke')}
                                                        </button>
                                                    ) : null}
                                                </span>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                            ) : null}
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
