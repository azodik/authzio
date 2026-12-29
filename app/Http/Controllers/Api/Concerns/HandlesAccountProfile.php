<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Enums\ConsoleSocialProvider;
use App\Enums\SupportedLocale;
use App\Enums\ThemePreference;
use App\Http\Requests\UploadAvatarRequest;
use App\Models\User;
use App\Services\Demo\DemoGate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

trait HandlesAccountProfile
{
    /**
     * Get the authenticated user.
     *
     * Returns the current user with organizations and preferences.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $user->load('organizations');

        $demoGate = app(DemoGate::class);

        return response()->json([
            'user' => $user,
            'locales' => SupportedLocale::values(),
            'linked_accounts' => $this->consoleSocial->linkedAccountsSummary($user),
            'social_providers' => ConsoleSocialProvider::enabledMap(),
            'demo' => $demoGate->isDemo($user) ? [
                'active' => true,
                'capabilities' => $demoGate->capabilityMapFor($user),
                'message' => (string) config('demo.banner'),
            ] : [
                'active' => false,
                'capabilities' => [],
                'message' => null,
            ],
        ]);
    }

    /**
     * Update console preferences.
     *
     * Updates theme, locale, and notification preferences for the authenticated user.
     */
    public function updatePreferences(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'preferred_locale' => ['sometimes', Rule::enum(SupportedLocale::class)],
            'theme' => ['sometimes', Rule::enum(ThemePreference::class)],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->fill($validated)->save();

        if (isset($validated['preferred_locale'])) {
            $request->session()->put('locale', $validated['preferred_locale']);
            app()->setLocale($validated['preferred_locale']);
        }

        return response()->json(['user' => $user->fresh()]);
    }

    /**
     * Upload a profile avatar.
     *
     * Stores a new avatar image and returns the updated user.
     */
    public function uploadAvatar(UploadAvatarRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $file = $request->file('avatar');
        abort_unless($file !== null, 422);

        $url = $this->assets->storePublicImage(
            $file,
            'avatars/'.$user->uuid,
            $user->avatar_url,
        );

        $user->forceFill(['avatar_url' => $url])->save();

        return response()->json(['user' => $user->fresh()->load('organizations')]);
    }

    /**
     * Delete a profile avatar.
     *
     * Removes the avatar image from the authenticated user profile.
     */
    public function destroyAvatar(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $this->assets->deleteManagedUrl($user->avatar_url);
        $user->forceFill(['avatar_url' => null])->save();

        return response()->json(['user' => $user->fresh()->load('organizations')]);
    }

    /**
     * Resend email verification.
     *
     * Sends a fresh email verification message to the authenticated user address.
     */
    public function resendConfirmation(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->email_verified_at !== null) {
            return response()->json(['message' => __('Email is already verified.')]);
        }

        $this->emailVerification->issue($user);

        return response()->json(['message' => __('Confirmation email sent.')]);
    }

    /**
     * Verify an email address.
     *
     * Confirms an email address using the verification token.
     */
    public function verifyEmail(Request $request): JsonResponse
    {
        if ($request->filled('token')) {
            $user = $this->emailVerification->verifyToken($request->string('token')->toString());
            Auth::login($user);
            $request->session()->regenerate();
            $user->load('organizations');

            return response()->json(['message' => __('Email verified.'), 'user' => $user->fresh() ?? $user]);
        }

        if ($request->user() === null) {
            throw ValidationException::withMessages([
                'code' => [__('Sign in to verify with a code, or use the email link.')],
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $user = $this->emailVerification->verifyCode($request->user(), $validated['code']);
        $request->session()->regenerate();
        $user->load('organizations');

        return response()->json(['message' => __('Email verified.'), 'user' => $user->fresh() ?? $user]);
    }
}
