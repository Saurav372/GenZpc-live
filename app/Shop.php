<?php

namespace App;

use Illuminate\Support\Facades\DB;

class Shop
{
    public static function catalog(): array
    {
        $reviews = DB::table('reviews')->where('approved', true)->get(['product', 'rating', 'body'])->groupBy('product');
        $items = [];
        $visible = (int) (DB::table('preferences')->where('name', 'visible_threshold')->value('value') ?? 10);
        foreach (DB::table('variants')->where('published', true)->orderBy('id')->get() as $v) {
            $d = json_decode($v->data, true);
            $available = $v->stock > $v->reserved;
            $product = $d['product'] ?? $v->id;
            $items[] = ['id' => $v->id, 'product' => $product, 'sku' => $v->sku, 'revision' => $v->revision, 'partNumber' => $v->part_number, 'model' => $v->model, 'mrp' => $v->mrp, 'verified' => $v->spec_verified_at ? 'Verified' : 'Unverified', 'name' => $v->name, 'category' => $v->category, 'categoryId' => array_search($v->category, self::CATEGORIES, true) + 1, 'brand' => $v->brand, 'price' => $v->price, 'regular' => $v->regular, 'specs' => $d['specs'], 'option' => $d['option'], 'description' => $d['description'], 'image' => $d['image'], 'reviews' => $reviews->get($product, []), 'purchasable' => $available, 'label' => $available ? (($v->stock - $v->reserved) <= $visible ? 'Only '.($v->stock - $v->reserved).' left' : 'In Stock') : 'Out of Stock', 'availability' => $available ? 'in_stock' : 'out_of_stock'];
        }

        return ['offers' => array_values(Promotions::offers()), 'items' => $items, 'rules' => self::rules(), 'categories' => collect(self::CATEGORIES)->map(fn ($name, $i) => ['name' => $name, 'id' => $i + 1])->all()];
    }

    public const CATEGORIES = ['Graphics cards', 'Processors', 'Motherboards', 'Memory', 'Storage', 'Cooling', 'Power supplies', 'Cases', 'Peripherals', 'Accessories'];

    public static function rules(): array
    {
        return json_decode(DB::table('preferences')->where('name', 'rules')->value('value') ?? file_get_contents(resource_path('rules.json')), true);
    }

    public static function compatible($parts, ?array $rules = null): void
    {
        $map = collect($parts)->keyBy('category')->map(fn ($p) => $p['specs']);
        abort_unless($map->count() === 8 && ! array_diff(array_slice(self::CATEGORIES, 0, 8), $map->keys()->all()), 422);
        foreach ($rules ?? self::rules() as $rule) {
            if ($rule['severity'] !== 'Critical' || (isset($rule['type']) && $rule['type'] !== ($map['Cooling']['Type'] ?? null))) {
                continue;
            }
            $a = $map[$rule['left']][$rule['attr']] ?? null;
            $b = $map[$rule['right']][$rule['other']] ?? null;
            if ($a === null || $b === null || ($rule['name'] === 'GPU connector' && $b === 'Slot only')) {
                continue;
            }
            $ok = match ($rule['op']) {
                '=' => strcasecmp(trim($a), trim($b)) === 0,'>=' => $a >= $b,'<=' => $a <= $b,
                'contains' => in_array(strtolower(trim($b)), array_map(fn ($x) => strtolower(trim($x)), is_array($a) ? $a : preg_split('/[,;|]/', $a)), true),default => false
            };
            abort_unless($ok, 422, $rule['name']);
        }
        $output = $map['Power supplies']['Output (W)'] ?? 0;
        abort_if($output && $map->sum(fn ($s) => (float) ($s['Power (W)'] ?? 0)) > $output, 422);
    }

    public static function mergeBag($user): void
    {
        $guest = session()->pull('bag');
        if (! $guest) {
            return;
        }
        DB::transaction(function () use ($user, $guest) {
            $u = $user->newQuery()->lockForUpdate()->findOrFail($user->id);
            $current = json_decode($u->bag ?? 'null', true) ?? ['cart' => [], 'wish' => [], 'rigs' => [], 'version' => 0];
            $current['cart'] = collect([...$current['cart'], ...$guest['cart']])->groupBy('id')->map(fn ($rows, $id) => ['id' => $id, 'qty' => min(99, $rows->sum('qty'))])->values()->all();
            $current['wish'] = array_values(array_unique([...$current['wish'], ...$guest['wish']]));
            $current['rigs'] = collect([...$current['rigs'], ...$guest['rigs']])->unique('key')->values()->all();
            $current['bundles'] = collect([...($current['bundles'] ?? []), ...($guest['bundles'] ?? [])])->groupBy('id')->map(fn ($rows, $id) => ['id' => $id, 'qty' => min(99, $rows->sum('qty'))])->values()->all();
            $current['version']++;
            $u->forceFill(['bag' => json_encode($current)])->save();
        });
    }

    public static function record($row)
    {
        return ['id' => $row->id, 'kind' => $row->kind, 'share' => $row->share, ...json_decode($row->details, true), ...($row->status === 'open' ? [] : ['status' => $row->status])];
    }

    public static function bag()
    {
        $user = auth()->user();
        $bag = json_decode($user?->bag ?? 'null', true) ?? session('bag', ['cart' => [], 'wish' => [], 'rigs' => [], 'version' => 0]);
        $records = DB::table('requests')->whereIn('kind', ['quote', 'build'])->when($user, fn ($q) => $q->where('user_id', $user->id), fn ($q) => $q->whereIn('id', session('records', [])))->latest('id')->get()->map(self::record(...));

        return ['bundles' => [], ...$bag, 'account' => (bool) $user, 'records' => $records];
    }

    public static function submit($kind, $details, $share = null)
    {
        return DB::table('requests')->insertGetId(['kind' => $kind, 'details' => json_encode($details), 'user_id' => auth()->id(), 'share' => $share, 'created_at' => now()]);
    }
}
