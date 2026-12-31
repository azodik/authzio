import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { cx } from '@/lib/ui';

function parseMonth(value: string): { year: number; month: number } {
    const [yearValue, monthValue] = value.split('-');
    const now = new Date();
    const year = Number(yearValue);
    const month = Number(monthValue);
    if (!Number.isFinite(year) || !Number.isFinite(month) || month < 1 || month > 12) {
        return { year: now.getFullYear(), month: now.getMonth() };
    }
    return { year, month: month - 1 };
}

function formatMonth(year: number, month: number): string {
    return new Intl.DateTimeFormat(undefined, { month: 'long', year: 'numeric' }).format(
        new Date(year, month, 1),
    );
}

function monthValue(year: number, month: number): string {
    return `${year}-${String(month + 1).padStart(2, '0')}`;
}

export function MonthPicker({
    value,
    onChange,
    ariaLabel,
    className,
    disabled = false,
}: {
    value: string;
    onChange: (value: string) => void;
    ariaLabel?: string;
    className?: string;
    disabled?: boolean;
}) {
    const { t } = useI18n();
    const [open, setOpen] = useState(false);
    const [viewYear, setViewYear] = useState(() => parseMonth(value).year);
    const rootRef = useRef<HTMLDivElement>(null);
    const buttonRef = useRef<HTMLButtonElement>(null);
    const selected = parseMonth(value);
    const today = new Date();

    useEffect(() => {
        if (!open) {
            return;
        }
        setViewYear(parseMonth(value).year);
        const onPointerDown = (event: PointerEvent): void => {
            if (!rootRef.current?.contains(event.target as Node)) {
                setOpen(false);
            }
        };
        const onKeyDown = (event: KeyboardEvent): void => {
            if (event.key === 'Escape') {
                setOpen(false);
                buttonRef.current?.focus();
            }
        };
        document.addEventListener('pointerdown', onPointerDown);
        document.addEventListener('keydown', onKeyDown);
        return () => {
            document.removeEventListener('pointerdown', onPointerDown);
            document.removeEventListener('keydown', onKeyDown);
        };
    }, [open, value]);

    const months = Array.from({ length: 12 }, (_, month) =>
        new Intl.DateTimeFormat(undefined, { month: 'short' }).format(new Date(2026, month, 1)),
    );

    return (
        <div ref={rootRef} className={cx('relative', className)}>
            <button
                ref={buttonRef}
                type="button"
                disabled={disabled}
                aria-label={ariaLabel}
                aria-haspopup="dialog"
                aria-expanded={open}
                onClick={() => setOpen((current) => !current)}
                className="flex w-full items-center justify-between gap-2 rounded-lg border border-mist bg-paper px-3 py-2.5 text-left text-sm text-ink outline-none transition-colors hover:border-ink/20 focus:border-teal focus:ring-2 focus:ring-teal/30 disabled:cursor-not-allowed disabled:opacity-60"
            >
                <span className="truncate">{formatMonth(selected.year, selected.month)}</span>
                <CalendarDays
                    className="size-4 shrink-0 text-ink-soft/55"
                    strokeWidth={1.75}
                    aria-hidden="true"
                />
            </button>

            {open ? (
                <div
                    role="dialog"
                    aria-label={ariaLabel ?? t('console.common.select_month')}
                    className="absolute top-[calc(100%+0.4rem)] left-0 z-50 w-72 rounded-xl border border-mist bg-paper-elevated p-3 shadow-pop"
                >
                    <div className="flex items-center justify-between gap-2">
                        <button
                            type="button"
                            aria-label={t('console.common.previous_year')}
                            onClick={() => setViewYear((year) => year - 1)}
                            className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/65 transition-colors hover:bg-fog hover:text-ink"
                        >
                            <ChevronLeft className="size-4" strokeWidth={1.75} />
                        </button>
                        <span className="font-display text-sm font-semibold text-ink tabular-nums">
                            {viewYear}
                        </span>
                        <button
                            type="button"
                            aria-label={t('console.common.next_year')}
                            onClick={() => setViewYear((year) => year + 1)}
                            className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/65 transition-colors hover:bg-fog hover:text-ink"
                        >
                            <ChevronRight className="size-4" strokeWidth={1.75} />
                        </button>
                    </div>

                    <div className="mt-2 grid grid-cols-3 gap-1.5">
                        {months.map((label, month) => {
                            const isSelected =
                                selected.year === viewYear && selected.month === month;
                            const isCurrent =
                                today.getFullYear() === viewYear && today.getMonth() === month;
                            return (
                                <button
                                    key={label}
                                    type="button"
                                    onClick={() => {
                                        onChange(monthValue(viewYear, month));
                                        setOpen(false);
                                        buttonRef.current?.focus();
                                    }}
                                    className={cx(
                                        'rounded-lg px-2 py-2 text-sm transition-colors',
                                        isSelected
                                            ? 'bg-primary font-medium text-primary-foreground shadow-sm'
                                            : 'text-ink-soft/80 hover:bg-fog hover:text-ink',
                                        !isSelected &&
                                            isCurrent &&
                                            'ring-1 ring-teal/40 ring-inset text-teal',
                                    )}
                                >
                                    {label}
                                </button>
                            );
                        })}
                    </div>

                    <button
                        type="button"
                        onClick={() => {
                            onChange(monthValue(today.getFullYear(), today.getMonth()));
                            setOpen(false);
                            buttonRef.current?.focus();
                        }}
                        className="mt-3 w-full rounded-lg border border-mist px-2.5 py-1.5 text-xs font-medium text-ink-soft/70 transition-colors hover:bg-fog hover:text-ink"
                    >
                        {t('console.common.this_month')}
                    </button>
                </div>
            ) : null}
        </div>
    );
}
