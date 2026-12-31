import { useMutation, useQuery } from '@tanstack/react-query';
import { LogIn } from 'lucide-react';
import { type FormEvent, useEffect, useState } from 'react';
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router';
import { useAuth } from '@/auth/AuthContext';
import { AuthLayout } from '@/components/AuthLayout';
import { PasswordField } from '@/components/PasswordField';
import { useI18n } from '@/hooks/useI18n';
import { ApiError, apiGet } from '@/lib/api';
import {
    captureRedirectFromSearchParams,
    consumePendingAuthRedirect,
    peekPendingAuthRedirect,
} from '@/lib/authRedirect';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';

const DEMO_EMAIL = 'demo@authzio.com';
const DEMO_PASSWORD = 'AuthzioDemo2026!';

type SocialProvidersResponse = {
    providers: {
        google?: boolean;
        github?: boolean;
    };
};

function GoogleIcon() {
    return (
        <svg viewBox="0 0 24 24" aria-hidden="true" className="size-4" fill="currentColor">
            <path d="M21.35 11.1h-9.17v2.73h6.51c-.33 3.81-3.5 5.44-6.5 5.44C8.36 19.27 5 16.25 5 12c0-4.25 3.36-7.27 7.19-7.27 3.09 0 4.9 1.97 4.9 1.97L19 4.72S16.56 2 12.1 2C6.42 2 2.03 6.8 2.03 12c0 5.2 4.4 10 10.07 10 5.82 0 9.3-4.09 9.3-9.82 0-.65-.05-1.08-.05-1.08Z" />
        </svg>
    );
}

function GithubIcon() {
    return (
        <svg viewBox="0 0 24 24" aria-hidden="true" className="size-4" fill="currentColor">
            <path d="M12 .5C5.83.5.9 5.43.9 11.6c0 4.94 3.2 9.13 7.64 10.6.56.1.77-.24.77-.54v-1.9c-3.11.68-3.77-1.5-3.77-1.5-.5-1.3-1.24-1.65-1.24-1.65-1.02-.7.08-.68.08-.68 1.12.08 1.71 1.15 1.71 1.15 1 1.72 2.62 1.22 3.26.94.1-.73.39-1.22.71-1.5-2.48-.28-5.09-1.24-5.09-5.52 0-1.22.44-2.22 1.15-3-.12-.28-.5-1.42.11-2.96 0 0 .94-.3 3.08 1.15a10.7 10.7 0 0 1 5.6 0c2.14-1.45 3.08-1.15 3.08-1.15.61 1.54.23 2.68.11 2.96.72.78 1.15 1.78 1.15 3 0 4.29-2.62 5.23-5.11 5.51.4.35.76 1.03.76 2.08v3.08c0 .3.2.65.78.54a11.1 11.1 0 0 0 7.63-10.6C23.1 5.43 18.17.5 12 .5Z" />
        </svg>
    );
}

function oauthErrorMessage(code: string | null, t: (key: string) => string): string | null {
    switch (code) {
        case 'link_required':
            return t('console.auth.error_link_required');
        case 'oauth_failed':
            return t('console.auth.error_oauth_failed');
        case 'oauth_state':
            return t('console.auth.error_oauth_state');
        case 'not_configured':
            return t('console.auth.error_not_configured');
        case 'deactivated':
            return t('console.auth.error_deactivated');
        default:
            return null;
    }
}

