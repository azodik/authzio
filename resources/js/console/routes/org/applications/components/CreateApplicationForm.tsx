import { useMutation } from '@tanstack/react-query';
import { type FormEvent, useMemo, useState } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { apiPost } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { toastError } from '@/lib/toast';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';
import type { ApplicationTypeOption, OAuthClient } from '@/types';

export type CreatedApplicationResponse = {
    data: OAuthClient;
    client_id: string;
    client_secret: string | null;
    warning: string | null;
};

export function CreateApplicationForm({
    organizationId,
    types,
    onCreated,
    onCancel,
}: {
    organizationId: string;
    types: ApplicationTypeOption[];
    onCreated: (response: CreatedApplicationResponse) => void;
    onCancel: () => void;
}) {
    const { t } = useI18n();
    const [name, setName] = useState('');
    const [description, setDescription] = useState('');
    const [applicationType, setApplicationType] = useState<ApplicationTypeOption['value']>('web');
    const [redirectUris, setRedirectUris] = useState('http://localhost:3000/callback');

    const selectedType = useMemo(
        () => types.find((type) => type.value === applicationType) ?? null,
        [types, applicationType],
    );
    const createApplication = useMutation({
        mutationFn: (payload: {
            organization_id: string;
            name: string;
            description: string | null;
            application_type: ApplicationTypeOption['value'];
            redirect_uris: string[];
            grant_types: string[];
            is_confidential: boolean;
        }) =>
            apiPost<CreatedApplicationResponse>(
                orgApiPath(organizationId, 'applications'),
                payload,
            ),
        onError: (error) => toastError(error, t('console.page.applications.create_failed')),
    });

    async function onCreate(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        if (!selectedType) {
            return;
        }

        try {
            const uris = redirectUris
                .split('\n')
                .map((line) => line.trim())
                .filter(Boolean);

            const response = await createApplication.mutateAsync({
                organization_id: organizationId,
                name: name.trim(),
                description: description.trim() || null,
                application_type: applicationType,
                redirect_uris: selectedType.requires_redirect_uris ? uris : [],
                grant_types: selectedType.grant_types,
                is_confidential: selectedType.is_confidential,
            });
            onCreated(response);
        } catch {
            // Mutation reports the error.
        }
    }

    return (
        <form
            onSubmit={onCreate}
            className="mb-8 rounded-xl border border-mist bg-paper-elevated p-6 shadow-card"
        >
            <h2 className="font-display text-lg font-semibold text-ink">
                {t('console.page.applications.new_oauth')}
            </h2>
            <p className="mt-1 text-sm text-ink-soft/65">
                {t('console.page.applications.new_oauth_hint')}
            </p>

            <div className="mt-6 grid gap-3 sm:grid-cols-2">
                {types.map((type) => (
                    <label
                        key={type.value}
                        className={cx(
                            'cursor-pointer rounded-xl border p-4 transition-colors',
                            applicationType === type.value
                                ? 'border-teal bg-fog'
                                : 'border-mist hover:border-mist/80 hover:bg-fog/50',
                        )}
                    >
                        <input
                            type="radio"
                            name="application_type"
                            value={type.value}
                            checked={applicationType === type.value}
                            onChange={() => setApplicationType(type.value)}
                            className="sr-only"
                        />
                        <span className="font-display text-sm font-semibold text-ink">
                            {type.label}
                        </span>
                        <span className="mt-1 block text-xs text-ink-soft/60">
                            {type.grant_types.join(' · ')}
                            {type.is_confidential
                                ? ` · ${t('console.page.applications.confidential')}`
                                : ` · ${t('console.page.applications.public')}`}
                        </span>
                    </label>
                ))}
            </div>

            <div className="mt-6 grid gap-4">
                <label className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.common.name')}
                    </span>
                    <input
                        name="name"
                        required
                        value={name}
                        onChange={(event) => setName(event.target.value)}
                        placeholder={t('console.placeholder.application_name')}
                        className={cx(inputClass, 'w-full px-3 py-2.5')}
                    />
                </label>

                <label className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.common.description')}
                    </span>
                    <input
                        name="description"
                        value={description}
                        onChange={(event) => setDescription(event.target.value)}
                        placeholder={t('console.placeholder.app_description')}
                        className={cx(inputClass, 'w-full px-3 py-2.5')}
                    />
                </label>

                {selectedType?.requires_redirect_uris && (
                    <label className="text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t('console.page.app_policy.redirect_uris')}
                        </span>
                        <textarea
                            name="redirectUris"
                            required
                            rows={3}
                            value={redirectUris}
                            onChange={(event) => setRedirectUris(event.target.value)}
                            className={cx(inputClass, 'w-full px-3 py-2.5 font-mono text-[13px]')}
                        />
                    </label>
                )}
            </div>

            <div className="mt-6 flex gap-3">
                <button
                    type="submit"
                    disabled={createApplication.isPending}
                    className={cx(btnPrimaryClass, 'px-4 py-2.5 text-sm font-semibold text-paper')}
                >
                    {createApplication.isPending
                        ? t('console.common.creating')
                        : t('console.switcher.create_app')}
                </button>
                <button
                    type="button"
                    onClick={onCancel}
                    className="rounded-lg px-4 py-2.5 text-sm text-ink-soft/70 transition-colors hover:bg-fog hover:text-ink"
                >
                    {t('console.common.cancel')}
                </button>
            </div>
        </form>
    );
}
