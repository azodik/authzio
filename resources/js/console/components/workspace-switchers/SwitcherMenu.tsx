import { Check, ChevronDown } from 'lucide-react';
import { type ReactNode, useEffect, useId, useRef, useState } from 'react';

export function SwitcherMenu({
    label,
    triggerLabel,
    emptyLabel,
    children,
}: {
    label: string;
    triggerLabel: string;
    emptyLabel: string;
    children: ReactNode;
}) {
    const [open, setOpen] = useState(false);
    const rootRef = useRef<HTMLDivElement>(null);
    const menuId = useId();

    useEffect(() => {
        if (!open) {
            return;
        }

        const onPointerDown = (event: MouseEvent): void => {
            if (rootRef.current && !rootRef.current.contains(event.target as Node)) {
                setOpen(false);
            }
        };

        const onKeyDown = (event: KeyboardEvent): void => {
            if (event.key === 'Escape') {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', onPointerDown);
        window.addEventListener('keydown', onKeyDown);

        return () => {
            document.removeEventListener('mousedown', onPointerDown);
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [open]);

    return (
        <div ref={rootRef} className="relative">
            <p className="mb-1.5 text-[11px] font-semibold tracking-[0.14em] text-ink-soft/65 uppercase">
                {label}
            </p>
            <button
                type="button"
                aria-haspopup="listbox"
                aria-expanded={open}
                aria-controls={menuId}
                onClick={() => setOpen((value) => !value)}
                className="flex w-full items-center justify-between gap-2 rounded-lg border border-mist bg-paper px-3 py-2.5 text-left text-sm text-ink shadow-sm transition-colors hover:border-ink/20"
            >
                <span className="min-w-0 truncate font-medium">
                    {triggerLabel !== '' ? triggerLabel : emptyLabel}
                </span>
                <ChevronDown
                    className={`size-4 shrink-0 text-ink-soft/65 transition-transform ${open ? 'rotate-180' : ''}`}
                    strokeWidth={1.75}
                />
            </button>

            {open ? (
                <div
                    id={menuId}
                    role="listbox"
                    tabIndex={-1}
                    className="absolute z-30 mt-1.5 w-full overflow-hidden rounded-xl border border-mist bg-paper-elevated shadow-pop"
                    onClick={() => setOpen(false)}
                    onKeyDown={(event) => {
                        if (event.key === 'Escape') {
                            setOpen(false);
                        }
                    }}
                >
                    <div className="max-h-56 overflow-y-auto py-1">{children}</div>
                </div>
            ) : null}
        </div>
    );
}

export function MenuItem({
    active,
    onSelect,
    children,
}: {
    active?: boolean;
    onSelect: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            role="option"
            aria-selected={active === true}
            onClick={onSelect}
            className={[
                'flex w-full items-center gap-2 px-3 py-2.5 text-left text-sm transition-colors',
                active
                    ? 'bg-fog font-medium text-ink'
                    : 'text-ink-soft/80 hover:bg-fog/80 hover:text-ink',
            ].join(' ')}
        >
            <span className="min-w-0 flex-1 truncate">{children}</span>
            {active ? <Check className="size-3.5 shrink-0 text-teal" strokeWidth={2} /> : null}
        </button>
    );
}
