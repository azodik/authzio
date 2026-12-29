import { useMutation } from '@tanstack/react-query';
import { MailCheck } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Link, Navigate } from 'react-router';
import { useAuth } from '@/auth/AuthContext';
import { AuthLayout } from '@/components/AuthLayout';
import { useI18n } from '@/hooks/useI18n';
import { ApiError, apiPost } from '@/lib/api';
import { toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';

export function ForgotPasswordPage() {
    const { user, loading } = useAuth();
    const { t } = useI18n();
    const [email, setEmail] = useState('');
    const [error, setError] = useState<string | null>(null);
    const forgotPasswordMutation = useMutation({
        mutationFn: (emailValue: string) =>
            apiPost<{ message: string }>('/api/v1/auth/forgot-password', { email: emailValue }),
    });

    if (!loading && user) {
        return <Navigate to="/" replace />;
    }

    async function onSubmit(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        setError(null);
        try {
            const response = await forgotPasswordMutation.mutateAsync(email.trim());
            toastSuccess(response.message);
        } catch (err) {
            if (err instanceof ApiError) {
                setError(err.errors.email?.[0] ?? err.message);
            } else {
                setError(t('console.auth.unable_send_reset'));
            }
        }
    }

    return (
        <AuthLayout
            icon={MailCheck}
            title={t('console.auth.forgot_title')}
            subtitle={t('console.auth.forgot_desc')}
        >
            <form className="mt-8 space-y-4" onSubmit={onSubmit} noValidate>
                <label className="block text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.common.email')}
                    </span>
                    <input
                        name="email"
                        type="email"
                        autoComplete="username"
                        required
                        value={email}
                        onChange={(event) => setEmail(event.target.value)}
                        className={cx(inputClass, 'w-full px-3 py-3 text-ink')}
                    />
                </label>

                {error !== null && (
                    <p className="text-sm text-danger" role="alert">
                        {error}
                    </p>
                )}
                <button
                    type="submit"
                    disabled={forgotPasswordMutation.isPending}
                    className={cx(
                        btnPrimaryClass,
                        'w-full px-4 py-3 text-sm font-semibold text-paper',
                    )}
                >
                    {forgotPasswordMutation.isPending
                        ? t('console.common.sending')
                        : t('console.auth.send_reset')}
                </button>
            </form>

            <p className="mt-6 text-sm text-ink-soft/60">
                <Link to="/login" className="font-medium text-teal hover:text-teal-deep">
                    {t('console.auth.sign_in')}
                </Link>
            </p>
        </AuthLayout>
    );
}
