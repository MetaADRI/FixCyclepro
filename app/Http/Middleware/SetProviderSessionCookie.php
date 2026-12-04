<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetProviderSessionCookie
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('provider') || $request->is('provider/*')) {
            config(['session.cookie' => env('PROVIDER_SESSION_COOKIE', str_slug(env('APP_NAME', 'laravel'), '_') . '_provider_session')]);
        }
        return $next($request);
    }
}
