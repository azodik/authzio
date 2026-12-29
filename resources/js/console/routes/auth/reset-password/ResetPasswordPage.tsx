import { useMutation } from '@tanstack/react-query';
import { KeyRound } from 'lucide-react';
import { type FormEvent, useMemo, useState } from 'react';
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router';
import { useAuth } from '@/auth/AuthContext';
import { AuthLayout } from '@/components/AuthLayout';
import { PasswordField } from '@/components/PasswordField';
import { useI18n } from '@/hooks/useI18n';
import { ApiError, apiPost } from '@/lib/api';
import { toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';

export function ResetPasswordPage() {
    const { user, loading } = useAuth();
    const { t } = useI18n();
    const navigate = useNavigate();
    const [params] = useSearchParams();
    const token = useMemo(() => params.get('token') ?? '', [params]);
    const emailFromQuery = useMemo(() => params.get('email') ?? '', [params]);

    const [email, setEmail] = useState(emailFromQuery);
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [error, setError] = useState<string | null>(null);
    const resetPasswordMutation = useMutation({
        mutationFn: (payload: {
            token: string;
            email: string;
            password: string;
            password_confirmation: string;
        }) => apiPost<{ message: string }>('/api/v1/auth/reset-password', payload),
    });

    if (!loading && user) {
        return <Navigate to="/" replace />;
    }

    async function onSubmit(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        setError(null);
        try {
            const response = await resetPasswordMutation.mutateAsync({
                token,
                email: email.trim(),
                password,
                password_confirmation: passwordConfirmation,
            });
            toastSuccess(response.message);
            navigate('/login', { replace: true });
        } catch (err) {
            if (err instanceof ApiError) {
                setError(
                    err.errors.email?.[0] ??
                        err.errors.password?.[0] ??
                        err.errors.token?.[0] ??
                        err.message,
                );
            } else {
                setError(t('console.auth.unable_reset'));
            }
        }
    }

    if (token === '') {
        return (
            <AuthLayout icon={KeyRound} title={t('console.auth.reset_title')}>
                <p className="mt-8 text-sm text-danger" role="alert">
                    {t('console.auth.reset_missing_token')}
                </p>
                <Link
                    to="/forgot-password"
                    className="mt-4 inline-block text-sm font-medium text-teal"
                >
                    {t('console.auth.request_reset')}
                </Link>
            </AuthLayout>
        );
    }

    return (
        <AuthLayout
            icon={KeyRound}
            title={t('console.auth.reset_title')}
            subtitle={t('console.auth.reset_desc')}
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

                <PasswordField
                    label={t('console.common.password')}
                    value={password}
                    onChange={setPassword}
                    autoComplete="new-password"
                />

                <PasswordField
                    label={t('console.auth.confirm_password')}
                    value={passwordConfirmation}
                    onChange={setPasswordConfirmation}
                    autoComplete="new-password"
                />

                {error !== null && (
                    <p className="text-sm text-danger" role="alert">
                        {error}
                    </p>
                )}

                <button
                    type="submit"
                    disabled={resetPasswordMutation.isPending}
                    className={cx(
                        btnPrimaryClass,
                        'w-full px-4 py-3 text-sm font-semibold text-paper',
                    )}
                >
                    {resetPasswordMutation.isPending
                        ? t('console.common.saving')
                        : t('console.auth.reset_submit')}
                </button>
            </form>
        </AuthLayout>
    );
}
