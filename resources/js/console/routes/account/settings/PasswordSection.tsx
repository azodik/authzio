import { useMutation } from '@tanstack/react-query';
import { type FormEvent, useState } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { apiPost } from '@/lib/api';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';

export function PasswordSection() {
    const { t } = useI18n();
    const [currentPassword, setCurrentPassword] = useState('');
    const [newPassword, setNewPassword] = useState('');
    const [confirmPassword, setConfirmPassword] = useState('');

    const mutation = useMutation({
        mutationFn: () =>
            apiPost<{ message: string }>('/api/v1/auth/password', {
                current_password: currentPassword,
                password: newPassword,
                password_confirmation: confirmPassword,
            }),
        onSuccess: () => {
            setCurrentPassword('');
            setNewPassword('');
            setConfirmPassword('');
            toastSuccess(t('console.page.settings.password_updated'));
        },
        onError: (error) => toastError(error, t('console.page.settings.password_update_failed')),
    });

    function onSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        mutation.mutate();
    }

    return (
        <section
            id="password"
            className="rounded-xl border border-mist bg-paper-elevated p-6 shadow-card"
        >
            <h2 className="font-display text-base font-semibold text-ink">
                {t('console.page.settings.password_section')}
            </h2>
            <p className="mt-1 text-sm text-ink-soft/65">
                {t('console.page.settings.password_description')}
            </p>

            <form onSubmit={onSubmit} className="mt-5 space-y-4">
                <label className="block text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.page.settings.current_password')}
                    </span>
                    <input
                        type="password"
                        name="current_password"
                        required
                        autoComplete="current-password"
                        value={currentPassword}
                        onChange={(event) => setCurrentPassword(event.target.value)}
                        className={cx(inputClass, 'w-full px-3 py-2.5')}
                    />
                </label>
                <div className="grid gap-4 sm:grid-cols-2">
                    <label className="block text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t('console.page.settings.new_password')}
                        </span>
                        <input
                            type="password"
                            name="password"
                            required
                            autoComplete="new-password"
                            value={newPassword}
                            onChange={(event) => setNewPassword(event.target.value)}
                            className={cx(inputClass, 'w-full px-3 py-2.5')}
                        />
                    </label>
                    <label className="block text-sm">
                        <span className="mb-1.5 block font-medium text-ink">
                            {t('console.page.settings.confirm_password')}
                        </span>
                        <input
                            type="password"
                            name="password_confirmation"
                            required
                            autoComplete="new-password"
                            value={confirmPassword}
                            onChange={(event) => setConfirmPassword(event.target.value)}
                            className={cx(inputClass, 'w-full px-3 py-2.5')}
                        />
                    </label>
                </div>
                <button
                    type="submit"
                    disabled={mutation.isPending}
                    className={cx(btnPrimaryClass, 'px-3.5 py-2 text-sm font-medium text-white')}
                >
                    {mutation.isPending
                        ? t('console.page.settings.updating_password')
                        : t('console.page.settings.update_password')}
                </button>
            </form>
        </section>
    );
}
