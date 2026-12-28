<?php

namespace App;

use Illuminate\Support\Facades\DB;

class Promotions
{
    public static function offers($variants = null, bool $lock = false): array
    {
        $variants ??= DB::table('variants')->get()->keyBy('id');
        $date = now('Asia/Kolkata')->toDateString();
        $offers = [];
        foreach (DB::table('bundles')->where('enabled', true)->where('starts', '<=', $date)->where('ends', '>=', $date)->when($lock, fn ($q) => $q->lockForUpdate())->get() as $b) {
            $items = json_decode($b->items, true);
            $limit = $b->cap;
            $base = 0;
            $parts = [];
            foreach ($items as $id => $qty) {
                $v = $variants->get($id);
                if (! $v || ! $v->published) {
                    continue 2;
                }
                $base += $v->price * $qty;
                $limit = min($limit, intdiv($v->stock - $v->reserved, $qty));
                $parts[] = "$qty × $v->name";
            }
            $price = match ($b->method) {
                'fixed' => $b->amount,'flat' => $base - $b->amount,'percent' => $base - intdiv($base * $b->amount, 100)
            };
            if ($price <= 0 || $price >= $base) {
                continue;
            }
            $offers[$b->id] = ['id' => $b->id, 'name' => $b->name, 'description' => $b->description, 'items' => $items, 'parts' => $parts, 'price' => $price, 'saving' => $base - $price, 'available' => $limit > 0, 'cap' => $b->cap];
        }

        return $offers;
    }

    public static function expand(array $bag, $stock, bool $lock): array
    {
        $lines = $bag['cart'];
        $offers = self::offers($stock, $lock);
        foreach ($bag['bundles'] ?? [] as $entry) {
            $b = $offers[$entry['id']] ?? null;
            $count = (int) $entry['qty'];
            Commerce::check($b && $b['available'] && $count > 0 && $count <= $b['cap'], 'Bundle unavailable or above purchase limit. Review your cart.');
            $remaining = $b['saving'];
            $base = $b['price'] + $remaining;
            foreach ($b['items'] as $id => $qty) {
                $gross = $stock[$id]->price * $qty;
                $allocated = $gross === $base ? $remaining : (int) round($remaining * ($gross / $base));
                $lines[] = ['id' => $id, 'qty' => $qty * $count, 'bundle' => $b['id'], 'allocated' => $allocated * $count];
                $remaining -= $allocated;
                $base -= $gross;
            }
        }

        return $lines;
    }
}
