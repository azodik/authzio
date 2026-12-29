import { useMutation } from '@tanstack/react-query';
import { ShieldCheck } from 'lucide-react';
import { type FormEvent, useEffect, useRef, useState } from 'react';
import { Link, Navigate, useNavigate } from 'react-router';
import { useAuth } from '@/auth/AuthContext';
import { AuthLayout } from '@/components/AuthLayout';
import { useI18n } from '@/hooks/useI18n';
import { ApiError, apiPost } from '@/lib/api';
import { consumePendingAuthRedirect, peekPendingAuthRedirect } from '@/lib/authRedirect';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';
import type { AuthUser } from '@/types';

export function MfaChallengePage() {
    const { user, loading, setUser } = useAuth();
    const { t } = useI18n();
    const navigate = useNavigate();
    const [code, setCode] = useState('');
    const [error, setError] = useState<string | null>(null);
    const codeRef = useRef<HTMLInputElement>(null);
    const challengeMutation = useMutation({
        mutationFn: (codeValue: string) =>
            apiPost<{ user: AuthUser }>('/api/v1/auth/mfa/challenge', { code: codeValue }),
    });

    useEffect(() => {
        codeRef.current?.focus();
    }, []);

    if (!loading && user) {
        return <Navigate to={peekPendingAuthRedirect() ?? '/'} replace />;
    }

    async function onSubmit(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        setError(null);
        try {
            const response = await challengeMutation.mutateAsync(code.trim());
            setUser(response.user);
            navigate(consumePendingAuthRedirect('/'), { replace: true });
        } catch (err) {
            if (err instanceof ApiError) {
                setError(err.errors.code?.[0] ?? err.message);
            } else {
                setError(t('console.auth.mfa_unable'));
            }
        }
    }

    return (
        <AuthLayout
            icon={ShieldCheck}
            title={t('console.auth.mfa_title')}
            subtitle={t('console.auth.mfa_desc')}
        >
            <form className="mt-8 space-y-4" onSubmit={onSubmit} noValidate>
                <label className="block text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.auth.mfa_code')}
                    </span>
                    <input
                        name="code"
                        ref={codeRef}
                        type="text"
                        autoComplete="one-time-code"
                        required
                        value={code}
                        onChange={(event) => setCode(event.target.value)}
                        className={cx(inputClass, 'w-full px-3 py-3 text-ink tracking-widest')}
                    />
                </label>

                {error !== null && (
                    <p className="text-sm text-danger" role="alert">
                        {error}
                    </p>
                )}

                <button
                    type="submit"
                    disabled={challengeMutation.isPending}
                    className={cx(
                        btnPrimaryClass,
                        'w-full px-4 py-3 text-sm font-semibold text-paper',
                    )}
                >
                    {challengeMutation.isPending
                        ? t('console.auth.verifying')
                        : t('console.auth.mfa_continue')}
                </button>
            </form>

            <p className="mt-6 text-sm text-ink-soft/60">
                <Link to="/login" className="font-medium text-teal hover:text-teal-deep">
                    {t('console.auth.back_sign_in')}
                </Link>
            </p>
        </AuthLayout>
    );
}
