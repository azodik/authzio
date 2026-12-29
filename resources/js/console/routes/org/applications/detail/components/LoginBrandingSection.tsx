import type { ApplicationDraft, SetApplicationDraft } from './applicationEditor';
import { loginInputClass as inputClass, LoginField } from './LoginField';

export function LoginBrandingSection({
    draft,
    setDraft,
    uploading,
    onUpload,
    onRemove,
}: {
    draft: ApplicationDraft;
    setDraft: SetApplicationDraft;
    uploading: boolean;
    onUpload: (file: File) => void;
    onRemove: () => void;
}) {
    return (
        <>
            <LoginField label="Logo">
                <div className="flex items-center gap-3">
                    {draft.logoUrl && (
                        <img
                            src={draft.logoUrl}
                            alt=""
                            className="size-12 rounded-lg border border-mist object-contain"
                        />
                    )}
                    <label className="cursor-pointer rounded-lg border border-mist px-3 py-2 transition-colors hover:bg-fog">
                        {uploading ? 'Uploading…' : 'Upload image'}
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
                            Remove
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
                <LoginField label="Primary color">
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
                <LoginField label="Background color">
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
            <LoginField label="Layout">
                <div className="grid gap-2 sm:grid-cols-3">
                    {(
                        [
                            { value: 'centered', label: 'Centered' },
                            { value: 'form_right', label: 'Form on right' },
                            { value: 'form_left', label: 'Form on left' },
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
                                {option.label}
                            </label>
                        );
                    })}
                </div>
            </LoginField>
            <LoginField label="Theme">
                <div className="grid gap-2 sm:grid-cols-2">
                    {(
                        [
                            { value: 'light', label: 'Light' },
                            { value: 'dark', label: 'Dark' },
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
                                {option.label}
                            </label>
                        );
                    })}
                </div>
            </LoginField>
        </>
    );
}
