import { useMutation, useQueryClient } from '@tanstack/react-query';
import { type FormEvent, useEffect, useMemo, useState } from 'react';
import { SearchableSelect } from '@/components/SearchableSelect';
import { useI18n } from '@/hooks/useI18n';
import { apiPost, apiPut } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, btnSecondaryClass, cx, inputClass } from '@/lib/ui';
import type { EmailProviderDriver } from '@/types';
import { driverFields } from '../driverFields';
import type { CredentialDraft, ProviderResponse } from '../types';

export function EmailProviderForm({
    organizationId,
    data,
}: {
    organizationId: string;
    data: ProviderResponse | null;
}) {
    const { t } = useI18n();
    const queryClient = useQueryClient();
    const [driver, setDriver] = useState<EmailProviderDriver>('smtp');
    const [fromAddress, setFromAddress] = useState('');
    const [fromName, setFromName] = useState('');
    const [isActive, setIsActive] = useState(true);
    const [credentials, setCredentials] = useState<CredentialDraft>({});

    useEffect(() => {
        if (!data?.provider) {
            return;
        }
        setDriver(data.provider.driver);
        setFromAddress(data.provider.from_address);
        setFromName(data.provider.from_name ?? '');
        setIsActive(data.provider.is_active);
    }, [data]);

    const saveProvider = useMutation({
        mutationFn: (payload: {
            driver: EmailProviderDriver;
            from_address: string;
            from_name: string | null;
            is_active: boolean;
            credentials: Record<string, string | number>;
        }) => apiPut(orgApiPath(organizationId, 'email-provider'), payload),
        onError: (error) => toastError(error, t('console.page.email_provider.save_failed')),
    });
    const testProvider = useMutation({
        mutationFn: () =>
            apiPost<{ message: string }>(orgApiPath(organizationId, 'email-provider/test')),
        onSuccess: (response) => toastSuccess(response.message),
        onError: (error) => toastError(error, t('console.page.email_provider.test_failed')),
    });

    const fields = useMemo(() => driverFields[driver], [driver]);

    async function onSave(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();

        try {
            const payloadCredentials: Record<string, string | number> = {};
            for (const field of fields) {
                const value = credentials[field.key]?.trim() ?? '';
                if (value === '') {
                    continue;
                }
                payloadCredentials[field.key] = field.key === 'port' ? Number(value) : value;
            }

            await saveProvider.mutateAsync({
                driver,
                from_address: fromAddress.trim(),
                from_name: fromName.trim() || null,
                is_active: isActive,
                credentials: payloadCredentials,
            });
            setCredentials({});
            toastSuccess(t('console.page.email_provider.saved'));
            await queryClient.invalidateQueries({
                queryKey: queryKeys.org(organizationId).emailProvider(),
            });
        } catch {
            // Mutation reports the error.
        }
    }

    async function onTest(): Promise<void> {
        try {
            await testProvider.mutateAsync();
        } catch {
            // Mutation reports the error.
        }
    }

    return (
        <form
            onSubmit={onSave}
            className="rounded-xl border border-mist bg-paper-elevated p-6 shadow-card"
        >
            <h2 className="font-display text-lg font-semibold text-ink">
                {t('console.page.email_provider.custom_heading')}
            </h2>
            <p className="mt-1 text-sm text-ink-soft/65">
                {t('console.page.email_provider.custom_hint')}
            </p>

            <div className="mt-6 grid gap-4 sm:grid-cols-2">
                <div className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.email_provider.driver')}
                    </span>
                    <SearchableSelect
                        name="driver"
                        value={driver}
                        onChange={(value) => {
                            setDriver(value as EmailProviderDriver);
                            setCredentials({});
                        }}
                        options={(data?.drivers ?? Object.keys(driverFields)).map((item) => ({
                            value: item,
                            label: item,
                        }))}
                        ariaLabel={t('console.page.email_provider.driver')}
                    />
                </div>
                <div className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.email_provider.status')}
                    </span>
                    <label className="inline-flex h-[42px] cursor-pointer select-none items-center gap-2.5 text-ink">
                        <input
                            name="isActive"
                            type="checkbox"
                            checked={isActive}
                            onChange={(event) => setIsActive(event.target.checked)}
                            className="peer sr-only"
                        />
                        <span
                            aria-hidden="true"
                            className="grid size-4 shrink-0 place-items-center rounded border border-mist bg-paper transition-colors peer-checked:border-teal peer-checked:bg-teal peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-teal"
                        >
                            <svg
                                viewBox="0 0 12 12"
                                aria-hidden="true"
                                className={`size-2.5 text-paper ${isActive ? 'opacity-100' : 'opacity-0'}`}
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="2"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            >
                                <path d="M2 6.5 4.5 9 10 3" />
                            </svg>
                        </span>
                        <span className="text-sm leading-none">
                            {t('console.page.email_provider.active')}
                        </span>
                    </label>
                </div>
                <label className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.email_provider.from_address')}
                    </span>
                    <input
                        name="fromAddress"
                        type="email"
                        required
                        value={fromAddress}
                        onChange={(event) => setFromAddress(event.target.value)}
                        className={cx(inputClass, 'w-full px-3 py-2.5')}
                    />
                </label>
                <label className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.email_provider.from_name')}
                    </span>
                    <input
                        name="fromName"
                        value={fromName}
                        onChange={(event) => setFromName(event.target.value)}
                        className={cx(inputClass, 'w-full px-3 py-2.5')}
                    />
                </label>
            </div>

            <div className="mt-5 grid gap-4 sm:grid-cols-2">
                {fields.map((field) => (
                    <label key={field.key} className="text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t(field.labelKey)}
                            {data?.provider?.has_credentials && field.type === 'password'
                                ? t('console.page.email_provider.secret_optional')
                                : ''}
                        </span>
                        <input
                            name={field.key}
                            type={field.type ?? 'text'}
                            value={credentials[field.key] ?? ''}
                            onChange={(event) =>
                                setCredentials((current) => ({
                                    ...current,
                                    [field.key]: event.target.value,
                                }))
                            }
                            required={
                                !(data?.provider?.has_credentials && field.type === 'password') &&
                                field.key !== 'endpoint' &&
                                field.key !== 'encryption'
                            }
                            className={cx(inputClass, 'w-full px-3 py-2.5')}
                        />
                    </label>
                ))}
            </div>

            {data?.provider?.last_error ? (
                <p className="mt-4 text-sm text-danger">{data.provider.last_error}</p>
            ) : null}

            <div className="mt-6 flex flex-wrap gap-3">
                <button
                    type="submit"
                    disabled={saveProvider.isPending}
                    className={cx(btnPrimaryClass, 'px-4 py-2.5 text-sm font-semibold text-paper')}
                >
                    {saveProvider.isPending ? t('console.common.saving') : t('console.common.save')}
                </button>
                <button
                    type="button"
                    disabled={testProvider.isPending || !data?.provider?.is_active}
                    onClick={() => {
                        void onTest();
                    }}
                    className={cx(btnSecondaryClass, 'px-4 py-2.5 text-sm font-medium text-ink')}
                >
                    {testProvider.isPending
                        ? t('console.common.sending')
                        : t('console.common.send_test_email')}
                </button>
            </div>
        </form>
    );
}
