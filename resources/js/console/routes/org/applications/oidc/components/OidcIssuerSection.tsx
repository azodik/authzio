import { Copy } from 'lucide-react';
import type { OAuthClient, OidcSettings } from '@/types';

export function OidcIssuerSection({
    settings,
    activeApp,
}: {
    settings: OidcSettings;
    activeApp: OAuthClient;
}) {
    return (
        <section className="rounded-xl border border-mist bg-paper-elevated p-6 shadow-card">
            <h2 className="font-display text-lg font-semibold text-ink">Issuer</h2>
            <p className="mt-1 text-sm text-ink-soft/65">
                Resolved from your primary domain / Authzio subdomain.
            </p>
            <dl className="mt-5 space-y-3 text-sm">
                <Row label="Issuer" value={settings.issuer} copyable />
                <Row label="Discovery" value={settings.discovery_url} copyable />
                <Row label="JWKS" value={settings.endpoints.jwks_uri} copyable />
                <Row label="Authorize" value={settings.endpoints.authorization_endpoint} copyable />
                <Row label="Token" value={settings.endpoints.token_endpoint} copyable />
                <Row label="UserInfo" value={settings.endpoints.userinfo_endpoint} copyable />
            </dl>
            {activeApp.redirect_uris[0] ? (
                <div className="mt-5 rounded-lg border border-mist bg-fog p-4">
                    <p className="text-sm font-medium text-ink">Sample authorize URL</p>
                    <p className="mt-1 text-xs text-ink-soft/65">
                        No spaces between params. Encode spaces inside values (e.g. scope) as{' '}
                        <code>%20</code>.
                    </p>
                    <Row
                        label="Try"
                        value={`${settings.endpoints.authorization_endpoint}?${new URLSearchParams({
                            client_id: activeApp.id,
                            redirect_uri: activeApp.redirect_uris[0],
                            response_type: 'code',
                            scope: 'openid profile email',
                            state: 'example-state',
                            code_challenge: 'E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM',
                            code_challenge_method: 'S256',
                        }).toString()}`}
                        copyable
                    />
                </div>
            ) : (
                <p className="mt-4 text-xs text-ink-soft/65">
                    Add a redirect URI on the app to generate a sample authorize URL.
                </p>
            )}
            <p className="mt-4 text-xs text-ink-soft/65">
                Point app OIDC libraries at the discovery URL. Use subdomain host (e.g.
                demo-org.authzio.test) for tenant-correct issuer resolution.
            </p>
        </section>
    );
}

function Row({
    label,
    value,
    copyable = false,
}: {
    label: string;
    value: string;
    copyable?: boolean;
}) {
    return (
        <div className="flex flex-col gap-1 border-b border-fog pb-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
            <dt className="shrink-0 text-ink-soft/60">{label}</dt>
            <dd className="flex min-w-0 items-center gap-2 font-mono text-xs text-ink">
                <span className="truncate">{value}</span>
                {copyable && (
                    <button
                        type="button"
                        className="text-ink-soft/65 hover:text-ink"
                        aria-label={`Copy ${label}`}
                        onClick={() => {
                            void navigator.clipboard.writeText(value);
                        }}
                    >
                        <Copy className="size-3.5" strokeWidth={1.75} />
                    </button>
                )}
            </dd>
        </div>
    );
}
