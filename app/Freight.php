<?php

namespace App;

use Illuminate\Support\Facades\DB;

class Freight
{
    public static function calculate($stock, $lines, bool $pc, ?string $pin, int $subtotal): array
    {
        $rules = json_decode(DB::table('preferences')->where('name', 'freight_rules')->value('value') ?? '[]', true);
        if (! $rules && app()->environment('local', 'testing') && ! config('services.shiprocket.user')) {
            $rate = DB::table('preferences')->where('name', $pc ? 'pc_freight' : 'parts_freight')->value('value');

            return [$rate === null ? null : (int) $rate, []];
        }
        if (! $pin) {
            return [null, []];
        }
        $packages = [];
        foreach ($lines as $line) {
            $v = $stock[$line['variant_id']];
            if ($pc && $v->category !== 'Cases') {
                continue;
            }
            $p = json_decode($v->parcel ?? 'null', true);
            if (! $p) {
                return [null, []];
            }
            $class = $pc ? 'FULL_PC' : $p['class'];
            $rule = collect($rules)->first(fn ($rule) => $rule['class'] === $class && str_starts_with($pin, (string) $rule['prefix']));
            if (! $rule) {
                return [null, []];
            }
            $weight = max($p['kg'], $p['length'] * $p['width'] * $p['height'] / $rule['divisor']);
            $count = $pc ? 1 : $line['qty'];
            $kg = ceil($weight * 100) / 100;
            if ($kg > $rule['max_kg']) {
                return [null, []];
            }
            $free = isset($rule['free_above']) && $subtotal >= $rule['free_above'] * 100;
            $charge = $free ? 0 : (int) round(($rule['rate'] + $rule['handling'] + $rule['insurance']) * 100) * $count;
            $estimate = Gateway::estimate($pin, $kg);
            if (! $estimate) {
                return [null, []];
            }
            $packages[] = ['sku' => $v->sku, 'class' => $class, 'dimensions' => $p, 'kg' => $kg, 'count' => $count, 'charge' => $charge, 'tax' => round($charge * $rule['gst'] / (100 + $rule['gst'])), 'rule' => $rule, 'estimate' => $estimate, 'pin' => $pin];
        }

        return [$packages ? array_sum(array_column($packages, 'charge')) : null, $packages];
    }
}
