type ClassValue = string | false | null | undefined;

export function cx(...values: ClassValue[]): string {
    return values.filter(Boolean).join(' ');
}

export const cardClass =
    'rounded-xl border border-mist bg-paper-elevated p-5 shadow-card ring-1 ring-ink/5 transition-shadow';

export const btnPrimaryClass =
    'rounded-lg bg-primary text-primary-foreground shadow-sm transition-[background-color,box-shadow,opacity,transform] duration-150 hover:bg-primary/90 hover:shadow-pop active:translate-y-px focus-visible:ring-2 focus-visible:ring-primary/40 focus-visible:ring-offset-1 focus-visible:ring-offset-paper focus-visible:outline-none disabled:opacity-60';

export const btnSecondaryClass =
    'rounded-lg border border-mist bg-paper-elevated transition-[background-color,box-shadow,transform] duration-150 hover:bg-fog hover:shadow-pop active:translate-y-px focus-visible:ring-2 focus-visible:ring-teal/40 focus-visible:ring-offset-1 focus-visible:ring-offset-paper focus-visible:outline-none disabled:opacity-60';

export const btnDangerClass =
    'rounded-lg bg-danger text-white shadow-sm transition-[opacity,box-shadow,transform] duration-150 hover:opacity-90 hover:shadow-pop active:translate-y-px focus-visible:ring-2 focus-visible:ring-danger/40 focus-visible:ring-offset-1 focus-visible:ring-offset-paper focus-visible:outline-none disabled:opacity-60';

export const inputClass =
    'rounded-lg border border-mist bg-paper outline-none transition-colors focus:border-teal focus:ring-2 focus:ring-teal/30';

export const dropdownClass = 'rounded-xl border border-mist bg-paper-elevated shadow-pop';

export const dialogClass = 'rounded-xl border border-mist bg-paper-elevated shadow-overlay';

export const backdropClass = 'bg-ink/40 backdrop-blur-sm';

export const tableContainerClass =
    'overflow-x-auto rounded-xl border border-mist bg-paper-elevated shadow-card ring-1 ring-ink/5';

export const tableHeadRowClass = 'bg-fog/60 text-xs uppercase tracking-wide text-ink-soft/70';

export const badgeClass = 'rounded-full';
