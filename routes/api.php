<?php

use App\Http\Controllers\Api\AccountSessionController;
use App\Http\Controllers\Api\ApiKeyController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\DodoWebhookController;
use App\Http\Controllers\Api\DomainController;
use App\Http\Controllers\Api\EmailProviderController;
use App\Http\Controllers\Api\EmailTemplateController;
use App\Http\Controllers\Api\EndUserController;
use App\Http\Controllers\Api\InvitationController;
use App\Http\Controllers\Api\LocaleController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\MetaController;
use App\Http\Controllers\Api\MfaController;
use App\Http\Controllers\Api\OAuthClientController;
use App\Http\Controllers\Api\OidcSettingsController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\OrganizationTransferController;
use App\Http\Controllers\Api\OverviewController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\ScimController;
use App\Http\Controllers\Api\ServiceAccountController;
use App\Http\Controllers\Api\SocialProviderController;
use App\Http\Controllers\Api\SsoConnectionController;
use App\Http\Controllers\Api\UsageController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Api\WorkspaceController;
use App\Http\Middleware\EnsureApiKeyScope;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('api.trace')->group(function (): void {
    Route::post('webhooks/dodo', DodoWebhookController::class)
        ->middleware('throttle:api');

    // Locale catalogs and release meta are public (no session/cookies required).
    Route::middleware(['throttle:api'])->group(function (): void {
        Route::get('meta', [MetaController::class, 'show']);
        Route::get('locales/{locale}', [LocaleController::class, 'show']);
    });

    Route::middleware(['web', 'throttle:auth'])->group(function (): void {
        Route::post('auth/register', [AuthController::class, 'register']);
        Route::post('auth/login', [AuthController::class, 'login']);
        Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('auth/reset-password', [AuthController::class, 'resetPassword']);
        Route::post('auth/email/verify', [AuthController::class, 'verifyEmail']);
        Route::post('auth/mfa/challenge', [MfaController::class, 'challenge']);
        Route::get('auth/social-providers', [AuthController::class, 'socialProviders']);
        Route::get('invitations/{invitation_id}', [InvitationController::class, 'show']);
    });

    Route::middleware(['web', 'auth:sanctum', EnsureApiKeyScope::class, 'throttle:api'])->group(function (): void {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::get('auth/mfa', [MfaController::class, 'status']);
        Route::get('auth/linked-accounts', [AuthController::class, 'linkedAccounts']);
        Route::get('auth/sessions', [AccountSessionController::class, 'index']);
        Route::get('workspace', [WorkspaceController::class, 'show']);
    });

    // Logout must work even when the session is already gone / cookies are bloated,
    // so we can still expire Set-Cookie headers from the server.
    Route::middleware(['web', 'demo.policy', 'throttle:api'])->group(function (): void {
        Route::post('auth/logout', [AuthController::class, 'logout']);
    });

    Route::middleware(['web', 'api.credential', EnsureApiKeyScope::class, 'demo.policy', 'throttle:api', 'idempotency'])->group(function (): void {
        Route::patch('auth/preferences', [AuthController::class, 'updatePreferences']);
        Route::post('auth/password', [AuthController::class, 'changePassword']);
        Route::delete('auth/sessions/{session_id}', [AccountSessionController::class, 'destroy']);
        Route::post('auth/sessions/revoke-others', [AccountSessionController::class, 'revokeOthers']);
        Route::post('auth/avatar', [AuthController::class, 'uploadAvatar']);
        Route::delete('auth/avatar', [AuthController::class, 'destroyAvatar']);
        Route::post('auth/email/resend-confirmation', [AuthController::class, 'resendConfirmation'])
            ->middleware('throttle:6,1');
        Route::post('auth/mfa/setup', [MfaController::class, 'beginSetup']);
        Route::post('auth/mfa/confirm', [MfaController::class, 'confirmSetup']);
        Route::post('auth/mfa/disable', [MfaController::class, 'disable']);
        Route::post('auth/mfa/recovery-codes', [MfaController::class, 'regenerateRecoveryCodes']);
        Route::delete('auth/linked-accounts/{provider}', [AuthController::class, 'unlinkAccount'])
            ->whereIn('provider', ['google', 'github']);
        Route::get('users/me/invitations', [InvitationController::class, 'index']);
        Route::patch('invitations/{invitation_id}', [InvitationController::class, 'update']);

        Route::apiResource('organizations', OrganizationController::class)
            ->parameters(['organizations' => 'org_id'])
            ->only(['index', 'store', 'show', 'update', 'destroy']);

        Route::prefix('scim/v2/organizations/{org_id}')->group(function (): void {
            Route::get('ServiceProviderConfig', [ScimController::class, 'serviceProviderConfig']);
            Route::get('ResourceTypes', [ScimController::class, 'resourceTypes']);
            Route::get('Schemas', [ScimController::class, 'schemas']);
            Route::post('Bulk', [ScimController::class, 'bulk']);
            Route::get('Users', [ScimController::class, 'listUsers']);
            Route::post('Users', [ScimController::class, 'createUser']);
            Route::get('Users/{scim_id}', [ScimController::class, 'showUser']);
            Route::match(['put', 'patch'], 'Users/{scim_id}', [ScimController::class, 'updateUser']);
            Route::delete('Users/{scim_id}', [ScimController::class, 'deleteUser']);
            Route::get('Groups', [ScimController::class, 'listGroups']);
            Route::post('Groups', [ScimController::class, 'createGroup']);
            Route::get('Groups/{scim_id}', [ScimController::class, 'showGroup']);
            Route::match(['put', 'patch'], 'Groups/{scim_id}', [ScimController::class, 'updateGroup']);
            Route::delete('Groups/{scim_id}', [ScimController::class, 'deleteGroup']);
        });

        Route::prefix('organizations/{org_id}')->group(function (): void {
            Route::get('metrics', [OverviewController::class, 'stats']);
            Route::get('metrics/sign-ins', [OverviewController::class, 'analytics']);

            Route::get('members', [MemberController::class, 'index']);
            Route::post('invitations', [MemberController::class, 'invite']);
            Route::post('invitations/{invitation_id}/resend', [MemberController::class, 'resendInvitation']);
            Route::delete('invitations/{invitation_id}', [MemberController::class, 'revokeInvitation']);
            Route::patch('members/{member_id}', [MemberController::class, 'updateRole']);
            Route::delete('members/{member_id}', [MemberController::class, 'destroy']);

            Route::get('roles', [RoleController::class, 'index']);
            Route::post('roles', [RoleController::class, 'store']);
            Route::put('roles/{role_id}', [RoleController::class, 'update']);
            Route::delete('roles/{role_id}', [RoleController::class, 'destroy']);

            Route::get('end-users/export', [EndUserController::class, 'export']);
            Route::get('end-users/import-sample', [EndUserController::class, 'importSample']);
            Route::post('end-users/import', [EndUserController::class, 'import']);
            Route::post('end-users/bulk', [EndUserController::class, 'bulk']);
            Route::get('end-users', [EndUserController::class, 'index']);
            Route::post('end-users', [EndUserController::class, 'store']);
            Route::get('end-users/{user_id}', [EndUserController::class, 'show']);
            Route::patch('end-users/{user_id}', [EndUserController::class, 'update']);
            Route::post('end-users/{user_id}/password', [EndUserController::class, 'password']);
            Route::post('end-users/{user_id}/revoke-sessions', [EndUserController::class, 'revokeSessions']);
            Route::get('end-users/{user_id}/sessions', [EndUserController::class, 'sessions']);
            Route::delete('end-users/{user_id}/sessions/{session_id}', [EndUserController::class, 'destroySession']);
            Route::post('end-users/{user_id}/suspend', [EndUserController::class, 'suspend']);
            Route::post('end-users/{user_id}/reactivate', [EndUserController::class, 'reactivate']);
            Route::post('end-users/{user_id}/reset-mfa', [EndUserController::class, 'resetMfa']);
            Route::delete('end-users/{user_id}', [EndUserController::class, 'destroy']);

            Route::get('usage', [UsageController::class, 'show']);
            Route::get('usage/requests', [UsageController::class, 'requests']);
            Route::get('usage/requests/export', [UsageController::class, 'exportRequests']);

            Route::get('service-accounts', [ServiceAccountController::class, 'index']);
            Route::post('service-accounts', [ServiceAccountController::class, 'store']);
            Route::get('service-accounts/{service_account_id}', [ServiceAccountController::class, 'show']);
            Route::patch('service-accounts/{service_account_id}', [ServiceAccountController::class, 'update']);
            Route::delete('service-accounts/{service_account_id}', [ServiceAccountController::class, 'destroy']);
            Route::get('service-accounts/{service_account_id}/tokens', [ServiceAccountController::class, 'tokens']);
            Route::post('service-accounts/{service_account_id}/tokens', [ServiceAccountController::class, 'createToken']);
            Route::post('service-accounts/{service_account_id}/tokens/{token_id}/rotate', [ServiceAccountController::class, 'rotateToken']);
            Route::delete('service-accounts/{service_account_id}/tokens/{token_id}', [ServiceAccountController::class, 'revokeToken']);

            Route::get('api-keys', [ApiKeyController::class, 'index']);
            Route::post('api-keys', [ApiKeyController::class, 'store']);
            Route::post('api-keys/{api_key_id}/rotate', [ApiKeyController::class, 'rotate']);
            Route::delete('api-keys/{api_key_id}', [ApiKeyController::class, 'destroy']);

            Route::get('domains', [DomainController::class, 'index']);
            Route::post('domains', [DomainController::class, 'store']);
            Route::post('domains/{domain_id}/verify', [DomainController::class, 'verify']);
            Route::delete('domains/{domain_id}', [DomainController::class, 'destroy']);

            Route::apiResource('applications', OAuthClientController::class)
                ->parameters(['applications' => 'app_id'])
                ->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::post('applications/{app_id}/logo', [OAuthClientController::class, 'uploadLogo']);
            Route::delete('applications/{app_id}/logo', [OAuthClientController::class, 'destroyLogo']);
            Route::post('applications/{app_id}/background-image', [OAuthClientController::class, 'uploadBackgroundImage']);
            Route::delete('applications/{app_id}/background-image', [OAuthClientController::class, 'destroyBackgroundImage']);
            Route::post('applications/{app_id}/rotate-secret', [OAuthClientController::class, 'rotateSecret']);
            Route::get('applications/{app_id}/users/export', [EndUserController::class, 'exportInApplication']);
            Route::post('applications/{app_id}/users/import', [EndUserController::class, 'importInApplication']);
            Route::get('applications/{app_id}/users', [EndUserController::class, 'indexInApplication']);
            Route::post('applications/{app_id}/users', [EndUserController::class, 'storeInApplication']);
            Route::post('applications/{app_id}/users/bulk', [EndUserController::class, 'bulkInApplication']);
            Route::get('applications/{app_id}/users/{user_id}', [EndUserController::class, 'showInApplication']);
            Route::patch('applications/{app_id}/users/{user_id}', [EndUserController::class, 'updateInApplication']);
            Route::post('applications/{app_id}/users/{user_id}/password', [EndUserController::class, 'passwordInApplication']);
            Route::delete('applications/{app_id}/users/{user_id}', [EndUserController::class, 'destroyInApplication']);
            Route::get('applications/{app_id}/usage/requests/export', [UsageController::class, 'exportRequestsForApplication']);
            Route::get('applications/{app_id}/usage/requests', [UsageController::class, 'requestsForApplication']);
            Route::get('applications/{app_id}/usage', [UsageController::class, 'showForApplication']);

            Route::get('email-templates', [EmailTemplateController::class, 'index']);
            Route::post('email-templates/{template_id}/preview', [EmailTemplateController::class, 'preview']);
            Route::put('email-templates/{template_id}', [EmailTemplateController::class, 'update']);

            Route::get('email-provider', [EmailProviderController::class, 'show']);
            Route::put('email-provider', [EmailProviderController::class, 'upsert']);
            Route::post('email-provider/test', [EmailProviderController::class, 'test']);

            Route::get('billing', [BillingController::class, 'show']);
            Route::post('billing/checkout', [BillingController::class, 'checkout']);
            Route::post('billing/preview-change', [BillingController::class, 'previewChange']);
            Route::get('billing/invoices', [BillingController::class, 'invoices']);
            Route::get('billing/invoices/{invoice_id}', [BillingController::class, 'downloadInvoice']);

            Route::get('oidc', [OidcSettingsController::class, 'show']);
            Route::post('signing-keys', [OidcSettingsController::class, 'storeSigningKey']);
            Route::post('signing-keys/{key_id}/activate', [OidcSettingsController::class, 'activateSigningKey']);
            Route::delete('signing-keys/{key_id}', [OidcSettingsController::class, 'deactivateSigningKey']);

            Route::get('social-providers', [SocialProviderController::class, 'index']);
            Route::post('social-providers', [SocialProviderController::class, 'upsert']);

            Route::get('sso-connections', [SsoConnectionController::class, 'index']);
            Route::post('sso-connections', [SsoConnectionController::class, 'store']);
            Route::post('sso-connections/discover', [SsoConnectionController::class, 'discover']);
            Route::put('sso-connections/{sso_connection_id}', [SsoConnectionController::class, 'update']);
            Route::delete('sso-connections/{sso_connection_id}', [SsoConnectionController::class, 'destroy']);

            Route::apiResource('webhooks', WebhookController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::post('webhooks/{webhook}/rotate-secret', [WebhookController::class, 'rotateSecret']);
            Route::get('webhooks/{webhook}/deliveries', [WebhookController::class, 'deliveries']);
            Route::post('webhooks/{webhook}/deliveries/{delivery_id}/retry', [WebhookController::class, 'retryDelivery']);
            Route::post('webhooks/{webhook}/test', [WebhookController::class, 'test']);

            Route::get('audit-logs/export', [AuditLogController::class, 'export']);
            Route::get('audit-logs', [AuditLogController::class, 'index']);

            Route::get('export', [OrganizationTransferController::class, 'export']);
            Route::get('import-sample', [OrganizationTransferController::class, 'importSample']);
            Route::post('import', [OrganizationTransferController::class, 'import']);
            Route::get('import-jobs/{job_id}', [OrganizationTransferController::class, 'showImportJob']);
        });
    });
});
