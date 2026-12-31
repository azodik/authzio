export type ApiKey = {
    id: number;
    name: string;
    scope: 'organization' | 'application';
    access: 'read_write' | 'read_only';
    application_id: string | null;
    abilities: string[];
    last_used_at: string | null;
    expires_at: string | null;
    created_at: string | null;
};

export type ApiKeysResponse = {
    data: ApiKey[];
};

export type CreateApiKeyResponse = {
    data: ApiKey;
    token: string;
    warning: string;
};
