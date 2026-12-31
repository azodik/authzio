<?php

namespace App\Enums;

enum WebhookEvent: string
{
    case EndUserCreated = 'end_user.created';
    case EndUserUpdated = 'end_user.updated';
    case EndUserDeleted = 'end_user.deleted';
    case EndUserPasswordReset = 'end_user.password_reset';
    case MemberInvited = 'member.invited';
    case MemberJoined = 'member.joined';
    case OAuthClientCreated = 'oauth_client.created';
    case OAuthClientUpdated = 'oauth_client.updated';
    case WebhookTest = 'webhook.test';
    case AuthLoginSucceeded = 'auth.login.succeeded';
    case AuthLoginFailed = 'auth.login.failed';
    case AuthSsoLogin = 'auth.sso.login';
    case AuthMfaEnabled = 'auth.mfa.enabled';
    case AuthMfaDisabled = 'auth.mfa.disabled';
    case ScimUserCreated = 'scim.user.created';
    case ScimUserUpdated = 'scim.user.updated';
    case ScimUserDeleted = 'scim.user.deleted';
    case ScimGroupCreated = 'scim.group.created';
    case ScimGroupUpdated = 'scim.group.updated';
    case ScimGroupDeleted = 'scim.group.deleted';
    case ApiKeyCreated = 'api_key.created';
    case ApiKeyRotated = 'api_key.rotated';
    case ApiKeyRevoked = 'api_key.revoked';
    case ServiceAccountCreated = 'service_account.created';
    case ServiceAccountDeleted = 'service_account.deleted';
    case MemberUpdated = 'member.updated';
    case MemberRemoved = 'member.removed';
    case RoleCreated = 'role.created';
    case RoleUpdated = 'role.updated';
    case RoleDeleted = 'role.deleted';
    case SigningKeyCreated = 'signing_key.created';
    case SigningKeyDeactivated = 'signing_key.deactivated';
    case OAuthClientRevoked = 'oauth_client.revoked';
    case WebhookDeliveryFailed = 'webhook.delivery_failed';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $event): string => $event->value, self::cases());
    }
}
