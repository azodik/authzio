import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Download, KeyRound, Plus, Upload, Users } from 'lucide-react';
import { type FormEvent, useEffect, useMemo, useRef, useState } from 'react';
import { useParams } from 'react-router';
import { ConfirmDeleteDialog } from '@/components/ConfirmDeleteDialog';
import { DateRangePicker } from '@/components/DateRangePicker';
import { EmptyState } from '@/components/EmptyState';
import { ListFilterBar, ListSearchInput } from '@/components/ListControls';
import { PageHeader } from '@/components/PageHeader';
import { SearchableSelect } from '@/components/SearchableSelect';
import { SkeletonRows } from '@/components/Skeleton';
import { useViewMode, ViewModeToggle } from '@/components/ViewModeToggle';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { apiDelete, apiDownload, apiGet, apiPost, apiUpload } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, btnSecondaryClass, cx, inputClass } from '@/lib/ui';
import type { EndUser, OAuthClient } from '@/types';
import { useWorkspace } from '@/workspace/WorkspaceContext';

type UsersResponse = {
    data: EndUser[];
    meta?: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
    };
};

type ImportResult = {
    created: number;
    updated: number;
    failed: number;
    errors: { row: number; email: string | null; errors: string[] }[];
};

export function UsersPage() {
    const organization = useActiveOrganization();
    const { applications, can } = useWorkspace();
    const { t } = useI18n();
    const queryClient = useQueryClient();
    const fileInputRef = useRef<HTMLInputElement>(null);
    const { appId } = useParams<{ appId?: string }>();

    const [q, setQ] = useState('');
    const [applicationId, setApplicationId] = useState(appId ?? '');
    const [verified, setVerified] = useState<'all' | 'true' | 'false'>('all');
    const [dateFrom, setDateFrom] = useState('');
    const [dateTo, setDateTo] = useState('');
    const [page, setPage] = useState(1);
    const [showCreate, setShowCreate] = useState(false);
    const [createForm, setCreateForm] = useState({
        name: '',
        email: '',
        password: '',
        application_id: '',
        email_verified: false,
    });
    const [passwordTarget, setPasswordTarget] = useState<EndUser | null>(null);
    const [newPassword, setNewPassword] = useState('');
    const [removeTarget, setRemoveTarget] = useState<EndUser | null>(null);
    const [importResult, setImportResult] = useState<ImportResult | null>(null);
    const [exporting, setExporting] = useState(false);
    const [viewMode, setViewMode] = useViewMode('console.users.view');

    useEffect(() => {
        if (appId) {
            setApplicationId(appId);
        }
    }, [appId]);

    const canWrite = can('end_users.write');
    const orgId = organization?.id ?? '';
    const selectedApplication = applications.find((app: OAuthClient) => app.id === applicationId);

    const filters = useMemo(() => {
        const params = new URLSearchParams();
        if (q.trim() !== '') {
            params.set('q', q.trim());
        }
        if (applicationId !== '') {
            params.set('application_id', applicationId);
        }
        if (verified !== 'all') {
            params.set('verified', verified);
        }
        if (dateFrom !== '') {
            params.set('date_from', dateFrom);
        }
        if (dateTo !== '') {
            params.set('date_to', dateTo);
        }
        return params;
    }, [q, applicationId, verified, dateFrom, dateTo]);

    const queryParams = useMemo(() => {
        const params = new URLSearchParams(filters);
        params.set('page', String(page));
        params.set('per_page', '25');
        return Object.fromEntries(params);
    }, [filters, page]);

    const { data, error, isLoading } = useQuery({
        queryKey: organization
            ? queryKeys.org(organization.id).users(queryParams)
            : ['org', 'users', 'disabled'],
        enabled: Boolean(organization),
        queryFn: () =>
            apiGet<UsersResponse>(
                orgApiPath(orgId, `end-users?${new URLSearchParams(queryParams)}`),
            ),
        placeholderData: keepPreviousData,
    });
    const users = data?.data ?? [];
    const meta = data?.meta;

    const invalidate = () => {
        void queryClient.invalidateQueries({ queryKey: queryKeys.org(orgId).users() });
    };

    const createUser = useMutation({
        mutationFn: () => {
            const payload: Record<string, string | boolean> = {
                name: createForm.name.trim(),
                email: createForm.email.trim(),
                application_id: createForm.application_id,
                email_verified: createForm.email_verified,
            };
            if (createForm.password !== '') {
                payload.password = createForm.password;
            }
            return apiPost<{ data: EndUser }>(orgApiPath(orgId, 'end-users'), payload);
        },
        onSuccess: () => {
            invalidate();
            setCreateForm({
                name: '',
                email: '',
                password: '',
                application_id: applicationId,
                email_verified: false,
            });
            setShowCreate(false);
            toastSuccess(t('console.page.users.created'));
        },
        onError: (mutationError) =>
            toastError(mutationError, t('console.page.users.create_failed')),
    });

    const importUsers = useMutation({
        mutationFn: (formData: FormData) =>
            apiUpload<{ data: ImportResult; message: string }>(
                orgApiPath(orgId, 'end-users/import'),
                formData,
            ),
        onSuccess: (response) => {
            invalidate();
            setImportResult(response.data);
            toastSuccess(t('console.page.users.imported'));
        },
        onError: (mutationError) =>
            toastError(mutationError, t('console.page.users.import_failed')),
    });

    const resetPassword = useMutation({
        mutationFn: () =>
            apiPost(orgApiPath(orgId, `end-users/${passwordTarget?.id}/password`), {
                password: newPassword,
            }),
        onSuccess: () => {
            setPasswordTarget(null);
            setNewPassword('');
            toastSuccess(t('console.page.users.password_reset_success'));
        },
        onError: (mutationError) =>
            toastError(mutationError, t('console.page.users.password_reset_failed')),
    });

    const removeUser = useMutation({
        mutationFn: () => apiDelete(orgApiPath(orgId, `end-users/${removeTarget?.id}`)),
        onSuccess: () => {
            invalidate();
            setRemoveTarget(null);
            toastSuccess(t('console.page.users.removed'));
        },
        onError: (mutationError) =>
            toastError(mutationError, t('console.page.users.remove_failed')),
    });

    if (!organization) {
        return (
            <EmptyState
                title={t('console.common.need_org_title')}
                description={t('console.page.users.need_org_description')}
            />
        );
    }

    function openCreate(): void {
        setCreateForm((current) => ({
            ...current,
            application_id: current.application_id || applicationId || applications[0]?.id || '',
        }));
        setShowCreate(true);
    }

    function onCreateSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        createUser.mutate();
    }

    async function onImportFile(file: File): Promise<void> {
        const formData = new FormData();
        formData.append('file', file);
        if (applicationId !== '') {
            formData.append('application_id', applicationId);
        }
        importUsers.mutate(formData);
    }

    async function exportCsv(): Promise<void> {
        setExporting(true);
        try {
            await apiDownload(
                orgApiPath(orgId, `end-users/export?${filters.toString()}`),
                'end-users.csv',
            );
        } finally {
            setExporting(false);
        }
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.users.title')}
                description={t('console.page.users.description')}
                action={
                    <div className="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            className={cx(
                                btnSecondaryClass,
                                'inline-flex items-center gap-1.5 px-3 py-2 text-sm',
                            )}
                            onClick={() => void exportCsv()}
                            disabled={exporting}
                        >
                            <Download className="size-4" />
                            {exporting
                                ? t('console.common.exporting')
                                : t('console.page.users.export_csv')}
                        </button>
                        {canWrite ? (
                            <>
                                <button
                                    type="button"
                                    className={cx(btnSecondaryClass, 'px-3 py-2 text-sm')}
                                    onClick={() =>
                                        void apiDownload(
                                            orgApiPath(
                                                orgId,
                                                `end-users/import-sample${applicationId ? `?application_id=${encodeURIComponent(applicationId)}` : ''}`,
                                            ),
                                            'authzio-end-users-import-sample.csv',
                                        )
                                    }
                                >
                                    {t('console.page.users.sample_csv')}
                                </button>
                                <input
                                    ref={fileInputRef}
                                    type="file"
                                    accept=".csv,text/csv"
                                    className="hidden"
                                    onChange={(event) => {
                                        const file = event.target.files?.[0];
                                        event.target.value = '';
                                        if (file) {
                                            void onImportFile(file);
                                        }
                                    }}
                                />
                                <button
                                    type="button"
                                    className={cx(
                                        btnSecondaryClass,
                                        'inline-flex items-center gap-1.5 px-3 py-2 text-sm',
                                    )}
                                    onClick={() => fileInputRef.current?.click()}
                                    disabled={importUsers.isPending}
                                >
                                    <Upload className="size-4" />
                                    {importUsers.isPending
                                        ? t('console.common.importing')
                                        : t('console.page.users.import_csv')}
                                </button>
                                <button
                                    type="button"
                                    className={cx(
                                        btnPrimaryClass,
                                        'inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium text-white',
                                    )}
                                    onClick={openCreate}
                                >
                                    <Plus className="size-4" />
                                    {t('console.page.users.add_user')}
                                </button>
                            </>
                        ) : null}
                    </div>
                }
            />

            <div className="mb-4 rounded-xl border border-mist bg-fog/60 px-4 py-3 text-xs leading-relaxed text-ink-soft/75">
                <p className="font-medium text-ink">
                    {t('console.page.users.import_details_title')}
                </p>
                <p className="mt-1">
                    {applicationId !== ''
                        ? t('console.page.users.import_details_application', {
                              application: selectedApplication?.name ?? applicationId,
                          })
                        : t('console.page.users.import_details_no_application')}
                </p>
                <p className="mt-1">{t('console.page.users.import_details_columns')}</p>
            </div>

            <ListFilterBar actions={<ViewModeToggle value={viewMode} onChange={setViewMode} />}>
                <ListSearchInput
                    value={q}
                    onChange={(value) => {
                        setQ(value);
                        setPage(1);
                    }}
                    placeholder={t('console.page.users.search_placeholder')}
                    className="min-w-[220px] flex-1"
                />
                {!appId ? (
                    <SearchableSelect
                        name="applicationId"
                        value={applicationId}
                        onChange={(value) => {
                            setApplicationId(value);
                            setPage(1);
                        }}
                        placeholder={t('console.page.users.all_apps')}
                        options={[
                            { value: '', label: t('console.page.users.all_apps') },
                            ...applications.map((app: OAuthClient) => ({
                                value: app.id,
                                label: app.name,
                            })),
                        ]}
                        ariaLabel={t('console.common.application')}
                        className="w-full sm:w-44"
                    />
                ) : null}
                <SearchableSelect
                    name="verified"
                    value={verified}
                    onChange={(value) => {
                        setVerified(value as 'all' | 'true' | 'false');
                        setPage(1);
                    }}
                    options={[
                        { value: 'all', label: t('console.common.all') },
                        { value: 'true', label: t('console.common.verified') },
                        { value: 'false', label: t('console.common.unverified') },
                    ]}
                    ariaLabel={t('console.common.verified')}
                    className="w-full sm:w-40"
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
            </ListFilterBar>

            {showCreate && canWrite ? (
                <form
                    onSubmit={onCreateSubmit}
                    className="mb-6 grid gap-4 rounded-xl border border-mist bg-paper-elevated p-5 shadow-card sm:grid-cols-2 lg:grid-cols-5"
                >
                    <label className="text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t('console.common.name')}
                        </span>
                        <input
                            name="name"
                            required
                            value={createForm.name}
                            onChange={(event) =>
                                setCreateForm({ ...createForm, name: event.target.value })
                            }
                            className={`${inputClass} w-full px-3 py-2.5`}
                        />
                    </label>
                    <label className="text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t('console.common.email')}
                        </span>
                        <input
                            name="email"
                            type="email"
                            required
                            value={createForm.email}
                            onChange={(event) =>
                                setCreateForm({ ...createForm, email: event.target.value })
                            }
                            className={`${inputClass} w-full px-3 py-2.5`}
                        />
                    </label>
                    <label className="text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t('console.page.users.password_optional')}
                        </span>
                        <input
                            name="password"
                            type="password"
                            value={createForm.password}
                            onChange={(event) =>
                                setCreateForm({ ...createForm, password: event.target.value })
                            }
                            autoComplete="new-password"
                            className={`${inputClass} w-full px-3 py-2.5`}
                        />
                    </label>
                    <div className="text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t('console.common.application')}
                        </span>
                        <SearchableSelect
                            name="application_id"
                            value={createForm.application_id}
                            onChange={(value) =>
                                setCreateForm({
                                    ...createForm,
                                    application_id: value,
                                })
                            }
                            placeholder={t('console.page.users.select_app')}
                            options={applications.map((app: OAuthClient) => ({
                                value: app.id,
                                label: app.name,
                            }))}
                            ariaLabel={t('console.common.application')}
                        />
                    </div>
                    <div className="flex items-end gap-2">
                        <button
                            type="submit"
                            disabled={createUser.isPending}
                            className={cx(
                                btnPrimaryClass,
                                'px-3.5 py-2.5 text-sm font-medium text-white',
                            )}
                        >
                            {createUser.isPending
                                ? t('console.page.users.creating')
                                : t('console.page.users.create_submit')}
                        </button>
                        <button
                            type="button"
                            className={cx(btnSecondaryClass, 'px-3.5 py-2.5 text-sm')}
                            onClick={() => setShowCreate(false)}
                        >
                            {t('console.common.cancel')}
                        </button>
                    </div>
                </form>
            ) : null}

            {importResult ? (
                <div className="mb-6 rounded-xl border border-teal/30 bg-teal/5 p-4 text-sm text-ink">
                    <p>
                        {t('console.page.users.import_summary', {
                            created: importResult.created,
                            updated: importResult.updated,
                            failed: importResult.failed,
                        })}
                    </p>
                    {importResult.errors.length > 0 ? (
                        <ul className="mt-2 max-h-32 space-y-1 overflow-y-auto text-xs text-danger">
                            {importResult.errors.slice(0, 10).map((item) => (
                                <li key={`${item.row}-${item.email}`}>
                                    {t('console.page.users.import_row', { row: item.row })}:{' '}
                                    {item.errors.join(', ')}
                                </li>
                            ))}
                        </ul>
                    ) : null}
                </div>
            ) : null}

            {error && (
                <p className="mb-4 text-sm text-danger" role="alert">
                    {error.message || t('console.page.users.load_error')}
                </p>
            )}

            {isLoading && users.length === 0 ? (
                <SkeletonRows rows={5} />
            ) : users.length === 0 ? (
                <EmptyState
                    icon={Users}
                    title={t('console.page.users.empty_title')}
                    description={t('console.page.users.empty_description')}
                />
            ) : (
                <div>
                    {viewMode === 'table' ? (
                        <div className="overflow-x-auto rounded-xl border border-mist bg-paper-elevated shadow-card">
                            <table className="w-full text-left text-sm">
                                <thead className="border-b border-mist bg-fog/60 text-xs uppercase tracking-wide text-ink-soft/70">
                                    <tr>
                                        <th className="px-4 py-3 font-medium">
                                            {t('console.common.name')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('console.common.email')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('console.page.users.apps')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('console.page.users.last_login')}
                                        </th>
                                        <th className="px-4 py-3 font-medium">
                                            {t('console.common.verified')}
                                        </th>
                                        {canWrite ? <th className="px-4 py-3 font-medium" /> : null}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-mist">
                                    {users.map((user) => (
                                        <tr
                                            key={`${user.id}-${user.email}`}
                                            className="transition-colors hover:bg-fog/40"
                                        >
                                            <td className="px-4 py-3 font-medium text-ink">
                                                {user.name ?? '—'}
                                            </td>
                                            <td className="px-4 py-3 text-ink-soft/70">
                                                {user.email ?? '—'}
                                            </td>
                                            <td className="px-4 py-3">
                                                <div className="flex flex-wrap gap-1.5">
                                                    {user.applications.length === 0 ? (
                                                        <span className="text-ink-soft/60">—</span>
                                                    ) : (
                                                        user.applications.map((app) => (
                                                            <span
                                                                key={app.id}
                                                                className="rounded-full border border-mist bg-fog px-2 py-0.5 text-xs text-ink-soft/80"
                                                            >
                                                                {app.name ?? app.id}
                                                            </span>
                                                        ))
                                                    )}
                                                </div>
                                            </td>
                                            <td className="px-4 py-3 text-ink-soft/70">
                                                {user.last_login_at
                                                    ? new Date(user.last_login_at).toLocaleString()
                                                    : '—'}
                                            </td>
                                            <td className="px-4 py-3 text-ink-soft/70">
                                                {user.email_verified_at
                                                    ? t('console.common.yes')
                                                    : t('console.common.no')}
                                            </td>
                                            {canWrite ? (
                                                <td className="px-4 py-3 text-right">
                                                    <div className="flex justify-end gap-3 text-xs">
                                                        <button
                                                            type="button"
                                                            className="inline-flex items-center gap-1 text-teal hover:opacity-80"
                                                            onClick={() => {
                                                                setNewPassword('');
                                                                setPasswordTarget(user);
                                                            }}
                                                        >
                                                            <KeyRound className="size-3.5" />
                                                            {t('console.page.users.reset_password')}
                                                        </button>
                                                        <button
                                                            type="button"
                                                            className="text-danger hover:opacity-80"
                                                            onClick={() => setRemoveTarget(user)}
                                                        >
                                                            {t('console.common.remove')}
                                                        </button>
                                                    </div>
                                                </td>
                                            ) : null}
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            {users.map((user) => (
                                <article
                                    key={`${user.id}-${user.email}`}
                                    className="flex flex-col rounded-xl border border-mist bg-paper-elevated p-4 shadow-card ring-1 ring-ink/5"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <h3 className="truncate font-medium text-ink">
                                                {user.name ?? '—'}
                                            </h3>
                                            <p className="truncate text-sm text-ink-soft/70">
                                                {user.email ?? '—'}
                                            </p>
                                        </div>
                                        <span
                                            className={cx(
                                                'shrink-0 rounded-full px-2 py-0.5 text-xs font-medium',
                                                user.email_verified_at
                                                    ? 'bg-teal/10 text-teal'
                                                    : 'bg-fog text-ink-soft/70',
                                            )}
                                        >
                                            {user.email_verified_at
                                                ? t('console.common.verified')
                                                : t('console.common.unverified')}
                                        </span>
                                    </div>
                                    <div className="mt-4 flex flex-wrap gap-1.5">
                                        {user.applications.length === 0 ? (
                                            <span className="text-xs text-ink-soft/60">—</span>
                                        ) : (
                                            user.applications.map((app) => (
                                                <span
                                                    key={app.id}
                                                    className="rounded-full border border-mist bg-fog px-2 py-0.5 text-xs text-ink-soft/80"
                                                >
                                                    {app.name ?? app.id}
                                                </span>
                                            ))
                                        )}
                                    </div>
                                    <p className="mt-3 text-xs text-ink-soft/60">
                                        {t('console.page.users.last_login')}:{' '}
                                        {user.last_login_at
                                            ? new Date(user.last_login_at).toLocaleString()
                                            : '—'}
                                    </p>
                                    {canWrite ? (
                                        <div className="mt-4 flex items-center justify-end gap-3 border-t border-mist pt-3 text-xs">
                                            <button
                                                type="button"
                                                className="inline-flex items-center gap-1 text-teal hover:opacity-80"
                                                onClick={() => {
                                                    setNewPassword('');
                                                    setPasswordTarget(user);
                                                }}
                                            >
                                                <KeyRound className="size-3.5" />
                                                {t('console.page.users.reset_password')}
                                            </button>
                                            <button
                                                type="button"
                                                className="text-danger hover:opacity-80"
                                                onClick={() => setRemoveTarget(user)}
                                            >
                                                {t('console.common.remove')}
                                            </button>
                                        </div>
                                    ) : null}
                                </article>
                            ))}
                        </div>
                    )}
                </div>
            )}

            {meta ? (
                <div className="mt-3 flex flex-wrap items-center justify-between gap-3 text-sm text-ink-soft/70">
                    <p>
                        {t('console.page.users.pagination_summary', {
                            from: meta.from ?? 0,
                            to: meta.to ?? 0,
                            total: meta.total,
                        })}
                    </p>
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            className={cx(btnSecondaryClass, 'px-3 py-1.5 text-sm')}
                            disabled={meta.current_page <= 1}
                            onClick={() => setPage((value) => Math.max(1, value - 1))}
                        >
                            {t('console.common.previous')}
                        </button>
                        <span className="text-xs">
                            {meta.current_page} / {meta.last_page}
                        </span>
                        <button
                            type="button"
                            className={cx(btnSecondaryClass, 'px-3 py-1.5 text-sm')}
                            disabled={meta.current_page >= meta.last_page}
                            onClick={() => setPage((value) => value + 1)}
                        >
                            {t('console.common.next')}
                        </button>
                    </div>
                </div>
            ) : null}

            {passwordTarget ? (
                <div
                    className="fixed inset-0 z-50 grid place-items-center bg-ink/40 p-4 backdrop-blur-sm"
                    role="dialog"
                    aria-modal="true"
                    aria-label={t('console.page.users.reset_password')}
                >
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            resetPassword.mutate();
                        }}
                        className="w-full max-w-md space-y-4 rounded-xl border border-mist bg-paper-elevated p-5 shadow-overlay"
                    >
                        <div>
                            <h2 className="font-display text-lg font-semibold text-ink">
                                {t('console.page.users.reset_password')}
                            </h2>
                            <p className="mt-1 text-sm text-ink-soft/65">
                                {t('console.page.users.reset_password_description', {
                                    email: passwordTarget.email ?? '',
                                })}
                            </p>
                        </div>
                        <label className="block text-sm">
                            <span className="mb-1.5 block font-medium text-ink">
                                {t('console.page.users.new_password')}
                            </span>
                            <input
                                type="password"
                                name="newPassword"
                                required
                                autoComplete="new-password"
                                value={newPassword}
                                onChange={(event) => setNewPassword(event.target.value)}
                                className={`${inputClass} w-full px-3 py-2.5`}
                            />
                        </label>
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                className={cx(btnSecondaryClass, 'px-3.5 py-2 text-sm')}
                                onClick={() => setPasswordTarget(null)}
                            >
                                {t('console.common.cancel')}
                            </button>
                            <button
                                type="submit"
                                disabled={resetPassword.isPending}
                                className={cx(
                                    btnPrimaryClass,
                                    'px-3.5 py-2 text-sm font-medium text-white',
                                )}
                            >
                                {resetPassword.isPending
                                    ? t('console.common.saving')
                                    : t('console.page.users.reset_password')}
                            </button>
                        </div>
                    </form>
                </div>
            ) : null}

            <ConfirmDeleteDialog
                open={removeTarget !== null}
                title={t('console.page.users.remove_title')}
                description={t('console.page.users.remove_description', {
                    email: removeTarget?.email ?? '',
                })}
                confirmLabel={t('console.common.remove')}
                pending={removeUser.isPending}
                onCancel={() => setRemoveTarget(null)}
                onConfirm={() => removeUser.mutate()}
            />
        </div>
    );
}
