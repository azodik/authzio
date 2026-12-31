import { useI18n } from '@/hooks/useI18n';
import { LegalBlock, PreviewField } from './PreviewFields';
import type { PreviewTheme } from './types';

export function SignupView({
    theme,
    termsUrl,
    privacyUrl,
    requireLegalAccept,
    onSignIn,
}: {
    theme: PreviewTheme;
    termsUrl: string;
    privacyUrl: string;
    requireLegalAccept: boolean;
    onSignIn: () => void;
}) {
    const { t } = useI18n();
    return (
        <>
            <div className="mt-5 space-y-3">
                <PreviewField
                    label={t('console.common.name')}
                    name="name"
                    value="Alex Rivera"
                    theme={theme}
                />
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
            {requireLegalAccept ? (
                <LegalBlock theme={theme} termsUrl={termsUrl} privacyUrl={privacyUrl} />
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
                {t('console.auth.create_account')}
            </button>
            <p className="mt-4 text-sm" style={{ color: theme.muted }}>
                {t('console.auth.have_account')}{' '}
                <button
                    type="button"
                    onClick={onSignIn}
                    className="font-semibold"
                    style={theme.linkStyle}
                >
                    {t('console.auth.sign_in')}
                </button>
            </p>
        </>
    );
}
