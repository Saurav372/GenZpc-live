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
            $specs = [];
            foreach ($d['specs'] ?? [] as $k => $val) {
                $specs[str_replace('\\/', '/', (string) $k)] = $val;
            }
            $hiddenFromBuilder = ! empty($d['hiddenFromBuilder'])
                || ($specs['Form factor'] ?? '') === 'External'
                || str_contains((string) ($specs['Type'] ?? ''), 'SO-DIMM')
                || in_array($specs['Socket'] ?? '', ['LGA1150', 'LGA1151'], true);
            $items[] = ['id' => $v->id, 'product' => $product, 'sku' => $v->sku, 'revision' => $v->revision, 'partNumber' => $v->part_number, 'model' => $v->model, 'mrp' => $v->mrp, 'verified' => $v->spec_verified_at ? 'Verified' : 'Unverified', 'name' => $v->name, 'category' => $v->category, 'categoryId' => array_search($v->category, self::CATEGORIES, true) + 1, 'brand' => $v->brand, 'price' => $v->price, 'regular' => $v->regular, 'specs' => $specs, 'option' => $d['option'], 'description' => $d['description'], 'image' => $d['image'], 'reviews' => $reviews->get($product, []), 'purchasable' => $available, 'hiddenFromBuilder' => $hiddenFromBuilder, 'label' => $available ? (($v->stock - $v->reserved) <= $visible ? 'Only '.($v->stock - $v->reserved).' left' : 'In Stock') : 'Out of Stock', 'availability' => $available ? 'in_stock' : 'out_of_stock'];
        }

        return ['offers' => array_values(Promotions::offers()), 'items' => $items, 'rules' => self::rules(), 'categories' => collect(self::CATEGORIES)->map(fn ($name, $i) => ['name' => $name, 'id' => $i + 1])->all()];
    }

    public const CATEGORIES = ['Graphics cards', 'Processors', 'Motherboards', 'Memory', 'Storage', 'Cooling', 'Power supplies', 'Cases', 'Peripherals', 'Accessories'];

    /**
     * Canonical store contact details and official social media URLs.
     *
     * @var array{phone: string, phone_display: string, phone_href: string, whatsapp_href: string, email: string, address: string, facebook: string, instagram: string, youtube: string}
     */
    public const CONTACT = [
        'phone' => '9873655611',
        'phone_display' => '+91 98736 55611',
        'phone_href' => 'tel:+919873655611',
        'whatsapp_href' => 'https://wa.me/919873655611',
        'email' => 'genzpc26@gmail.com',
        'address' => '307, 3rd Floor, 93 Ashok Bhawan, Nehru Place, New Delhi - 110019',
        'facebook' => 'https://www.facebook.com/profile.php?id=61596872262354',
        'instagram' => 'https://www.instagram.com/genzpc26',
        'youtube' => 'https://www.youtube.com/@GenzPC-d2g',
    ];

    /**
     * Load the top storefront announcement marquee lines and enabled flag.
     *
     * @return array{enabled: bool, items: list<string>}
     */
    public static function announcements(): array
    {
        $defaults = [
            'Upgrade Now, Pay Later! Zero Gateway Surcharge on UPI, Cards & Net Banking — Flexible EMI Options Available',
            '4–6 Hour Express Delivery in Delhi NCR & 100% Insured Pan-India Dispatch',
            'Book Any Custom PC Build Online with Just 10% Advance — 100% Factory-Sealed Genuine Hardware',
            'Special Offer: Flat 10% Off on Full PC Component Kits — Need Build Advice? WhatsApp '.self::CONTACT['phone_display'],
        ];
        $raw = DB::table('preferences')->where('name', 'announcement_bar')->value('value');
        if (! $raw) {
            return ['enabled' => true, 'items' => $defaults];
        }
        $decoded = json_decode($raw, true);
        $items = array_values(array_filter(array_map('trim', $decoded['items'] ?? [])));

        return [
            'enabled' => (bool) ($decoded['enabled'] ?? true),
            'items' => $items ?: $defaults,
        ];
    }

    public static function rules(): array
    {
        return json_decode(DB::table('preferences')->where('name', 'rules')->value('value') ?? file_get_contents(resource_path('rules.json')), true);
    }

    public static function compatible($parts, ?array $rules = null): void
    {
        $map = collect($parts)->keyBy('category')->map(function ($p) {
            $normalized = [];
            foreach ($p['specs'] ?? [] as $k => $v) {
                $normalized[str_replace('\\/', '/', (string) $k)] = $v;
            }

            return $normalized;
        });
        abort_unless($map->count() === 8 && ! array_diff(array_slice(self::CATEGORIES, 0, 8), $map->keys()->all()), 422);

        $norm = static function ($value): string {
            $s = strtolower(trim((string) $value));

            return $s === '12vhpwr' ? '12v-2x6' : $s;
        };
        $missing = static fn ($value): bool => $value === null
            || (! is_array($value) && (trim((string) $value) === '' || (bool) preg_match('/^(unknown|not provided|n\/a)$/i', trim((string) $value))));

        foreach ($rules ?? self::rules() as $rule) {
            if ($rule['severity'] !== 'Critical' || (! empty($rule['type']) && $rule['type'] !== ($map['Cooling']['Type'] ?? null))) {
                continue;
            }
            $a = $map[$rule['left']][$rule['attr']] ?? null;
            $b = $map[$rule['right']][$rule['other']] ?? null;
            if ($missing($a) || $missing($b) || ($rule['name'] === 'GPU connector' && strcasecmp(trim((string) $b), 'Slot only') === 0)) {
                continue;
            }
            if (in_array($rule['op'], ['>=', '<='], true) && (! is_numeric($a) || ! is_numeric($b))) {
                continue;
            }
            $ok = match ($rule['op']) {
                '=' => $norm($a) === $norm($b),
                '>=' => (float) $a >= (float) $b,
                '<=' => (float) $a <= (float) $b,
                'contains' => in_array($norm($b), array_map($norm, is_array($a) ? $a : preg_split('/[,;|]/', (string) $a)), true),
                default => false,
            };
            abort_unless($ok, 422, $rule['name']);
        }

        $board = $map['Motherboards'] ?? [];
        $memory = $map['Memory'] ?? [];
        $gpu = $map['Graphics cards'] ?? [];
        $psu = $map['Power supplies'] ?? [];
        $storage = $map['Storage'] ?? [];

        if (is_numeric($memory['Modules'] ?? null) && is_numeric($board['RAM slots'] ?? null)) {
            abort_if((float) $memory['Modules'] > (float) $board['RAM slots'], 422, 'RAM slots');
        }
        if (is_numeric($memory['Capacity (GB)'] ?? null) && is_numeric($board['Max RAM (GB)'] ?? null)) {
            abort_if((float) $memory['Capacity (GB)'] > (float) $board['Max RAM (GB)'], 422, 'RAM capacity');
        }
        if (is_numeric($board['PCIe x16 slots'] ?? null)) {
            abort_if((float) $board['PCIe x16 slots'] < 1, 422, 'PCIe slots');
        }
        if (strcasecmp(trim((string) ($gpu['Power connector'] ?? '')), '8-pin') === 0 && is_numeric($gpu['8-pin plugs'] ?? null) && is_numeric($psu['8-pin plugs'] ?? null)) {
            abort_if((float) $gpu['8-pin plugs'] > (float) $psu['8-pin plugs'], 422, 'GPU power plugs');
        }
        $driveForm = (string) ($storage['Form factor'] ?? '');
        if (str_contains($driveForm, 'M.2') && is_numeric($board['M.2 slots'] ?? null)) {
            abort_if((float) $board['M.2 slots'] < 1, 422, 'M.2 slots');
        }
        if (str_contains($driveForm, 'SATA') && is_numeric($board['SATA ports'] ?? null)) {
            abort_if((float) $board['SATA ports'] < 1, 422, 'SATA ports');
        }

        $output = (float) ($psu['Output (W)'] ?? 0);
        abort_if($output > 0 && $map->sum(fn ($s) => (float) ($s['Power (W)'] ?? 0)) > $output, 422, 'Power demand exceeds PSU output');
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

        return ['bundles' => [], ...$bag, 'account' => (bool) $user, 'customer' => $user && ! $user->admin ? ['name' => (string) $user->name, 'contact' => implode(' · ', array_filter([$user->mobile, $user->email]))] : null, 'records' => $records];
    }

    public static function submit($kind, $details, $share = null)
    {
        return DB::table('requests')->insertGetId(['kind' => $kind, 'details' => json_encode($details), 'user_id' => auth()->id(), 'share' => $share, 'created_at' => now()]);
    }
}