export function LoginPage() {
    const { user, loading, login } = useAuth();
    const { t } = useI18n();
    const navigate = useNavigate();
    const [searchParams] = useSearchParams();
    const fromDemo = searchParams.get('demo') === '1';
    const [email, setEmail] = useState(fromDemo ? DEMO_EMAIL : '');
    const [password, setPassword] = useState(fromDemo ? DEMO_PASSWORD : '');
    const [error, setError] = useState<string | null>(() =>
        oauthErrorMessage(searchParams.get('error'), t),
    );
    const loginMutation = useMutation({
        mutationFn: (credentials: { email: string; password: string }) =>
            login(credentials.email, credentials.password, true),
    });
    const socialProviders = useQuery({
        queryKey: ['auth', 'social-providers'],
        queryFn: () => apiGet<SocialProvidersResponse>('/api/v1/auth/social-providers'),
        staleTime: 60_000,
    });

    useEffect(() => {
        captureRedirectFromSearchParams(searchParams);
        if (searchParams.get('demo') === '1') {
            setEmail((current) => (current === '' ? DEMO_EMAIL : current));
            setPassword((current) => (current === '' ? DEMO_PASSWORD : current));
        }
        const oauthError = oauthErrorMessage(searchParams.get('error'), t);
        if (oauthError !== null) {
            setError(oauthError);
        }
    }, [searchParams, t]);

    if (!loading && user) {
        return <Navigate to={peekPendingAuthRedirect() ?? '/'} replace />;
    }

    async function onSubmit(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        setError(null);
        try {
            const result = await loginMutation.mutateAsync({ email: email.trim(), password });
            if (result.mfaRequired) {
                navigate('/mfa', { replace: true });
                return;
            }
            navigate(consumePendingAuthRedirect('/'), { replace: true });
        } catch (err) {
            if (err instanceof ApiError) {
                setError(err.errors.email?.[0] ?? err.message);
            } else {
                setError(t('console.auth.unable_sign_in'));
            }
        }
    }

    const registerQuery = new URLSearchParams();
    const redirectParam = searchParams.get('redirect');
    if (redirectParam !== null && redirectParam !== '') {
        registerQuery.set('redirect', redirectParam);
    }
    const registerTo =
        registerQuery.size > 0 ? `/register?${registerQuery.toString()}` : '/register';

    const googleEnabled = socialProviders.data?.providers.google === true;
    const githubEnabled = socialProviders.data?.providers.github === true;
    const showSocial = googleEnabled || githubEnabled;

    return (
        <AuthLayout
            icon={LogIn}
            title={t('console.auth.sign_in')}
            subtitle={t('console.auth.sign_in_desc')}
        >
            {fromDemo ? (
                <p className="mt-2 text-sm text-ink-soft/65">
                    Demo account (read-only):{' '}
                    <span className="font-mono text-ink-soft/80">{DEMO_EMAIL}</span>
                </p>
            ) : null}

            {showSocial ? (
                <div className="mt-8 space-y-3">
                    {googleEnabled ? (
                        <a
                            href="/console/auth/google/redirect"
                            className="flex w-full items-center justify-center gap-2.5 rounded-lg border border-mist bg-paper px-4 py-3 text-sm font-semibold text-ink shadow-sm transition-colors hover:bg-fog"
                        >
                            <GoogleIcon />
                            {t('console.auth.continue_with_google')}
                        </a>
                    ) : null}
                    {githubEnabled ? (
                        <a
                            href="/console/auth/github/redirect"
                            className="flex w-full items-center justify-center gap-2.5 rounded-lg border border-mist bg-paper px-4 py-3 text-sm font-semibold text-ink shadow-sm transition-colors hover:bg-fog"
                        >
                            <GithubIcon />
                            {t('console.auth.continue_with_github')}
                        </a>
                    ) : null}
                    <div className="flex items-center gap-3 pt-1">
                        <span className="h-px flex-1 bg-mist" />
                        <span className="text-xs uppercase tracking-wide text-ink-soft/65">
                            {t('console.auth.or_email')}
                        </span>
                        <span className="h-px flex-1 bg-mist" />
                    </div>
                </div>
            ) : null}

            <form
                className={`${showSocial ? 'mt-6' : 'mt-8'} space-y-4`}
                onSubmit={onSubmit}
                noValidate
            >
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
                    name="password"
                    value={password}
                    onChange={setPassword}
                    autoComplete="current-password"
                />

                <div className="flex justify-end">
                    <Link
                        to="/forgot-password"
                        className="text-sm font-medium text-teal hover:text-teal-deep"
                    >
                        {t('console.auth.forgot_password')}
                    </Link>
                </div>

                {error !== null && (
                    <p className="text-sm text-danger" role="alert">
                        {error}
                    </p>
                )}

                <button
                    type="submit"
                    disabled={loginMutation.isPending}
                    className={cx(
                        btnPrimaryClass,
                        'w-full px-4 py-3 text-sm font-semibold text-paper',
                    )}
                >
                    {loginMutation.isPending
                        ? t('console.auth.signing_in')
                        : t('console.auth.sign_in')}
                </button>

                <p className="text-center text-xs text-ink-soft/65">
                    {t('console.auth.sign_in_legal_prefix')}{' '}
                    <a
                        href="/terms"
                        target="_blank"
                        rel="noopener"
                        className="text-teal hover:underline"
                    >
                        {t('console.auth.terms_of_service')}
                    </a>{' '}
                    {t('console.auth.accept_terms_and')}{' '}
                    <a
                        href="/privacy"
                        target="_blank"
                        rel="noopener"
                        className="text-teal hover:underline"
                    >
                        {t('console.auth.privacy_policy')}
                    </a>
                    .
                </p>
            </form>

            <p className="mt-6 text-sm text-ink-soft/60">
                {t('console.auth.no_account')}{' '}
                <Link to={registerTo} className="font-medium text-teal hover:text-teal-deep">
                    {t('console.auth.create_account')}
                </Link>
            </p>
        </AuthLayout>
    );
}
