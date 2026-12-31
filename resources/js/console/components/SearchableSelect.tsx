import { Check, ChevronDown, Search } from 'lucide-react';
import { type KeyboardEvent, useEffect, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { useI18n } from '@/hooks/useI18n';
import { cx } from '@/lib/ui';

export type SearchableOption = {
    value: string;
    label: string;
    description?: string;
    keywords?: string;
    disabled?: boolean;
};

type SearchableSelectProps = {
    value: string;
    onChange: (value: string) => void;
    options: SearchableOption[];
    placeholder?: string;
    searchPlaceholder?: string;
    emptyText?: string;
    ariaLabel?: string;
    name?: string;
    disabled?: boolean;
    size?: 'sm' | 'md';
    className?: string;
    buttonClassName?: string;
    menuClassName?: string;
};

type MenuPosition = {
    top?: number;
    bottom?: number;
    left: number;
    width: number;
};

export function SearchableSelect({
    value,
    onChange,
    options,
    placeholder,
    searchPlaceholder,
    emptyText,
    ariaLabel,
    name,
    disabled = false,
    size = 'md',
    className,
    buttonClassName,
    menuClassName,
}: SearchableSelectProps) {
    const { t } = useI18n();
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [activeIndex, setActiveIndex] = useState(0);
    const [position, setPosition] = useState<MenuPosition | null>(null);
    const rootRef = useRef<HTMLDivElement>(null);
    const menuRef = useRef<HTMLDivElement>(null);
    const buttonRef = useRef<HTMLButtonElement>(null);
    const searchRef = useRef<HTMLInputElement>(null);
    const optionRefs = useRef<Record<number, HTMLButtonElement | null>>({});

    const selected = options.find((option) => option.value === value);
    const filtered = useMemo(() => {
        const needle = query.trim().toLowerCase();
        if (needle === '') {
            return options;
        }
        return options.filter((option) =>
            `${option.label} ${option.description ?? ''} ${option.keywords ?? ''}`
                .toLowerCase()
                .includes(needle),
        );
    }, [options, query]);

    useEffect(() => {
        if (!open) {
            return;
        }
        const updatePosition = (): void => {
            const rect = buttonRef.current?.getBoundingClientRect();
            if (!rect) {
                return;
            }
            const width = Math.max(rect.width, 224);
            const left = Math.min(
                Math.max(8, rect.left),
                Math.max(8, window.innerWidth - width - 8),
            );
            const spaceBelow = window.innerHeight - rect.bottom;
            const openUp = spaceBelow < 280 && rect.top > spaceBelow;
            setPosition(
                openUp
                    ? { bottom: window.innerHeight - rect.top + 6, left, width }
                    : { top: rect.bottom + 6, left, width },
            );
        };
        updatePosition();
        window.addEventListener('resize', updatePosition);
        window.addEventListener('scroll', updatePosition, true);
        return () => {
            window.removeEventListener('resize', updatePosition);
            window.removeEventListener('scroll', updatePosition, true);
        };
    }, [open]);

    useEffect(() => {
        if (!open) {
            return;
        }
        const onPointerDown = (event: PointerEvent): void => {
            const target = event.target as Node;
            if (!rootRef.current?.contains(target) && !menuRef.current?.contains(target)) {
                setOpen(false);
            }
        };
        const onKeyDown = (event: globalThis.KeyboardEvent): void => {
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
    }, [open]);

    useEffect(() => {
        if (open) {
            searchRef.current?.focus();
        }
    }, [open]);

    useEffect(() => {
        if (!open) {
            return;
        }
        optionRefs.current[activeIndex]?.scrollIntoView({ block: 'nearest' });
    }, [activeIndex, open]);

    function openMenu(): void {
        if (disabled) {
            return;
        }
        const selectedIndex = options.findIndex((option) => option.value === value);
        setActiveIndex(Math.max(selectedIndex, 0));
        setQuery('');
        setOpen(true);
    }

    function closeMenu(restoreFocus = false): void {
        setOpen(false);
        if (restoreFocus) {
            buttonRef.current?.focus();
        }
    }

    function commit(next: string): void {
        onChange(next);
        closeMenu(true);
    }

    function onButtonKeyDown(event: KeyboardEvent<HTMLButtonElement>): void {
        if (event.key === 'Escape') {
            closeMenu();
            return;
        }
        if (
            event.key === 'ArrowDown' ||
            event.key === 'ArrowUp' ||
            event.key === 'Enter' ||
            event.key === ' '
        ) {
            event.preventDefault();
            if (open) {
                closeMenu();
            } else {
                openMenu();
            }
        }
    }

    function onSearchKeyDown(event: KeyboardEvent<HTMLInputElement>): void {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeMenu(true);
            return;
        }
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            setActiveIndex((index) => Math.min(Math.max(filtered.length - 1, 0), index + 1));
            return;
        }
        if (event.key === 'ArrowUp') {
            event.preventDefault();
            setActiveIndex((index) => Math.max(0, index - 1));
            return;
        }
        if (event.key === 'Enter') {
            event.preventDefault();
            const option = filtered[activeIndex];
            if (option && !option.disabled) {
                commit(option.value);
            }
        }
    }

    const menu =
        open && position ? (
            <div
                ref={menuRef}
                style={position}
                className={cx(
                    'fixed z-[60] overflow-hidden rounded-xl border border-mist bg-paper-elevated shadow-pop',
                    menuClassName,
                )}
            >
                <div className="flex items-center gap-2 border-b border-mist px-3 py-2">
                    <Search
                        className="size-4 shrink-0 text-ink-soft/50"
                        strokeWidth={1.75}
                        aria-hidden="true"
                    />
                    <input
                        ref={searchRef}
                        type="text"
                        value={query}
                        onChange={(event) => {
                            setQuery(event.target.value);
                            setActiveIndex(0);
                        }}
                        onKeyDown={onSearchKeyDown}
                        placeholder={searchPlaceholder ?? t('console.common.search_options')}
                        aria-label={searchPlaceholder ?? t('console.common.search_options')}
                        autoComplete="off"
                        className="w-full bg-transparent text-sm text-ink outline-none placeholder:text-ink-soft/50"
                    />
                </div>
                <div
                    role="listbox"
                    aria-label={ariaLabel}
                    className="max-h-64 overflow-y-auto p-1.5"
                >
                    {filtered.length === 0 ? (
                        <p className="px-2.5 py-5 text-center text-sm text-ink-soft/60">
                            {emptyText ?? t('console.common.no_results')}
                        </p>
                    ) : (
                        filtered.map((option, index) => {
                            const isSelected = option.value === value;
                            return (
                                <button
                                    key={option.value}
                                    ref={(element) => {
                                        optionRefs.current[index] = element;
                                    }}
                                    type="button"
                                    role="option"
                                    aria-selected={isSelected}
                                    disabled={option.disabled}
                                    onMouseEnter={() => setActiveIndex(index)}
                                    onClick={() => commit(option.value)}
                                    className={cx(
                                        'flex w-full items-center justify-between gap-3 rounded-lg px-2.5 py-2 text-left text-sm transition-colors disabled:cursor-not-allowed disabled:opacity-45',
                                        index === activeIndex
                                            ? 'bg-fog text-ink'
                                            : 'text-ink-soft/80 hover:bg-fog/70 hover:text-ink',
                                        isSelected && 'font-medium text-ink',
                                    )}
                                >
                                    <span className="min-w-0">
                                        <span className="block truncate">{option.label}</span>
                                        {option.description ? (
                                            <span className="mt-0.5 block truncate text-xs text-ink-soft/55">
                                                {option.description}
                                            </span>
                                        ) : null}
                                    </span>
                                    {isSelected ? (
                                        <Check
                                            className="size-4 shrink-0 text-teal"
                                            strokeWidth={2}
                                            aria-hidden="true"
                                        />
                                    ) : null}
                                </button>
                            );
                        })
                    )}
                </div>
            </div>
        ) : null;

    return (
        <div ref={rootRef} className={cx('relative', className)}>
            {name ? <input type="hidden" name={name} value={value} /> : null}
            <button
                ref={buttonRef}
                type="button"
                disabled={disabled}
                aria-label={ariaLabel}
                aria-haspopup="listbox"
                aria-expanded={open}
                onClick={() => (open ? closeMenu() : openMenu())}
                onKeyDown={onButtonKeyDown}
                className={cx(
                    'flex w-full items-center justify-between gap-2 rounded-lg border border-mist bg-paper text-left text-ink outline-none transition-colors hover:border-ink/20 focus:border-teal focus:ring-2 focus:ring-teal/30 disabled:cursor-not-allowed disabled:opacity-60',
                    size === 'sm' ? 'h-9 px-2.5 text-sm' : 'px-3 py-2.5 text-sm',
                    buttonClassName,
                )}
            >
                <span className={cx('truncate', !selected && 'text-ink-soft/55')}>
                    {selected?.label ?? placeholder ?? t('console.common.select_placeholder')}
                </span>
                <ChevronDown
                    className={cx(
                        'size-4 shrink-0 text-ink-soft/55 transition-transform duration-150',
                        open && 'rotate-180',
                    )}
                    strokeWidth={1.75}
                    aria-hidden="true"
                />
            </button>
            {menu ? createPortal(menu, document.body) : null}
        </div>
    );
}
