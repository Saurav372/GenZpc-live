<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the staff admin on its own host (ADMIN_DOMAIN) and the storefront on the main host.
 * Does nothing when ADMIN_DOMAIN is not set, so local development keeps working on one host.
 */
class AdminHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminHost = config('app.admin_domain');
        if (! $adminHost) {
            return $next($request);
        }

        $isAdminPath = $request->is('admin', 'admin/*', 'staff/*');
        if ($request->getHost() !== $adminHost) {
            return $isAdminPath ? redirect()->away($request->getScheme().'://'.$adminHost.$request->getRequestUri()) : $next($request);
        }
        if ($request->is('/')) {
            return redirect('/admin');
        }
        if (! $isAdminPath && ! $request->is('logout', 'up')) {
            return redirect()->away(rtrim(config('app.url'), '/').$request->getRequestUri());
        }

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
