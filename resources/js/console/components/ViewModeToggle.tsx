import { LayoutGrid, List } from 'lucide-react';
import { useCallback, useState } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { cx } from '@/lib/ui';

export type ViewMode = 'table' | 'grid';

export function useViewMode(storageKey: string): [ViewMode, (mode: ViewMode) => void] {
    const [mode, setMode] = useState<ViewMode>(() => {
        try {
            return localStorage.getItem(storageKey) === 'grid' ? 'grid' : 'table';
        } catch {
            return 'table';
        }
    });

    const updateMode = useCallback(
        (next: ViewMode): void => {
            setMode(next);
            try {
                localStorage.setItem(storageKey, next);
            } catch {
                /* ignore quota / private mode */
            }
        },
        [storageKey],
    );

    return [mode, updateMode];
}

export function ViewModeToggle({
    value,
    onChange,
    className,
}: {
    value: ViewMode;
    onChange: (mode: ViewMode) => void;
    className?: string;
}) {
    const { t } = useI18n();

    return (
        <fieldset
            className={cx(
                'm-0 inline-flex items-center gap-0.5 rounded-lg border border-mist bg-paper p-0.5',
                className,
            )}
            aria-label={t('console.common.view_mode')}
        >
            <button
                type="button"
                aria-pressed={value === 'table'}
                aria-label={t('console.common.view_table')}
                title={t('console.common.view_table')}
                onClick={() => onChange('table')}
                className={cx(
                    'inline-flex size-8 items-center justify-center rounded-md transition-colors',
                    value === 'table'
                        ? 'bg-teal/10 text-teal shadow-sm'
                        : 'text-ink-soft/55 hover:bg-fog hover:text-ink',
                )}
            >
                <List className="size-4" strokeWidth={1.75} />
            </button>
            <button
                type="button"
                aria-pressed={value === 'grid'}
                aria-label={t('console.common.view_grid')}
                title={t('console.common.view_grid')}
                onClick={() => onChange('grid')}
                className={cx(
                    'inline-flex size-8 items-center justify-center rounded-md transition-colors',
                    value === 'grid'
                        ? 'bg-teal/10 text-teal shadow-sm'
                        : 'text-ink-soft/55 hover:bg-fog hover:text-ink',
                )}
            >
                <LayoutGrid className="size-4" strokeWidth={1.75} />
            </button>
        </fieldset>
    );
}
