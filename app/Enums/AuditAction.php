<?php

namespace App\Enums;

enum AuditAction: string
{
    case Login = 'login';
    case Logout = 'logout';
    case SessionRevoked = 'auth.session_revoked';
    case SessionsRevoked = 'auth.sessions_revoked';
    case UserCreated = 'user.created';
    case UserUpdated = 'user.updated';
    case UserDeleted = 'user.deleted';
    case PasswordChanged = 'user.password_changed';
    case OrganizationCreated = 'organization.created';
    case OrganizationUpdated = 'organization.updated';
    case OrganizationDeleted = 'organization.deleted';
    case MemberInvited = 'member.invited';
    case MemberJoined = 'member.joined';
    case MemberRemoved = 'member.removed';
    case OauthClientCreated = 'oauth_client.created';
    case OauthClientUpdated = 'oauth_client.updated';
    case OauthClientRevoked = 'oauth_client.revoked';
    case RoleCreated = 'role.created';
    case RoleUpdated = 'role.updated';
    case RoleDeleted = 'role.deleted';
    case PermissionGranted = 'permission.granted';
    case PermissionRevoked = 'permission.revoked';
    case MfaEnabled = 'mfa.enabled';
    case MfaDisabled = 'mfa.disabled';
    case DomainAdded = 'domain.added';
    case DomainVerified = 'domain.verified';
    case DomainRemoved = 'domain.removed';
    case EmailTemplateUpdated = 'email_template.updated';
    case ApiKeyCreated = 'api_key.created';
    case ApiKeyRotated = 'api_key.rotated';
    case ApiKeyRevoked = 'api_key.revoked';
    case ServiceAccountCreated = 'service_account.created';
    case ServiceAccountDeleted = 'service_account.deleted';
    case ServiceAccountTokenCreated = 'service_account.token_created';
    case SigningKeyDeactivated = 'signing_key.deactivated';
    case ImportCompleted = 'import.completed';
    case EndUserCreated = 'end_user.created';
    case EndUserUpdated = 'end_user.updated';
    case EndUserPasswordReset = 'end_user.password_reset';
    case EndUserRemoved = 'end_user.removed';
    case EndUserImported = 'end_user.imported';
    case EndUserSessionsRevoked = 'end_user.sessions_revoked';
    case EndUserSessionRevoked = 'end_user.session_revoked';
    case EndUserMfaReset = 'end_user.mfa_reset';
    case SigningKeyCreated = 'signing_key.created';
    case WebhookCreated = 'webhook.created';
    case WebhookUpdated = 'webhook.updated';
    case WebhookDeleted = 'webhook.deleted';
}
