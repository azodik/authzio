import type { CSSProperties } from 'react';
import type {
    LoginLayout,
    LoginMethods,
    LoginTheme,
    LoginThemePreset,
    LoginThemeTokenValue,
    PasswordPolicy,
    SecurityPolicy,
} from '../../types';

export type PreviewSocialButton = {
    provider: string;
    label: string;
};

export type LoginPreviewProps = {
    appName: string;
    logoUrl: string;
    primaryColor: string;
    backgroundColor: string;
    backgroundImageUrl: string;
    headline: string;
    description: string;
    buttonLabel: string;
    showSignupLink: boolean;
    showForgotPasswordLink: boolean;
    loginLayout: LoginLayout;
    loginTheme: LoginTheme;
    loginThemePreset: LoginThemePreset;
    termsUrl: string;
    privacyUrl: string;
    requireLegalAccept: boolean;
    passwordPolicy: PasswordPolicy;
    securityPolicy: SecurityPolicy;
    loginMethods: LoginMethods;
    socialProviders: PreviewSocialButton[];
    themeTokens: Record<string, LoginThemeTokenValue>;
};

export type PreviewView = 'login' | 'signup' | 'forgot';
export type LoginMethod = 'password' | 'otp' | 'passkey';

export type PreviewTheme = {
    dark: boolean;
    primary: string;
    background: string;
    ink: string;
    muted: string;
    faint: string;
    line: string;
    field: string;
    paper: string;
    shadowCard: string;
    inputStyle: CSSProperties;
    linkStyle: CSSProperties;
};
