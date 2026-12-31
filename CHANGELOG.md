# Changelog

All notable changes to Authzio are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Release notes are generated automatically from merged pull requests and commits
when a SemVer tag (`vX.Y.Z`) is published. See `.github/workflows/ghcr-publish.yml`.

## [Unreleased]

### Added

- Application-scoped usage APIs: `GET /api/v1/organizations/{org_id}/applications/{app_id}/usage`,
  `/usage/requests`, and `/usage/requests/export`, plus application filtering on audit logs.
- Multi-application filters on organization audit logs and usage (`application_id`,
  `application_ids[]`, or comma-separated `application_ids`), plus `ids`/`application_ids`
  filtering on the applications list.
- Single-resource show endpoints for end users and service accounts.
- Service accounts, scoped service-account tokens, organization import/export jobs, signed webhooks,
  SAML 2.0 SSO, SCIM groups/discovery/bulk, PAR, dynamic client registration, device flow, JAR/JARM,
  token exchange, DPoP, mTLS-bound tokens, OIDC back-channel/front-channel logout, signing key
  algorithms, and API idempotency.
- New service-account, webhook, import/export, app-context, and dark/light console screenshots plus
  refreshed light/dark demo tour GIFs.

- Bulk application-user operations: `POST /api/v1/organizations/{org_id}/applications/{app_id}/users/bulk`
  with `create`, `link`, and `unlink` actions.
- End-user lifecycle endpoints: `POST /end-users/{user_id}/suspend`, `POST /end-users/{user_id}/reactivate`,
  `GET /end-users/{user_id}/sessions`, and `DELETE /end-users/{user_id}/sessions/{session_id}`.
- Application user creation now reuses an existing canonical identity by email and links it to the
  application instead of creating a duplicate user or failing.
- Audit log metadata now records the real initiating credential (`initiator_type`,
  `initiator_service_account_id`, `initiator_oauth_client_id`, `initiator_token_id`,
  `initiator_api_key_id`, and `request_id`) so service-account and OAuth-client actions are attributable.

### Fixed

- Hosted login’s Sign up link now opens a working account-creation flow when `show_signup_link` is enabled, links the new canonical user to the application, and issues the authorization code; it is rejected when self-service signup is disabled.
- Application-context sidebar links for Email templates, SSO, Social login, Email delivery, API keys, and Webhooks now preserve `/apps/{appId}` instead of dropping back to organization scope.

### Changed

- Application context in the console now exposes app-scoped Usage and Audit logs pages alongside
  End-users, OIDC, and shared organization settings.
- Primary and danger buttons now always render white text.

## [0.0.3] — 2026-12-29

### Added

- **OIDC session lifecycle.** RP-initiated logout at `/oauth/logout` with
  `id_token_hint` verification and registered `post_logout_redirect_uris`,
  optional consent (`require_consent` / `prompt=consent`) with remembered
  scopes, and refresh-token family rotation with reuse detection.
- **Active session controls.** `GET /api/v1/auth/sessions`,
  `DELETE /api/v1/auth/sessions/{session_id}`, and
  `POST /api/v1/auth/sessions/revoke-others`, plus an Account Settings section
  showing device, IP, last activity, current-session state, and revoke actions.
- **Signed outbound webhooks.** Organization webhook endpoints with encrypted
  signing secrets, event filters, delivery history, test deliveries, secret
  rotation, HMAC-SHA256 signatures, and queue retries.
- **SCIM 2.0 provisioning.** Organization-scoped `/Users` and `/Groups` SCIM
  endpoints for creating, listing, updating, deactivating, and removing members.
- **Operational endpoints and retention.** `/health`, `/ready`, guarded `/metrics`
  Prometheus output, and the scheduled `authzio:prune-api-logs` command.
- **Documentation experience.** API-backed docs search, responsive three-column
  docs layout, quickstart guides for React, Laravel, Node, and Python, and a
  redesigned docs landing page.
- **API request tracing and usage analytics.** Every API request receives an
  `X-Request-Id` header and is persisted with organization, application, API
  key, method, path, status, latency, response size, and billable classification.
