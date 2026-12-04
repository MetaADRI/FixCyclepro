<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class EnsureProviderAuthenticated
{
    public function handle($request, Closure $next)
    {
        if (!Auth::guard('provider')->check()) {
            return redirect()->guest(route('provider.login'));
        }
        $driver = Auth::guard('provider')->user();
        if ((int) $driver->driver_delete === 1 || (int) $driver->driver_admin_status !== 1) {
            Auth::guard('provider')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('provider.login')->withErrors(['login' => 'Account is not allowed to sign in.']);
        }
        return $next($request);
    }
}
