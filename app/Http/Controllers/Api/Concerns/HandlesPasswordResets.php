<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Enums\AuditAction;
use App\Enums\EmailTemplateSlug;
use App\Exceptions\DemoBoundaryException;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use App\Rules\NotCompromisedPassword;
use App\Services\Demo\DemoCapability;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait HandlesPasswordResets
{
    /**
     * Request a password reset link.
     *
     * Sends a password reset link when the supplied email belongs to an account.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = $request->string('email')->toString();

        $status = Password::broker()->sendResetLink(
            ['email' => $email],
            function (User $user, string $token): void {
                if ($user->isDemo()) {
                    // Hard boundary: never email password-reset links for demo.
                    return;
                }

                $resetUrl = rtrim((string) config('app.url'), '/')
                    .'/console/reset-password?'.http_build_query([
                        'token' => $token,
                        'email' => $user->email,
                    ]);

                $this->mailer->sendPlatform($user->email, EmailTemplateSlug::PasswordReset, [
                    'user_name' => $user->name,
                    'reset_url' => $resetUrl,
                ], $user->preferred_locale ?? 'en');
            },
        );

        if (! in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER], true)) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json([
            'message' => __('If an account exists for that email, we sent password reset instructions.'),
        ]);
    }

    /**
     * Reset a password.
     *
     * Sets a new password using a valid reset token.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                if ($user->isDemo()) {
                    throw new DemoBoundaryException(DemoCapability::AuthPassword);
                }

                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));

                $this->mailer->sendPlatform($user->email, EmailTemplateSlug::PasswordChanged, [
                    'user_name' => $user->name,
                ], $user->preferred_locale ?? 'en');
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json([
            'message' => __('Your password has been reset. You can sign in now.'),
        ]);
    }

    /**
     * Change your password.
     *
     * Requires the current password, enforces the platform password policy,
     * revokes personal access tokens, and invalidates other console sessions.
     */
    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::defaults(), new NotCompromisedPassword],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (! Hash::check($validated['current_password'], (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [__('The current password is incorrect.')],
            ]);
        }

        if ($user->isDemo()) {
            throw new DemoBoundaryException(DemoCapability::AuthPassword);
        }

        $user->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        $user->tokens()->delete();

        if ($request->hasSession()) {
            $currentSession = $request->session()->getId();
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $currentSession)
                ->delete();
            $request->session()->regenerate();
        }

        event(new PasswordReset($user));

        $this->mailer->sendPlatform($user->email, EmailTemplateSlug::PasswordChanged, [
            'user_name' => $user->name,
        ], $user->preferred_locale ?? 'en');

        $this->auditLogger->log(AuditAction::PasswordChanged, $user);

        return response()->json([
            'message' => __('Password updated. Other sessions and API keys have been revoked.'),
        ]);
    }
}
