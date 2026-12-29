import { useState } from 'react';
import type {
    LoginLayout,
    LoginMethods,
    LoginTheme,
    LoginThemeTokenValue,
    PasswordPolicy,
    SecurityPolicy,
} from '../types';

type PreviewSocialButton = {
    provider: string;
    label: string;
};

type LoginPreviewProps = {
    appName: string;
    logoUrl: string;
    primaryColor: string;
    backgroundColor: string;
    headline: string;
    description: string;
    buttonLabel: string;
    showSignupLink: boolean;
    showForgotPasswordLink: boolean;
    loginLayout: LoginLayout;
    loginTheme: LoginTheme;
    termsUrl: string;
    privacyUrl: string;
    requireLegalAccept: boolean;
    passwordPolicy: PasswordPolicy;
    securityPolicy: SecurityPolicy;
    loginMethods: LoginMethods;
    socialProviders: PreviewSocialButton[];
    themeTokens: Record<string, LoginThemeTokenValue>;
};

type PreviewView = 'login' | 'signup' | 'forgot';
type LoginMethod = 'password' | 'otp' | 'passkey';

/** Hosted-login preview: mirrors authorize layout; follows selected login theme, not console theme. */
export function LoginBoxPreview(props: LoginPreviewProps) {
    const initial = (props.appName.charAt(0) || 'A').toUpperCase();
    const dark = props.loginTheme === 'dark';
    const tokens = Object.fromEntries(
        Object.entries(props.themeTokens ?? {}).map(([key, value]) => [
            key.replace(/^--/, ''),
            value,
        ]),
    );
    const pickToken = (name: string, fallback: string): string => {
        const value = tokens[name];
        if (typeof value === 'string') {
            return value;
        }
        if (value && typeof value === 'object') {
            const themeValue = dark ? value.dark : value.light;
            return typeof themeValue === 'string' && themeValue !== '' ? themeValue : fallback;
        }
        return fallback;
    };
    const primary = pickToken('primary', props.primaryColor || '#0F766E');
    const background = pickToken('bg', props.backgroundColor || '#F3F4F6');
    const ink = pickToken('ink', dark ? '#EDF2EF' : '#111827');
    const muted = pickToken('muted', dark ? '#A8B3AC' : '#5B6572');
    const faint = pickToken('faint', dark ? '#7A8680' : '#8B95A1');
    const line = pickToken('line', dark ? '#2A3531' : '#E5E7EB');
    const field = pickToken('field', dark ? '#1C2622' : '#F9FAFB');
    const paper = pickToken('paper', dark ? '#151C19' : '#FFFFFF');
    const shadowCard = dark
        ? '0 1px 2px rgba(0, 0, 0, 0.5), 0 20px 48px -20px rgba(0, 0, 0, 0.7)'
        : '0 1px 2px rgba(16, 24, 40, 0.05), 0 16px 40px -20px rgba(16, 24, 40, 0.22)';
    const layout = props.loginLayout || 'form_right';
    const centered = layout === 'centered';
    const formLeft = layout === 'form_left';

    const [view, setView] = useState<PreviewView>('login');
    const [forgotSent, setForgotSent] = useState(false);

    const enabledMethods: { id: LoginMethod; label: string }[] = [
        ...(props.loginMethods.password ? [{ id: 'password' as const, label: 'Password' }] : []),
        ...(props.loginMethods.email_otp ? [{ id: 'otp' as const, label: 'Email code' }] : []),
        ...(props.loginMethods.passkey ? [{ id: 'passkey' as const, label: 'Passkey' }] : []),
    ];
    const [method, setMethod] = useState<LoginMethod>(enabledMethods[0]?.id ?? 'password');

    const inputStyle = { border: `1px solid ${line}`, background: field, color: ink };
    const linkStyle = { color: primary };
    const title =
        view === 'signup'
            ? 'Create account'
            : view === 'forgot'
              ? 'Forgot password'
              : props.headline || 'Sign in';
    const subtitle =
        view === 'signup'
            ? `Create your ${props.appName} account.`
            : view === 'forgot'
              ? 'Enter your email and we’ll send a reset link if an account exists.'
              : props.description || `Continue to ${props.appName}`;

    const legalBlock = props.requireLegalAccept ? (
        <label
            className="mt-3 flex items-start gap-2 text-[11px] leading-relaxed"
            style={{ color: muted }}
        >
            <input name="acceptLegal" type="checkbox" checked readOnly className="mt-0.5" />
            <span>
                I agree to the{' '}
                {props.termsUrl !== '' ? (
                    <a href={props.termsUrl} style={{ color: primary }}>
                        Terms
                    </a>
                ) : (
                    'Terms'
                )}{' '}
                and{' '}
                {props.privacyUrl !== '' ? (
                    <a href={props.privacyUrl} style={{ color: primary }}>
                        Privacy Policy
                    </a>
                ) : (
                    'Privacy Policy'
                )}
            </span>
        </label>
    ) : null;

    const brandPanel = (
        <aside
            className="relative flex min-h-[220px] flex-col justify-between p-5 text-white"
            style={{
                background: `radial-gradient(120% 90% at 88% -12%, color-mix(in srgb, ${primary} 55%, #fff) 0%, transparent 55%), linear-gradient(158deg, color-mix(in srgb, ${primary} 82%, #000) 0%, ${primary} 52%, color-mix(in srgb, ${primary} 68%, #fff) 135%)`,
            }}
        >
            <div>
                {props.logoUrl !== '' ? (
                    <img
                        src={props.logoUrl}
                        alt=""
                        className="size-10 rounded-[14px] bg-white object-contain"
                    />
                ) : (
                    <div
                        className="grid size-10 place-items-center rounded-[14px] text-base font-bold"
                        style={{
                            background: 'rgba(255,255,255,0.16)',
                            border: '1px solid rgba(255,255,255,0.22)',
                            fontFamily: 'Syne, Source Sans 3, sans-serif',
                        }}
                    >
                        {initial}
                    </div>
                )}
                <h3
                    className="mt-5 text-xl font-semibold leading-tight tracking-tight"
                    style={{ fontFamily: 'Syne, Source Sans 3, sans-serif' }}
                >
                    {props.appName}
                </h3>
                <p className="mt-2 max-w-[22ch] text-xs leading-relaxed text-white/80">
                    {moduleDescription(view, props.description)}
                </p>
            </div>
            <p className="text-[11px] text-white/70">Hosted authentication</p>
        </aside>
    );

    const formPanel = (
        <div
            className="flex items-center justify-center p-5"
            style={{
                background: `radial-gradient(600px 320px at 72% -8%, color-mix(in srgb, ${primary} 6%, transparent) 0%, transparent 60%), linear-gradient(180deg, color-mix(in srgb, ${background} 28%, ${paper}) 0%, color-mix(in srgb, ${background} 68%, ${paper}) 100%)`,
            }}
        >
            <div
                className="w-full max-w-[300px] rounded-[18px] p-4"
                style={{ background: paper, border: `1px solid ${line}`, boxShadow: shadowCard }}
            >
                {centered && (
                    <div className="mb-5 flex items-center gap-3">
                        {props.logoUrl !== '' ? (
                            <img
                                src={props.logoUrl}
                                alt=""
                                className="size-9 rounded-[12px] object-contain"
                            />
                        ) : (
                            <div
                                className="grid size-9 place-items-center rounded-[12px] text-sm font-bold text-white"
                                style={{ background: primary }}
                            >
                                {initial}
                            </div>
                        )}
                        <span className="text-sm font-semibold">{props.appName}</span>
                    </div>
                )}

                <h3
                    className="text-xl font-semibold tracking-tight"
                    style={{ fontFamily: 'Syne, Source Sans 3, sans-serif' }}
                >
                    {title}
                </h3>
                <p className="mt-2 text-sm leading-relaxed" style={{ color: muted }}>
                    {subtitle}
                </p>

                {view === 'login' && (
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
                                                border: `1px solid ${line}`,
                                                background: 'transparent',
                                                color: ink,
                                            }}
                                        >
                                            Continue with {provider.label}
                                        </button>
                                    ))}
                                </div>
                                {enabledMethods.length > 0 && (
                                    <div
                                        className="my-3 flex items-center gap-2 text-[10px] uppercase tracking-wide"
                                        style={{ color: faint }}
                                    >
                                        <span style={{ flex: 1, height: 1, background: line }} />
                                        or
                                        <span style={{ flex: 1, height: 1, background: line }} />
                                    </div>
                                )}
                            </>
                        )}

                        {enabledMethods.length > 1 && (
                            <div
                                className="mt-4 flex gap-1 rounded-[10px] p-1"
                                style={{ background: field, border: `1px solid ${line}` }}
                            >
                                {enabledMethods.map((option) => (
                                    <button
                                        key={option.id}
                                        type="button"
                                        onClick={() => setMethod(option.id)}
                                        className="flex-1 rounded-[8px] px-2 py-1.5 text-[11px] font-semibold transition-colors"
                                        style={
                                            method === option.id
                                                ? { background: paper, color: ink }
                                                : { color: muted }
                                        }
                                    >
                                        {option.label}
                                    </button>
                                ))}
                            </div>
                        )}

                        {method === 'password' && props.loginMethods.password && (
                            <div className="mt-4 space-y-3">
                                <label className="block text-[12px] font-semibold">
                                    Email
                                    <input
                                        name="email"
                                        readOnly
                                        value="alex@example.com"
                                        className="mt-1.5 w-full rounded-[11px] px-3 py-2 text-sm outline-none"
                                        style={inputStyle}
                                    />
                                </label>
                                <label className="block text-[12px] font-semibold">
                                    Password
                                    <input
                                        name="password"
                                        readOnly
                                        type="password"
                                        value="passwordpassword"
                                        className="mt-1.5 w-full rounded-[11px] px-3 py-2 text-sm outline-none"
                                        style={inputStyle}
                                    />
                                </label>
                            </div>
                        )}

                        {method === 'otp' && props.loginMethods.email_otp && (
                            <div className="mt-4 space-y-3">
                                <label className="block text-[12px] font-semibold">
                                    Email
                                    <input
                                        name="email"
                                        readOnly
                                        value="alex@example.com"
                                        className="mt-1.5 w-full rounded-[11px] px-3 py-2 text-sm outline-none"
                                        style={inputStyle}
                                    />
                                </label>
                                <p className="text-[11px]" style={{ color: muted }}>
                                    We’ll email you a one-time code. No password needed.
                                </p>
                            </div>
                        )}

                        {method === 'passkey' && props.loginMethods.passkey && (
                            <p className="mt-4 text-[11px]" style={{ color: muted }}>
                                Use Face ID, Touch ID, or a security key.
                            </p>
                        )}

                        {props.showForgotPasswordLink && (
                            <p className="mt-2 text-right">
                                <button
                                    type="button"
                                    onClick={() => {
                                        setForgotSent(false);
                                        setView('forgot');
                                    }}
                                    className="text-[12px] font-semibold"
                                    style={linkStyle}
                                >
                                    Forgot password?
                                </button>
                            </p>
                        )}

                        {legalBlock}

                        <button
                            type="button"
                            className="mt-5 w-full rounded-[11px] py-2.5 text-sm font-bold text-white"
                            style={{
                                background: primary,
                                boxShadow:
                                    '0 1px 2px rgba(16, 24, 40, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.14)',
                            }}
                        >
                            {method === 'password'
                                ? props.buttonLabel || 'Continue'
                                : method === 'otp'
                                  ? 'Send code'
                                  : 'Continue with passkey'}
                        </button>

                        {props.showSignupLink && (
                            <p className="mt-4 text-sm" style={{ color: muted }}>
                                Need an account?{' '}
                                <button
                                    type="button"
                                    onClick={() => setView('signup')}
                                    className="font-semibold"
                                    style={linkStyle}
                                >
                                    Sign up
                                </button>
                            </p>
                        )}
                    </>
                )}

                {view === 'signup' && (
                    <>
                        <div className="mt-5 space-y-3">
                            <label className="block text-[12px] font-semibold">
                                Name
                                <input
                                    name="name"
                                    readOnly
                                    value="Alex Rivera"
                                    className="mt-1.5 w-full rounded-[11px] px-3 py-2 text-sm outline-none"
                                    style={inputStyle}
                                />
                            </label>
                            <label className="block text-[12px] font-semibold">
                                Email
                                <input
                                    name="email"
                                    readOnly
                                    value="alex@example.com"
                                    className="mt-1.5 w-full rounded-[11px] px-3 py-2 text-sm outline-none"
                                    style={inputStyle}
                                />
                            </label>
                            <label className="block text-[12px] font-semibold">
                                Password
                                <input
                                    name="password"
                                    readOnly
                                    type="password"
                                    value="passwordpassword"
                                    className="mt-1.5 w-full rounded-[11px] px-3 py-2 text-sm outline-none"
                                    style={inputStyle}
                                />
                            </label>
                        </div>
                        {legalBlock}
                        <button
                            type="button"
                            className="mt-5 w-full rounded-[11px] py-2.5 text-sm font-bold text-white"
                            style={{
                                background: primary,
                                boxShadow:
                                    '0 1px 2px rgba(16, 24, 40, 0.14), inset 0 1px 0 rgba(255, 255, 255, 0.14)',
                            }}
                        >
                            Create account
                        </button>
                        <p className="mt-4 text-sm" style={{ color: muted }}>
                            Already have an account?{' '}
                            <button
                                type="button"
                                onClick={() => setView('login')}
                                className="font-semibold"
                                style={linkStyle}
                            >
                                Sign in
                            </button>
                        </p>
                    </>
                )}

                {view === 'forgot' &&
                    (forgotSent ? (
                        <>
                            <p
                                className="mt-5 rounded-[11px] border px-3 py-2.5 text-xs"
                                style={{
                                    borderColor: dark ? '#1f5137' : '#b7e4c7',
                                    background: dark ? '#13271d' : '#eefaf1',
                                    color: dark ? '#7ad9a8' : '#166534',
                                }}
                            >
                                If an account exists for that email, we sent password reset
                                instructions.
                            </p>
                            <button
                                type="button"
                                onClick={() => {
                                    setForgotSent(false);
                                    setView('login');
                                }}
                                className="mt-5 w-full rounded-[11px] py-2.5 text-sm font-bold text-white"
                                style={{ background: primary }}
                            >
                                Back to sign in
                            </button>
                        </>
                    ) : (
                        <>
                            <div className="mt-5 space-y-3">
                                <label className="block text-[12px] font-semibold">
                                    Email
                                    <input
                                        name="email"
                                        readOnly
                                        value="alex@example.com"
                                        className="mt-1.5 w-full rounded-[11px] px-3 py-2 text-sm outline-none"
                                        style={inputStyle}
                                    />
                                </label>
                            </div>
                            <button
                                type="button"
                                onClick={() => setForgotSent(true)}
                                className="mt-5 w-full rounded-[11px] py-2.5 text-sm font-bold text-white"
                                style={{ background: primary }}
                            >
                                Send reset link
                            </button>
                            <p className="mt-4 text-sm">
                                <button
                                    type="button"
                                    onClick={() => setView('login')}
                                    className="font-semibold"
                                    style={linkStyle}
                                >
                                    Back to sign in
                                </button>
                            </p>
                        </>
                    ))}

                {view === 'login' && (
                    <p className="mt-3 text-[10px]" style={{ color: faint }}>
                        Password min {props.passwordPolicy.min_length}
                        {props.passwordPolicy.require_mixed_case ? ' · mixed case' : ''}
                        {props.securityPolicy.mfa_required ? ' · MFA required' : ''}
                    </p>
                )}
            </div>
        </div>
    );

    return (
        <div
            className={
                centered
                    ? 'grid min-h-[480px] grid-cols-1 overflow-hidden'
                    : 'grid min-h-[480px] grid-cols-[minmax(0,0.85fr)_minmax(0,1.15fr)] overflow-hidden'
            }
            style={{ colorScheme: dark ? 'dark' : 'light', color: ink, background }}
        >
            {centered ? (
                formPanel
            ) : formLeft ? (
                <>
                    {formPanel}
                    {brandPanel}
                </>
            ) : (
                <>
                    {brandPanel}
                    {formPanel}
                </>
            )}
        </div>
    );
}

function moduleDescription(view: PreviewView, description: string): string {
    if (view === 'forgot') {
        return 'Reset your password to get back into your account.';
    }
    if (view === 'signup') {
        return 'Create your account to get started.';
    }
    return description || 'Sign in to continue to your account securely.';
}
