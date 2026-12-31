# Authzio

**Open-source identity and access management for modern applications.**

Authzio gives you OAuth 2.1, OpenID Connect, hosted login, passkeys, MFA, enterprise SSO, organization RBAC, scoped API keys, request-level usage tracing, and end-user lifecycle management in one self-hostable platform. Run it on your own infrastructure under MIT, or use Authzio Cloud for managed operations and MAU billing.

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/images/screenshots/console-overview-dark.png">
    <img src="public/images/screenshots/console-overview.png" alt="Authzio console overview with organization metrics, sign-in analytics, and recent activity" width="960" />
  </picture>
</p>

<p align="center">
  <a href="https://github.com/azodik/authzio/actions/workflows/main.yml"><img src="https://github.com/azodik/authzio/actions/workflows/main.yml/badge.svg" alt="CI status" /></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-0B6E6E" alt="MIT License" /></a>
  <a href="https://github.com/sponsors/azodik"><img src="https://img.shields.io/badge/Sponsor%20Authzio-GitHub%20Sponsors-ea4aaa?style=for-the-badge&logo=github&logoColor=white" alt="Sponsor Authzio" /></a>
  <img src="https://img.shields.io/badge/PHP-8.6-777BB4?logo=php&logoColor=white" alt="PHP 8.6" />
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13" />
  <img src="https://img.shields.io/badge/OpenID%20Connect-OAuth%202.1-0B6E6E" alt="OAuth 2.1 and OpenID Connect" />
</p>

