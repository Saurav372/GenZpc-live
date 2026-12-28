<?php

namespace App;

use Illuminate\Support\Facades\DB;

class Shop
{
    public static function catalog()
    {
        $data = json_decode(DB::table('shop')->value('catalog') ?? 'null', true);
        $base = collect(json_decode(file_get_contents(resource_path('catalog.json')), true))->keyBy('sku');
        if (! $data) {
            return ['items' => $base->values()->all(), 'rules' => null];
        }
        $items = [];
        foreach ($data['products'] as $p) {
            if (! $p['published']) {
                continue;
            }
            $id = 100000 + hexdec(substr(hash('sha256', $p['sku']), 0, 10));
            $original = $base->get($p['sku'], ['id' => $id, 'product' => $id, 'regular' => $p['price'], 'reviews' => [], 'description' => '']);
            $items[] = array_merge($original, $p, ['categoryId' => $base->firstWhere('category', $p['category'])['categoryId'] ?? 0, 'purchasable' => $p['available'], 'label' => $p['available'] ? 'In Stock' : 'Out of Stock', 'availability' => $p['available'] ? 'in_stock' : 'out_of_stock']);
        }

        return ['items' => $items, 'rules' => $data['rules']];
    }

    public static function record($row)
    {
        return ['id' => $row->id, 'kind' => $row->kind, 'share' => $row->share, ...json_decode($row->details, true)];
    }

    public static function bag()
    {
        $user = auth()->user();
        $bag = json_decode($user?->bag ?? 'null', true) ?? session('bag', ['cart' => [], 'wish' => [], 'rigs' => [], 'version' => 0]);
        $records = DB::table('requests')->whereIn('kind', ['quote', 'build'])->when($user, fn ($q) => $q->where('user_id', $user->id), fn ($q) => $q->whereIn('id', session('records', [])))->latest('id')->get()->map(self::record(...));

        return [...$bag, 'account' => (bool) $user, 'records' => $records];
    }

    public static function submit($kind, $details, $share = null)
    {
        return DB::table('requests')->insertGetId(['kind' => $kind, 'details' => json_encode($details), 'user_id' => auth()->id(), 'share' => $share, 'created_at' => now()]);
    }
}
