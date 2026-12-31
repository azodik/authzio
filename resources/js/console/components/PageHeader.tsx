import type { ReactNode } from 'react';

type PageHeaderProps = {
    title: string;
    description: string;
    action?: ReactNode;
};

export function PageHeader({ title, description, action }: PageHeaderProps) {
    return (
        <div className="mb-8 border-b border-mist/80 pb-6">
            <div className="flex flex-wrap items-center justify-between gap-4">
                <h1 className="min-w-0 font-display text-[1.65rem] font-bold tracking-tight text-ink sm:text-3xl">
                    {title}
                </h1>
                {action ? <div className="shrink-0">{action}</div> : null}
            </div>
            <p className="mt-1.5 max-w-2xl text-sm leading-relaxed text-ink-soft/60">
                {description}
            </p>
        </div>
    );
}
