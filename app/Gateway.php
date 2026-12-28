<?php

namespace App;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Gateway
{
    public static function enabled(): bool
    {
        return app()->environment('testing', 'local') && filled(config('services.payu.key')) && filled(config('services.payu.salt'));
    }

    public static function due($o): int
    {
        if ($o->status === 'Awaiting payment' && now()->lt($o->expires)) {
            return $o->initial;
        }
        if ($o->status === 'Packed' && $o->mode === 'delivery') {
            return $o->total - $o->paid;
        }

        return 0;
    }

    public static function payload($order, $attempt): array
    {
        $contact = json_decode($order->contact);
        $url = rtrim(config('app.url'), '/').'/payu/callback';
        $d = ['key' => config('services.payu.key'), 'txnid' => $attempt->txnid, 'amount' => number_format($attempt->amount / 100, 2, '.', ''), 'productinfo' => 'GENZPC-'.$order->id, 'firstname' => Str::before(str_replace('|', '', $contact->name), ' '), 'email' => $contact->email];
        $hash = hash('sha512', implode('|', [...array_values($d), ...array_fill(0, 10, ''), config('services.payu.salt')]));

        return $d + ['phone' => $contact->mobile, 'surl' => $url, 'furl' => $url, 'hash' => $hash];
    }

    public static function verify(string $ref): void
    {
        abort_unless(self::enabled(), 503);
        $attempt = DB::table('payment_attempts')->where('txnid', $ref)->first();
        abort_unless($attempt, 404);
        if ($attempt->status === 'captured') {
            return;
        }
        $key = config('services.payu.key');
        $salt = config('services.payu.salt');
        $response = Http::asForm()->timeout(10)->post('https://test.payu.in/merchant/postservice?form=2', ['key' => $key, 'command' => 'verify_payment', 'var1' => $ref, 'hash' => hash('sha512', "$key|verify_payment|$ref|$salt")])->throw();
        $result = $response->json("transaction_details.$ref");
        abort_unless(is_array($result) && ($result['txnid'] ?? null) === $ref && filled($result['mihpayid'] ?? null), 409);
        $amount = (string) ($result['transaction_amount'] ?? $result['amt'] ?? '');
        abort_unless(preg_match('/^\d{1,12}(\.\d{1,2})?$/D', $amount) && round((float) $amount * 100) == $attempt->amount, 409);
        if (($result['status'] ?? '') !== 'success' || ($result['unmappedstatus'] ?? '') !== 'captured') {
            return;
        }
        Commerce::expire();
        DB::transaction(function () use ($attempt, $result) {
            $o = DB::table('orders')->lockForUpdate()->find($attempt->order_id);
            $a = DB::table('payment_attempts')->lockForUpdate()->find($attempt->id);
            if ($a->status === 'captured') {
                return;
            }
            $provider = (string) $result['mihpayid'];
            DB::table('payment_attempts')->where('id', $a->id)->update(['provider_id' => $provider, 'status' => 'captured', 'updated_at' => now()]);
            DB::table('transactions')->insert(['order_id' => $o->id, 'reference' => 'PAYU-'.$provider, 'channel' => 'PayU sandbox', 'amount' => $a->amount, 'created_at' => now()]);
            $next = $o->kind === 'PC' ? 'Technical review' : 'Processing';
            $status = 'Payment review';
            if ($a->stage === 'initial' && ! $o->paid) {
                if ($o->status === 'Awaiting payment') {
                    $status = $next;
                } elseif ($o->status === 'Expired') {
                    $missing = DB::table('order_lines')->where('order_id', $o->id)->get()->groupBy('variant_id')->contains(function ($group, $id) {
                        $v = DB::table('variants')->lockForUpdate()->find($id);

                        return $v->stock - $v->reserved < $group->sum('qty');
                    });
                    $status = self::reserveAgain($o) ? $next : ($missing ? 'Awaiting stock' : 'Payment review');
                } elseif ($o->status === 'Cancellation review') {
                    $status = 'Cancellation review';
                    DB::table('orders')->where('id', $o->id)->update(['prior' => $next]);
                } elseif ($o->status === 'Cancelled') {
                    $status = 'Refund pending';
                }
            } elseif ($a->stage === 'balance' && $o->status === 'Packed' && $o->total - $o->paid === $a->amount) {
                $status = 'Packed';
            }
            $patch = ['paid' => $o->paid + $a->amount, 'status' => $status, 'updated_at' => now()];
            if ($status === $next) {
                $patch['restored_at'] = null;
            }
            DB::table('orders')->where('id', $o->id)->update($patch);
            Commerce::log('Verified sandbox payment', "Order $o->id", ['status' => $status, 'ref' => $a->txnid]);
            Commerce::mail(json_decode($o->contact)->email, "GENZPC order #$o->id", $status);
        }, 3);
    }

