<?php

namespace App\Http\Controllers;

use App\Gateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GatewayController extends Controller
{
    public function pay(int $id)
    {
        abort_unless(Gateway::enabled(), 503);
        $fields = DB::transaction(function () use ($id) {
            $o = DB::table('orders')->where('user_id', auth()->id())->lockForUpdate()->find($id);
            abort_unless($o, 404);
            $amount = Gateway::due($o);
            abort_unless($amount > 0, 409);
            $stage = $o->paid ? 'balance' : 'initial';
            $a = DB::table('payment_attempts')->where(['order_id' => $id, 'stage' => $stage, 'status' => 'pending'])->first();
            if (! $a) {
                $ref = 'GZ'.Str::random(22);
                $key = DB::table('payment_attempts')->insertGetId(['order_id' => $id, 'stage' => $stage, 'status' => 'pending', 'txnid' => $ref, 'amount' => $amount, 'created_at' => now(), 'updated_at' => now()]);
                $a = DB::table('payment_attempts')->find($key);
            }

            return Gateway::payload($o, $a);
        });

        return response()->view('payu', compact('fields'))->header('Cache-Control', 'no-store');
    }

    public function callback(Request $r)
    {
        abort_unless(Gateway::enabled(), 503);
        $r->validate(['txnid' => 'required|alpha_num:ascii|max:32', 'hash' => 'required|string|size:128', 'status' => 'required|string|max:16']);
        $a = DB::table('payment_attempts')->where('txnid', $r->txnid)->first();
        abort_unless($a, 404);
        $d = Gateway::payload(DB::table('orders')->find($a->order_id), $a);
        $hash = hash('sha512', implode('|', [config('services.payu.salt'), $r->status, ...array_fill(0, 10, ''), $d['email'], $d['firstname'], $d['productinfo'], $d['amount'], $d['txnid'], $d['key']]));
        abort_unless(hash_equals($hash, strtolower($r->hash)), 403);
        Gateway::verify($r->txnid);

        return redirect('/account')->with('notice','Check the verified payment status on your order.');
    }
}
