import { useMutation } from '@tanstack/react-query';
import { Check, UserPlus } from 'lucide-react';
import { type FormEvent, useEffect, useState } from 'react';
import { Link, Navigate, useNavigate, useSearchParams } from 'react-router';
import { useAuth } from '@/auth/AuthContext';
import { AuthLayout } from '@/components/AuthLayout';
import { PasswordField } from '@/components/PasswordField';
import { useI18n } from '@/hooks/useI18n';
import { ApiError } from '@/lib/api';
import { captureRedirectFromSearchParams, peekPendingAuthRedirect } from '@/lib/authRedirect';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';

export function RegisterPage() {
    const { user, loading, register } = useAuth();
    const { t } = useI18n();
    const navigate = useNavigate();
    const [searchParams] = useSearchParams();
    const [name, setName] = useState('');
    const [email, setEmail] = useState(() => searchParams.get('email') ?? '');
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const [acceptedTerms, setAcceptedTerms] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const registerMutation = useMutation({
        mutationFn: (payload: {
            name: string;
            email: string;
            password: string;
            passwordConfirmation: string;
            acceptedTerms: boolean;
        }) =>
            register(
                payload.name,
                payload.email,
                payload.password,
                payload.passwordConfirmation,
                payload.acceptedTerms,
            ),
    });

    useEffect(() => {
        captureRedirectFromSearchParams(searchParams);
    }, [searchParams]);

    if (!loading && user) {
        return <Navigate to={peekPendingAuthRedirect() ?? '/'} replace />;
    }

    async function onSubmit(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        setError(null);

        if (!acceptedTerms) {
            setError(t('console.auth.accept_terms_required'));
            return;
        }

        try {
            await registerMutation.mutateAsync({
                name: name.trim(),
                email: email.trim(),
                password,
                passwordConfirmation,
                acceptedTerms,
            });
            // Keep pending redirect for email verification (may open in another tab).
            navigate(peekPendingAuthRedirect() ?? '/', { replace: true });
        } catch (err) {
            if (err instanceof ApiError) {
                const first = Object.values(err.errors)[0]?.[0];
                setError(first ?? err.message);
            } else {
                setError(t('console.auth.unable_create'));
            }
        }
    }

    const loginQuery = new URLSearchParams();
    const redirect = searchParams.get('redirect');
    if (redirect !== null && redirect !== '') {
        loginQuery.set('redirect', redirect);
    }
    const loginTo = loginQuery.size > 0 ? `/login?${loginQuery.toString()}` : '/login';

    const passwordChecks = [
        {
            key: 'length',
            label: t('console.auth.password_req_length'),
            met: password.length >= 12,
        },
        {
            key: 'case',
            label: t('console.auth.password_req_case'),
            met: /[a-z]/.test(password) && /[A-Z]/.test(password),
        },
        {
            key: 'number',
            label: t('console.auth.password_req_number'),
            met: /\d/.test(password),
        },
        {
            key: 'symbol',
            label: t('console.auth.password_req_symbol'),
            met: /[^A-Za-z0-9]/.test(password),
        },
    ];

    return (
        <AuthLayout
            icon={UserPlus}
            title={t('console.auth.create_account')}
            subtitle={t('console.auth.create_account_desc')}
        >
            <form className="mt-8 space-y-4" onSubmit={onSubmit} noValidate>
                <label className="block text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.common.name')}
                    </span>
                    <input
                        name="name"
                        type="text"
                        autoComplete="name"
                        required
                        value={name}
                        onChange={(event) => setName(event.target.value)}
                        className={cx(inputClass, 'w-full px-3 py-3 text-ink')}
                    />
                </label>

                <label className="block text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.common.email')}
                    </span>
                    <input
                        name="email"
                        type="email"
                        autoComplete="email"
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
                    hint={
                        <div className="mt-2">
                            <div className="flex items-center gap-1.5" aria-hidden="true">
                                {passwordChecks.map((check) => (
                                    <span
                                        key={check.key}
                                        className={`h-1 flex-1 rounded-full transition-colors ${
                                            check.met ? 'bg-teal' : 'bg-mist'
                                        }`}
                                    />
                                ))}
                            </div>
                            <ul className="mt-2 grid gap-x-4 gap-y-1 sm:grid-cols-2">
                                {passwordChecks.map((check) => (
                                    <li
                                        key={check.key}
                                        className={`flex items-center gap-1.5 text-xs ${
                                            check.met ? 'text-success' : 'text-ink-soft/65'
                                        }`}
                                    >
                                        {check.met ? (
                                            <Check
                                                className="size-3.5 shrink-0"
                                                strokeWidth={2.25}
                                                aria-hidden="true"
                                            />
                                        ) : (
                                            <span
                                                aria-hidden="true"
                                                className="size-1.5 shrink-0 rounded-full border border-mist"
                                            />
                                        )}
                                        {check.label}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    }
                />

                <PasswordField
                    label={t('console.auth.confirm_password')}
                    value={passwordConfirmation}
                    onChange={setPasswordConfirmation}
                    autoComplete="new-password"
                />

                <label className="flex cursor-pointer items-start gap-2.5 text-sm text-ink-soft/80">
                    <input
                        name="acceptedTerms"
                        type="checkbox"
                        checked={acceptedTerms}
                        onChange={(event) => setAcceptedTerms(event.target.checked)}
                        className="peer sr-only"
                        required
                    />
                    <span
                        aria-hidden="true"
                        className="mt-0.5 grid size-4 shrink-0 place-items-center rounded border border-mist bg-paper transition-colors peer-checked:border-teal peer-checked:bg-teal peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-teal"
                    >
                        <svg
                            viewBox="0 0 12 12"
                            aria-hidden="true"
                            className={`size-2.5 text-paper ${acceptedTerms ? 'opacity-100' : 'opacity-0'}`}
                            fill="none"
                            stroke="currentColor"
                            strokeWidth="2"
                            strokeLinecap="round"
                            strokeLinejoin="round"
                        >
                            <path d="M2 6.5 4.5 9 10 3" />
                        </svg>
                    </span>
                    <span className="leading-snug">
                        {t('console.auth.accept_terms_prefix')}{' '}
                        <a
                            href="/privacy"
                            target="_blank"
                            rel="noopener"
                            className="text-teal hover:underline"
                            onClick={(event) => event.stopPropagation()}
                        >
                            {t('console.auth.privacy_policy')}
                        </a>{' '}
                        {t('console.auth.accept_terms_and')}{' '}
                        <a
                            href="/terms"
                            target="_blank"
                            rel="noopener"
                            className="text-teal hover:underline"
                            onClick={(event) => event.stopPropagation()}
                        >
                            {t('console.auth.terms_of_service')}
                        </a>
                        .
                    </span>
                </label>

                {error !== null && (
                    <p className="text-sm text-danger" role="alert">
                        {error}
                    </p>
                )}

                <button
                    type="submit"
                    disabled={registerMutation.isPending || !acceptedTerms}
                    className={cx(
                        btnPrimaryClass,
                        'w-full px-4 py-3 text-sm font-semibold text-paper',
                    )}
                >
                    {registerMutation.isPending
                        ? t('console.common.creating')
                        : t('console.auth.create_account')}
                </button>
            </form>

            <p className="mt-6 text-sm text-ink-soft/60">
                {t('console.auth.have_account')}{' '}
                <Link to={loginTo} className="font-medium text-teal hover:text-teal-deep">
                    {t('console.auth.sign_in')}
                </Link>
            </p>
        </AuthLayout>
    );
}
