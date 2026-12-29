import { type FormEvent, useEffect, useRef, useState } from 'react';
import { useI18n } from '../../hooks/useI18n';
import { ApiError, apiGet, apiPost } from '../../lib/api';
import { orgApiPath } from '../../lib/orgApi';
import { btnPrimaryClass, btnSecondaryClass, cx, inputClass } from '../../lib/ui';
import type { ApplicationTypeOption } from '../../types';

export function CreateAppPanel({
    organizationId,
    onCreated,
    onCancel,
}: {
    organizationId: string;
    onCreated: (clientId: string) => void;
    onCancel: () => void;
}) {
    const [name, setName] = useState('');
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [types, setTypes] = useState<ApplicationTypeOption[]>([]);
    const nameRef = useRef<HTMLInputElement>(null);
    const { t } = useI18n();

    useEffect(() => {
        nameRef.current?.focus();
    }, []);

    useEffect(() => {
        void apiGet<{ application_types: ApplicationTypeOption[] }>(
            orgApiPath(organizationId, 'applications'),
        )
            .then((response) => {
                setTypes(response.application_types);
            })
            .catch(() => {
                setTypes([
                    {
                        value: 'web',
                        label: 'Web',
                        grant_types: ['authorization_code', 'refresh_token'],
                        is_confidential: true,
                        requires_redirect_uris: true,
                    },
                ]);
            });
    }, [organizationId]);

    async function onSubmit(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        const web = types.find((type) => type.value === 'web') ??
            types[0] ?? {
                value: 'web' as const,
                label: 'Web',
                grant_types: ['authorization_code', 'refresh_token'],
                is_confidential: true,
                requires_redirect_uris: true,
            };

        setBusy(true);
        setError(null);

        try {
            const response = await apiPost<{ client_id: string }>(
                orgApiPath(organizationId, 'applications'),
                {
                    organization_id: organizationId,
                    name: name.trim(),
                    description: null,
                    application_type: web.value,
                    redirect_uris: web.requires_redirect_uris
                        ? ['http://localhost:3000/callback']
                        : [],
                    grant_types: web.grant_types,
                    is_confidential: web.is_confidential,
                },
            );
            onCreated(response.client_id);
        } catch (err) {
            setError(
                err instanceof ApiError
                    ? (Object.values(err.errors)[0]?.[0] ?? err.message)
                    : 'Could not create application.',
            );
        } finally {
            setBusy(false);
        }
    }

    return (
        <form
            onSubmit={onSubmit}
            className="mt-2 space-y-3 rounded-lg border border-mist bg-fog/40 p-3"
        >
            <p className="text-xs font-semibold text-ink">{t('console.page.applications.new')}</p>
            <input
                name="appName"
                ref={nameRef}
                required
                value={name}
                onChange={(event) => setName(event.target.value)}
                placeholder="My web app"
                className={cx(inputClass, 'w-full px-3 py-2 text-sm')}
            />
            <p className="text-[11px] leading-relaxed text-ink-soft/65">
                Creates a web OAuth client with a localhost callback. You can edit details after.
            </p>
            {error !== null ? (
                <p className="text-xs text-danger" role="alert">
                    {error}
                </p>
            ) : null}
            <div className="flex gap-2">
                <button
                    type="button"
                    onClick={onCancel}
                    className={cx(
                        btnSecondaryClass,
                        'flex-1 px-3 py-2 text-xs font-medium text-ink-soft/70',
                    )}
                >
                    {t('console.common.cancel')}
                </button>
                <button
                    type="submit"
                    disabled={busy}
                    className={cx(
                        btnPrimaryClass,
                        'flex-1 px-3 py-2 text-xs font-semibold text-paper',
                    )}
                >
                    {busy ? t('console.common.creating') : t('console.common.create')}
                </button>
            </div>
        </form>
    );
}
