import { useMutation, useQueryClient } from '@tanstack/react-query';
import { KeyRound, RefreshCw } from 'lucide-react';
import { type FormEvent, useMemo, useState } from 'react';
import { Link } from 'react-router';
import { DateRangePicker } from '@/components/DateRangePicker';
import { ListPagination, ListSearchInput } from '@/components/ListControls';
import { useViewMode, ViewModeToggle } from '@/components/ViewModeToggle';
import { useI18n } from '@/hooks/useI18n';
import { useWorkspacePaths } from '@/hooks/useWorkspacePaths';
import { apiPost } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';
import type { OidcSettings } from '@/types';

export function OidcSigningKeysSection({
    organizationId,
    activeAppId,
    settings,
}: {
    organizationId: string;
    activeAppId: string;
    settings: OidcSettings;
}) {
    const paths = useWorkspacePaths();
    const { t } = useI18n();
    const queryClient = useQueryClient();
    const [privateKey, setPrivateKey] = useState('');
    const [kid, setKid] = useState('');
    const [viewMode, setViewMode] = useViewMode('console.oidc.keys.view');
    const [query, setQuery] = useState('');
    const [page, setPage] = useState(1);
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');
    const filteredKeys = useMemo(() => {
        const needle = query.trim().toLowerCase();
        if (needle === '') {
            return settings.keys;
        }
        return settings.keys.filter((key) => {
            const matchesQuery =
                `${key.kid} ${key.alg} ${key.is_active ? 'active' : 'rotated'} ${key.is_custom ? 'custom' : 'managed'}`
                    .toLowerCase()
                    .includes(needle);
            const created = key.created_at?.slice(0, 10) ?? '';
            const matchesFrom = dateFrom === '' || (created !== '' && created >= dateFrom);
            const matchesTo = dateTo === '' || (created !== '' && created <= dateTo);
            return matchesQuery && matchesFrom && matchesTo;
        });
    }, [settings.keys, query, dateFrom, dateTo]);
    const pageSize = 6;
    const totalPages = Math.max(1, Math.ceil(filteredKeys.length / pageSize));
    const currentPage = Math.min(page, totalPages);
    const visibleKeys = filteredKeys.slice((currentPage - 1) * pageSize, currentPage * pageSize);
    const canImport = settings.entitlements.allows_custom_jwks ?? false;

    const generateKey = useMutation({
        mutationFn: () =>
            apiPost<{ message: string; keys: OidcSettings['keys'] }>(
                orgApiPath(organizationId, 'signing-keys'),
                {},
            ),
        onSuccess: (response) => toastSuccess(response.message),
        onError: (error) => toastError(error, t('console.page.oidc.generate_failed')),
    });
    const importKey = useMutation({
        mutationFn: (payload: { private_key: string; kid: string | null }) =>
            apiPost<{ message: string }>(orgApiPath(organizationId, 'signing-keys'), payload),
        onSuccess: (response) => toastSuccess(response.message),
        onError: (error) => toastError(error, t('console.page.oidc.import_failed')),
    });

    async function onGenerate(): Promise<void> {
        try {
            await generateKey.mutateAsync();
            await queryClient.invalidateQueries({
                queryKey: queryKeys.org(organizationId).oidc(activeAppId),
            });
        } catch {
            // Mutation reports the error.
        }
    }

    async function onImport(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        try {
            await importKey.mutateAsync({
                private_key: privateKey,
                kid: kid.trim() || null,
            });
            setPrivateKey('');
            setKid('');
            await queryClient.invalidateQueries({
                queryKey: queryKeys.org(organizationId).oidc(activeAppId),
            });
        } catch {
            // Mutation reports the error.
        }
    }

    return (
        <>
            <section className="mt-8 rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 className="font-display text-lg font-semibold text-ink">
                            {t('console.page.oidc.signing_keys_title')}
                        </h2>
                        <p className="mt-1 text-sm text-ink-soft/65">
                            {t('console.page.oidc.signing_keys_description')}
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <ViewModeToggle value={viewMode} onChange={setViewMode} />
                        <button
                            type="button"
                            disabled={generateKey.isPending}
                            onClick={() => {
                                void onGenerate();
                            }}
                            className={cx(
                                btnPrimaryClass,
                                'inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium text-paper',
                            )}
                        >
                            <RefreshCw className="size-4" strokeWidth={1.75} />
                            {t('console.page.oidc.rotate_generate')}
                        </button>
                    </div>
                </div>

                <div className="mt-4 flex flex-wrap items-center gap-2">
                    <ListSearchInput
                        value={query}
                        onChange={(value) => {
                            setQuery(value);
                            setPage(1);
                        }}
                        placeholder={t('console.page.oidc.search_placeholder')}
                        className="min-w-[220px] flex-1"
                    />
                    <DateRangePicker
                        from={dateFrom}
                        to={dateTo}
                        onChange={(from, to) => {
                            setDateFrom(from);
                            setDateTo(to);
                            setPage(1);
                        }}
                        ariaLabel={t('console.common.date_range')}
                        className="w-full sm:w-56"
                    />
                </div>

                {viewMode === 'table' ? (
                    <div className="mt-5 overflow-x-auto rounded-xl border border-mist">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-mist bg-fog/60 text-xs uppercase tracking-wide text-ink-soft/70">
                                <tr>
                                    <th className="px-4 py-3 font-medium">
                                        {t('console.page.oidc.kid')}
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        {t('console.page.oidc.alg')}
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        {t('console.common.status')}
                                    </th>
                                    <th className="px-4 py-3 font-medium">
                                        {t('console.page.oidc.source')}
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-mist">
                                {visibleKeys.map((key) => (
                                    <tr key={key.id} className="transition-colors hover:bg-fog/40">
                                        <td className="px-4 py-3 font-mono text-xs text-ink">
                                            {key.kid}
                                        </td>
                                        <td className="px-4 py-3 text-ink-soft/70">{key.alg}</td>
                                        <td className="px-4 py-3">
                                            {key.is_active ? (
                                                <span className="text-teal">
                                                    {t('console.page.email_provider.active')}
                                                </span>
                                            ) : (
                                                <span className="text-ink-soft/65">
                                                    {t('console.page.oidc.rotated')}
                                                </span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3 text-ink-soft/70">
                                            {key.is_custom
                                                ? t('console.page.oidc.custom_import')
                                                : t('console.page.oidc.managed')}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                ) : (
                    <div className="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        {visibleKeys.map((key) => (
                            <article
                                key={key.id}
                                className="flex flex-col rounded-xl border border-mist bg-paper p-4"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <p className="min-w-0 break-all font-mono text-xs text-ink">
                                        {key.kid}
                                    </p>
                                    <span
                                        className={cx(
                                            'shrink-0 text-xs font-medium',
                                            key.is_active ? 'text-teal' : 'text-ink-soft/65',
                                        )}
                                    >
                                        {key.is_active
                                            ? t('console.page.email_provider.active')
                                            : t('console.page.oidc.rotated')}
                                    </span>
                                </div>
                                <dl className="mt-3 grid grid-cols-2 gap-2 text-xs">
                                    <div>
                                        <dt className="text-ink-soft/55">
                                            {t('console.page.oidc.alg')}
                                        </dt>
                                        <dd className="mt-0.5 font-medium text-ink">{key.alg}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-ink-soft/55">
                                            {t('console.page.oidc.source')}
                                        </dt>
                                        <dd className="mt-0.5 font-medium text-ink">
                                            {key.is_custom
                                                ? t('console.page.oidc.custom_import')
                                                : t('console.page.oidc.managed')}
                                        </dd>
                                    </div>
                                </dl>
                            </article>
                        ))}
                    </div>
                )}

                <ListPagination page={currentPage} totalPages={totalPages} onPageChange={setPage} />
            </section>

            <section className="mt-8 rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
                <div className="flex items-center gap-2">
                    <KeyRound className="size-4 text-teal" strokeWidth={1.75} />
                    <h2 className="font-display text-lg font-semibold text-ink">
                        {t('console.page.oidc.import_title')}
                    </h2>
                </div>
                {canImport ? (
                    <form onSubmit={onImport} className="mt-5 space-y-4">
                        <label className="block text-sm">
                            <span className="mb-1.5 block font-medium text-ink">
                                {t('console.page.oidc.optional_kid')}
                            </span>
                            <input
                                name="kid"
                                value={kid}
                                onChange={(event) => setKid(event.target.value)}
                                placeholder="my-key-1"
                                className={cx(inputClass, 'w-full px-3 py-2.5')}
                            />
                        </label>
                        <label className="block text-sm">
                            <span className="mb-1.5 block font-medium text-ink">
                                {t('console.page.oidc.rsa_key')}
                            </span>
                            <textarea
                                name="privateKey"
                                required
                                rows={10}
                                value={privateKey}
                                onChange={(event) => setPrivateKey(event.target.value)}
                                placeholder="-----BEGIN PRIVATE KEY-----&#10;…&#10;-----END PRIVATE KEY-----"
                                className={cx(
                                    inputClass,
                                    'w-full px-3 py-2.5 font-mono text-[13px]',
                                )}
                            />
                        </label>
                        <button
                            type="submit"
                            disabled={importKey.isPending}
                            className={cx(
                                btnPrimaryClass,
                                'px-4 py-2.5 text-sm font-semibold text-paper',
                            )}
                        >
                            {t('console.page.oidc.import_activate')}
                        </button>
                    </form>
                ) : (
                    <p className="mt-4 text-sm text-ink-soft/65">
                        {t('console.page.oidc.custom_paid_feature')}{' '}
                        <Link to={paths.billing} className="text-teal hover:text-teal-deep">
                            {t('console.common.upgrade')}
                        </Link>
                    </p>
                )}
            </section>
        </>
    );
}
