<?php

namespace App\Http\Controllers;

use App\Commerce;
use App\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function page(Request $r)
    {
        Commerce::expire();
        $r->validate(['mode' => 'nullable|in:delivery,pickup', 'quote' => 'nullable|integer']);
        $mode = $r->input('mode', 'pickup');
        $quote = $r->integer('quote') ?: null;
        $error = null;
        try {
            $groups = Commerce::plan($mode, $quote);
        } catch (ValidationException $e) {
            $error = $e->getMessage();
            $groups = [];
        }

        return view('checkout', compact('groups', 'mode', 'quote', 'error'));
    }

    public function verify(Request $r)
    {
        $user = $r->user();
        $r->validate(['channel' => 'required|in:email,mobile', 'code' => 'nullable|digits:6', 'mobile' => 'nullable|regex:/^[6-9][0-9]{9}$/']);
        $mobile = $r->channel === 'mobile';
        $field = $r->channel.'_verified_at';
        abort_if($user->$field, 409);
        $key = "verify-{$user->id}-{$r->channel}";
        $challenge = session($key);
        if ($r->filled('code')) {
            Commerce::check($challenge && $challenge['expiry'] > time() && $challenge['tries'] < 5, 'Request a fresh code.');
            $challenge['tries']++;
            session([$key => $challenge]);
            Commerce::check(Hash::check($r->code, $challenge['hash']), 'Incorrect code.');
            if ($mobile) {
                Commerce::check(! DB::table('users')->where('mobile', $challenge['to'])->exists(), 'Mobile already linked.');
                $user->mobile = $challenge['to'];
            } else {
                abort_unless($challenge['to'] === $user->email, 409);
            }
            $user->$field = now();
            $user->save();
            session()->forget($key);

            return back()->with('notice', 'Contact verified.');
        }
        abort_unless(app()->environment('local', 'testing'), 503);
        $to = $mobile ? $r->mobile : $user->email;
        Commerce::check(filled($to), 'Enter a mobile number.');
        Commerce::check(! RateLimiter::tooManyAttempts($key, 1), 'Wait one minute before requesting another code.');
        RateLimiter::hit($key, 60);
        $code = (string) random_int(100000, 999999);
        session([$key => ['hash' => Hash::make($code), 'to' => $to, 'expiry' => time() + 300, 'tries' => 0]]);
        Storage::disk('local')->put("$key.txt", $code);

        return back()->with('notice', "Local test code saved to storage/app/private/$key.txt for five minutes.");
    }

    public function place(Request $r)
    {
        $data = $r->validate(['mode' => 'required|in:pickup,delivery', 'address' => 'nullable|required_if:mode,delivery|string|max:500', 'pin' => 'nullable|required_if:mode,delivery|digits:6', 'digest' => 'required|string', 'quote' => 'nullable|integer', 'accept' => 'accepted']);
        abort_unless(app()->environment('local', 'testing'), 503);
        $batch = Commerce::place($r->user(), $data);

        return redirect('/account')->with('notice', 'Order group '.substr($batch, 0, 8).' created. No real payment was taken.');
    }

    public function change(Request $r, int $id)
    {
        $r->validate(['action' => 'required|string', 'note' => 'nullable|string|max:160']);
        Commerce::transition($id, $r->action, $r->is('admin/*'), $r->note);

        return back()->with('notice', 'Order updated.');
    }

    public function support(Request $r, int $id)
    {
        abort_unless(DB::table('orders')->where(['id' => $id, 'user_id' => auth()->id()])->exists(), 404);
        Shop::submit('Support', $r->validate(['message' => 'required|string|max:2500']) + ['order' => $id]);

        return back()->with('notice', 'Support request submitted.');
    }

    public function review(Request $r, int $product)
    {
        $data = $r->validate(['rating' => 'required|integer|min:1|max:5', 'body' => 'required|string|min:3|max:1500']);
        $lines = DB::table('order_lines')->join('orders', 'orders.id', '=', 'order_lines.order_id')->where('user_id', auth()->id())->whereIn('orders.status', ['Delivered', 'Collected'])->pluck('snapshot');
        abort_unless($lines->contains(fn ($s) => json_decode($s)->product === $product), 403);
        DB::table('reviews')->updateOrInsert(['user_id' => auth()->id(), 'product' => $product], $data + ['approved' => false, 'updated_at' => now()]);

        return ['ok' => true];
    }

    public function decide(Request $r, int $id)
    {
        $r->validate(['status' => 'required|in:approved,revision requested']);
        $q = DB::table('requests')->where(['id' => $id, 'kind' => 'quote', 'user_id' => auth()->id(), 'status' => 'verified'])->first();
        abort_unless($q && now()->lt(json_decode($q->details)->valid_until), 409);
        abort_unless(DB::table('requests')->where(['id' => $id, 'status' => 'verified'])->update(['status' => $r->status]), 409);
        Commerce::log($r->status,"Quote $id");

        return $r->expectsJson() ? ['ok' => true] : back();
    }
}
