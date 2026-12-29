# Changelog

All notable changes to Authzio are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

Release notes are generated automatically from merged pull requests and commits
when a SemVer tag (`vX.Y.Z`) is published. See `.github/workflows/ghcr-publish.yml`.

## [Unreleased]

### Changed

- Updated all Composer and npm dependencies to latest versions; resolved all
  known security advisories (vite, react-router, shell-quote, source-map-js).
- Modernized console UI/UX.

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

[0.0.2]: https://github.com/azodik/authzio/releases/tag/v0.0.2
[0.0.1]: https://github.com/azodik/authzio/releases/tag/v0.0.1

