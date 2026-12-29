import { useState } from 'react';
import { ForgotView } from './ForgotView';
import { LoginView } from './LoginView';
import { SignupView } from './SignupView';
import { moduleDescription, resolvePreviewTheme } from './theme';
import type { LoginMethod, LoginPreviewProps, PreviewView } from './types';

/** Hosted-login preview: mirrors authorize layout; follows selected login theme, not console theme. */
export function LoginBoxPreview(props: LoginPreviewProps) {
    const initial = (props.appName.charAt(0) || 'A').toUpperCase();
    const theme = resolvePreviewTheme(props);
    const primary = theme.primary;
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
                background: `radial-gradient(600px 320px at 72% -8%, color-mix(in srgb, ${primary} 6%, transparent) 0%, transparent 60%), linear-gradient(180deg, color-mix(in srgb, ${theme.background} 28%, ${theme.paper}) 0%, color-mix(in srgb, ${theme.background} 68%, ${theme.paper}) 100%)`,
            }}
        >
            <div
                className="w-full max-w-[300px] rounded-[18px] p-4"
                style={{
                    background: theme.paper,
                    border: `1px solid ${theme.line}`,
                    boxShadow: theme.shadowCard,
                }}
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
                <p className="mt-2 text-sm leading-relaxed" style={{ color: theme.muted }}>
                    {subtitle}
                </p>

                {view === 'login' && (
                    <LoginView
                        props={props}
                        theme={theme}
                        enabledMethods={enabledMethods}
                        method={method}
                        setMethod={setMethod}
                        onForgot={() => {
                            setForgotSent(false);
                            setView('forgot');
                        }}
                        onSignup={() => setView('signup')}
                    />
                )}

                {view === 'signup' && (
                    <SignupView
                        theme={theme}
                        termsUrl={props.termsUrl}
                        privacyUrl={props.privacyUrl}
                        requireLegalAccept={props.requireLegalAccept}
                        onSignIn={() => setView('login')}
                    />
                )}

                {view === 'forgot' && (
                    <ForgotView
                        theme={theme}
                        forgotSent={forgotSent}
                        onSent={() => setForgotSent(true)}
                        onBack={() => {
                            setForgotSent(false);
                            setView('login');
                        }}
                    />
                )}

                {view === 'login' && (
                    <p className="mt-3 text-[10px]" style={{ color: theme.faint }}>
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
            style={{
                colorScheme: theme.dark ? 'dark' : 'light',
                color: theme.ink,
                background: theme.background,
            }}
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
