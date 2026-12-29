import type { EmailProviderDriver, EmailProviderInfo, EmailUsageSnapshot } from '@/types';

export type ProviderResponse = {
    entitlements: {
        allows_custom_email_provider: boolean;
        email_daily_limit: number | null;
        email_monthly_limit: number | null;
    };
    usage: EmailUsageSnapshot;
    provider: EmailProviderInfo | null;
    drivers: EmailProviderDriver[];
};

export type CredentialDraft = Record<string, string>;

export type DriverField = {
    key: string;
    labelKey: string;
    type?: string;
};