    public static function reserveAgain($o): bool
    {
        if ($o->quote_id) {
            $q = DB::table('requests')->lockForUpdate()->find($o->quote_id);
            if (! $q || $q->status !== 'approved' || now()->gte(json_decode($q->details)->valid_until)) {
                return false;
            }
        }
        $lines = DB::table('order_lines')->where('order_id', $o->id)->orderBy('variant_id')->get()->groupBy('variant_id');
        foreach ($lines as $id => $group) {
            $v = DB::table('variants')->lockForUpdate()->find($id);
            if (! $v->published || $v->stock - $v->reserved < $group->sum('qty')) {
                return false;
            }
        }
        if ($o->promotion_id) {
            $p = DB::table('promotions')->lockForUpdate()->find($o->promotion_id);
            $uses = DB::table('orders')->where('promotion_id', $p->id)->whereNull('restored_at');
            if (! $p->active || now()->gte($p->ends) || $uses->count() >= $p->capacity || $uses->where('user_id', $o->user_id)->count() >= $p->per_customer) {
                return false;
            }
        }
        foreach ($lines as $id => $group) {
            $before = DB::table('variants')->find($id);
            DB::table('variants')->where('id', $id)->increment('reserved', $group->sum('qty'));
            Commerce::movement($before, "Order $o->id reallocated");
        }
        if ($o->quote_id) {
            DB::table('requests')->where('id', $o->quote_id)->update(['status' => 'checkout']);
        }

        return true;
    }

    public static function deliverCode(string $channel, string $to, string $code, string $key): string
    {
        if ($channel === 'email' && config('mail.default') === 'smtp') {
            Mail::raw("Your GENZPC verification code is $code. It expires in five minutes.", fn ($mail) => $mail->to($to)->subject('GENZPC verification'));

            return 'Check your email for a code.';
        }
        $wa = config('services.whatsapp');
        if ($channel === 'mobile' && $wa['token'] && $wa['phone'] && $wa['template']) {
            $params = [['type' => 'text', 'text' => $code]];
            Http::withToken($wa['token'])->timeout(10)->post('https://graph.facebook.com/'.$wa['version'].'/'.$wa['phone'].'/messages', ['messaging_product' => 'whatsapp', 'to' => '91'.$to, 'type' => 'template', 'template' => ['name' => $wa['template'], 'language' => ['code' => $wa['language']], 'components' => [['type' => 'body', 'parameters' => $params], ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => $params]]]])->throw();

            return 'Check WhatsApp for a code.';
        }
        abort_unless(app()->environment('local', 'testing'), 503);
        Storage::disk('local')->put("$key.txt", $code);

        return "Local test code saved to storage/app/private/$key.txt for five minutes.";
    }

    public static function estimate(string $pin, float $kg): ?string
    {
        $cfg = config('services.shiprocket');
        if (! $cfg['user'] || ! $cfg['password'] || ! $cfg['pin']) {
            return null;
        }
        try {
            return Cache::remember("service-{$cfg['pin']}-$pin-$kg", now()->addMinutes(30), function () use ($cfg, $pin, $kg) {
                $base = 'https://apiv2.shiprocket.in/v1/external/';
                $token = Cache::remember('shiprocket-auth', now()->addHours(2), fn () => Http::timeout(8)->post($base.'auth/login', ['email' => $cfg['user'], 'password' => $cfg['password']])->throw()->json('token'));
                $quotes = Http::withToken($token)->timeout(8)->get($base.'courier/serviceability/', ['pickup_postcode' => $cfg['pin'], 'delivery_postcode' => $pin, 'weight' => $kg, 'cod' => 0])->throw()->json('data.available_courier_companies');

                return collect($quotes)->pluck('etd')->filter()->first();
            });
        } catch (\Throwable) {
            Cache::forget('shiprocket-auth');

            return null;
        }
    }
}
