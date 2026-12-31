<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\HandlesAccountProfile;
use App\Http\Controllers\Api\Concerns\HandlesAuthSessions;
use App\Http\Controllers\Api\Concerns\HandlesPasswordResets;
use App\Http\Controllers\Api\Concerns\HandlesSocialAccounts;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Auth\ConsoleSessionService;
use App\Services\Auth\ConsoleSocialAuthService;
use App\Services\Auth\EmailVerificationService;
use App\Services\Mail\TransactionalMailer;
use App\Services\Storage\AssetStorage;
use App\Services\Webhooks\WebhookDispatcher;
use Dedoc\Scramble\Attributes\Group;

#[Group('Auth', description: 'Sign up, sign in, sessions, email verification, password reset, profile, and linked social accounts.', weight: 10)]

class AuthController extends Controller
{
    use HandlesAccountProfile, HandlesAuthSessions, HandlesPasswordResets, HandlesSocialAccounts;

    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly TransactionalMailer $mailer,
        private readonly EmailVerificationService $emailVerification,
        private readonly AssetStorage $assets,
        private readonly ConsoleSessionService $consoleSessions,
        private readonly ConsoleSocialAuthService $consoleSocial,
        private readonly WebhookDispatcher $webhooks,
    ) {}
}
