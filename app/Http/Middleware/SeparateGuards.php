<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps staff authentication on the 'staff' guard and customer authentication on the 'web' guard.
 * Any legacy session where an admin account was logged into 'web' is transparently moved to 'staff'.
 */
class SeparateGuards
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check() && Auth::guard('web')->user()->admin) {
            $staffUser = Auth::guard('web')->user();
            if (! Auth::guard('staff')->check()) {
                Auth::guard('staff')->login($staffUser);
            }
            Auth::guard('web')->logout();
        }

        if ($request->is('admin', 'admin/*', 'staff/*')) {
            Auth::shouldUse('staff');
        } else {
            Auth::shouldUse('web');
        }

        return $next($request);
    }
}
