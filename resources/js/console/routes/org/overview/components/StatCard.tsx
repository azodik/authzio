import type { LucideIcon } from 'lucide-react';

type StatCardProps = {
    label: string;
    value: number | string;
    hint?: string;
    icon: LucideIcon;
};

export function StatCard({ label, value, hint, icon: Icon }: StatCardProps) {
    return (
        <div className="rounded-xl border border-mist bg-paper-elevated p-5 shadow-card">
            <div className="flex items-center justify-between gap-2">
                <p className="text-xs font-semibold uppercase tracking-wider text-ink-soft/65">
                    {label}
                </p>
                <Icon className="size-4 text-teal" strokeWidth={1.75} />
            </div>
            <p className="mt-3 font-display text-3xl font-semibold text-ink tabular-nums">
                {value}
            </p>
            {hint ? <p className="mt-1 text-xs text-ink-soft/65">{hint}</p> : null}
        </div>
    );
}
