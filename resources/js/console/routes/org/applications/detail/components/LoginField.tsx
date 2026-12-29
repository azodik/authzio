import type { ReactNode } from 'react';
import { inputClass as baseInputClass, cx } from '@/lib/ui';

export const loginInputClass = cx(baseInputClass, 'w-full px-3 py-2.5 text-sm');

export function LoginField({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="block text-sm">
            <span className="mb-1.5 block font-medium">{label}</span>
            {children}
        </div>
    );
}
