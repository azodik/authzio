<?php

namespace App\Http\Controllers\Oidc;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Oidc\Concerns\CompletesAuthorizeRequests;
use App\Http\Controllers\Oidc\Concerns\HandlesAuthorizeConsent;
use App\Http\Controllers\Oidc\Concerns\HandlesAuthorizeEmailVerification;
use App\Http\Controllers\Oidc\Concerns\HandlesAuthorizeMfa;
use App\Http\Controllers\Oidc\Concerns\HandlesAuthorizePasskeys;
use App\Http\Controllers\Oidc\Concerns\HandlesAuthorizeSocialLogin;
use App\Http\Controllers\Oidc\Concerns\RendersAuthorizeScreens;
use App\Services\Auth\EmailOtpService;
use App\Services\Auth\HostedLoginPresentation;
use App\Services\Auth\MfaService;
use App\Services\Auth\PasskeyService;
use App\Services\Auth\SamlService;
use App\Services\Auth\SocialIdentityService;
use App\Services\Auth\SsoIdentityService;
use App\Services\Billing\PlanEntitlements;
use App\Services\Oidc\AuthorizationService;
use App\Services\Oidc\IssuerResolver;
use App\Services\Webhooks\WebhookDispatcher;

class AuthorizeController extends Controller
{
    use CompletesAuthorizeRequests, HandlesAuthorizeConsent, HandlesAuthorizeEmailVerification, HandlesAuthorizeMfa, HandlesAuthorizePasskeys, HandlesAuthorizeSocialLogin, RendersAuthorizeScreens;

    public function __construct(
        private readonly IssuerResolver $issuerResolver,
        private readonly AuthorizationService $authorization,
        private readonly SocialIdentityService $social,
        private readonly SsoIdentityService $sso,
        private readonly SamlService $saml,
        private readonly PlanEntitlements $entitlements,
        private readonly EmailOtpService $otp,
        private readonly PasskeyService $passkeys,
        private readonly MfaService $mfa,
        private readonly HostedLoginPresentation $hostedLogin,
        private readonly WebhookDispatcher $webhooks,
    ) {}
}
