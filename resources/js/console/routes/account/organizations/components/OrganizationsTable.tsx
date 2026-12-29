import { Pencil, Trash2 } from 'lucide-react';
import { useI18n } from '@/hooks/useI18n';
import type { Organization } from '@/types';

export function OrganizationsTable({
    organizations,
    activeId,
    onOpen,
    onEdit,
    onDelete,
}: {
    organizations: Organization[];
    activeId: string | null;
    onOpen: (org: Organization) => void;
    onEdit: (org: Organization) => void;
    onDelete: (org: Organization) => void;
}) {
    const { t } = useI18n();

    return (
        <div className="overflow-x-auto rounded-xl border border-mist bg-paper-elevated shadow-card">
            <table className="w-full text-left text-sm">
                <thead className="border-b border-mist bg-fog/60 text-xs uppercase tracking-wide text-ink-soft/70">
                    <tr>
                        <th className="px-4 py-3 font-medium">{t('console.common.name')}</th>
                        <th className="px-4 py-3 font-medium">{t('console.common.slug')}</th>
                        <th className="px-4 py-3 font-medium">{t('console.common.created')}</th>
                        <th className="px-4 py-3 font-medium"> </th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-mist">
                    {organizations.map((org) => {
                        const active = activeId === org.id;
                        return (
                            <tr
                                key={org.id}
                                className="cursor-pointer transition-colors hover:bg-fog/70"
                                onClick={() => onOpen(org)}
                                onKeyDown={(event) => {
                                    if (event.key === 'Enter' || event.key === ' ') {
                                        event.preventDefault();
                                        onOpen(org);
                                    }
                                }}
                                tabIndex={0}
                                aria-label={`${t('console.common.open')} ${org.name}`}
                            >
                                <td className="px-4 py-3 font-medium text-ink">
                                    {org.name}
                                    {active ? (
                                        <span className="ml-2 text-xs font-normal text-ink-soft/60">
                                            {t('console.common.last_opened')}
                                        </span>
                                    ) : null}
                                </td>
                                <td className="px-4 py-3 text-ink-soft/70">{org.slug}</td>
                                <td className="px-4 py-3 text-ink-soft/70">
                                    {org.created_at
                                        ? new Date(org.created_at).toLocaleDateString()
                                        : '—'}
                                </td>
                                <td className="px-4 py-3 text-right">
                                    <div className="flex items-center justify-end gap-2">
                                        <button
                                            type="button"
                                            aria-label={t('console.common.edit')}
                                            className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/60 transition-colors hover:bg-fog hover:text-ink"
                                            onClick={(event) => {
                                                event.stopPropagation();
                                                onEdit(org);
                                            }}
                                        >
                                            <Pencil className="size-4" />
                                        </button>
                                        <button
                                            type="button"
                                            aria-label={t('console.common.delete')}
                                            className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/60 transition-colors hover:bg-danger/10 hover:text-danger"
                                            onClick={(event) => {
                                                event.stopPropagation();
                                                onDelete(org);
                                            }}
                                        >
                                            <Trash2 className="size-4" />
                                        </button>
                                        <span className="min-h-10 px-3 text-sm font-medium text-teal">
                                            {t('console.common.open')}
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        );
                    })}
                </tbody>
            </table>
        </div>
    );
}
