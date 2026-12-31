import { useMutation } from '@tanstack/react-query';
import { type FormEvent, useCallback, useMemo, useState } from 'react';
import { useI18n } from '@/hooks/useI18n';
import { apiPost, apiPut } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';
import type { Permission, Role } from '@/types';

export type PermissionGroupOption = {
    slug: string;
    label: string;
};

export function RoleForm({
    organizationId,
    role,
    catalog,
    groupLabels,
    onSaved,
    onCancel,
}: {
    organizationId: string;
    role: Role | null;
    catalog: Permission[];
    groupLabels: PermissionGroupOption[];
    onSaved: () => void;
    onCancel: () => void;
}) {
    const { t } = useI18n();
    const [name, setName] = useState(role?.name ?? '');
    const [description, setDescription] = useState(role?.description ?? '');
    const [selectedPermissions, setSelectedPermissions] = useState<string[]>(
        (role?.permissions ?? []).map((permission) => permission.slug),
    );

    const saveRole = useMutation({
        mutationFn: (payload: {
            name: string;
            description: string | null;
            permissions: string[];
        }) =>
            role
                ? apiPut(orgApiPath(organizationId, `roles/${role.id}`), payload)
                : apiPost(orgApiPath(organizationId, 'roles'), payload),
        onError: (error) => toastError(error, t('console.page.roles.save_failed')),
    });

    const labelForGroup = useCallback(
        (group: string): string => {
            const translated = t(`permission.group.${group}`);
            if (translated !== `permission.group.${group}`) {
                return translated;
            }
            return groupLabels.find((item) => item.slug === group)?.label ?? group;
        },
        [groupLabels, t],
    );

    const groupedPermissions = useMemo(() => {
        const groups = new Map<string, Permission[]>();
        for (const permission of catalog) {
            const list = groups.get(permission.group) ?? [];
            list.push(permission);
            groups.set(permission.group, list);
        }

        const ordered =
            groupLabels.length > 0
                ? groupLabels.map((group) => group.slug).filter((slug) => groups.has(slug))
                : Array.from(groups.keys());

        for (const key of groups.keys()) {
            if (!ordered.includes(key)) {
                ordered.push(key);
            }
        }

        return ordered.map((slug) => [slug, groups.get(slug) ?? []] as const);
    }, [catalog, groupLabels]);

    function togglePermission(slug: string): void {
        setSelectedPermissions((current) =>
            current.includes(slug) ? current.filter((item) => item !== slug) : [...current, slug],
        );
    }

    function setGroupSelected(slugs: string[], selected: boolean): void {
        setSelectedPermissions((current) => {
            if (selected) {
                return Array.from(new Set([...current, ...slugs]));
            }
            return current.filter((slug) => !slugs.includes(slug));
        });
    }

    function groupState(slugs: string[]): 'all' | 'some' | 'none' {
        const selected = slugs.filter((slug) => selectedPermissions.includes(slug)).length;
        if (selected === 0) {
            return 'none';
        }
        if (selected === slugs.length) {
            return 'all';
        }
        return 'some';
    }

    async function onSubmit(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        try {
            await saveRole.mutateAsync({
                name: name.trim(),
                description: description.trim() || null,
                permissions: selectedPermissions,
            });
            toastSuccess(role ? t('console.page.roles.updated') : t('console.page.roles.created'));
            onSaved();
        } catch {
            // Mutation reports the error.
        }
    }

    return (
        <form
            onSubmit={onSubmit}
            className="mb-8 rounded-xl border border-mist bg-paper-elevated p-6 shadow-card"
        >
            <h2 className="font-display text-lg font-semibold text-ink">
                {role ? t('console.page.roles.edit') : t('console.page.roles.new')}
            </h2>
            <p className="mt-1 text-sm text-ink-soft/60">{t('console.page.roles.groups_hint')}</p>
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
                <label className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.common.name')}
                    </span>
                    <input
                        name="name"
                        required
                        value={name}
                        onChange={(event) => setName(event.target.value)}
                        className={cx(inputClass, 'w-full px-3 py-2.5')}
                    />
                </label>
                <label className="text-sm">
                    <span className="mb-1.5 block font-medium text-ink">
                        {t('console.common.description')}
                    </span>
                    <input
                        name="description"
                        value={description}
                        onChange={(event) => setDescription(event.target.value)}
                        className={cx(inputClass, 'w-full px-3 py-2.5')}
                    />
                </label>
            </div>

            <div className="mt-6 space-y-5">
                {groupedPermissions.map(([group, permissions]) => {
                    const slugs = permissions.map((permission) => permission.slug);
                    const state = groupState(slugs);

                    return (
                        <div
                            key={group}
                            className="overflow-hidden rounded-xl border border-mist bg-paper"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2 border-b border-mist bg-fog/60 px-3 py-2.5">
                                <label className="flex items-center gap-2 text-sm font-semibold text-ink">
                                    <input
                                        name="selectAllPermissions"
                                        type="checkbox"
                                        checked={state === 'all'}
                                        ref={(element) => {
                                            if (element) {
                                                element.indeterminate = state === 'some';
                                            }
                                        }}
                                        onChange={(event) =>
                                            setGroupSelected(slugs, event.target.checked)
                                        }
                                    />
                                    {labelForGroup(group)}
                                    <span className="font-normal text-ink-soft/65">
                                        ({permissions.length})
                                    </span>
                                </label>
                                <div className="flex gap-2 text-xs">
                                    <button
                                        type="button"
                                        className="text-teal hover:text-teal-deep"
                                        onClick={() => setGroupSelected(slugs, true)}
                                    >
                                        {t('console.common.select_all')}
                                    </button>
                                    <button
                                        type="button"
                                        className="text-ink-soft/65 hover:text-ink"
                                        onClick={() => setGroupSelected(slugs, false)}
                                    >
                                        {t('console.common.clear')}
                                    </button>
                                </div>
                            </div>
                            <div className="grid gap-2 p-3 sm:grid-cols-2">
                                {permissions.map((permission) => (
                                    <label
                                        key={permission.id}
                                        className="flex items-start gap-2 rounded-lg border border-mist bg-paper-elevated px-3 py-2.5 text-sm transition-colors hover:bg-fog/60"
                                    >
                                        <input
                                            name={permission.slug}
                                            type="checkbox"
                                            className="mt-0.5"
                                            checked={selectedPermissions.includes(permission.slug)}
                                            onChange={() => togglePermission(permission.slug)}
                                        />
                                        <span>
                                            <span className="block font-medium text-ink">
                                                {permission.name}
                                            </span>
                                            {permission.description ? (
                                                <span className="mt-0.5 block text-xs text-ink-soft/65">
                                                    {permission.description}
                                                </span>
                                            ) : null}
                                        </span>
                                    </label>
                                ))}
                            </div>
                        </div>
                    );
                })}
            </div>

            <div className="mt-6 flex gap-3">
                <button
                    type="submit"
                    disabled={saveRole.isPending}
                    className={cx(btnPrimaryClass, 'px-4 py-2.5 text-sm font-semibold text-paper')}
                >
                    {saveRole.isPending
                        ? t('console.common.saving')
                        : role
                          ? t('console.page.roles.save')
                          : t('console.page.roles.create')}
                </button>
                <button
                    type="button"
                    onClick={onCancel}
                    className="rounded-lg px-4 py-2.5 text-sm text-ink-soft/70 transition-colors hover:bg-fog hover:text-ink"
                >
                    {t('console.common.cancel')}
                </button>
            </div>
        </form>
    );
}
