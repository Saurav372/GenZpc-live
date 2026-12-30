<?php

namespace App\Http\Controllers;

use App\Commerce;
use App\Gateway;
use App\Models\User;
use App\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    public function draft(Request $r)
    {
        $r->validate(['audience' => 'nullable|in:registered,link', 'email' => ($r->audience === 'link' ? 'nullable' : 'required').'|email|max:191', 'name' => 'nullable|string|max:100', 'mobile' => 'nullable|digits:10', 'items' => 'required|array', 'items.*' => 'nullable|integer|min:0|max:99', 'type' => 'required|in:parts,build']);
        $link = $r->audience === 'link';
        $u = $link ? null : User::where(['email' => $r->email, 'role' => 'customer'])->first();
        Commerce::check($link || $u, 'Select a registered customer, or create a link for a new customer.');
        $label = $link ? trim(implode(' · ', array_filter([$r->name, $r->mobile ? '+91 '.$r->mobile : null, $r->email]))) ?: null : null;
        $quantities = array_filter($r->items);
        $catalog = collect(Shop::catalog()['items'])->keyBy('id');
        $lines = [];
        $parts = [];
        foreach ($quantities as $id => $qty) {
            $p = $catalog->get($id);
            Commerce::check($p && $p['purchasable'], 'Review product availability.');
            $lines[] = ['id' => $p['id'], 'qty' => (int) $qty, 'name' => $p['name'], 'price' => $p['price']];
            $parts[] = $p;
        }
        Commerce::check(count($lines) > 0, 'Select products.');
        if ($r->type === 'build') {
            Commerce::check(count($parts) === 8 && array_sum($quantities) === 8, 'Choose one component per slot.');
            Shop::compatible($parts);
            $d = ['parts' => $parts, 'total' => array_sum(array_column($parts, 'price')), 'status' => 'verified', 'generated_at' => now()->toIso8601String(), 'link_until' => now()->addDay()->toIso8601String(), 'valid_until' => now('Asia/Kolkata')->endOfDay()->toIso8601String()] + ($label ? ['prepared_for' => $label] : []);
            $token = (string) Str::uuid();
            $id = DB::table('requests')->insertGetId(['user_id' => $u?->id, 'kind' => 'quote', 'details' => json_encode($d), 'signature' => Commerce::signature($parts), 'status' => 'verified', 'share' => $token, 'created_at' => now()]);
        } else {
            $token = (string) Str::uuid();
            $id = DB::table('drafts')->insertGetId(['user_id' => $u?->id, 'author' => auth()->id(), 'lines' => json_encode($lines), 'token' => $link ? $token : null, 'label' => $label, 'expires' => now()->addDay(), 'created_at' => now(), 'updated_at' => now()]);
        }
        Commerce::log('Prepared '.$r->type, "Draft $id", ['customer' => $u?->id, 'link' => $link, 'for' => $label]);
        if (! $link) {
            Commerce::mail($u->email, 'Review your GENZPC selection', 'Review current terms and prices in your account. '.Commerce::storeUrl('/account'));

            return back()->with('notice', 'Selection sent for customer approval.');
        }
        $url = Commerce::storeUrl('/s/'.$token);
        if ($r->filled('email')) {
            Commerce::mail($r->email, 'Your GENZPC selection', 'Open this private link to review your selection from GENZPC Sales, then sign in or create an account. It works once and expires in 24 hours. '.$url);
        }

        return back()->with('notice', 'Private link created. Send it to the customer; it works once and expires in 24 hours.')->with('share', ['url' => $url, 'label' => $label, 'mobile' => $r->mobile, 'quote' => $r->type === 'build', 'quote_id' => $r->type === 'build' ? $id : null]);
    }

    /**
     * Attach a link-based selection to the customer who opens it signed in. Guests are sent to sign in or register first.
     */
    public function claim(Request $r, string $token)
    {
        $draft = DB::table('drafts')->where('token', $token)->first();
        $quote = $draft ? null : DB::table('requests')->where(['share' => $token, 'kind' => 'quote'])->first();
        abort_unless($draft || $quote, 404);
        $owner = $draft ? $draft->user_id : $quote->user_id;
        $open = $draft ? ! $draft->accepted_at && Carbon::parse($draft->expires)->isFuture() : Carbon::parse($quote->created_at)->addDay()->isFuture();
        $user = $r->user();
        if ($user && $owner === $user->id) {
            return redirect('/account');
        }
        if ($owner || ! $open) {
            return redirect('/account')->withErrors(['link' => 'This link has expired or was already used. Ask GENZPC Sales for a new one.']);
        }
        if (! $user) {
            abort_if(auth('staff')->check(), 403);
            session(['url.intended' => url('/s/'.$token)]);

            return redirect('/account')->with('notice', 'Sign in or create an account to receive your selection from GENZPC Sales.');
        }
        abort_if($user->admin, 403);
        $claimed = $draft
            ? DB::table('drafts')->where('id', $draft->id)->whereNull('user_id')->update(['user_id' => $user->id])
            : DB::table('requests')->where('id', $quote->id)->whereNull('user_id')->update(['user_id' => $user->id]);
        Commerce::check((bool) $claimed, 'This link was already used.');
        Commerce::log('Selection link claimed', ($draft ? 'Draft ' : 'Quote ').($draft->id ?? $quote->id), ['customer' => $user->id]);

        return redirect('/account')->with('notice', 'Your selection from GENZPC Sales is now in your account.');
    }

    public function accept(int $id)
    {
        DB::transaction(function () use ($id) {
            $u = User::lockForUpdate()->findOrFail(auth()->id());
            $draft = DB::table('drafts')->where('user_id', $u->id)->whereNull('accepted_at')->where('expires', '>', now())->lockForUpdate()->find($id);
            abort_unless($draft, 404);
            $bag = json_decode($u->bag ?? 'null', true) ?? ['cart' => [], 'wish' => [], 'rigs' => [], 'version' => 0];
            $rows = collect($bag['cart'])->keyBy('id');
            foreach (json_decode($draft->lines) as $line) {
                $qty = ($rows->get($line->id)['qty'] ?? 0) + $line->qty;
                Commerce::check($qty <= 99, 'Reduce the quantity already in your cart.');
                $rows->put($line->id, ['id' => $line->id, 'qty' => $qty]);
            }
            $bag['cart'] = $rows->values()->all();
            $bag['version']++;
            $u->forceFill(['bag' => json_encode($bag)])->save();
            DB::table('drafts')->where('id', $id)->update(['accepted_at' => now()]);
        });

        return redirect('/checkout');
    }

    public function guest(Request $r)
    {
        $r->validate(['order' => 'required|integer|min:1', 'mobile' => 'required|digits:10', 'code' => 'nullable|digits:6', 'message' => 'required_with:code|nullable|string|max:2500']);
        $o = DB::table('orders')->find($r->order);
        $key = 'support-'.$r->order;
        if (! $r->filled('code')) {
            session()->forget('support_otp');
            if ($o && json_decode($o->contact)->mobile === $r->mobile && ! RateLimiter::tooManyAttempts($key, 1)) {
                RateLimiter::hit($key, 60);
                $otp = (string) random_int(100000, 999999);
                Gateway::deliverCode('mobile', $r->mobile, $otp, $key);
                session(['support_otp' => ['order' => $o->id, 'hash' => Hash::make($otp), 'expires' => time() + 300]]);
            }

            return back()->with('notice', 'If the details match, a code has been requested.');
        }
        $challenge = session()->pull('support_otp');
        Commerce::check($o && $challenge && $challenge['order'] === $o->id && $challenge['expires'] > time() && json_decode($o->contact)->mobile === $r->mobile && Hash::check($r->code, $challenge['hash']), 'Check your details and request another code.');
        DB::table('requests')->insert(['user_id' => $o->user_id, 'kind' => 'Support', 'details' => json_encode(['order' => $o->id, 'message' => $r->message]), 'created_at' => now()]);

        return back()->with('notice', 'Your technical support ticket was opened.');
    }

    public function reply(Request $r, int $id)
    {
        $r->validate(['message' => 'required|string|max:2500', 'status' => 'sometimes|in:open,waiting,resolved']);
        $staff = $r->is('admin/*');
        DB::transaction(function () use ($r, $id, $staff) {
            $ticket = DB::table('requests')->where('kind', 'Support')->lockForUpdate()->find($id);
            abort_unless($ticket && ($staff || $ticket->user_id === auth()->id()), 404);
            $status = $staff ? ($r->status ?? 'waiting') : 'open';
            DB::table('ticket_events')->insert(['request_id' => $id, 'user_id' => auth()->id(), 'message' => $r->message, 'status' => $status, 'created_at' => now()]);
            DB::table('requests')->where('id', $id)->update(['status' => $status, 'assigned_to' => $staff ? auth()->id() : $ticket->assigned_to]);
            if ($staff) {
                Commerce::mail(User::findOrFail($ticket->user_id)->email, "GENZPC support #$id", 'A reply is available in your account.');
            }
            Commerce::log('Ticket '.$status, "Support $id");
        });

        return back();
    }

    public function parcel(int $id)
    {
        DB::transaction(function () use ($id) {
            $parcel = DB::table('shipments')->find($id);
            abort_unless($parcel, 404);
            $order = DB::table('orders')->lockForUpdate()->find($parcel->order_id);
            abort_unless($order->status === 'Dispatched', 409);
            abort_unless(DB::table('shipments')->where('id', $id)->whereNull('delivered_at')->update(['delivered_at' => now()]), 409);
            Commerce::log('Parcel delivered', "Order $order->id", ['reference' => $parcel->reference]);
            if (! DB::table('shipments')->where('order_id', $order->id)->whereNull('delivered_at')->exists()) {
                DB::table('orders')->where('id', $order->id)->update(['status' => 'Delivered', 'handover_at' => now(), 'updated_at' => now()]);
                Commerce::mail(json_decode($order->contact)->email, "GENZPC order #$order->id", 'Delivered');
            }
        });

        return back();
    }
}
