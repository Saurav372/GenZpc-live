<?php

namespace App\Http\Controllers;

use App\Commerce;
use App\Shop;
use App\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DeskController extends Controller
{
    public function index(Request $r)
    {
        Commerce::expire();
        $tab = $r->input('tab', 'Dashboard');
        $tabs = ['Dashboard', 'Orders', 'Products', 'Inventory', 'Customers', 'Promotions', 'Quotes', 'Inbox', 'Reviews', 'Payments', 'Outbox', 'Audit', 'Catalogue', 'Staff', 'Data', 'Recovery', 'Reports', 'Rules', 'Settings'];
        $tabs = array_values(array_filter($tabs, Staff::can(...)));
        abort_unless(in_array($tab, $tabs, true), 403);
        $orders = DB::table('orders')->latest('id')->paginate(25)->withQueryString();
        $variants = DB::table('variants')->orderBy('id')->get();
        $requests = DB::table('requests')->when($tab === 'Quotes', fn ($q) => $q->where('kind', 'quote'), fn ($q) => $q->whereNotIn('kind', ['quote', 'build'])->when(! Staff::can('support.reply'), fn ($q) => $q->where('kind', 'Enquiry'))->when(! Staff::can('sales.reply'), fn ($q) => $q->where('kind', 'Support')))->latest('id')->paginate(30)->withQueryString();
        $edit = $variants->firstWhere('id', $r->integer('edit'));
        $globalThreshold = (int) (DB::table('preferences')->where('name', 'global_threshold')->value('value') ?? 3);
        $low = $variants->filter(fn ($v) => $v->stock - $v->reserved <= ($v->threshold < 0 ? $globalThreshold : $v->threshold));
        $range = in_array($r->integer('range'), [7, 14, 30], true) ? $r->integer('range') : 7;
        $dashboard = $tab === 'Dashboard' ? $this->dashboard($range, $tabs, $low) : null;

        return view('desk', compact('tab', 'tabs', 'orders', 'variants', 'requests', 'edit', 'low', 'range', 'dashboard'));
    }

    /**
     * Build dashboard metrics, revenue chart and attention queue for the selected period in India time.
     *
     * @param  list<string>  $tabs
     * @return array{metrics: list<array{label: string, icon: string, tone: string, value: string, delta: float, spark: string}>, chart: array{current: string, previous: string, grid: list<string>, axis: list<string>, points: list<array{x: float, y: float, title: string}>}|null, queue: list<array{tab: string, label: string, icon: string, tone: string, count: int}>}
     */
    private function dashboard(int $range, array $tabs, Collection $low): array
    {
        $zone = 'Asia/Kolkata';
        $from = now($zone)->startOfDay()->subDays(2 * $range - 1);
        $bucket = fn ($at): int => (int) round($from->diffInDays(Carbon::parse($at, 'UTC')->setTimezone($zone)->startOfDay()));
        $empty = array_fill(0, 2 * $range, 0);
        $revenue = $orderCount = $orderValue = $empty;
        $buyers = array_fill(0, 2 * $range, []);
        foreach (DB::table('transactions')->where('created_at', '>=', $from->copy()->utc())->get(['amount', 'created_at']) as $payment) {
            $revenue[$bucket($payment->created_at)] += (int) $payment->amount;
        }
        foreach (DB::table('orders')->where('created_at', '>=', $from->copy()->utc())->get(['user_id', 'total', 'created_at']) as $order) {
            $day = $bucket($order->created_at);
            $orderCount[$day]++;
            $orderValue[$day] += (int) $order->total;
            $buyers[$day][$order->user_id] = true;
        }
        $current = fn (array $series): array => array_slice($series, $range);
        $previous = fn (array $series): array => array_slice($series, 0, $range);
        $customers = fn (array $days): int => count(array_replace([], ...$days));
        $average = fn (array $values, array $counts): int => array_sum($counts) ? intdiv(array_sum($values), array_sum($counts)) : 0;
        $money = fn (int $paise): string => self::rupees($paise);
        $delta = fn (int|float $now, int|float $before): float => $before ? round(($now - $before) / $before * 100, 1) : 0.0;

        $metrics = [];
        if (in_array('Payments', $tabs, true)) {
            $metrics[] = ['label' => 'Net collections', 'icon' => 'money', 'tone' => 'gold', 'value' => $money(array_sum($current($revenue))), 'delta' => $delta(array_sum($current($revenue)), array_sum($previous($revenue))), 'spark' => self::curve($current($revenue), 100, 40)];
        }
        if (in_array('Orders', $tabs, true)) {
            $dailyAverage = array_map(fn ($value, $count) => $count ? intdiv($value, $count) : 0, $current($orderValue), $current($orderCount));
            $metrics[] = ['label' => 'Total orders', 'icon' => 'Orders', 'tone' => 'blue', 'value' => (string) array_sum($current($orderCount)), 'delta' => $delta(array_sum($current($orderCount)), array_sum($previous($orderCount))), 'spark' => self::curve($current($orderCount), 100, 40)];
            $metrics[] = ['label' => 'Customers', 'icon' => 'Customers', 'tone' => 'purple', 'value' => (string) $customers($current($buyers)), 'delta' => $delta($customers($current($buyers)), $customers($previous($buyers))), 'spark' => self::curve(array_map('count', $current($buyers)), 100, 40)];
            $metrics[] = ['label' => 'Avg. order value', 'icon' => 'Activity', 'tone' => 'green', 'value' => $money($average($current($orderValue), $current($orderCount))), 'delta' => $delta($average($current($orderValue), $current($orderCount)), $average($previous($orderValue), $previous($orderCount))), 'spark' => self::curve($dailyAverage, 100, 40)];
        }

        $chart = null;
        if (in_array('Payments', $tabs, true)) {
            $peak = max(1, ...$revenue);
            $magnitude = 10 ** floor(log10(max(1, $peak / 4)));
            $max = (int) (ceil($peak / 4 / $magnitude) * $magnitude * 4);
            $days = array_map(fn ($i) => $from->copy()->addDays($range + $i), range(0, $range - 1));
            $chart = [
                'current' => self::curve($current($revenue), 700, 200, $max),
                'previous' => self::curve($previous($revenue), 700, 200, $max),
                'grid' => array_map(fn ($i) => self::rupees((int) ($max * (4 - $i) / 4)), range(0, 4)),
                'axis' => array_map(fn ($i) => $days[(int) round(($range - 1) * $i / 6)]->format('j M'), range(0, 6)),
                'points' => array_map(fn ($value, $i) => ['x' => round(100 * $i / ($range - 1), 3), 'y' => round(100 - 100 * $value / $max, 3), 'title' => $days[$i]->format('j M').' · '.$money($value)], $current($revenue), array_keys($current($revenue))),
            ];
        }

        $queue = [
            ['tab' => 'Inventory', 'label' => 'Low stock items', 'icon' => 'Inventory', 'tone' => 'red', 'count' => $low->count()],
            ['tab' => 'Quotes', 'label' => 'Quotes to verify', 'icon' => 'Quotes', 'tone' => 'purple', 'count' => DB::table('requests')->where(['kind' => 'quote', 'status' => 'open'])->count()],
            ['tab' => 'Orders', 'label' => 'Orders needing action', 'icon' => 'Orders', 'tone' => 'blue', 'count' => DB::table('orders')->whereIn('status', ['Technical review', 'Processing', 'Assembling', 'Packed', 'Cancellation review', 'Refund pending', 'Awaiting stock'])->count()],
            ['tab' => 'Inbox', 'label' => 'Open requests', 'icon' => 'Inbox', 'tone' => 'orange', 'count' => DB::table('requests')->where('status', 'open')->whereNotIn('kind', ['build', 'quote'])->count()],
            ['tab' => 'Reviews', 'label' => 'Reviews to moderate', 'icon' => 'Reviews', 'tone' => 'green', 'count' => DB::table('reviews')->where('approved', false)->count()],
            ['tab' => 'Outbox', 'label' => 'Failed emails', 'icon' => 'Outbox', 'tone' => 'red', 'count' => DB::table('messages')->where('status', 'failed')->count()],
        ];

        return ['metrics' => $metrics, 'chart' => $chart, 'queue' => array_values(array_filter($queue, fn ($task) => in_array($task['tab'], $tabs, true)))];
    }

    /**
     * Format paise as whole rupees with Indian digit grouping, e.g. ₹8,09,487.
     */
    private static function rupees(int $paise): string
    {
        $whole = (string) intdiv(abs($paise) + 50, 100);
        $grouped = strlen($whole) > 3 ? preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($whole, 0, -3)).','.substr($whole, -3) : $whole;

        return ($paise < 0 ? '-' : '').'₹'.$grouped;
    }

    /**
     * Smooth SVG path through evenly spaced values, scaled to the given box.
     *
     * @param  list<int|float>  $values
     */
    private static function curve(array $values, float $width, float $height, int|float|null $max = null): string
    {
        $max = $max ?: max(1, ...$values);
        $step = $width / max(1, count($values) - 1);
        $y = fn (int $i): float => round($height - $height * $values[$i] / $max, 2);
        $path = 'M0 '.$y(0);
        for ($i = 1; $i < count($values); $i++) {
            $x = round($step * ($i - 0.5), 2);
            $path .= ' C'.$x.' '.$y($i - 1).' '.$x.' '.$y($i).' '.round($i * $step, 2).' '.$y($i);
        }

        return $path;
    }

    public function save(Request $r)
    {
        if (! $r->id) {
            $r->merge(['sku' => 'GZ-'.strtoupper(bin2hex(random_bytes(6)))]);
        }
        $data = $r->validate(['id' => 'nullable|integer', 'version' => 'nullable|integer', 'sku' => 'required|string|max:80', 'name' => 'required|string|max:160', 'category' => 'required|in:'.implode(',', Shop::CATEGORIES), 'brand' => 'required|string|max:100', 'manufacturer' => 'required|string|max:100', 'stock' => 'required|integer|min:0|max:1000000', 'threshold' => 'nullable|integer|min:-1|max:1000000', 'part_number' => 'nullable|string|max:150', 'revision' => 'nullable|string|max:80', 'model' => 'nullable|string|max:120', 'mrp' => 'nullable|numeric|gte:regular|max:20000000|decimal:0,2', 'group_id' => 'nullable|integer|exists:variants,id', 'cap' => 'required|integer|min:1|max:99', 'price' => 'required|numeric|min:1|max:20000000|decimal:0,2', 'regular' => 'required|numeric|gte:price|max:20000000|decimal:0,2', 'hsn' => 'nullable|string|max:24', 'gst' => 'required|numeric|min:0|max:100', 'description' => 'required|string|max:3000', 'option' => 'nullable|string|max:150', 'specs' => 'required|json', 'image' => 'nullable|file|mimes:jpeg,png,webp|max:4096']);
        DB::transaction(function () use ($r, $data) {
            $v = DB::table('variants')->where('id', $r->id)->lockForUpdate()->first();
            if ($r->id) {
                Commerce::check($v && $v->version == $r->version && $v->sku === $r->sku, 'Reload the latest record. SKU is permanent.');
            }
            Commerce::check(! DB::table('variants')->where('sku', $r->sku)->where('id', '!=', $v->id ?? 0)->exists(), 'SKU already in use.');
            Commerce::check($r->stock >= ($v->reserved ?? 0), 'Stock cannot fall below reservations.');
            if (! Staff::can('stock.edit')) {
                Commerce::check($r->stock == ($v->stock ?? 0) && $r->threshold == ($v->threshold ?? 3), 'Inventory permission required.');
            }
            $meta = json_decode($v->data ?? '{}', true);
            $specs = json_decode($data['specs'], true);
            Commerce::check(is_array($specs), 'Use a JSON object for specifications.');
            foreach ($specs as $value) {
                foreach ((array) $value as $item) {
                    Commerce::check(is_scalar($item), 'Only simple specifications are allowed.');
                }
            }
            if ($r->hasFile('image')) {
                $file = $r->file('image');
                $name = $file->hashName();
                $file->move(public_path('products'), $name);
                $meta['image'] = '/products/'.$name;
            }
            Commerce::check(! empty($meta['image']), 'Upload a primary image.');
            if ($r->filled('group_id')) {
                $parent = DB::table('variants')->find($r->group_id);
                Commerce::check($parent->category === $r->category, 'Variants must share a category.');
                $meta['product'] = json_decode($parent->data)->product ?? $parent->id;
            }
            if ($v) {
                DB::table('variant_revisions')->insert(['variant_id' => $v->id, 'user_id' => auth()->id(), 'snapshot' => json_encode($v), 'created_at' => now()]);
            }
            $verified = $r->boolean('verify_specs') ? now() : (($meta['specs'] ?? null) === $specs ? ($v->spec_verified_at ?? null) : null);
            $meta['specs'] = $specs;
            $meta['option'] = $r->option ?? '';
            $meta['description'] = $r->description;
            if ($r->filled('parcel.kg')) {
                $r->validate(['parcel.class' => 'required|in:STANDARD,BULKY_PART,FULL_PC', 'parcel.kg' => 'required|numeric|min:0.01|max:500', 'parcel.length' => 'required|numeric|min:1|max:1000', 'parcel.width' => 'required|numeric|min:1|max:1000', 'parcel.height' => 'required|numeric|min:1|max:1000']);
            }
            $fields = ['part_number' => $r->part_number, 'revision' => $r->revision, 'model' => $r->model, 'mrp' => $r->filled('mrp') ? round($r->mrp * 100) : null, 'spec_verified_at' => $verified, 'threshold' => $r->threshold ?? -1, 'parcel' => $r->filled('parcel.kg') ? json_encode($r->parcel) : ($v->parcel ?? null)] + $r->only('sku', 'name', 'brand', 'category', 'manufacturer', 'stock', 'threshold', 'cap', 'hsn', 'gst') + ['data' => json_encode($meta), 'published' => $r->boolean('published'), 'version' => ($v->version ?? 0) + 1, 'price' => round($r->price * 100), 'regular' => round($r->regular * 100), 'updated_at' => now()];
            if ($v) {
                DB::table('variants')->where('id', $v->id)->update($fields);
                Commerce::movement($v, 'Catalogue edit');
                Commerce::restock($v->id);
            } else {
                DB::table('variants')->insert($fields + ['created_at' => now()]);
            }
            Commerce::log('Product saved', $r->sku, ['previous stock' => $v->stock ?? 0, 'stock' => $r->stock, 'price' => $fields['price']]);
        });

        return redirect('/admin?tab=Products')->with('notice', 'Product saved.');
    }

    public function respond(Request $r, int $id)
    {
        $row = DB::table('requests')->find($id);
        abort_unless($row, 404);
        abort_unless(Staff::can($row->kind === 'Support' ? 'support.reply' : 'sales.reply'), 403);
        if ($row->kind === 'quote') {
            abort_unless(in_array($row->status, ['open', 'revision requested']) && now()->lt(json_decode($row->details)->valid_until), 409);
            $status = 'verified';
            if ($row->user_id) {
                Commerce::mail(DB::table('users')->where('id', $row->user_id)->value('email'), "GENZPC quote #$id", 'Sales verification completed. Review your quote before midnight in India. '.Commerce::storeUrl('/account'));
            }
        } else {
            $r->validate(['reply' => 'required|string|max:2000']);
            $status = 'resolved';
        }
        abort_unless(DB::table('requests')->where(['id' => $id, 'status' => $row->status])->update(['status' => $status, 'reply' => $r->input('reply')]), 409);
        Commerce::log($status, "Request $id");

        return back()->with('notice', 'Request updated.');
    }

    public function settings(Request $r)
    {
        abort_unless($r->user()->role === 'owner', 403);
        $d = $r->validate(['timeout' => 'required|integer|min:10|max:60', 'global_threshold' => 'sometimes|integer|min:0|max:100000', 'visible_threshold' => 'sometimes|integer|min:0|max:100', 'parts_freight' => 'nullable|integer|min:0|max:100000', 'pc_freight' => 'nullable|integer|min:0|max:100000']);
        foreach ($d as $key => $value) {
            if (is_null($value)) {
                DB::table('preferences')->where('name', $key)->delete();

                continue;
            }
            DB::table('preferences')->updateOrInsert(['name' => $key], ['value' => json_encode(in_array($key, ['timeout', 'global_threshold', 'visible_threshold']) ? (int) $value : $value * 100)]);
        }
        Commerce::log('Changed settings', 'Shop', $d);

        return back()->with('notice', 'Settings saved.');
    }

    public function announcement(Request $r)
    {
        abort_unless($r->user()->role === 'owner', 403);
        $d = $r->validate([
            'lines' => 'nullable|string|max:2000',
        ]);
        $items = array_values(array_filter(array_map('trim', preg_split('/\R+/', (string) ($d['lines'] ?? '')))));
        $payload = [
            'enabled' => $r->boolean('enabled'),
            'items' => array_slice($items, 0, 12),
        ];
        DB::table('preferences')->updateOrInsert(['name' => 'announcement_bar'], ['value' => json_encode($payload)]);
        Commerce::log('Updated announcement marquee', 'Shop', ['enabled' => $payload['enabled'], 'count' => count($payload['items'])]);

        return back()->with('notice', 'Announcement bar updated.');
    }
}
