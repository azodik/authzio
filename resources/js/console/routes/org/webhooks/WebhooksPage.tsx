import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus, Trash2 } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import { EmptyState } from '@/components/EmptyState';
import { PageHeader } from '@/components/PageHeader';
import { SkeletonRows } from '@/components/Skeleton';
import { useActiveOrganization } from '@/hooks/useActiveOrganization';
import { useI18n } from '@/hooks/useI18n';
import { apiDelete, apiGet, apiPost } from '@/lib/api';
import { orgApiPath } from '@/lib/orgApi';
import { toastError, toastSuccess } from '@/lib/toast';
import { btnPrimaryClass, btnSecondaryClass, cardClass, cx, inputClass } from '@/lib/ui';

type Webhook = {
    id: string;
    url: string;
    events: string[];
    description: string | null;
    is_active: boolean;
    last_success_at: string | null;
    failure_count: number;
};

export function WebhooksPage() {
    const organization = useActiveOrganization();
    const { t } = useI18n();
    const queryClient = useQueryClient();
    const orgId = organization?.id ?? '';
    const [url, setUrl] = useState('');
    const [description, setDescription] = useState('');
    const [selectedEvents, setSelectedEvents] = useState<string[]>(['*']);
    const [secret, setSecret] = useState<string | null>(null);

    const query = useQuery({
        queryKey: ['org', orgId, 'webhooks'],
        enabled: Boolean(orgId),
        queryFn: () =>
            apiGet<{ data: Webhook[]; available_events: string[] }>(orgApiPath(orgId, 'webhooks')),
    });

    if (!organization) {
        return (
            <EmptyState
                title={t('console.common.need_org_title')}
                description={t('console.page.webhooks.need_org')}
            />
        );
    }

    const events = query.data?.available_events ?? ['*'];

    async function createWebhook(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        try {
            const response = await apiPost<{ secret: string }>(orgApiPath(orgId, 'webhooks'), {
                url,
                description,
                events: selectedEvents,
            });
            setSecret(response.secret);
            setUrl('');
            setDescription('');
            void queryClient.invalidateQueries({ queryKey: ['org', orgId, 'webhooks'] });
            toastSuccess(t('console.page.webhooks.created'));
        } catch (error) {
            toastError(error, t('console.page.webhooks.create_failed'));
        }
    }

    async function removeWebhook(id: string) {
        try {
            await apiDelete(orgApiPath(orgId, `webhooks/${id}`));
            void queryClient.invalidateQueries({ queryKey: ['org', orgId, 'webhooks'] });
            toastSuccess(t('console.page.webhooks.deleted'));
        } catch (error) {
            toastError(error, t('console.page.webhooks.delete_failed'));
        }
    }

    async function testWebhook(id: string) {
        try {
            await apiPost(orgApiPath(orgId, `webhooks/${id}/test`));
            toastSuccess(t('console.page.webhooks.test_queued'));
        } catch (error) {
            toastError(error, t('console.page.webhooks.test_failed'));
        }
    }

    return (
        <div>
            <PageHeader
                title={t('console.page.webhooks.title')}
                description={t('console.page.webhooks.description')}
            />
            {secret ? (
                <div className="mb-4 rounded-xl border border-teal/30 bg-teal/5 p-4 text-sm">
                    <p className="font-medium">{t('console.page.webhooks.signing_secret')}</p>
                    <code className="mt-2 block overflow-x-auto rounded-lg bg-paper p-2 text-xs">
                        {secret}
                    </code>
                </div>
            ) : null}
            <form
                onSubmit={(event) => void createWebhook(event)}
                className={cx(cardClass, 'mb-6 space-y-3 p-4')}
            >
                <div className="grid gap-3 sm:grid-cols-[1.5fr_1fr]">
                    <input
                        required
                        type="url"
                        value={url}
                        onChange={(event) => setUrl(event.target.value)}
                        placeholder="https://example.com/webhooks/authzio"
                        className={cx(inputClass, 'px-3 py-2.5')}
                    />
                    <input
                        value={description}
                        onChange={(event) => setDescription(event.target.value)}
                        placeholder={t('console.page.webhooks.description_placeholder')}
                        className={cx(inputClass, 'px-3 py-2.5')}
                    />
                </div>
                <div className="flex flex-wrap gap-2">
                    {events.map((eventName) => (
                        <label
                            key={eventName}
                            className="inline-flex items-center gap-1.5 rounded-full border border-mist bg-fog px-2.5 py-1 text-xs"
                        >
                            <input
                                type="checkbox"
                                checked={selectedEvents.includes(eventName)}
                                onChange={(event) =>
                                    setSelectedEvents((current) =>
                                        event.target.checked
                                            ? [...current, eventName]
                                            : current.filter((item) => item !== eventName),
                                    )
                                }
                            />
                            {eventName}
                        </label>
                    ))}
                </div>
                <button
                    type="submit"
                    className={cx(
                        btnPrimaryClass,
                        'inline-flex items-center gap-2 px-4 py-2.5 text-sm',
                    )}
                >
                    <Plus className="size-4" /> {t('console.page.webhooks.add')}
                </button>
            </form>
            {query.isLoading ? <SkeletonRows rows={4} /> : null}
            {query.error ? (
                <p className="text-sm text-danger">{t('console.page.webhooks.load_failed')}</p>
            ) : null}
            {!query.isLoading && (query.data?.data.length ?? 0) === 0 ? (
                <EmptyState
                    title={t('console.page.webhooks.empty_title')}
                    description={t('console.page.webhooks.empty_description')}
                />
            ) : (
                <div className="space-y-3">
                    {(query.data?.data ?? []).map((webhook) => (
                        <div
                            key={webhook.id}
                            className={cx(
                                cardClass,
                                'flex flex-wrap items-center justify-between gap-3 p-4',
                            )}
                        >
                            <div className="min-w-0">
                                <p className="truncate font-medium text-ink">{webhook.url}</p>
                                <p className="mt-1 text-xs text-ink-soft/65">
                                    {webhook.description ||
                                        t('console.page.webhooks.default_description')}{' '}
                                    · {webhook.events.join(', ')}
                                </p>
                                <p className="mt-1 text-xs text-ink-soft/55">
                                    {t('console.page.webhooks.failures', {
                                        count: webhook.failure_count,
                                    })}{' '}
                                    · {t('console.page.webhooks.last_success')}{' '}
                                    {webhook.last_success_at
                                        ? new Date(webhook.last_success_at).toLocaleString()
                                        : t('console.page.api_keys.never')}
                                </p>
                            </div>
                            <div className="flex items-center gap-2">
                                <button
                                    type="button"
                                    className={cx(btnSecondaryClass, 'px-3 py-1.5 text-xs')}
                                    onClick={() => void testWebhook(webhook.id)}
                                >
                                    {t('console.page.webhooks.test')}
                                </button>
                                <button
                                    type="button"
                                    className="inline-flex size-8 items-center justify-center rounded-lg text-ink-soft/60 hover:bg-danger/10 hover:text-danger"
                                    onClick={() => void removeWebhook(webhook.id)}
                                    aria-label={t('console.page.webhooks.delete_aria', {
                                        url: webhook.url,
                                    })}
                                >
                                    <Trash2 className="size-4" />
                                </button>
                            </div>
                        </div>
                    ))}
                </div>
            )}
        </div>
    );
}
