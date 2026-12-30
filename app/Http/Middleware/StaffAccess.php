<?php

namespace App\Http\Middleware;

use App\Staff;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StaffAccess
{
    public function handle(Request $r, Closure $next)
    {
        Auth::shouldUse('staff');
        if (! Auth::guard('staff')->check()) {
            abort_if(Auth::guard('web')->check(), 403);

            return redirect('/admin/login');
        }
        abort_unless($r->user()->admin, 403);
        $timeout = (int) (DB::table('preferences')->where('name', 'timeout')->value('value') ?? 30);
        if (time() - session('staff_activity', time()) >= $timeout * 60) {
            Auth::guard('staff')->logout();
            $r->session()->forget(['staff_verified', 'staff_activity', 'timeout']);
            $r->session()->regenerateToken();

            return redirect('/admin/login')->withErrors(['email' => 'Session expired. Sign in again.']);
        }
        if (session('staff_verified') !== $r->user()->id) {
            return redirect('/staff/verify');
        }
        abort_unless(Staff::can(Staff::permission($r)), 403);
        session(['staff_activity' => time(), 'timeout' => $timeout]);

        return $next($r);
    }
}
