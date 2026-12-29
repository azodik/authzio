import type { PreviewTheme } from './types';

export function PreviewField({
    label,
    name,
    type = 'text',
    value,
    theme,
}: {
    label: string;
    name: string;
    type?: string;
    value: string;
    theme: PreviewTheme;
}) {
    return (
        <label className="block text-[12px] font-semibold">
            {label}
            <input
                name={name}
                readOnly
                type={type}
                value={value}
                className="mt-1.5 w-full rounded-[11px] px-3 py-2 text-sm outline-none"
                style={theme.inputStyle}
            />
        </label>
    );
}

export function LegalBlock({
    theme,
    termsUrl,
    privacyUrl,
}: {
    theme: PreviewTheme;
    termsUrl: string;
    privacyUrl: string;
}) {
    return (
        <label
            className="mt-3 flex items-start gap-2 text-[11px] leading-relaxed"
            style={{ color: theme.muted }}
        >
            <input name="acceptLegal" type="checkbox" checked readOnly className="mt-0.5" />
            <span>
                I agree to the{' '}
                {termsUrl !== '' ? (
                    <a href={termsUrl} style={{ color: theme.primary }}>
                        Terms
                    </a>
                ) : (
                    'Terms'
                )}{' '}
                and{' '}
                {privacyUrl !== '' ? (
                    <a href={privacyUrl} style={{ color: theme.primary }}>
                        Privacy Policy
                    </a>
                ) : (
                    'Privacy Policy'
                )}
            </span>
        </label>
    );
}
