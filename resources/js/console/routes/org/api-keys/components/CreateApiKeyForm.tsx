import { type FormEvent, useState } from 'react';
import { SearchableSelect } from '@/components/SearchableSelect';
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
        access: 'read_write' | 'read_only';
        application_id?: string;
    }) => void;
    onCancel: () => void;
}) {
    const { t } = useI18n();
    const [name, setName] = useState('');
    const [scope, setScope] = useState<'organization' | 'application'>('organization');
    const [access, setAccess] = useState<'read_write' | 'read_only'>('read_write');
    const [applicationId, setApplicationId] = useState('');

    function onSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        const payload: {
            name: string;
            scope: 'organization' | 'application';
            access: 'read_write' | 'read_only';
            application_id?: string;
        } = { name: name.trim(), scope, access };

        if (scope === 'application' && applicationId !== '') {
            payload.application_id = applicationId;
        }

        onCreate(payload);
    }

    return (
        <form onSubmit={onSubmit} className={cx(cardClass, 'mb-6 space-y-4')}>
            <div className="grid gap-4 sm:grid-cols-3">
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
                <div className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.api_keys.scope')}
                    </span>
                    <SearchableSelect
                        name="scope"
                        value={scope}
                        onChange={(value) => setScope(value as 'organization' | 'application')}
                        options={[
                            {
                                value: 'organization',
                                label: t('console.page.api_keys.scope_organization'),
                            },
                            {
                                value: 'application',
                                label: t('console.page.api_keys.scope_application'),
                            },
                        ]}
                        ariaLabel={t('console.page.api_keys.scope')}
                    />
                </div>
                <div className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.api_keys.access')}
                    </span>
                    <SearchableSelect
                        name="access"
                        value={access}
                        onChange={(value) => setAccess(value as 'read_write' | 'read_only')}
                        options={[
                            {
                                value: 'read_write',
                                label: t('console.page.api_keys.access_read_write'),
                            },
                            {
                                value: 'read_only',
                                label: t('console.page.api_keys.access_read_only'),
                            },
                        ]}
                        ariaLabel={t('console.page.api_keys.access')}
                    />
                </div>
            </div>

            {scope === 'application' ? (
                <div className="block text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.api_keys.application')}
                    </span>
                    <SearchableSelect
                        name="applicationId"
                        value={applicationId}
                        onChange={setApplicationId}
                        placeholder={t('console.page.api_keys.application_placeholder')}
                        options={applications
                            .filter((app) => !app.revoked_at)
                            .map((app) => ({
                                value: app.id,
                                label: app.name,
                                description: app.id,
                            }))}
                        ariaLabel={t('console.page.api_keys.application')}
                    />
                </div>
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
