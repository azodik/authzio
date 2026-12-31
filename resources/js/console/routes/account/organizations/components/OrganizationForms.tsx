import { type FormEvent, useEffect, useState } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { toOrgSlug } from '@/lib/slug';
import { toastError } from '@/lib/toast';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';
import type { Organization } from '@/types';

export function CreateOrganizationForm({
    pending,
    domainRoot,
    onCreate,
}: {
    pending: boolean;
    domainRoot: string;
    onCreate: (payload: { name: string; slug: string }) => void;
}) {
    const { t } = useI18n();
    const [name, setName] = useState('');
    const [slug, setSlug] = useState('');
    const [slugTouched, setSlugTouched] = useState(false);

    useEffect(() => {
        if (!slugTouched) {
            setSlug(toOrgSlug(name));
        }
    }, [name, slugTouched]);

    function onSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        const normalizedSlug = toOrgSlug(slug);
        if (normalizedSlug.length < 2) {
            toastError(new Error(t('console.page.organizations.slug_invalid')));
            return;
        }
        onCreate({ name: name.trim(), slug: normalizedSlug });
    }

    return (
        <form
            onSubmit={onSubmit}
            className="mb-6 flex flex-col gap-3 rounded-xl border border-mist bg-paper-elevated p-4 shadow-card sm:flex-row sm:items-end"
        >
            <label className="flex-1 text-sm">
                <span className="mb-1.5 block font-medium text-ink">
                    {t('console.common.name')}
                </span>
                <input
                    name="name"
                    required
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    className={cx(inputClass, 'w-full px-3 py-2')}
                />
            </label>
            <label className="flex-1 text-sm">
                <span className="mb-1.5 block font-medium text-ink">
                    {t('console.common.slug')}
                </span>
                <input
                    name="slug"
                    required
                    value={slug}
                    onChange={(event) => {
                        setSlugTouched(true);
                        setSlug(toOrgSlug(event.target.value));
                    }}
                    pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                    minLength={2}
                    maxLength={63}
                    className={cx(inputClass, 'w-full px-3 py-2 font-mono')}
                />
                <span className="mt-1 block text-xs text-ink-soft/65">
                    {t('console.page.organizations.slug_hint', {
                        host: `${slug || 'acme'}.${domainRoot}`,
                    })}
                </span>
            </label>
            <button
                type="submit"
                disabled={pending || slug.length < 2}
                className={cx(btnPrimaryClass, 'px-4 py-2 text-sm font-semibold text-paper')}
            >
                {pending ? t('console.common.creating') : t('console.common.create')}
            </button>
        </form>
    );
}

export function EditOrganizationForm({
    organization,
    pending,
    onSave,
    onCancel,
}: {
    organization: Organization;
    pending: boolean;
    onSave: (payload: { name: string; billing_email: string | null }) => void;
    onCancel: () => void;
}) {
    const { t } = useI18n();
    const [name, setName] = useState(organization.name);
    const [billingEmail, setBillingEmail] = useState(organization.billing_email ?? '');

    function onSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        onSave({ name: name.trim(), billing_email: billingEmail.trim() || null });
    }

    return (
        <form
            onSubmit={onSubmit}
            className="mb-6 flex flex-col gap-3 rounded-xl border border-mist bg-paper-elevated p-4 shadow-card sm:flex-row sm:items-end"
        >
            <label className="flex-1 text-sm">
                <span className="mb-1.5 block font-medium text-ink">
                    {t('console.common.name')}
                </span>
                <input
                    name="editName"
                    required
                    value={name}
                    onChange={(event) => setName(event.target.value)}
                    className={cx(inputClass, 'w-full px-3 py-2')}
                />
            </label>
            <label className="flex-1 text-sm">
                <span className="mb-1.5 block font-medium text-ink">
                    {t('console.page.organizations.billing_email')}
                </span>
                <input
                    name="editBillingEmail"
                    type="email"
                    value={billingEmail}
                    onChange={(event) => setBillingEmail(event.target.value)}
                    className={cx(inputClass, 'w-full px-3 py-2')}
                />
            </label>
            <button
                type="button"
                onClick={onCancel}
                className="px-3 py-2 text-sm text-ink-soft/70 hover:text-ink"
            >
                {t('console.common.cancel')}
            </button>
            <button
                type="submit"
                disabled={pending}
                className={cx(btnPrimaryClass, 'px-4 py-2 text-sm font-semibold text-paper')}
            >
                {pending ? t('console.common.saving') : t('console.common.save')}
            </button>
        </form>
    );
}
