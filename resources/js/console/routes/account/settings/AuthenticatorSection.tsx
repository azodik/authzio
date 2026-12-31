import { useMutation } from '@tanstack/react-query';
import { type FormEvent, useState } from 'react';
import { useAuth } from '@/auth/AuthContext';
import { TrustedHtml } from '@/components/TrustedHtml';
import { useDemoPolicy } from '@/hooks/useDemoPolicy';
import { useI18n } from '@/hooks/useI18n';
import { apiPost } from '@/lib/api';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, btnSecondaryClass, cx, inputClass } from '@/lib/ui';
import type { MfaSetup } from './types';

export function AuthenticatorSection() {
    const { user, refresh } = useAuth();
    const { t } = useI18n();
    const demo = useDemoPolicy();
    const mfaLocked = demo.isDenied('auth.mfa');

    const [setup, setSetup] = useState<MfaSetup | null>(null);
    const [confirmCode, setConfirmCode] = useState('');
    const [disableCode, setDisableCode] = useState('');
    const [recoveryCodes, setRecoveryCodes] = useState<string[] | null>(null);
    const setupMutation = useMutation({
        mutationFn: () => apiPost<MfaSetup>('/api/v1/auth/mfa/setup'),
        onError: (error) => toastError(error, t('console.page.settings.mfa_setup_failed')),
    });
    const confirmMutation = useMutation({
        mutationFn: (code: string) =>
            apiPost<{ recovery_codes: string[]; warning?: string }>('/api/v1/auth/mfa/confirm', {
                code,
            }),
        onError: (error) => toastError(error, t('console.page.settings.mfa_confirm_failed')),
    });
    const disableMutation = useMutation({
        mutationFn: (code: string) => apiPost('/api/v1/auth/mfa/disable', { code }),
        onError: (error) => toastError(error, t('console.page.settings.mfa_disable_failed')),
    });
    const recoveryMutation = useMutation({
        mutationFn: (code: string) =>
            apiPost<{ recovery_codes: string[]; warning?: string }>(
                '/api/v1/auth/mfa/recovery-codes',
                { code },
            ),
        onError: (error) => toastError(error, t('console.page.settings.mfa_regenerate_failed')),
    });
    const mfaBusy =
        setupMutation.isPending ||
        confirmMutation.isPending ||
        disableMutation.isPending ||
        recoveryMutation.isPending;

    async function beginMfaSetup(): Promise<void> {
        setRecoveryCodes(null);

        try {
            const response = await setupMutation.mutateAsync();
            setSetup(response);
            setConfirmCode('');
        } catch {
            // Mutation reports the error.
        }
    }

    async function confirmMfaSetup(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        try {
            const response = await confirmMutation.mutateAsync(confirmCode.trim());
            setSetup(null);
            setConfirmCode('');
            setRecoveryCodes(response.recovery_codes);
            toastSuccess(response.warning ?? t('console.page.settings.mfa_enabled'));
            await refresh();
        } catch {
            // Mutation reports the error.
        }
    }

    async function disableMfa(event: FormEvent<HTMLFormElement>): Promise<void> {
        event.preventDefault();
        try {
            await disableMutation.mutateAsync(disableCode.trim());
            setDisableCode('');
            setRecoveryCodes(null);
            setSetup(null);
            toastSuccess(t('console.page.settings.mfa_disabled'));
            await refresh();
        } catch {
            // Mutation reports the error.
        }
    }

    async function regenerateRecoveryCodes(): Promise<void> {
        const code = window.prompt('Enter an authenticator or recovery code to regenerate codes:');
        if (code === null || code.trim() === '') {
            return;
        }

        try {
            const response = await recoveryMutation.mutateAsync(code.trim());
            setRecoveryCodes(response.recovery_codes);
            toastSuccess(response.warning ?? t('console.page.settings.recovery_regenerated'));
        } catch {
            // Mutation reports the error.
        }
    }

    return (
        <section
            id="authenticator"
            className="scroll-mt-8 rounded-xl border border-mist bg-paper-elevated p-6 shadow-card"
        >
            <h2 className="font-display text-base font-semibold text-ink">
                {t('console.page.settings.authenticator_title')}
            </h2>
            <p className="mt-2 text-sm text-ink-soft/65">
                {t('console.page.settings.authenticator_desc')}
            </p>

            {!user?.mfa_enabled && setup === null ? (
                <button
                    type="button"
                    disabled={mfaBusy || mfaLocked}
                    onClick={() => {
                        void beginMfaSetup();
                    }}
                    className={cx(
                        btnPrimaryClass,
                        'mt-5 px-4 py-2.5 text-sm font-semibold text-paper',
                    )}
                >
                    {mfaBusy
                        ? t('console.page.settings.starting')
                        : t('console.page.settings.enable_authenticator')}
                </button>
            ) : null}

            {setup !== null ? (
                <div className="mt-5 space-y-4">
                    <TrustedHtml
                        html={setup.qr_svg}
                        className="inline-block rounded-lg border border-mist bg-paper p-3 [&_svg]:block"
                    />
                    <p className="text-sm text-ink-soft/70">
                        {t('console.page.settings.manual_secret')}{' '}
                        <code className="font-mono text-ink">{setup.secret}</code>
                    </p>
                    <form className="space-y-3" onSubmit={confirmMfaSetup}>
                        <label className="block text-sm">
                            <span className="mb-1.5 block font-medium text-ink">
                                {t('console.page.settings.confirm_code_label')}
                            </span>
                            <input
                                name="confirmCode"
                                type="text"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                required
                                value={confirmCode}
                                onChange={(event) => setConfirmCode(event.target.value)}
                                className={cx(
                                    inputClass,
                                    'w-full px-3 py-2.5 text-ink tracking-widest',
                                )}
                            />
                        </label>
                        <div className="flex flex-wrap gap-2">
                            <button
                                type="submit"
                                disabled={mfaBusy || mfaLocked}
                                className={cx(
                                    btnPrimaryClass,
                                    'px-4 py-2.5 text-sm font-semibold text-paper',
                                )}
                            >
                                {mfaBusy
                                    ? t('console.page.settings.confirming')
                                    : t('console.page.settings.confirm_enable')}
                            </button>
                            <button
                                type="button"
                                disabled={mfaBusy || mfaLocked}
                                onClick={() => {
                                    setSetup(null);
                                    setConfirmCode('');
                                }}
                                className={cx(
                                    btnSecondaryClass,
                                    'px-4 py-2.5 text-sm text-ink-soft',
                                )}
                            >
                                {t('console.common.cancel')}
                            </button>
                        </div>
                    </form>
                </div>
            ) : null}

            {user?.mfa_enabled ? (
                <div className="mt-5 space-y-4">
                    <form className="space-y-3" onSubmit={disableMfa}>
                        <label className="block text-sm">
                            <span className="mb-1.5 block font-medium text-ink">
                                {t('console.page.settings.disable_code_label')}
                            </span>
                            <input
                                name="disableCode"
                                type="text"
                                autoComplete="one-time-code"
                                required
                                value={disableCode}
                                onChange={(event) => setDisableCode(event.target.value)}
                                className={cx(inputClass, 'w-full px-3 py-2.5 text-ink')}
                            />
                        </label>
                        <div className="flex flex-wrap gap-2">
                            <button
                                type="submit"
                                disabled={mfaBusy || mfaLocked}
                                className="rounded-lg border border-danger/40 px-4 py-2.5 text-sm font-semibold text-danger transition-colors hover:bg-danger/5 disabled:opacity-60"
                            >
                                {t('console.page.settings.disable_mfa')}
                            </button>
                            <button
                                type="button"
                                disabled={mfaBusy || mfaLocked}
                                onClick={() => {
                                    void regenerateRecoveryCodes();
                                }}
                                className={cx(btnSecondaryClass, 'px-4 py-2.5 text-sm text-ink')}
                            >
                                {t('console.page.settings.regenerate_recovery')}
                            </button>
                        </div>
                    </form>
                </div>
            ) : null}

            {recoveryCodes !== null ? (
                <div className="mt-5 rounded-xl border border-teal/30 bg-teal/5 p-4">
                    <p className="text-sm font-semibold text-ink">
                        {t('console.page.settings.store_recovery')}
                    </p>
                    <ul className="mt-3 grid grid-cols-2 gap-2 font-mono text-sm text-ink">
                        {recoveryCodes.map((code) => (
                            <li key={code}>{code}</li>
                        ))}
                    </ul>
                </div>
            ) : null}
        </section>
    );
}
