import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

type EmptyStateProps = {
    title: string;
    description: string;
    icon?: LucideIcon;
    action?: ReactNode;
};

export function EmptyState({ title, description, icon: Icon, action }: EmptyStateProps) {
    return (
        <div className="relative flex min-h-60 flex-col items-center justify-center overflow-hidden rounded-xl border border-dashed border-mist bg-gradient-to-b from-paper-elevated to-paper px-6 py-14 text-center">
            <span
                aria-hidden="true"
                className="pointer-events-none absolute inset-x-12 top-0 h-px bg-gradient-to-r from-transparent via-ink/10 to-transparent"
            />
            {Icon ? (
                <span className="mb-4 inline-flex size-12 items-center justify-center rounded-xl bg-teal/10 text-teal ring-1 ring-teal/15">
                    <Icon className="size-6" strokeWidth={1.75} />
                </span>
            ) : null}
            <p className="font-display text-base font-semibold text-ink">{title}</p>
            <p className="mt-2 max-w-md text-sm leading-relaxed text-ink-soft/70">{description}</p>
            {action ? <div className="mt-6">{action}</div> : null}
        </div>
    );
}
