<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Enums\AuditAction;
use App\Enums\WebhookEvent;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\Demo\DemoOverlay;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

trait HandlesAuthSessions
{
    /**
     * Register a new account.
     *
     * Creates a user, sends an email verification message when enabled, and starts a console session.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']));

        $this->auditLogger->log(
            AuditAction::UserCreated,
            $user,
            resourceType: User::class,
            resourceId: (string) $user->id,
        );

        $this->emailVerification->issue($user);

        Auth::login($user);
        $request->session()->regenerate();
        $user->load('organizations');

        return response()->json([
            'user' => $user,
        ], 201);
    }

    /**
     * Sign in with email and password.
     *
     * Validates credentials and starts a console session. Returns `mfa_required` when MFA is enabled; finish with `POST /api/v1/auth/mfa/challenge`.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $attempted = User::query()->whereRaw('LOWER(email) = ?', [strtolower((string) ($credentials['email'] ?? ''))])->first();
            if ($attempted !== null) {
                $this->dispatchAuthEvent($attempted, WebhookEvent::AuthLoginFailed, ['email' => $attempted->email]);
            }

            throw ValidationException::withMessages([
                'email' => [__('The provided credentials are incorrect.')],
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        $result = $this->consoleSessions->establish(
            $request,
            $user,
            remember: $request->boolean('remember'),
            alreadyLoggedIn: true,
            locale: $request->filled('locale') ? $request->string('locale')->toString() : null,
        );

        if ($result['status'] === 'inactive') {
            throw ValidationException::withMessages([
                'email' => [__('This account has been deactivated.')],
            ]);
        }

        if ($result['status'] === 'mfa') {
            return response()->json([
                'mfa_required' => true,
                'message' => __('Enter your authenticator or recovery code to continue.'),
            ]);
        }

        $this->dispatchAuthEvent($user, WebhookEvent::AuthLoginSucceeded);

        return response()->json([
            'user' => $result['user'],
        ]);
    }

    /**
     * Sign out.
     *
     * Ends the console session and expires the session cookies.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user !== null) {
            $this->auditLogger->log(AuditAction::Logout, $user);
        }

        if ($request->hasSession() && $user !== null && $user->isDemo()) {
            app(DemoOverlay::class)->clear($request);
        }

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        $this->expireAuthCookies($request);

        return response()->json([
            'message' => __('Logged out successfully.'),
        ]);
    }

    private function dispatchAuthEvent(User $user, WebhookEvent $event, array $payload = []): void
    {
        $memberships = $user->organizationMemberships()->with('organization')->get();
        foreach ($memberships as $membership) {
            if ($membership->organization !== null) {
                $this->webhooks->dispatch($membership->organization, $event->value, [
                    'user_id' => $user->uuid,
                    'email' => $user->email,
                    ...$payload,
                ]);
            }
        }
    }

    /**
     * Force-expire session / CSRF / remember cookies so browsers drop them even
     * when a prior SESSION_DOMAIN mismatch left duplicates behind.
     */
    private function expireAuthCookies(Request $request): void
    {
        $sessionCookie = (string) config('session.cookie');
        $path = (string) config('session.path', '/');
        $domain = config('session.domain');
        $secure = (bool) config('session.secure', $request->secure());
        $sameSite = config('session.same_site', 'lax');

        $forget = function (string $name) use ($path, $domain, $secure, $sameSite): void {
            Cookie::queue(Cookie::forget($name, $path, is_string($domain) ? $domain : null));

            // Host-only variant (SESSION_DOMAIN=null).
            Cookie::queue(cookie(
                $name,
                '',
                -2628000,
                $path,
                null,
                $secure,
                $name !== 'XSRF-TOKEN',
                false,
                is_string($sameSite) ? $sameSite : 'lax',
            ));
        };

        $forget($sessionCookie);
        $forget('XSRF-TOKEN');

        $guard = Auth::guard('web');
        if ($guard instanceof SessionGuard) {
            $forget($guard->getRecallerName());
        }

        foreach ($request->cookies->keys() as $name) {
            if (is_string($name) && preg_match('/^[A-Za-z0-9]{40}$/', $name)) {
                $forget($name);
            }
        }
    }
}
