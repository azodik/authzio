import { type FormEvent, useEffect, useRef, useState } from 'react';
import { useI18n } from '../../hooks/useI18n';
import { ApiError, apiPost } from '../../lib/api';
import { toOrgSlug } from '../../lib/slug';
import { btnPrimaryClass, btnSecondaryClass, cx, inputClass } from '../../lib/ui';
import type { Organization } from '../../types';
import { useWorkspace } from '../../workspace/WorkspaceContext';

export function CreateOrgPanel({
    onCreated,
    onCancel,
}: {
    onCreated: (org: Organization) => void;
    onCancel: () => void;
}) {
    const [name, setName] = useState('');
    const [slug, setSlug] = useState('');
    const [slugTouched, setSlugTouched] = useState(false);
    const [busy, setBusy] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const nameRef = useRef<HTMLInputElement>(null);
    const { t } = useI18n();
    const { domainRoot } = useWorkspace();

    useEffect(() => {
        nameRef.current?.focus();
    }, []);

    useEffect(() => {
        if (!slugTouched) {
            setSlug(toOrgSlug(name));
        }
    }, [name, slugTouched]);

    async function onSubmit(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        setBusy(true);
        setError(null);

        const normalizedSlug = toOrgSlug(slug);
        if (normalizedSlug.length < 2) {
            setError(t('console.page.organizations.slug_invalid'));
            setBusy(false);
            return;
        }

        try {
            const response = await apiPost<{ data: Organization }>('/api/v1/organizations', {
                name: name.trim(),
                slug: normalizedSlug,
            });
            onCreated(response.data);
        } catch (err) {
            setError(
                err instanceof ApiError ? err.message : t('console.switcher.create_org_failed'),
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
            <p className="text-xs font-semibold text-ink">{t('console.page.organizations.new')}</p>
            <input
                name="orgName"
                ref={nameRef}
                required
                value={name}
                onChange={(event) => setName(event.target.value)}
                placeholder={t('console.placeholder.org_name')}
                className={cx(inputClass, 'w-full px-3 py-2 text-sm')}
            />
            <div>
                <input
                    name="orgSlug"
                    required
                    value={slug}
                    onChange={(event) => {
                        setSlugTouched(true);
                        setSlug(toOrgSlug(event.target.value));
                    }}
                    placeholder={t('console.placeholder.org_slug')}
                    pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                    minLength={2}
                    maxLength={63}
                    className={cx(inputClass, 'w-full px-3 py-2 font-mono text-sm')}
                />
                <p className="mt-1 text-[11px] text-ink-soft/65">
                    {t('console.page.organizations.slug_hint', {
                        host: `${slug || 'acme'}.${domainRoot}`,
                    })}
                </p>
            </div>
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
                    disabled={busy || slug.length < 2}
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
