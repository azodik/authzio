<?php

namespace App\Http\Middleware;

use App\Services\Api\ApiCredentialService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiCredential
{
    public function __construct(
        private readonly ApiCredentialService $credentials,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $credential = $this->credentials->authenticate($request);

        if ($credential !== null) {
            $user = $credential['user'];
            unset($credential['user']);

            $request->attributes->set('api_credential', $credential);
            $request->setUserResolver(static fn () => $user);
            Auth::guard('web')->setUser($user);

            return $next($request);
        }

        $sanctumUser = Auth::guard('sanctum')->user();
        if ($sanctumUser === null) {
            abort(401, __('Unauthenticated.'));
        }

        $request->setUserResolver(static fn () => $sanctumUser);
        Auth::guard('web')->setUser($sanctumUser);

        return $next($request);
    }
}
