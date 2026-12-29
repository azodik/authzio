<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Enums\ConsoleSocialProvider;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait HandlesSocialAccounts
{
    /**
     * List enabled social login providers.
     *
     * Returns the social providers available for console sign-in.
     */
    public function socialProviders(): JsonResponse
    {
        return response()->json([
            'providers' => ConsoleSocialProvider::enabledMap(),
        ]);
    }

    /**
     * List linked social accounts.
     *
     * Returns enabled providers and the social accounts connected to the authenticated user.
     */
    public function linkedAccounts(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'providers' => ConsoleSocialProvider::enabledMap(),
            'accounts' => $this->consoleSocial->linkedAccountsSummary($user),
        ]);
    }

    /**
     * Unlink a social account.
     *
     * Disconnects Google or GitHub from the authenticated user.
     */
    public function unlinkAccount(Request $request, string $provider): JsonResponse
    {
        $consoleProvider = ConsoleSocialProvider::tryFrom($provider);
        abort_if($consoleProvider === null, 404);

        /** @var User $user */
        $user = $request->user();

        $this->consoleSocial->unlink($user, $consoleProvider);

        return response()->json([
            'message' => __(':provider disconnected.', ['provider' => $consoleProvider->label()]),
            'accounts' => $this->consoleSocial->linkedAccountsSummary($user->fresh() ?? $user),
        ]);
    }
}
