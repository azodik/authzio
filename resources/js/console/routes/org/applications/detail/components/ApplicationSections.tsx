import { useI18n } from '@/hooks/useI18n';
import type { ApplicationDraft, SetApplicationDraft } from './applicationEditor';
import { LoginBrandingSection } from './LoginBrandingSection';
import { LoginContentSection } from './LoginContentSection';

export function LoginSection({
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
        <section className="rounded-2xl border border-mist bg-paper-elevated p-6 shadow-card">
            <h2 className="font-display text-lg font-semibold">
                {t('console.page.app_login.ui_title')}
            </h2>
            <div className="mt-5 space-y-4">
                <LoginBrandingSection
                    draft={draft}
                    setDraft={setDraft}
                    uploading={uploading}
                    onUpload={onUpload}
                    onRemove={onRemove}
                    uploadingBackground={uploadingBackground}
                    onUploadBackground={onUploadBackground}
                    onRemoveBackground={onRemoveBackground}
                />
                <LoginContentSection draft={draft} setDraft={setDraft} />
            </div>
        </section>
    );
}
