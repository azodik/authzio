import { type FormEvent, useState } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { btnPrimaryClass, btnSecondaryClass, cardClass, cx, inputClass } from '@/lib/ui';
import type { OAuthClient } from '@/types';

export function CreateApiKeyForm({
    applications,
    pending,
    onCreate,
    onCancel,
}: {
    applications: OAuthClient[];
    pending: boolean;
    onCreate: (payload: {
        name: string;
        scope: 'organization' | 'application';
        application_id?: string;
    }) => void;
    onCancel: () => void;
}) {
    const { t } = useI18n();
    const [name, setName] = useState('');
    const [scope, setScope] = useState<'organization' | 'application'>('organization');
    const [applicationId, setApplicationId] = useState('');

    function onSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        const payload: {
            name: string;
            scope: 'organization' | 'application';
            application_id?: string;
        } = { name: name.trim(), scope };

        if (scope === 'application' && applicationId !== '') {
            payload.application_id = applicationId;
        }

        onCreate(payload);
    }

    return (
        <form onSubmit={onSubmit} className={cx(cardClass, 'mb-6 space-y-4')}>
            <div className="grid gap-4 sm:grid-cols-2">
                <label className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.api_keys.name')}
                    </span>
                    <input
                        name="name"
                        value={name}
                        onChange={(event) => setName(event.target.value)}
                        required
                        maxLength={120}
                        placeholder={t('console.page.api_keys.name_placeholder')}
                        className={cx(inputClass, 'w-full px-3 py-2.5')}
                    />
                </label>
                <label className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.api_keys.scope')}
                    </span>
                    <select
                        name="scope"
                        value={scope}
                        onChange={(event) =>
                            setScope(event.target.value as 'organization' | 'application')
                        }
                        className={cx(inputClass, 'w-full px-3 py-2.5')}
                    >
                        <option value="organization">
                            {t('console.page.api_keys.scope_organization')}
                        </option>
                        <option value="application">
                            {t('console.page.api_keys.scope_application')}
                        </option>
                    </select>
                </label>
            </div>

            {scope === 'application' ? (
                <label className="block text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.api_keys.application')}
                    </span>
                    <select
                        name="applicationId"
                        value={applicationId}
                        onChange={(event) => setApplicationId(event.target.value)}
                        required
                        className={cx(inputClass, 'w-full px-3 py-2.5')}
                    >
                        <option value="">
                            {t('console.page.api_keys.application_placeholder')}
                        </option>
                        {applications
                            .filter((app) => !app.revoked_at)
                            .map((app) => (
                                <option key={app.id} value={app.id}>
                                    {app.name}
                                </option>
                            ))}
                    </select>
                </label>
            ) : null}

            <div className="flex justify-end gap-2">
                <button
                    type="button"
                    className={cx(btnSecondaryClass, 'px-3.5 py-2 text-sm font-medium')}
                    onClick={onCancel}
                >
                    {t('console.common.cancel')}
                </button>
                <button
                    type="submit"
                    disabled={pending}
                    className={cx(btnPrimaryClass, 'px-3.5 py-2 text-sm font-medium text-white')}
                >
                    {pending
                        ? t('console.page.api_keys.creating')
                        : t('console.page.api_keys.create')}
                </button>
            </div>
        </form>
    );
}
