<?php

namespace App\Http\Controllers;

use App\Commerce;
use App\Gateway;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class RecoveryController extends Controller
{
    private function send(string $purpose, string $to, int $id): void
    {
        $key = "recovery-$purpose-$id";
        Commerce::check(! RateLimiter::tooManyAttempts($key, 1), 'Wait one minute before trying again.');
        RateLimiter::hit($key, 60);
        $code = (string) random_int(100000, 999999);
        Gateway::deliverCode('email', $to, $code, $key);
        session([$purpose => ['to' => $to, 'user' => $id, 'hash' => Hash::make($code), 'expires' => time() + 300, 'attempts' => 0]]);
    }

    private function confirm(string $purpose, string $code): array
    {
        $data = session($purpose);
        Commerce::check($data && $data['expires'] > time() && $data['attempts'] < 5, 'Request a new code.');
        $data['attempts']++;
        session([$purpose => $data]);
        Commerce::check(Hash::check($code, $data['hash']), 'Check the verification code.');
        session()->forget($purpose);

        return $data;
    }

    public function enroll(Request $r)
    {
        $u = $r->user();
        abort_if($u->admin, 403);
        $r->validate(['password' => 'required|current_password', 'method' => 'required|in:code,backup,confirm', 'backup' => 'nullable|required_if:method,backup|email|max:190', 'otp' => 'nullable|required_if:method,confirm|digits:6']);
        if ($r->method === 'code') {
            $secret = Str::random(30);
            $u->recovery_hash = Hash::make($secret);
        } elseif ($r->method === 'backup') {
            Commerce::check(strcasecmp($r->backup, $u->email) !== 0, 'Choose a different address.');
            $this->send('backup', $r->backup, $u->id);

            return back()->with('notice', 'Check your backup email for a code.');
        } else {
            $data = $this->confirm('backup', $r->otp);
            abort_unless($data['user'] === $u->id, 403);
            $u->backup_email = $data['to'];
        }
        $u->save();
        Commerce::log('Recovery method changed', "Customer $u->id");
        Commerce::mail($u->email, 'GENZPC account security', 'Your recovery settings changed.');

        return back()->with('notice', isset($secret) ? "Store this single-use recovery code privately. It appears once. $secret" : 'Backup email verified.');
    }

    public function start(Request $r)
    {
        $r->validate(['email' => 'required|email|max:190', 'method' => 'required|in:reset,backup,manual,finish', 'replacement' => 'nullable|required_if:method,manual|email|max:190', 'proof' => 'nullable|required_if:method,manual|string|max:100']);
        $u = User::where(['role' => 'customer', 'email' => $r->email])->first();
        $method = $r->input('method');
        Commerce::log('Recovery attempt', $method);
        session()->forget(['reset', 'finish']);
        if ($method !== 'manual') {
            session()->forget('ownership');
        }
        if ($u && $method === 'reset' && $u->email_verified_at) {
            $this->send('reset', $u->email, $u->id);
        }
        if ($u && $method === 'backup' && $u->backup_email) {
            $this->send('ownership', $u->backup_email, $u->id);
        }
        if ($method === 'manual' && $u) {
            DB::transaction(function () use ($r, $u) {
                $user = User::lockForUpdate()->findOrFail($u->id);
                $backup = session('ownership');
                session()->forget('ownership');
                $valid = $backup && $backup['user'] === $user->id && $backup['to'] === $user->backup_email && $backup['expires'] > time() && Hash::check($r->proof, $backup['hash']);
                if (! $valid && (! $user->recovery_hash || ! Hash::check($r->proof, $user->recovery_hash))) {
                    return;
                }
                if (! $valid) {
                    $user->recovery_hash = null;
                    $user->save();
                }
                session()->forget('ownership');
                DB::table('recoveries')->where('user_id', $u->id)->whereIn('status', ['pending', 'approved'])->update(['status' => 'superseded']);
                DB::table('recoveries')->insert(['user_id' => $u->id, 'replacement' => $r->replacement, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
                Commerce::mail($u->email, 'Account recovery requested', 'Contact GENZPC if you did not initiate this request.');
            });
        }
        if ($u && $method === 'finish') {
            $review = DB::table('recoveries')->where(['user_id' => $u->id, 'status' => 'approved'])->where('expires', '>', now())->first();
            if ($review) {
                $this->send('finish', $review->replacement, $u->id);
                session(['review_id' => $review->id]);
            }
        }

        return back()->with('notice', 'If eligible, your request was processed. Verification codes last five minutes.');
    }

    public function decide(Request $r, int $id)
    {
        abort_unless(in_array($r->user()->role, ['owner', 'admin']), 403);
        $r->validate(['decision' => 'required|in:approved,rejected', 'password' => 'required|current_password']);
        $row = DB::table('recoveries')->find($id);
        abort_unless($row, 404);
        abort_unless(DB::table('recoveries')->where(['id' => $id, 'status' => 'pending'])->update(['status' => $r->decision, 'expires' => now()->addDay(), 'updated_at' => now()]), 409);
        Commerce::log('Recovery '.$r->decision, "Recovery $id");
        Commerce::mail(User::findOrFail($row->user_id)->email, 'Recovery decision', "Your request was $r->decision.");

        return back();
    }

    public function complete(Request $r)
    {
        $r->validate(['purpose' => 'required|in:reset,finish', 'otp' => 'required|digits:6', 'password' => 'required|string|min:10|max:128|confirmed']);
        $d = $this->confirm($r->purpose, $r->otp);
        DB::transaction(function () use ($r, $d) {
            $u = User::where('role', 'customer')->lockForUpdate()->findOrFail($d['user']);
            $old = $u->email;
            if ($r->purpose === 'finish') {
                $updated = DB::table('recoveries')->where(['id' => session('review_id'), 'user_id' => $u->id, 'replacement' => $d['to'], 'status' => 'approved'])->where('expires', '>', now())->update(['status' => 'completed', 'updated_at' => now()]);
                abort_unless($updated, 409);
                Commerce::check(! User::where('email', $d['to'])->where('id', '!=', $u->id)->exists(), 'Contact support about the replacement email.');
                $u->email = $d['to'];
                $u->email_verified_at = now();
                $u->backup_email = null;
                $u->mobile_verified_at = null;
                $u->mobile = null;
            } else {
                abort_unless($u->email_verified_at && $u->email === $d['to'], 409);
            }
            $u->password = $r->password;
            $u->recovery_hash = null;
            $u->remember_token = Str::random(60);
            $u->save();
            DB::table('sessions')->where('user_id', $u->id)->delete();
            DB::table('recoveries')->where('user_id', $u->id)->whereIn('status', ['pending', 'approved'])->update(['status' => 'superseded']);
            Commerce::mail($old, 'GENZPC security', 'Your password was reset and previous sessions were signed out.');
            Commerce::log('Password recovered',"Customer $u->id");
        });
        auth()->logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect('/account')->with('notice','Password changed. Sign in again.');
    }
}
