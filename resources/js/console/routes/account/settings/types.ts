export type MfaSetup = {
    secret: string;
    otpauth_url: string;
    qr_svg: string;
};

export type LinkedAccount = {
    provider: string;
    label: string;
    linked: boolean;
    provider_email: string | null;
    can_unlink: boolean;
    enabled: boolean;
};

export type LinkedAccountsResponse = {
    providers: Record<string, boolean>;
    accounts: LinkedAccount[];
};
