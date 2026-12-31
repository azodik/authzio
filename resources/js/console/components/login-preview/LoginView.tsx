import { useI18n } from '@/hooks/useI18n';
import { LegalBlock, PreviewField } from './PreviewFields';
import type { LoginMethod, LoginPreviewProps, PreviewTheme } from './types';

export function LoginView({
    props,
    theme,
    enabledMethods,
    method,
    setMethod,
    onForgot,
    onSignup,
}: {
    props: LoginPreviewProps;
    theme: PreviewTheme;
    enabledMethods: { id: LoginMethod; label: string }[];
    method: LoginMethod;
    setMethod: (method: LoginMethod) => void;
    onForgot: () => void;
    onSignup: () => void;
}) {
    const { t } = useI18n();
    return (
        <>
            {props.socialProviders.length > 0 && (
                <>
                    <div className="mt-5 space-y-2">
                        {props.socialProviders.map((provider) => (
                            <button
                                key={provider.provider}
                                type="button"
                                className="w-full rounded-[11px] px-3 py-2 text-xs font-semibold"
                                style={{
                                    border: `1px solid ${theme.line}`,
                                    background: 'transparent',
                                    color: theme.ink,
                                }}
                            >
                                {t('Continue with :provider', { provider: provider.label })}
                            </button>
                        ))}
                    </div>
                    {enabledMethods.length > 0 && (
                        <div
                            className="my-3 flex items-center gap-2 text-[10px] uppercase tracking-wide"
                            style={{ color: theme.faint }}
                        >
                            <span style={{ flex: 1, height: 1, background: theme.line }} />
                            {t('or')}
                            <span style={{ flex: 1, height: 1, background: theme.line }} />
                        </div>
                    )}
                </>
            )}

            {enabledMethods.length > 1 && (
                <div
                    className="mt-4 flex gap-1 rounded-[10px] p-1"
                    style={{ background: theme.field, border: `1px solid ${theme.line}` }}
                >
                    {enabledMethods.map((option) => (
                        <button
                            key={option.id}
                            type="button"
                            onClick={() => setMethod(option.id)}
                            className="flex-1 rounded-[8px] px-2 py-1.5 text-[11px] font-semibold transition-colors"
                            style={
                                method === option.id
                                    ? { background: theme.paper, color: theme.ink }
                                    : { color: theme.muted }
                            }
                        >
                            {option.label}
                        </button>
                    ))}
                </div>
            )}

            {method === 'password' && props.loginMethods.password && (
                <div className="mt-4 space-y-3">
                    <PreviewField
                        label={t('console.common.email')}
                        name="email"
                        value="alex@example.com"
                        theme={theme}
                    />
                    <PreviewField
                        label={t('console.common.password')}
                        name="password"
                        type="password"
                        value="passwordpassword"
                        theme={theme}
                    />
                </div>
            )}

            {method === 'otp' && props.loginMethods.email_otp && (
                <div className="mt-4 space-y-3">
                    <PreviewField
                        label={t('console.common.email')}
                        name="email"
                        value="alex@example.com"
                        theme={theme}
                    />
                    <p className="text-[11px]" style={{ color: theme.muted }}>
                        {t('We’ll email you a one-time code. No password needed.')}
                    </p>
                </div>
            )}

            {method === 'passkey' && props.loginMethods.passkey && (
                <p className="mt-4 text-[11px]" style={{ color: theme.muted }}>
                    {t('Use Face ID, Touch ID, or a security key.')}
                </p>
            )}

            {props.showForgotPasswordLink && (
                <p className="mt-2 text-right">
                    <button
                        type="button"
                        onClick={onForgot}
                        className="text-[12px] font-semibold"
                        style={theme.linkStyle}
                    >
                        {t('console.auth.forgot_password')}
                    </button>
                </p>
            )}

            {props.requireLegalAccept ? (
                <LegalBlock theme={theme} termsUrl={props.termsUrl} privacyUrl={props.privacyUrl} />
            ) : null}

            <button
                type="button"
                className="mt-5 w-full rounded-[11px] py-2.5 text-sm font-bold text-white"
                style={{
                    background: theme.primary,
                    boxShadow:
                        '0 1px 2px rgba(16, 24, 40, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.14)',
                }}
            >
                {method === 'password'
                    ? props.buttonLabel || t('Continue')
                    : method === 'otp'
                      ? t('Send code')
                      : t('Continue with passkey')}
            </button>

            {props.showSignupLink && (
                <p className="mt-4 text-sm" style={{ color: theme.muted }}>
                    {t('Need an account?')}{' '}
                    <button
                        type="button"
                        onClick={onSignup}
                        className="font-semibold"
                        style={theme.linkStyle}
                    >
                        {t('Sign up')}
                    </button>
                </p>
            )}
        </>
    );
}