**By [Azodik Consulting Private Limited](https://azodik.com)** · [github.com/azodik/authzio](https://github.com/azodik/authzio)

---

## Why Authzio

- **Standards-first authentication.** OAuth 2.1 and OpenID Connect with authorization code + PKCE, refresh token rotation and reuse detection, consent, RP-initiated logout, client credentials, token exchange, device authorization, pushed authorization requests (PAR), dynamic client registration, JAR/JARM, DPoP, mTLS-bound tokens, discovery, JWKS, UserInfo, introspection, and revocation.
- **Login that fits your product.** Password, email OTP, social providers, WebAuthn passkeys, TOTP MFA with recovery codes, and enterprise OIDC SSO.
- **Organizations and RBAC.** Multi-tenant organizations, invitations, roles, fine-grained permissions, custom domains, and audit trails.
- **API observability and billing data.** Every API request receives a request ID and is persisted with organization, application, API key, method, path, status, latency, response size, and billable classification.
- **End-user lifecycle APIs.** Create users directly, import them from CSV, update profiles or active state, reset application passwords, revoke sessions, and export filtered lists.
- **Security controls for automation.** Organization-scoped and application-scoped API keys, service accounts, read-only keys, granular scopes, idempotency keys, key rotation, client secret rotation, active-session management, and request filtering.
- **Enterprise and developer integrations.** OIDC and SAML 2.0 enterprise SSO with email-domain routing and role mappings, SCIM 2.0 users/groups/discovery/bulk, signed retryable webhooks, service accounts with scoped tokens, organization import/export, health/readiness, Prometheus metrics, and scheduled API-log retention.
- **Self-host or cloud.** Run it yourself with Docker or Laravel, or use Authzio Cloud with managed operations and MAU-based billing.

## Product highlights

| Console overview | Usage & API tracing |
| --- | --- |
| <picture><source media="(prefers-color-scheme: dark)" srcset="public/images/screenshots/console-overview-dark.png"><img src="public/images/screenshots/console-overview.png" alt="Authzio organization overview" width="480" /></picture> | <picture><source media="(prefers-color-scheme: dark)" srcset="public/images/screenshots/console-usage-dark.png"><img src="public/images/screenshots/console-usage.png" alt="Authzio usage page with API request traces" width="480" /></picture> |
| **End-user management** | **Applications & OIDC** |
| <picture><source media="(prefers-color-scheme: dark)" srcset="public/images/screenshots/console-users-dark.png"><img src="public/images/screenshots/console-users.png" alt="Authzio end-user management table" width="480" /></picture> | <picture><source media="(prefers-color-scheme: dark)" srcset="public/images/screenshots/console-apps-dark.png"><img src="public/images/screenshots/console-apps.png" alt="Authzio applications list" width="480" /></picture> |
| **Service accounts** | **Import & export** |
| <picture><source media="(prefers-color-scheme: dark)" srcset="public/images/screenshots/console-service-accounts-dark.png"><img src="public/images/screenshots/console-service-accounts.png" alt="Authzio service accounts and scoped tokens" width="480" /></picture> | <picture><source media="(prefers-color-scheme: dark)" srcset="public/images/screenshots/console-import-export-dark.png"><img src="public/images/screenshots/console-import-export.png" alt="Authzio organization import and export" width="480" /></picture> |
| **Hosted login editor** | **Webhooks** |
| <picture><source media="(prefers-color-scheme: dark)" srcset="public/images/screenshots/console-app-context-dark.png"><img src="public/images/screenshots/console-app-context.png" alt="Authzio application editor with hosted login preview, layout, theme preset, and background image settings" width="480" /></picture> | <picture><source media="(prefers-color-scheme: dark)" srcset="public/images/screenshots/console-webhooks-dark.png"><img src="public/images/screenshots/console-webhooks.png" alt="Authzio webhook endpoints and event subscriptions" width="480" /></picture> |

### API usage and request traces

- `X-Request-Id` on every API response for correlation across logs and support tickets.
- Filter API traces by application, API key, method, status class, path, request ID, billable state, and date range.
- Dashboard summary with request volume, billable requests, error rate, latency, top applications, and top endpoints.
- CSV export of filtered API request traces for billing reconciliation and investigations.

### End-user management

- Organization-level and application-level APIs for end users.
- Create a user with an optional password that follows the application's password policy.
- Update profile, verification, and active state; reset passwords and revoke active OAuth tokens.
- Import from CSV or JSON; invalid rows are reported individually without aborting valid rows.
- Export filtered users as CSV and paginate/search the console list.

### OAuth 2.1 and OpenID Connect

- OAuth 2.1 authorization code flow with PKCE and refresh token rotation.
- Refresh-token family reuse detection revokes successor tokens when a consumed token is replayed.
- Optional explicit consent (`require_consent` or `prompt=consent`) with per-user/client scope memory.
- RP-initiated logout through the advertised `end_session_endpoint`.
- Client credentials for machine-to-machine access.
- Token introspection (`/api/oauth/introspect`) and revocation (`/api/oauth/revoke`).
- Client secret rotation with automatic token revocation.
- OpenID Connect discovery, JWKS, and UserInfo endpoints.
- Hosted login for web, SPA, native, and machine applications.

### Security operations

- Read-only and read/write API keys with expiry and rotation.
- Active console-session listing, individual revoke, and “sign out other sessions”.
- Signed outbound webhooks with delivery history and retry support.
- Per-key API rate limiting in addition to per-user and per-IP limits.
- Console password change that revokes personal access tokens and other console sessions.
- Application password policies and per-application session lifetimes.
- Audit logs with filtering by action, actor, resource, date, and search text.
- Security headers, JSON-only API mutations, CSRF protection, and strict per-organization authorization.

## Architecture

```mermaid
flowchart LR
    User[End user] -->|Hosted login, OIDC, MFA| App[Authzio]
    Admin[Console / API client] -->|Session or scoped API key| App
    App --> DB[(PostgreSQL)]
    App --> Cache[(Redis / Cache)]
    App --> Queue[Queue workers]
    Queue --> Mail[Transactional email]
    App -->|Webhooks & billing| Billing[Dodo Payments]
    App -->|Trace metadata| Trace[API request logs & usage]
    App -->|SSO discovery| IdP[Enterprise IdP]
```

The backend is Laravel 13 on PHP 8.6 with PostgreSQL and optional Redis. The console is a React single-page application served under `/console`. Marketing pages and documentation are server-rendered Blade views.

## Quick start

### Requirements

- PHP 8.6+ and Composer 2
- Node.js 26+ and npm
- PostgreSQL 15+
- Redis (optional locally, recommended in production)

### Laravel Herd (macOS)

```bash
git clone https://github.com/azodik/authzio.git
cd authzio
herd link authzio && herd secure authzio
composer install
cp .env.example .env && php artisan key:generate
# Create a PostgreSQL database named authzio, then:
php artisan migrate --seed
npm install && npm run dev
```

Open:

- Product site: `https://authzio.test`
- Console: `https://authzio.test/console`
- API reference: `https://authzio.test/docs/api`
- Documentation: `https://authzio.test/docs`

### Docker Compose

```bash
export APP_KEY=base64:$(openssl rand -base64 32)
docker compose up --build
```

Open `http://localhost:8080`. Local Compose seeds demo data when `AUTHZIO_SEED=true`.

To run the published image instead of building locally:

```bash
export APP_KEY=base64:$(openssl rand -base64 32)
docker compose -f docker-compose.yml -f docker-compose.ghcr.yml pull
docker compose -f docker-compose.yml -f docker-compose.ghcr.yml up -d
```

For browser E2E with Mailpit: `docker compose -f docker-compose.e2e.yml up -d`.

### Manual server

```bash
git clone https://github.com/azodik/authzio.git
cd authzio
composer install
cp .env.example .env && php artisan key:generate
# Set DB_* to your PostgreSQL instance and point the web server document root at public/
php artisan migrate --seed
npm install && npm run build
```

Use HTTPS locally when you can; cookies and OAuth redirects are safer over HTTPS.

### VPS (Ubuntu / Debian)

The repository includes a deployment helper for nginx, PHP-FPM, Node, Composer, Supervisor, queue workers, scheduler, and optional Let's Encrypt TLS:

```bash
git clone https://github.com/azodik/authzio.git /tmp/authzio-src
cd /tmp/authzio-src
sudo ./deploy.sh --bootstrap \
  --domain=auth.example.com \
  --email=ops@example.com
```

Point `/var/www/authzio/.env` at PostgreSQL, then run:

```bash
sudo /var/www/authzio/deploy.sh \
  --domain=auth.example.com \
  --email=ops@example.com \
  --seed
```

Templates live in [`deploy/`](deploy/).

## Demo access

Optional demo seed:

```bash
php artisan authzio:setup --with-demo
# or: php artisan db:seed --class=AuthzioSeeder
```

- Email: `demo@authzio.com`
- Password: `AuthzioDemo2026!` (read-only console)

The demo credentials and walkthrough are available at `/demo`. Opening the console from `/demo` pre-fills the demo email.

## API overview

The REST API lives under `/api/v1`, with OAuth/OIDC protocol endpoints under `/api/oauth`. The interactive OpenAPI reference with request and response examples is available at `/docs/api`.

Authenticate with an API key:

```bash
curl https://authzio.test/api/v1/organizations/$ORG_ID/usage \
  -H "Authorization: Bearer $AUTHZIO_API_KEY" \
  -H "Accept: application/json"
```

Every response includes an `X-Request-Id` header. Use it to find the exact trace in `GET /api/v1/organizations/{org_id}/usage/requests`.

### Core API resources

| Area | Endpoints |
| --- | --- |
| Authentication | `/api/v1/auth/*` (register, login, MFA, password, linked accounts, preferences) |
| Organizations | `/api/v1/organizations` and nested resources |
| Applications | `/api/v1/organizations/{org_id}/applications` |
| API keys | `/api/v1/organizations/{org_id}/api-keys` (create, rotate, revoke) |
| Service accounts | `/api/v1/organizations/{org_id}/service-accounts` and nested `/tokens` (create, rotate, revoke) |
| End users | `/api/v1/organizations/{org_id}/end-users` and `/applications/{app_id}/users` (show, suspend/reactivate, sessions, bulk, import, export, password, MFA reset, session revoke) |
| Import & export | `/api/v1/organizations/{org_id}/export`, `/import`, `/import-sample`, `/import-jobs/{job_id}` |
| Usage | `/api/v1/organizations/{org_id}/usage` and `/usage/requests`, plus `/applications/{app_id}/usage` (single or multi-app filters) |
| Audit logs | `/api/v1/organizations/{org_id}/audit-logs` (single or multi-app filters) |
| Billing | `/api/v1/organizations/{org_id}/billing` |
| OAuth/OIDC | `/api/oauth/token`, `/par`, `/register`, `/device/authorize`, `/introspect`, `/revoke`, `/userinfo`, `/oauth/logout`, `/.well-known/openid-configuration`, `/.well-known/jwks.json` |
| Webhooks | `/api/v1/organizations/{org_id}/webhooks` (deliveries, retry, test, rotate secret) |
| SCIM 2.0 | `/api/v1/scim/v2/organizations/{org_id}/Users`, `/Groups`, discovery docs, and `/Bulk` |
| Enterprise SSO | `/api/v1/organizations/{org_id}/sso-connections` (OIDC and SAML 2.0, discovery) |
| Operations | `/health`, `/ready`, `/metrics` |

### Example: create a read-only API key

```bash
curl -X POST https://authzio.test/api/v1/organizations/$ORG_ID/api-keys \
  -H "Authorization: Bearer $AUTHZIO_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Usage dashboard",
    "scope": "organization",
    "access": "read_only",
    "expires_at": "2027-01-01T00:00:00Z"
  }'
```

The new token is returned once. Read-only keys can call GET endpoints and are rejected on mutations.

### Example: import application end users

```bash
curl -X POST https://authzio.test/api/v1/organizations/$ORG_ID/applications/$APP_ID/users/import \
  -H "Authorization: Bearer $AUTHZIO_API_KEY" \
  -F "file=@users.csv"
```

Application user creation reuses an existing canonical identity by email and links it to the application. CSV columns: `application,name,email,password,is_active,email_verified`. The `application` column accepts an application name or ID and is optional for the application-scoped endpoint. Existing emails are updated and linked; invalid rows are returned with row-level errors.

Mutating API requests accept an `Idempotency-Key` header and replay the original response safely. Organization import also supports `dry_run=1` and queued imports through `import-jobs`. Applications can be retrieved in bulk with `GET /api/v1/organizations/{org_id}/applications?ids=id1,id2` or `application_ids[]=...`. Application user access can be bulk-managed with `POST /api/v1/organizations/{org_id}/applications/{app_id}/users/bulk` using `create`, `link`, and `unlink` operations.

Each organization can manage its own identity directory, application access, lifecycle controls, and administrative operations through the organization-scoped API using an organization service-account or OAuth client-credentials token.

## Configuration

Key environment variables (see `.env.example` for the full list):

| Variable | Purpose |
| --- | --- |
| `APP_KEY` | Laravel encryption key (required) |
| `APP_URL` | Public base URL used in links and OAuth callbacks |
| `DB_*` | PostgreSQL connection |
| `AUTHZIO_DOMAIN_ROOT` | Root domain for organization issuers and subdomains |
| `AUTHZIO_BILLING_ENABLED` | Enable or disable cloud billing |
| `AUTHZIO_PASSWORD_*` | Platform password policy defaults |
| `AUTHZIO_ACCESS_TOKEN_TTL` | Access token lifetime in seconds |
| `AUTHZIO_METRICS_TOKEN` | Optional Bearer token required by `/metrics` outside local/testing |
| `AUTHZIO_CHECK_BREACHED_PASSWORDS` | Enable HIBP breached-password checks (`true`/`false`) |
| `AUTHZIO_REFRESH_TOKEN_TTL` | Refresh token lifetime in seconds |
| `AUTHZIO_SESSION_LIFETIME` | Default session lifetime in minutes |
| `AUTHZIO_ASSETS_DISK` | Disk for uploaded logos and avatars |
| `CLOUDFLARE_CUSTOM_HOSTNAMES_ENABLED` | Enable Cloudflare for SaaS custom domain provisioning |

After pulling a new release, run `php artisan migrate` and restart queue workers.

## Testing and quality

CI runs formatting, type checks, linting, and PHPUnit on every pull request.

```bash
composer test
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --memory-limit=1G
npm run typecheck
npm run lint
php artisan authzio:launch-check
```

Local browser E2E (Playwright + Mailpit):

```bash
docker compose -f docker-compose.e2e.yml up -d
php artisan authzio:e2e-prepare
npm run test:e2e:install
npm run test:e2e
```

The E2E owner fixture is `e2e-owner@authzio.test` / `E2eTestPass123!`. Restore your normal `.env` after E2E.

## Deploying and releases

Authzio versioning follows SemVer. `VERSION` is the source of truth and `package.json` mirrors it for tooling; CI fails if they differ.

| Event | What runs |
| --- | --- |
| Pull request | Pint, typecheck, Biome lint, PHPUnit |
| Push to `main` | Quality checks, then multi-arch GHCR image publish (skipped for docs-only changes) |
| `VERSION` bump on `main` | Creates tag `vX.Y.Z` and a GitHub Release |
| Push tag `vX.Y.Z` | Runs the publish workflow |

Docker images are published for Linux `amd64` and `arm64` to `ghcr.io/azodik/authzio:<version>`.

See [CHANGELOG.md](CHANGELOG.md) for release notes, including breaking changes.

## Documentation

- In-app docs: `/docs`
- API reference: `/docs/api`
- OpenAPI JSON: `/api.json` in development when Scramble export is enabled
- Billing and MAU details: `/docs/billing`
- FAQ: `/docs/faq`

## Contributing

1. Create a feature branch from `main`.
2. Keep changes focused and add or update tests for behavior changes.
3. Run `composer test`, `./vendor/bin/pint --test`, and `npm run typecheck` before opening a pull request.
4. Use Conventional Commits for clear release notes.

Report security-sensitive issues privately to Azodik.

## Sponsor

Authzio is maintained by Azodik. If it helps your team, you can support ongoing development through [GitHub Sponsors](https://github.com/sponsors/azodik).

<p align="center">
  <a href="https://github.com/sponsors/azodik"><img src="https://img.shields.io/badge/Sponsor%20Authzio-GitHub%20Sponsors-ea4aaa?style=for-the-badge&logo=github&logoColor=white" alt="Sponsor Authzio" /></a>
</p>

## License

Authzio is released under the [MIT License](LICENSE).

Authzio Cloud is a managed offering by [Azodik Consulting Private Limited](https://azodik.com).
