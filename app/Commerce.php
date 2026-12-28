<?php

namespace App;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Commerce
{
    public static function check(bool $ok, string $reason): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['checkout' => $reason]);
        }
    }

    public static function log(string $action, string $subject, array $details = []): void
    {
        DB::table('journal')->insert(['user_id' => auth()->id(), 'action' => $action, 'subject' => $subject, 'details' => json_encode($details), 'created_at' => now()]);
    }

    public static function mail(string $email, string $subject, string $body): void
    {
        DB::table('messages')->insert(['recipient' => $email, 'subject' => $subject, 'body' => $body, 'created_at' => now(), 'updated_at' => now()]);
    }

    public static function signature($items): string
    {
        return hash('sha256', json_encode(collect($items)->map(fn ($p) => [$p['id'], $p['price']])->sort()->values()));
    }

    public static function subscribe(string $kind, string $email, ?int $id = null): void
    {
        $email = strtolower($email);
        $key = hash('sha256', "$kind:$email:$id");
        $token = (string) Str::uuid();
        $added = DB::table('requests')->insertOrIgnore(['kind' => $kind, 'user_id' => auth()->id(), 'details' => json_encode(['email' => $email, 'variant' => $id, 'consent' => 'yes']), 'subscription' => $key, 'share' => $token, 'created_at' => now()]);
        if ($added) {
            self::mail($email, "GENZPC $kind subscription", "You subscribed to $kind. Manage your subscription at ".url('/unsubscribe/'.$token));
        }
    }

    public static function restock(int $id): void
    {
        $v = DB::table('variants')->find($id);
        if (! $v->published || $v->stock <= $v->reserved) {
            return;
        }
        foreach (DB::table('requests')->where('kind', 'Restock')->whereNotNull('subscription')->lockForUpdate()->get() as $row) {
            $d = json_decode($row->details);
            if ($d->variant === $id) {
                self::mail($d->email, 'Back in stock', $v->name.' is available. '.url('/?product='.$id.'#catalog').' Unsubscribe: '.url('/unsubscribe/'.$row->share));
                DB::table('requests')->where('id', $row->id)->update(['status' => 'queued', 'subscription' => null]);
            }
        }
    }

    public static function offer(int $subtotal, bool $lock): array
    {
        $discount = 0;
        $promo = null;
        $promotions = DB::table('promotions')->where('active', true)->where('minimum', '<=', $subtotal)->where('ends', '>', now())->where(function ($q) {
            $q->where('automatic', true)->orWhere('code', session('coupon', ''));
        })->orderBy('id')->when($lock, fn ($q) => $q->lockForUpdate())->get();
        foreach ($promotions as $p) {
            $uses = DB::table('orders')->where('promotion_id', $p->id)->whereNull('restored_at');
            if ($uses->count() >= $p->capacity || $uses->where('user_id', auth()->id())->count() >= $p->per_customer) {
                continue;
            }
            $saving = intdiv($subtotal * $p->percent, 100);
            if ($saving > $discount) {
                $discount = $saving;
                $promo = $p;
            }
        }

        return [$discount, $promo];
    }

    public static function restore($o): void
    {
        if ($o->promotion_id && DB::table('orders')->where('id', $o->id)->whereNull('restored_at')->update(['restored_at' => now()])) {
            self::log('Campaign usage restored', "Order $o->id", ['promotion' => $o->promotion_id]);
        }
    }

    public static function plan(string $mode, ?int $quote = null, bool $lock = false): array
    {
        $bag = Shop::bag();
        $groups = [];
        $demand = [];
        $used = [];
        $stock = DB::table('variants')->orderBy('id')->when($lock, fn ($q) => $q->lockForUpdate())->get()->keyBy('id');
        $catalog = collect(Shop::catalog()['items'])->keyBy('id');
        $sources = [];
        if ($quote) {
            $q = DB::table('requests')->where(['id' => $quote, 'kind' => 'quote', 'user_id' => auth()->id()])->first();
            abort_unless($q, 404);
            $sources[] = ['ids' => array_column(json_decode($q->details, true)['parts'], 'id')];
        } else {
            if ($bag['cart']) {
                $sources[] = ['cart' => $bag['cart']];
            }
            foreach ($bag['rigs'] as $rig) {
                $sources[] = $rig;
            }
        }
        foreach ($sources as $source) {
            $pc = isset($source['ids']);
            $lines = [];
            $items = [];
            $subtotal = 0;
            $approved = null;
            foreach ($source['cart'] ?? array_map(fn ($id) => ['id' => $id, 'qty' => 1], $source['ids']) as $line) {
                $id = $line['id'];
                $qty = $line['qty'];
                $p = $catalog->get($id);
                $v = $stock->get($id);
                self::check((bool) $p, 'An item is no longer available. Update your cart.');
                $demand[$id] = ($demand[$id] ?? 0) + $qty;
                self::check($demand[$id] <= min($v->stock - $v->reserved, $v->cap), "Review the total quantity for {$p['name']}. Availability or the purchase limit has changed.");
                $items[] = $p;
                $lines[] = ['variant_id' => $id, 'qty' => $qty, 'price' => $p['price'], 'snapshot' => json_encode(['name' => $v->name, 'sku' => $v->sku, 'product' => $p['product'], 'option' => $p['option'], 'gst' => $v->gst, 'hsn' => $v->hsn])];
                $subtotal += $v->price * $qty;
            }
            if ($pc) {
                Shop::compatible($items);
                $offers = DB::table('requests')->where(['kind' => 'quote', 'user_id' => auth()->id(), 'signature' => self::signature($items), 'status' => 'approved'])->when($quote, fn ($q) => $q->where('id', $quote))->whereNotIn('id', $used)->when($lock, fn ($q) => $q->lockForUpdate())->get();
                foreach ($offers as $offer) {
                    if (now()->lt(json_decode($offer->details)->valid_until)) {
                        $approved = $offer->id;
                        $used[] = $approved;
                        break;
                    }
                }
            }
            $shipping = 0;
            if ($mode === 'delivery') {
                $rate = DB::table('preferences')->where('name', $pc ? 'pc_freight' : 'parts_freight')->value('value');
                $shipping = $rate === null ? null : (int) $rate;
            }
            [$discount,$promo] = $pc ? [0, null] : self::offer($subtotal, $lock);
            $subtotal -= $discount;
            $total = $subtotal + $shipping;
            $initial = (($pc || $mode === 'pickup') ? intdiv($subtotal + 5, 10) : $subtotal) + $shipping;
            $groups[] = ['discount' => $discount, 'promotion_id' => $promo?->id, 'code' => $promo?->code, 'kind' => $pc ? 'PC' : 'Parts', 'lines' => $lines, 'total' => $total, 'initial' => $initial, 'shipping' => $shipping, 'quote_id' => $approved, 'ids' => array_column($items, 'id')];
        }

        return $groups;
    }

    public static function place($user, array $data): string
    {
        return DB::transaction(function () use ($user, $data) {
            $fresh = $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            auth()->setUser($fresh);
            self::check($fresh->email_verified_at && $fresh->mobile_verified_at, 'Verify both contact methods.');
            $groups = self::plan($data['mode'], $data['quote'] ?? null, true);
            self::check($groups && hash_equals(hash('sha256', json_encode($groups)), $data['digest']), 'Your checkout changed. Review the latest totals.');
            $batch = (string) Str::uuid();
            $contact = ['email' => $fresh->email, 'mobile' => $fresh->mobile, 'name' => $fresh->name, 'address' => $data['address'] ?? '', 'pin' => $data['pin'] ?? ''];
            foreach ($groups as $g) {
                self::check($g['shipping'] !== null, 'Freight needs confirmation.');
                self::check($g['kind'] !== 'PC' || $g['quote_id'], 'Each build needs a verified and approved quotation at current prices.');
                $expiry = now()->addMinutes(15);
                if ($g['quote_id']) {
                    $expiry = $expiry->min(now('Asia/Kolkata')->endOfDay())->utc();
                    DB::table('requests')->where('id', $g['quote_id'])->update(['status' => 'checkout']);
                }
                $id = DB::table('orders')->insertGetId(['batch' => $batch, 'discount' => $g['discount'], 'promotion_id' => $g['promotion_id'], 'user_id' => $fresh->id, 'kind' => $g['kind'], 'mode' => $data['mode'], 'status' => 'Awaiting payment', 'contact' => json_encode($contact), 'total' => $g['total'], 'initial' => $g['initial'], 'shipping' => $g['shipping'], 'quote_id' => $g['quote_id'], 'expires' => $expiry, 'created_at' => now(), 'updated_at' => now()]);
                foreach ($g['lines'] as $line) {
                    $qty = $line['qty'];
                    self::check(DB::table('variants')->where('id', $line['variant_id'])->whereRaw('stock-reserved >= ?', [$qty])->increment('reserved', $qty) === 1, 'Stock changed.');
                    DB::table('order_lines')->insert($line + ['order_id' => $id]);
                }
                self::log('Checkout', "Order $id", ['batch' => $batch]);
                self::mail($fresh->email, "GENZPC order #$id", 'Awaiting payment. View your account for details.');
            }
            $patch = [];
            if (empty($data['quote'])) {
                $bag = Shop::bag();
                $patch['bag'] = json_encode(['cart' => [], 'wish' => $bag['wish'], 'rigs' => [], 'version' => $bag['version'] + 1]);
            }
            if ($data['mode'] === 'delivery') {
                $patch['address'] = json_encode($contact);
            }
            if ($patch) {
                $fresh->forceFill($patch)->save();
            }

            return $batch;
        }, 3);
    }

    public static function release($id, bool $sold = false): void
    {
        foreach (DB::table('order_lines')->where('order_id', $id)->orderBy('variant_id')->get() as $line) {
            $change = ['reserved' => $line->qty];
            if ($sold) {
                $change['stock'] = $line->qty;
            }
            self::check(DB::table('variants')->where('id', $line->variant_id)->where('reserved', '>=', $line->qty)->decrementEach($change) === 1, 'Reservation mismatch.');
            if (! $sold) {
                self::restock($line->variant_id);
            }
        }
    }

    public static function expire(): void
    {
        foreach (DB::table('orders')->whereIn('status', ['Awaiting payment', 'Cancellation review'])->where('paid', 0)->where('expires', '<=', now())->pluck('id') as $id) {
            DB::transaction(function () use ($id) {
                $o = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
                if (! $o->paid && in_array($o->status, ['Awaiting payment', 'Cancellation review']) && now()->gte($o->expires)) {
                    self::release($id);
                    self::restore($o);
                    DB::table('orders')->where('id', $id)->update(['status' => 'Expired', 'updated_at' => now()]);
                    if ($o->quote_id) {
                        DB::table('requests')->where('id', $o->quote_id)->update(['status' => 'approved']);
                    }
                    self::log('Reservation expired', "Order $id");
                }
            });
        }
    }

    public static function actions($o, bool $staff): array
    {
        $state = $o->status;
        $pickup = $o->mode === 'pickup';
        if ($staff) {
            return match ($state) {
                'Technical review' => ['Technical sign-off'],
                'Processing' => [$o->kind === 'PC' ? 'Start assembly' : 'Pack complete order'],
                'Assembling' => ['Pack complete order'],
                'Packed' => $pickup ? ['Ready for pickup'] : ($o->paid === $o->total ? ['Record courier collection'] : []),
                'Ready for pickup' => ['Confirm identity, settlement and handover'],
                'Dispatched' => ['Confirm delivery'],
                'Cancellation review' => ['Reject cancellation', 'Accept cancellation'],
                'Refund pending' => ['Confirm full refund'],
                default => []
            };
        }
        $actions = [];
        if (in_array($state, ['Awaiting payment', 'Processing', 'Assembling', 'Technical review', 'Packed', 'Ready for pickup']) && $o->attempts < 2) {
            $actions[] = 'Request cancellation';
        }
        if (app()->environment('local', 'testing') && ($state === 'Awaiting payment' || ($state === 'Packed' && ! $pickup && $o->paid < $o->total))) {
            $actions[] = 'Simulate payment';
        }

        return $actions;
    }

    public static function transition(int $id, string $action, bool $staff, ?string $note): void
    {
        self::expire();
        DB::transaction(function () use ($id, $action, $staff, $note) {
            $o = DB::table('orders')->where('id', $id)->lockForUpdate()->first();
            abort_unless($o && ($staff || $o->user_id === auth()->id()), 403);
            self::check(in_array($action, self::actions($o, $staff), true), 'This action is no longer available.');
            $patch = ['updated_at' => now()];
            $amount = 0;
            $channel = 'Local simulation';
            switch ($action) {
                case 'Simulate payment':
                    if (! $o->paid) {
                        self::check(now()->lt($o->expires), 'Payment window closed.');
                    }
                    $amount = ($o->paid ? $o->total : $o->initial) - $o->paid;
                    $status = $o->paid ? 'Packed' : ($o->kind === 'PC' ? 'Technical review' : 'Processing');
                    break;
                case 'Technical sign-off':$status = 'Processing';
                    break;
                case 'Start assembly':$status = 'Assembling';
                    break;
                case 'Pack complete order':$status = 'Packed';
                    break;
                case 'Ready for pickup':$status = 'Ready for pickup';
                    break;
                case 'Record courier collection':
                    self::check(filled($note), 'Enter the courier and tracking reference.');
                    $patch['tracking'] = $note;
                    $status = 'Dispatched';
                    self::release($id, true);
                    break;
                case 'Confirm delivery':$status = 'Delivered';
                    break;
                case 'Confirm identity, settlement and handover':
                    self::check(filled($note), 'Record the settlement reference.');
                    $amount = $o->total - $o->paid;
                    $channel = 'Pickup settlement';
                    $status = 'Collected';
                    self::release($id, true);
                    break;
                case 'Request cancellation':$patch += ['prior' => $o->status, 'attempts' => $o->attempts + 1];
                    $status = 'Cancellation review';
                    break;
                case 'Reject cancellation':self::check(filled($note), 'Explain the rejection.');
                    $status = $o->prior;
                    break;
                case 'Accept cancellation':self::release($id);
                    $status = $o->paid ? 'Refund pending' : 'Cancelled';
                    break;
                case 'Confirm full refund':self::check(filled($note), 'Record the refund reference.');
                    $amount = -$o->paid;
                    $channel = 'Refund';
                    $status = 'Refunded';
                    break;
            }
            if (in_array($status, ['Cancelled', 'Refunded'])) {
                self::restore($o);
            }if ($amount) {
                DB::table('transactions')->insert(['order_id' => $id, 'reference' => $channel === 'Local simulation' ? 'TEST-'.$id.'-'.$o->paid : $note, 'channel' => $channel, 'amount' => $amount, 'created_at' => now()]);
                $patch['paid'] = $o->paid + $amount;
            }
            DB::table('orders')->where('id',$id)->update($patch + ['status' => $status]);
            self::log($action,"Order $id",compact('status','note'));
            self::mail(json_decode($o->contact)->email,"GENZPC order #$id",$status);
        }, 3);
    }
}
