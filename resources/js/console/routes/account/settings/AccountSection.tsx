import { useMutation } from '@tanstack/react-query';
import { type ChangeEvent, useRef } from 'react';
import { useAuth } from '@/auth/AuthContext';
import { useDemoPolicy } from '@/hooks/useDemoPolicy';
import { useI18n } from '@/hooks/useI18n';
import { apiDelete, apiUpload } from '@/lib/api';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnSecondaryClass, cx } from '@/lib/ui';
import type { AuthUser } from '@/types';

export function AccountSection() {
    const { user, refresh } = useAuth();
    const { t } = useI18n();
    const demo = useDemoPolicy();
    const avatarLocked = demo.isDenied('auth.avatar');
    const fileInputRef = useRef<HTMLInputElement>(null);

    const avatarMutation = useMutation({
        mutationFn: (action: { kind: 'upload'; data: FormData } | { kind: 'remove' }) =>
            action.kind === 'upload'
                ? apiUpload<{ user: AuthUser }>('/api/v1/auth/avatar', action.data)
                : apiDelete<{ user: AuthUser }>('/api/v1/auth/avatar'),
        onError: (error) => toastError(error, t('console.page.settings.avatar_update_failed')),
    });
    const uploading = avatarMutation.isPending;

    async function onAvatarSelected(event: ChangeEvent<HTMLInputElement>): Promise<void> {
        const file = event.target.files?.[0] ?? null;
        event.target.value = '';

        if (file === null) {
            return;
        }

        try {
            const formData = new FormData();
            formData.append('avatar', file);
            await avatarMutation.mutateAsync({ kind: 'upload', data: formData });
            await refresh();
            toastSuccess(t('console.page.settings.avatar_updated'));
        } catch {
            // Mutation reports the error.
        }
    }

    async function onRemoveAvatar(): Promise<void> {
        try {
            await avatarMutation.mutateAsync({ kind: 'remove' });
            await refresh();
            toastSuccess(t('console.page.settings.avatar_removed'));
        } catch {
            // Mutation reports the error.
        }
    }

    const initial = (user?.name?.trim().charAt(0) || user?.email?.charAt(0) || '?').toUpperCase();

    return (
        <section className="rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
            <h2 className="font-display text-base font-semibold text-ink">
                {t('console.page.settings.account')}
            </h2>

            <div className="mt-5 flex flex-wrap items-center gap-4">
                {user?.avatar_url ? (
                    <img
                        src={user.avatar_url}
                        alt=""
                        className="size-16 rounded-full border border-mist object-cover"
                    />
                ) : (
                    <span className="inline-flex size-16 items-center justify-center rounded-full bg-teal text-lg font-semibold text-paper">
                        {initial}
                    </span>
                )}
                <div className="space-y-2">
                    <div className="flex flex-wrap gap-2">
                        <button
                            type="button"
                            disabled={uploading || avatarLocked}
                            onClick={() => fileInputRef.current?.click()}
                            className={cx(
                                btnSecondaryClass,
                                'px-3 py-2 text-sm text-ink disabled:opacity-50',
                            )}
                        >
                            {uploading
                                ? t('console.page.settings.uploading')
                                : t('console.page.settings.upload_avatar')}
                        </button>
                        {user?.avatar_url ? (
                            <button
                                type="button"
                                disabled={uploading || avatarLocked}
                                onClick={() => {
                                    void onRemoveAvatar();
                                }}
                                className="rounded-lg px-3 py-2 text-sm text-ink-soft/65 transition-colors hover:bg-danger/10 hover:text-danger disabled:opacity-50"
                            >
                                {t('console.page.settings.remove_avatar')}
                            </button>
                        ) : null}
                    </div>
                    <p className="text-xs text-ink-soft/65">
                        {t('console.page.settings.avatar_hint')}
                    </p>
                    <input
                        name="avatar"
                        ref={fileInputRef}
                        type="file"
                        accept="image/png,image/jpeg,image/gif,image/webp"
                        className="sr-only"
                        onChange={(event) => {
                            void onAvatarSelected(event);
                        }}
                    />
                </div>
            </div>

            <dl className="mt-6 space-y-3 text-sm">
                <div className="flex justify-between gap-4 border-b border-fog pb-3">
                    <dt className="text-ink-soft/60">{t('console.common.name')}</dt>
                    <dd className="font-medium text-ink">{user?.name}</dd>
                </div>
                <div className="flex justify-between gap-4 border-b border-fog pb-3">
                    <dt className="text-ink-soft/60">{t('console.common.email')}</dt>
                    <dd className="font-medium text-ink">{user?.email}</dd>
                </div>
                <div className="flex justify-between gap-4">
                    <dt className="text-ink-soft/60">{t('console.page.settings.mfa')}</dt>
                    <dd className="font-medium text-ink">
                        <a href="#authenticator" className="text-teal hover:underline">
                            {user?.mfa_enabled
                                ? t('console.common.enabled')
                                : t('console.common.not_enabled')}
                        </a>
                    </dd>
                </div>
            </dl>
        </section>
    );
}
