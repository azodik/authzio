import { Download, Upload } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/PageHeader';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { apiDownload, apiUpload } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, btnSecondaryClass, cardClass, cx } from '@/lib/ui';

export function ImportExportPage() {
    const organization = useActiveOrganization();
    const { t } = useI18n();
    const orgId = organization?.id ?? '';
    const [report, setReport] = useState<unknown>(null);
    const [pending, setPending] = useState(false);

    async function exportConfiguration() {
        try {
            await apiDownload(orgApiPath(orgId, 'export'), 'authzio-organization.json');
        } catch (error) {
            toastError(error, t('console.page.import_export.export_failed'));
        }
    }

    async function importConfiguration(file: File) {
        setPending(true);
        try {
            const form = new FormData();
            form.append('file', file);
            const response = await apiUpload<{ data: unknown }>(orgApiPath(orgId, 'import'), form);
            setReport(response.data);
            toastSuccess(t('console.page.import_export.import_completed'));
        } catch (error) {
            toastError(error, t('console.page.import_export.import_failed'));
        } finally {
            setPending(false);
        }
    }

    async function downloadTemplate() {
        await apiDownload(orgApiPath(orgId, 'import-sample'), 'authzio-import-sample.json');
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.import_export.title')}
                description={t('console.page.import_export.description')}
            />
            <div className="grid gap-4 md:grid-cols-2">
                <div className={cx(cardClass, 'p-5')}>
                    <h2 className="font-display text-base font-semibold text-ink">
                        {t('console.page.import_export.export_title')}
                    </h2>
                    <p className="mt-2 text-sm text-ink-soft/70">
                        {t('console.page.import_export.export_description')}
                    </p>
                    <button
                        type="button"
                        onClick={() => void exportConfiguration()}
                        className={cx(
                            btnPrimaryClass,
                            'mt-4 inline-flex items-center gap-2 px-4 py-2.5 text-sm',
                        )}
                    >
                        <Download className="size-4" />{' '}
                        {t('console.page.import_export.export_json')}
                    </button>
                </div>
                <div className={cx(cardClass, 'p-5')}>
                    <h2 className="font-display text-base font-semibold text-ink">
                        {t('console.page.import_export.import_title')}
                    </h2>
                    <p className="mt-2 text-sm text-ink-soft/70">
                        {t('console.page.import_export.import_description')}
                    </p>
                    <div className="mt-4 flex flex-wrap gap-2">
                        <label
                            className={cx(
                                btnPrimaryClass,
                                'inline-flex cursor-pointer items-center gap-2 px-4 py-2.5 text-sm',
                            )}
                        >
                            <Upload className="size-4" />{' '}
                            {pending
                                ? t('console.common.importing')
                                : t('console.page.import_export.choose_json')}
                            <input
                                type="file"
                                accept=".json,application/json"
                                className="hidden"
                                disabled={pending}
                                onChange={(event) => {
                                    const file = event.target.files?.[0];
                                    event.target.value = '';
                                    if (file) void importConfiguration(file);
                                }}
                            />
                        </label>
                        <button
                            type="button"
                            className={cx(btnSecondaryClass, 'px-4 py-2.5 text-sm')}
                            onClick={() => void downloadTemplate()}
                        >
                            {t('console.page.import_export.sample_json')}
                        </button>
                    </div>
                </div>
            </div>
            {report ? (
                <div className="mt-6">
                    <h2 className="mb-2 font-display text-base font-semibold text-ink">
                        {t('console.page.import_export.report_title')}
                    </h2>
                    <pre className="overflow-x-auto rounded-xl border border-mist bg-paper-elevated p-4 text-xs">
                        {JSON.stringify(report, null, 2)}
                    </pre>
                </div>
            ) : null}
        </div>
    );
}
