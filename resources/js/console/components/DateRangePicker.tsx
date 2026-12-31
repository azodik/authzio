import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { cx } from '@/lib/ui';

function toIso(year: number, month: number, day: number): string {
    return `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
}

function parseIso(value: string): Date | null {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
    if (!match) {
        return null;
    }
    const year = Number(match[1]);
    const month = Number(match[2]) - 1;
    const day = Number(match[3]);
    if (!Number.isFinite(year) || !Number.isFinite(month) || !Number.isFinite(day)) {
        return null;
    }
    return new Date(year, month, day);
}

function formatDate(value: string): string {
    const date = parseIso(value);
    if (!date) {
        return value;
    }
    return new Intl.DateTimeFormat(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    }).format(date);
}

export function DateRangePicker({
    from,
    to,
    onChange,
    ariaLabel,
    className,
    disabled = false,
}: {
    from: string;
    to: string;
    onChange: (from: string, to: string) => void;
    ariaLabel?: string;
    className?: string;
    disabled?: boolean;
}) {
    const { t } = useI18n();
    const [open, setOpen] = useState(false);
    const [viewYear, setViewYear] = useState(() => new Date().getFullYear());
    const [viewMonth, setViewMonth] = useState(() => new Date().getMonth());
    const rootRef = useRef<HTMLDivElement>(null);
    const buttonRef = useRef<HTMLButtonElement>(null);

    useEffect(() => {
        if (!open) {
            return;
        }
        const anchor = parseIso(from) ?? new Date();
        setViewYear(anchor.getFullYear());
        setViewMonth(anchor.getMonth());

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
    }, [open, from]);

    const todayIso = useMemo(() => {
        const now = new Date();
        return toIso(now.getFullYear(), now.getMonth(), now.getDate());
    }, []);

    const monthLabel = new Intl.DateTimeFormat(undefined, {
        month: 'long',
        year: 'numeric',
    }).format(new Date(viewYear, viewMonth, 1));

    const weekdays = useMemo(() => {
        const formatter = new Intl.DateTimeFormat(undefined, { weekday: 'short' });
        return Array.from({ length: 7 }, (_, index) =>
            formatter.format(new Date(2024, 0, 7 + index)),
        );
    }, []);

    const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
    const firstWeekday = new Date(viewYear, viewMonth, 1).getDay();
    const cells: { key: string; day: number | null }[] = [
        ...Array.from({ length: firstWeekday }, (_, index) => ({
            key: `pad-${index}`,
            day: null,
        })),
        ...Array.from({ length: daysInMonth }, (_, index) => ({
            key: toIso(viewYear, viewMonth, index + 1),
            day: index + 1,
        })),
    ];

    function shiftMonth(delta: number): void {
        const next = new Date(viewYear, viewMonth + delta, 1);
        setViewYear(next.getFullYear());
        setViewMonth(next.getMonth());
    }

    function selectDay(day: number): void {
        const value = toIso(viewYear, viewMonth, day);
        if (from === '' || (from !== '' && to !== '')) {
            onChange(value, '');
            return;
        }
        if (value < from) {
            onChange(value, from);
        } else {
            onChange(from, value);
        }
        setOpen(false);
        buttonRef.current?.focus();
    }

    function isInRange(value: string): boolean {
        return from !== '' && to !== '' && value >= from && value <= to;
    }

    const label =
        from === '' && to === ''
            ? t('console.common.date_range')
            : from === to || to === ''
              ? from === ''
                  ? formatDate(to)
                  : formatDate(from)
              : `${formatDate(from)} – ${formatDate(to)}`;

    return (
        <div ref={rootRef} className={cx('relative', className)}>
            <button
                ref={buttonRef}
                type="button"
                disabled={disabled}
                aria-label={ariaLabel ?? t('console.common.date_range')}
                aria-haspopup="dialog"
                aria-expanded={open}
                onClick={() => setOpen((current) => !current)}
                className={cx(
                    'flex w-full items-center justify-between gap-2 rounded-lg border border-mist bg-paper px-3 py-2.5 text-left text-sm outline-none transition-colors hover:border-ink/20 focus:border-teal focus:ring-2 focus:ring-teal/30 disabled:cursor-not-allowed disabled:opacity-60',
                    from === '' && to === '' ? 'text-ink-soft/55' : 'text-ink',
                )}
            >
                <span className="truncate">{label}</span>
                <CalendarDays
                    className="size-4 shrink-0 text-ink-soft/55"
                    strokeWidth={1.75}
                    aria-hidden="true"
                />
            </button>

            {open ? (
                <div
                    role="dialog"
                    aria-label={ariaLabel ?? t('console.common.date_range')}
                    className="absolute top-[calc(100%+0.4rem)] left-0 z-50 w-[19.5rem] rounded-xl border border-mist bg-paper-elevated p-3 shadow-pop"
                >
                    <div className="flex items-center justify-between gap-2">
                        <button
                            type="button"
                            aria-label={t('console.common.previous')}
                            onClick={() => shiftMonth(-1)}
                            className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/65 transition-colors hover:bg-fog hover:text-ink"
                        >
                            <ChevronLeft className="size-4" strokeWidth={1.75} />
                        </button>
                        <span className="font-display text-sm font-semibold text-ink">
                            {monthLabel}
                        </span>
                        <button
                            type="button"
                            aria-label={t('console.common.next')}
                            onClick={() => shiftMonth(1)}
                            className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/65 transition-colors hover:bg-fog hover:text-ink"
                        >
                            <ChevronRight className="size-4" strokeWidth={1.75} />
                        </button>
                    </div>

                    <div className="mt-2 grid grid-cols-7 gap-1 text-center">
                        {weekdays.map((weekday) => (
                            <span
                                key={weekday}
                                className="py-1 text-[0.62rem] font-semibold uppercase tracking-wide text-ink-soft/45"
                            >
                                {weekday.slice(0, 2)}
                            </span>
                        ))}
                        {cells.map(({ key, day }) => {
                            if (day === null) {
                                return <span key={key} />;
                            }
                            const value = key;
                            const selected = value === from || value === to;
                            const inRange = isInRange(value);
                            return (
                                <button
                                    key={key}
                                    type="button"
                                    onClick={() => selectDay(day)}
                                    className={cx(
                                        'rounded-lg py-2 text-xs transition-colors',
                                        selected
                                            ? 'bg-primary font-semibold text-primary-foreground'
                                            : inRange
                                              ? 'bg-teal/10 text-teal'
                                              : 'text-ink-soft/75 hover:bg-fog hover:text-ink',
                                        value === todayIso && !selected && 'ring-1 ring-teal/40',
                                    )}
                                >
                                    {day}
                                </button>
                            );
                        })}
                    </div>

                    <div className="mt-3 flex items-center justify-between gap-2 border-t border-mist pt-2.5">
                        <button
                            type="button"
                            onClick={() => onChange('', '')}
                            className="text-xs font-medium text-ink-soft/60 hover:text-ink"
                        >
                            {t('console.common.clear')}
                        </button>
                        <button
                            type="button"
                            onClick={() => {
                                onChange(todayIso, todayIso);
                                setOpen(false);
                            }}
                            className="text-xs font-medium text-teal hover:text-teal-deep"
                        >
                            {t('console.common.today')}
                        </button>
                    </div>
                </div>
            ) : null}
        </div>
    );
}