- Organization usage endpoints: `GET /api/v1/organizations/{org_id}/usage`,
  `GET .../usage/requests`, and `GET .../usage/requests/export` for filtered CSV
  billing and investigation exports.
- Console **Usage** page with API traffic summary, daily request chart, top
  applications, top endpoints, filtered request traces, pagination, and CSV
  export.
- End-user management API for organizations and applications: create, update,
  reset password, remove from application, CSV/JSON import, and CSV export.
- Console end-user controls for creating users, importing CSV files, resetting
  passwords, removing users, filtering, pagination, and export.
- Read-only API keys plus API key rotation
  (`POST /api/v1/organizations/{org_id}/api-keys/{api_key_id}/rotate`).
- OAuth client secret rotation
  (`POST /api/v1/organizations/{org_id}/applications/{app_id}/rotate-secret`)
  with automatic revocation of existing tokens.
- Account password change endpoint (`POST /api/v1/auth/password`) that revokes
  personal access tokens and other console sessions.
- Filterable, paginated audit logs with CSV export
  (`GET /api/v1/organizations/{org_id}/audit-logs` and `.../export`).
- New `end_users.write`, `usage.read`, and API reporting fields in usage monthly
  summaries with coverage in PHPUnit.

### Changed

- API key rate limiting is now bucketed per token, so one key cannot exhaust
  another key's budget.
- Public metadata and locale endpoints are cached with ETag and cache headers.
- End-user listing now queries users directly instead of paginating duplicate
  application links, and includes active/verification filters with pagination
  links.
- New API documentation examples cover usage, end-user management, password
  changes, API key rotation, and client secret rotation.
- README and landing page redesigned around API observability, security, and
  end-user lifecycle management, with updated console screenshots.

### Security

- Read-only API keys are enforced server-side for all non-safe HTTP methods.
- Password changes and end-user password resets revoke affected OAuth tokens.
- API error responses and usage traces include request IDs for correlation
  without exposing request bodies or credentials.

## [0.0.2] — 2026-12-29

### Breaking changes

- **REST API routes changed.** Legacy endpoints were removed and the API now
  uses canonical `/api/v1` resource routes with short route identifiers such as
  `org_id` and `app_id`. Update clients that call the previous paths.
- Invitation acceptance moved to `PATCH /api/v1/invitations/{invitation_id}`
  with `{ "status": "accepted" }`; pending invitations are listed at
  `GET /api/v1/users/me/invitations`.
- Organization API resources are now nested under
  `/api/v1/organizations/{org_id}/...` (members, roles, applications, domains,
  email templates, email provider, social providers, SSO, billing, OIDC, audit
  logs, metrics, and API keys).
- Public API documentation now uses API-key Bearer authentication; session and
  Sanctum internals are not part of the public contract.

### Added

- Organization CRUD, API-key management, signing-key creation, and organization
  metrics/sign-in analytics endpoints.
- Organization-scoped and application-scoped API keys with enforced abilities.
- Scalar/OpenAPI documentation at `/docs/api` with request/response examples.
- Audit logging for API-key, signing-key, and organization lifecycle actions.
- Console API Keys page, organization editing/deleting, and updated invitation
  handling.
- Unit, integration, and static-analysis coverage (PHPUnit, PHPStan/Larastan).

### Changed

- API controllers, services, and console React components were reorganized into
  smaller focused modules.
- Security checks now enforce organization permissions across OAuth clients,
  domains, email templates, social providers, and OIDC settings.
- Console routes are lazy-loaded and shared vendor code is split into separate
  chunks.

### Fixed

- Missing form-control `name` attributes across console and auth previews.
- Console theme flicker when a saved light theme conflicts with a dark OS theme.

## [0.0.1] — 2026-08-01

### Changed

- Authzio 0.0.1 by @jsharma44

[0.0.3]: https://github.com/azodik/authzio/releases/tag/v0.0.3
[0.0.2]: https://github.com/azodik/authzio/releases/tag/v0.0.2
[0.0.1]: https://github.com/azodik/authzio/releases/tag/v0.0.1

