import { Eye, EyeOff } from 'lucide-react';
import { type ReactNode, useId, useState } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { cx, inputClass } from '@/lib/ui';

type PasswordFieldProps = {
    label: string;
    value: string;
    onChange: (value: string) => void;
    autoComplete: string;
    name?: string;
    hint?: ReactNode;
};

export function PasswordField({
    label,
    value,
    onChange,
    autoComplete,
    name,
    hint,
}: PasswordFieldProps) {
    const { t } = useI18n();
    const id = useId();
    const [visible, setVisible] = useState(false);

    return (
        <div className="text-sm">
            <label htmlFor={id} className="mb-1.5 block font-medium text-ink">
                {label}
            </label>
            <div className="relative">
                <input
                    id={id}
                    name={name}
                    type={visible ? 'text' : 'password'}
                    autoComplete={autoComplete}
                    required
                    value={value}
                    onChange={(event) => onChange(event.target.value)}
                    className={cx(inputClass, 'w-full px-3 py-3 pr-11 text-ink')}
                />
                <button
                    type="button"
                    onClick={() => setVisible((current) => !current)}
                    aria-label={
                        visible ? t('console.auth.hide_password') : t('console.auth.show_password')
                    }
                    aria-pressed={visible}
                    className="absolute top-1/2 right-1.5 inline-flex size-8 -translate-y-1/2 items-center justify-center rounded-md text-ink-soft/65 transition-colors hover:bg-fog hover:text-ink focus-visible:ring-2 focus-visible:ring-teal/40 focus-visible:outline-none"
                >
                    {visible ? (
                        <EyeOff className="size-4" strokeWidth={1.75} />
                    ) : (
                        <Eye className="size-4" strokeWidth={1.75} />
                    )}
                </button>
            </div>
            {hint}
        </div>
    );
}
