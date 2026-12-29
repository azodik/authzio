import type { SocialProviderKey } from '@/types';

export type SocialProviderRow = {
    provider: SocialProviderKey;
    label: string;
    description: string;
    configured: boolean;
    enabled: boolean;
    client_id: string | null;
    has_client_secret: boolean;
    scopes: string[];
    callback_url: string;
};

export type ProviderDraft = {
    client_id: string;
    client_secret: string;
    enabled: boolean;
};
