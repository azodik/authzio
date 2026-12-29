import type { EmailProviderDriver } from '@/types';
import type { DriverField } from './types';

export const driverFields: Record<EmailProviderDriver, DriverField[]> = {
    smtp: [
        { key: 'host', labelKey: 'console.page.email_provider.field.host' },
        { key: 'port', labelKey: 'console.page.email_provider.field.port' },
        { key: 'encryption', labelKey: 'console.page.email_provider.field.encryption' },
        { key: 'username', labelKey: 'console.page.email_provider.field.username' },
        {
            key: 'password',
            labelKey: 'console.page.email_provider.field.password',
            type: 'password',
        },
    ],
    resend: [
        {
            key: 'api_key',
            labelKey: 'console.page.email_provider.field.api_key',
            type: 'password',
        },
    ],
    postmark: [
        {
            key: 'api_key',
            labelKey: 'console.page.email_provider.field.server_token',
            type: 'password',
        },
    ],
    ses: [
        { key: 'key', labelKey: 'console.page.email_provider.field.access_key_id' },
        {
            key: 'secret',
            labelKey: 'console.page.email_provider.field.secret_access_key',
            type: 'password',
        },
        { key: 'region', labelKey: 'console.page.email_provider.field.region' },
    ],
    mailgun: [
        { key: 'domain', labelKey: 'console.page.email_provider.field.domain' },
        {
            key: 'api_key',
            labelKey: 'console.page.email_provider.field.api_key',
            type: 'password',
        },
        { key: 'endpoint', labelKey: 'console.page.email_provider.field.endpoint' },
    ],
};
