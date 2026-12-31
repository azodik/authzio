import { loginThemePresets } from '@/components/login-preview/themePresets';
import { useI18n } from '@/hooks/useI18n';
import type { ApplicationDraft, SetApplicationDraft } from './applicationEditor';
import { loginInputClass as inputClass, LoginField } from './LoginField';

export function LoginBrandingSection({
    draft,
    setDraft,
    uploading,
    onUpload,
    onRemove,
    uploadingBackground,
    onUploadBackground,
    onRemoveBackground,
}: {
    draft: ApplicationDraft;
    setDraft: SetApplicationDraft;
    uploading: boolean;
    onUpload: (file: File) => void;
    onRemove: () => void;
    uploadingBackground: boolean;
    onUploadBackground: (file: File) => void;
    onRemoveBackground: () => void;
}) {
    const { t } = useI18n();
    return (
        <>
            <LoginField label={t('console.page.app_login.logo')}>
                <div className="flex items-center gap-3">
                    {draft.logoUrl && (
                        <img
                            src={draft.logoUrl}
                            alt=""
                            className="size-12 rounded-lg border border-mist object-contain"
                        />
                    )}
                    <label className="cursor-pointer rounded-lg border border-mist px-3 py-2 transition-colors hover:bg-fog">
                        {uploading
                            ? t('console.page.settings.uploading')
                            : t('console.page.app_login.upload_image')}
                        <input
                            name="logoFile"
                            type="file"
                            accept="image/png,image/jpeg,image/gif,image/webp"
                            className="sr-only"
                            disabled={uploading}
                            onChange={(event) => {
                                const file = event.target.files?.[0];
                                if (file) onUpload(file);
                            }}
                        />
                    </label>
                    {draft.logoUrl && (
                        <button type="button" onClick={onRemove} className="text-sm text-danger">
                            {t('console.common.remove')}
                        </button>
                    )}
                </div>
                <input
                    name="logoUrl"
                    value={draft.logoUrl}
                    onChange={(event) => setDraft({ ...draft, logoUrl: event.target.value })}
                    className={`${inputClass} mt-2`}
                />
            </LoginField>
            <div className="grid gap-4 sm:grid-cols-2">
                <LoginField label={t('console.page.app_login.primary_color')}>
                    <input
                        name="primaryColor"
                        type="color"
                        value={draft.primaryColor}
                        onChange={(event) =>
                            setDraft({ ...draft, primaryColor: event.target.value })
                        }
                        className="h-10 w-full"
                    />
                </LoginField>
                <LoginField label={t('console.page.app_login.background_color')}>
                    <input
                        name="backgroundColor"
                        type="color"
                        value={draft.backgroundColor}
                        onChange={(event) =>
                            setDraft({ ...draft, backgroundColor: event.target.value })
                        }
                        className="h-10 w-full"
                    />
                </LoginField>
            </div>
            {draft.loginLayout !== 'centered' && (
                <LoginField label={t('console.page.app_login.background_image')}>
                    <div className="flex flex-wrap items-center gap-3">
                        {draft.backgroundImageUrl && (
                            <img
                                src={draft.backgroundImageUrl}
                                alt=""
                                className="h-16 w-28 rounded-lg border border-mist object-cover"
                            />
                        )}
                        <label className="cursor-pointer rounded-lg border border-mist px-3 py-2 transition-colors hover:bg-fog">
                            {uploadingBackground
                                ? t('console.page.settings.uploading')
                                : t('console.page.app_login.upload_image')}
                            <input
                                name="backgroundImageFile"
                                type="file"
                                accept="image/png,image/jpeg,image/gif,image/webp"
                                className="sr-only"
                                disabled={uploadingBackground}
                                onChange={(event) => {
                                    const file = event.target.files?.[0];
                                    if (file) onUploadBackground(file);
                                }}
                            />
                        </label>
                        {draft.backgroundImageUrl && (
                            <button
                                type="button"
                                onClick={onRemoveBackground}
                                className="text-sm text-danger"
                            >
                                {t('console.common.remove')}
                            </button>
                        )}
                    </div>
                    <p className="mt-2 text-xs text-ink-soft/60">
                        {t('console.page.app_login.background_image_help')}
                    </p>
                    <input
                        name="backgroundImageUrl"
                        value={draft.backgroundImageUrl}
                        onChange={(event) =>
                            setDraft({ ...draft, backgroundImageUrl: event.target.value })
                        }
                        placeholder="https://…"
                        className={`${inputClass} mt-2`}
                    />
                </LoginField>
            )}
            <LoginField label={t('console.page.app_login.layout')}>
                <div className="grid gap-2 sm:grid-cols-3">
                    {(
                        [
                            {
                                value: 'centered',
                                labelKey: 'console.page.app_login.layout_centered',
                            },
                            {
                                value: 'form_right',
                                labelKey: 'console.page.app_login.layout_right',
                            },
                            {
                                value: 'form_left',
                                labelKey: 'console.page.app_login.layout_left',
                            },
                        ] as const
                    ).map((option) => {
                        const selected = draft.loginLayout === option.value;
                        return (
                            <label
                                key={option.value}
                                className={`flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2.5 text-sm transition-colors ${
                                    selected
                                        ? 'border-teal bg-teal/5 font-medium'
                                        : 'border-mist hover:bg-fog/60'
                                }`}
                            >
                                <input
                                    type="radio"
                                    name="login_layout"
                                    value={option.value}
                                    checked={selected}
                                    onChange={() =>
                                        setDraft((current) => ({
                                            ...current,
                                            loginLayout: option.value,
                                        }))
                                    }
                                />
                                {t(option.labelKey)}
                            </label>
                        );
                    })}
                </div>
            </LoginField>
            <LoginField label={t('console.page.app_login.theme_preset')}>
                <div className="grid gap-2 sm:grid-cols-2">
                    {loginThemePresets.map((preset) => {
                        const selected = draft.loginThemePreset === preset.value;
                        return (
                            <label
                                key={preset.value}
                                className={`flex cursor-pointer items-center justify-between gap-2 rounded-lg border px-3 py-2.5 text-sm transition-colors ${
                                    selected
                                        ? 'border-teal bg-teal/5 font-medium'
                                        : 'border-mist hover:bg-fog/60'
                                }`}
                            >
                                <input
                                    type="radio"
                                    name="login_theme_preset"
                                    value={preset.value}
                                    checked={selected}
                                    onChange={() =>
                                        setDraft((current) => ({
                                            ...current,
                                            loginThemePreset: preset.value,
                                            primaryColor: preset.primary,
                                            backgroundColor: preset.background,
                                            loginThemeTokens: { ...preset.tokens },
                                        }))
                                    }
                                />
                                <span className="flex items-center gap-2">
                                    <span className="flex -space-x-1">
                                        <span
                                            className="size-3.5 rounded-full border border-mist"
                                            style={{ background: preset.swatch[0] }}
                                        />
                                        <span
                                            className="size-3.5 rounded-full border border-mist"
                                            style={{ background: preset.swatch[1] }}
                                        />
                                    </span>
                                    {preset.label}
                                </span>
                            </label>
                        );
                    })}
                </div>
            </LoginField>
            <LoginField label={t('console.theme')}>
                <div className="grid gap-2 sm:grid-cols-2">
                    {(
                        [
                            { value: 'light', labelKey: 'console.theme.light' },
                            { value: 'dark', labelKey: 'console.theme.dark' },
                        ] as const
                    ).map((option) => {
                        const selected = draft.loginTheme === option.value;
                        return (
                            <label
                                key={option.value}
                                className={`flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2.5 text-sm transition-colors ${
                                    selected
                                        ? 'border-teal bg-teal/5 font-medium'
                                        : 'border-mist hover:bg-fog/60'
                                }`}
                            >
                                <input
                                    type="radio"
                                    name="login_theme"
                                    value={option.value}
                                    checked={selected}
                                    onChange={() =>
                                        setDraft((current) => ({
                                            ...current,
                                            loginTheme: option.value,
                                        }))
                                    }
                                />
                                {t(option.labelKey)}
                            </label>
                        );
                    })}
                </div>
            </LoginField>
        </>
    );
}
