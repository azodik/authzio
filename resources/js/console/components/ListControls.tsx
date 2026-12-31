import { Search } from 'lucide-react';
import type { ReactNode } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { btnSecondaryClass, cx, inputClass } from '@/lib/ui';

export function ListFilterBar({
    children,
    actions,
    className,
}: {
    children: ReactNode;
    actions?: ReactNode;
    className?: string;
}) {
    return (
        <div
            className={cx(
                'mb-4 rounded-2xl border border-mist bg-paper-elevated p-3 shadow-card ring-1 ring-ink/5',
                className,
            )}
        >
            <div className="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div className="flex min-w-0 flex-1 flex-wrap items-center gap-2">{children}</div>
                {actions ? (
                    <div className="flex shrink-0 items-center gap-2 self-end lg:self-center">
                        {actions}
                    </div>
                ) : null}
            </div>
        </div>
    );
}

export function ListSearchInput({
    value,
    onChange,
    placeholder,
    ariaLabel,
    className,
}: {
    value: string;
    onChange: (value: string) => void;
    placeholder: string;
    ariaLabel?: string;
    className?: string;
}) {
    return (
        <div className={cx('relative', className)}>
            <Search
                className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-ink-soft/45"
                strokeWidth={1.75}
                aria-hidden="true"
            />
            <input
                type="search"
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder={placeholder}
                aria-label={ariaLabel ?? placeholder}
                className={cx(inputClass, 'w-full py-2.5 pr-3 pl-9 text-sm')}
            />
        </div>
    );
}

export function ListPagination({
    page,
    totalPages,
    onPageChange,
    className,
}: {
    page: number;
    totalPages: number;
    onPageChange: (page: number) => void;
    className?: string;
}) {
    const { t } = useI18n();

    return (
        <div
            className={cx(
                'mt-4 flex flex-wrap items-center justify-between gap-3 text-sm text-ink-soft/70',
                className,
            )}
        >
            <span className="text-xs tabular-nums">
                {t('console.common.page_of', { page, total: Math.max(1, totalPages) })}
            </span>
            <div className="flex items-center gap-2">
                <button
                    type="button"
                    className={cx(btnSecondaryClass, 'px-3 py-1.5 text-sm')}
                    disabled={page <= 1}
                    onClick={() => onPageChange(Math.max(1, page - 1))}
                >
                    {t('console.common.previous')}
                </button>
                <button
                    type="button"
                    className={cx(btnSecondaryClass, 'px-3 py-1.5 text-sm')}
                    disabled={page >= totalPages}
                    onClick={() => onPageChange(Math.min(Math.max(1, totalPages), page + 1))}
                >
                    {t('console.common.next')}
                </button>
            </div>
        </div>
    );
}
