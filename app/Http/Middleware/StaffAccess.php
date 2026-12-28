<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StaffAccess
{
    public function handle(Request $r, Closure $next)
    {
        abort_unless($r->user()->admin, 403);
        $timeout = (int) (DB::table('preferences')->where('name', 'timeout')->value('value') ?? 30);
        if (time() - session('staff_activity', time()) >= $timeout * 60) {
            Auth::logout();
            $r->session()->invalidate();
            $r->session()->regenerateToken();

            return redirect('/account')->withErrors(['session' => 'Session expired. Sign in again.']);
        }
        if ($r->user()->role === 'sales' && ! $r->isMethod('get')) {
            abort_unless($r->is('admin/requests/*', 'admin/extend'), 403);
        }
        session(['staff_activity' => time(), 'timeout' => $timeout]);

        return $next($r);
    }
}
