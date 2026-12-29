import type { ApplicationDraft, SetApplicationDraft } from './applicationEditor';
import { LoginBrandingSection } from './LoginBrandingSection';
import { LoginContentSection } from './LoginContentSection';

export function LoginSection({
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
        <section className="rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
            <h2 className="font-display text-lg font-semibold">Login web UI</h2>
            <div className="mt-5 space-y-4">
                <LoginBrandingSection
                    draft={draft}
                    setDraft={setDraft}
                    uploading={uploading}
                    onUpload={onUpload}
                    onRemove={onRemove}
                />
                <LoginContentSection draft={draft} setDraft={setDraft} />
            </div>
        </section>
    );
}
