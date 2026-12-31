<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

#[Group('Auth', description: 'Sign up, sign in, sessions, email verification, password reset, profile, and linked social accounts.', weight: 10)]
class AccountSessionController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * List active sessions.
     *
     * Returns the current user's browser sessions with device, IP, and last activity.
     */
    public function index(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $currentId = $request->hasSession() ? $request->session()->getId() : null;

        $sessions = DB::table('sessions')
            ->where('user_id', $userId)
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn (object $session): array => [
                'id' => hash('sha256', (string) $session->id),
                'current' => $currentId !== null && $session->id === $currentId,
                'ip_address' => $session->ip_address,
                'user_agent' => $session->user_agent,
                'device' => $this->describeAgent(is_string($session->user_agent) ? $session->user_agent : null),
                'last_active_at' => now()->setTimestamp((int) $session->last_activity)->toIso8601String(),
            ])
            ->values()
            ->all();

        return response()->json(['data' => $sessions]);
    }

    /**
     * Revoke one session.
     *
     * Signs out one of the authenticated user's sessions by its hashed session id.
     */
    public function destroy(Request $request, string $sessionId): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $currentId = $request->hasSession() ? $request->session()->getId() : null;

        $sessions = DB::table('sessions')->where('user_id', $userId)->get(['id']);
        $target = $sessions->first(
            fn (object $session): bool => hash_equals(hash('sha256', (string) $session->id), $sessionId),
        );

        if ($target === null) {
            abort(404, __('Session not found.'));
        }

        DB::table('sessions')->where('id', $target->id)->where('user_id', $userId)->delete();

        $this->auditLogger->log(AuditAction::SessionRevoked, $request->user(), metadata: [
            'session' => substr($sessionId, 0, 12),
            'current' => $target->id === $currentId,
        ]);

        if ($target->id === $currentId) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json([
                'message' => __('Current session revoked.'),
                'signed_out' => true,
            ]);
        }

        return response()->json(['message' => __('Session revoked.')]);
    }

    /**
     * Revoke all other sessions.
     *
     * Signs out every session for the authenticated user except the current browser session.
     */
    public function revokeOthers(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id;
        $currentId = $request->hasSession() ? $request->session()->getId() : null;

        $query = DB::table('sessions')->where('user_id', $userId);
        if ($currentId !== null) {
            $query->where('id', '!=', $currentId);
        }

        $deleted = $query->delete();

        $this->auditLogger->log(AuditAction::SessionsRevoked, $request->user(), metadata: [
            'revoked_count' => $deleted,
        ]);

        return response()->json([
            'message' => __('Other sessions revoked.'),
            'revoked_count' => $deleted,
        ]);
    }

    private function describeAgent(?string $userAgent): string
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return __('Unknown device');
        }

        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'Chrome/') => 'Chrome',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Safari/') => 'Safari',
            str_contains($userAgent, 'curl/') => 'CLI',
            default => 'Browser',
        };

        $platform = match (true) {
            str_contains($userAgent, 'Mac OS X') || str_contains($userAgent, 'Macintosh') => 'macOS',
            str_contains($userAgent, 'iPhone') || str_contains($userAgent, 'iPad') => 'iOS',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => 'unknown OS',
        };

        return $browser.' on '.$platform;
    }
}
