<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Middleware;

class PreventRequestForgery extends Middleware
{
    public function handle($request, Closure $next)
    {
        if ($request->is('api/*') && filled($request->bearerToken())) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
