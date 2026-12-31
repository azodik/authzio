import { useI18n } from '@/hooks/useI18n';
import { PreviewField } from './PreviewFields';
import type { PreviewTheme } from './types';

export function ForgotView({
    theme,
    forgotSent,
    onSent,
    onBack,
}: {
    theme: PreviewTheme;
    forgotSent: boolean;
    onSent: () => void;
    onBack: () => void;
}) {
    const { t } = useI18n();
    if (forgotSent) {
        return (
            <>
                <p
                    className="mt-5 rounded-[11px] border px-3 py-2.5 text-xs"
                    style={{
                        borderColor: theme.dark ? '#1f5137' : '#b7e4c7',
                        background: theme.dark ? '#13271d' : '#eefaf1',
                        color: theme.dark ? '#7ad9a8' : '#166534',
                    }}
                >
                    {t('If an account exists for that email, we sent password reset instructions.')}
                </p>
                <button
                    type="button"
                    onClick={onBack}
                    className="mt-5 w-full rounded-[11px] py-2.5 text-sm font-bold text-white"
                    style={{ background: theme.primary }}
                >
                    {t('console.auth.back_sign_in')}
                </button>
            </>
        );
    }

    return (
        <>
            <div className="mt-5 space-y-3">
                <PreviewField
                    label={t('console.common.email')}
                    name="email"
                    value="alex@example.com"
                    theme={theme}
                />
            </div>
            <button
                type="button"
                onClick={onSent}
                className="mt-5 w-full rounded-[11px] py-2.5 text-sm font-bold text-white"
                style={{ background: theme.primary }}
            >
                {t('console.auth.send_reset')}
            </button>
            <p className="mt-4 text-sm">
                <button
                    type="button"
                    onClick={onBack}
                    className="font-semibold"
                    style={theme.linkStyle}
                >
                    {t('console.auth.back_sign_in')}
                </button>
            </p>
        </>
    );
}
