import { useMutation, useQueryClient } from '@tanstack/react-query';
import { KeyRound, RefreshCw } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { Link } from 'react-router';
import { useWorkspacePaths } from '@/hooks/useWorkspacePaths';
import { apiPost } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { queryKeys } from '@/lib/queryKeys';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, cx, inputClass } from '@/lib/ui';
import type { OidcSettings } from '@/types';

export function OidcSigningKeysSection({
    organizationId,
    activeAppId,
    settings,
}: {
    organizationId: string;
    activeAppId: string;
    settings: OidcSettings;
}) {
    const paths = useWorkspacePaths();
    const queryClient = useQueryClient();
    const [privateKey, setPrivateKey] = useState('');
    const [kid, setKid] = useState('');
    const canImport = settings.entitlements.allows_custom_jwks ?? false;

    const generateKey = useMutation({
        mutationFn: () =>
            apiPost<{ message: string; keys: OidcSettings['keys'] }>(
                orgApiPath(organizationId, 'signing-keys'),
                {},
            ),
        onSuccess: (response) => toastSuccess(response.message),
        onError: (error) => toastError(error, 'Failed to generate key.'),
    });
    const importKey = useMutation({
        mutationFn: (payload: { private_key: string; kid: string | null }) =>
            apiPost<{ message: string }>(orgApiPath(organizationId, 'signing-keys'), payload),
        onSuccess: (response) => toastSuccess(response.message),
        onError: (error) => toastError(error, 'Failed to import key.'),
    });

    async function onGenerate(): Promise<void> {
        try {
            await generateKey.mutateAsync();
            await queryClient.invalidateQueries({
                queryKey: queryKeys.org(organizationId).oidc(activeAppId),
            });
        } catch {
            // Mutation reports the error.
        }
    }

    async function onImport(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        try {
            await importKey.mutateAsync({
                private_key: privateKey,
                kid: kid.trim() || null,
            });
            setPrivateKey('');
            setKid('');
            await queryClient.invalidateQueries({
                queryKey: queryKeys.org(organizationId).oidc(activeAppId),
            });
        } catch {
            // Mutation reports the error.
        }
    }

    return (
        <>
            <section className="mt-8 rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 className="font-display text-lg font-semibold text-ink">
                            Signing keys (JWKS)
                        </h2>
                        <p className="mt-1 text-sm text-ink-soft/65">
                            ID tokens are signed with RS256. Free plans use managed keys; paid plans
                            can import a custom private key.
                        </p>
                    </div>
                    <button
                        type="button"
                        disabled={generateKey.isPending}
                        onClick={() => {
                            void onGenerate();
                        }}
                        className={cx(
                            btnPrimaryClass,
                            'inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium text-paper',
                        )}
                    >
                        <RefreshCw className="size-4" strokeWidth={1.75} />
                        Rotate / generate
                    </button>
                </div>

                <div className="mt-5 overflow-x-auto rounded-xl border border-mist">
                    <table className="w-full text-left text-sm">
                        <thead className="border-b border-mist bg-fog/60 text-xs uppercase tracking-wide text-ink-soft/70">
                            <tr>
                                <th className="px-4 py-3 font-medium">kid</th>
                                <th className="px-4 py-3 font-medium">alg</th>
                                <th className="px-4 py-3 font-medium">Status</th>
                                <th className="px-4 py-3 font-medium">Source</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-mist">
                            {settings.keys.map((key) => (
                                <tr key={key.id} className="transition-colors hover:bg-fog/40">
                                    <td className="px-4 py-3 font-mono text-xs text-ink">
                                        {key.kid}
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft/70">{key.alg}</td>
                                    <td className="px-4 py-3">
                                        {key.is_active ? (
                                            <span className="text-teal">Active</span>
                                        ) : (
                                            <span className="text-ink-soft/65">Rotated</span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-ink-soft/70">
                                        {key.is_custom ? 'Custom import' : 'Managed'}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>

            <section className="mt-8 rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
                <div className="flex items-center gap-2">
                    <KeyRound className="size-4 text-teal" strokeWidth={1.75} />
                    <h2 className="font-display text-lg font-semibold text-ink">
                        Import custom private key
                    </h2>
                </div>
                {canImport ? (
                    <form onSubmit={onImport} className="mt-5 space-y-4">
                        <label className="block text-sm">
                            <span className="mb-1.5 block font-medium text-ink">Optional kid</span>
                            <input
                                name="kid"
                                value={kid}
                                onChange={(event) => setKid(event.target.value)}
                                placeholder="my-key-1"
                                className={cx(inputClass, 'w-full px-3 py-2.5')}
                            />
                        </label>
                        <label className="block text-sm">
                            <span className="mb-1.5 block font-medium text-ink">
                                RSA private key (PEM)
                            </span>
                            <textarea
                                name="privateKey"
                                required
                                rows={10}
                                value={privateKey}
                                onChange={(event) => setPrivateKey(event.target.value)}
                                placeholder="-----BEGIN PRIVATE KEY-----&#10;…&#10;-----END PRIVATE KEY-----"
                                className={cx(
                                    inputClass,
                                    'w-full px-3 py-2.5 font-mono text-[13px]',
                                )}
                            />
                        </label>
                        <button
                            type="submit"
                            disabled={importKey.isPending}
                            className={cx(
                                btnPrimaryClass,
                                'px-4 py-2.5 text-sm font-semibold text-paper',
                            )}
                        >
                            Import & activate
                        </button>
                    </form>
                ) : (
                    <p className="mt-4 text-sm text-ink-soft/65">
                        Custom JWKS import is a paid feature. Free orgs get an auto-generated RS256
                        key pair on first use.{' '}
                        <Link to={paths.billing} className="text-teal hover:text-teal-deep">
                            Upgrade
                        </Link>
                    </p>
                )}
            </section>
        </>
    );
}
