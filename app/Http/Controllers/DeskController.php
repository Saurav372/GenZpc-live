<?php

namespace App\Http\Controllers;

use App\Commerce;
use App\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DeskController extends Controller
{
    public function index(Request $r)
    {
        Commerce::expire();
        $tab = $r->input('tab', 'Dashboard');
        $tabs = ['Dashboard', 'Orders', 'Products', 'Inventory', 'Customers', 'Promotions', 'Quotes', 'Inbox', 'Reviews', 'Payments', 'Outbox', 'Audit', 'Settings'];
        abort_unless(in_array($tab, $tabs, true), 404);
        if ($r->user()->role === 'sales') {
            abort_unless(in_array($tab, ['Dashboard', 'Quotes', 'Inbox']), 403);
        }
        $orders = DB::table('orders')->latest('id')->paginate(25)->withQueryString();
        $variants = DB::table('variants')->orderBy('id')->get();
        $requests = DB::table('requests')->when($tab === 'Quotes', fn ($q) => $q->where('kind', 'quote'), fn ($q) => $q->whereNotIn('kind', ['quote', 'build']))->latest('id')->paginate(30)->withQueryString();
        $edit = $variants->firstWhere('id', $r->integer('edit'));

        return view('desk', compact('tab', 'tabs', 'orders', 'variants', 'requests', 'edit'));
    }

    public function save(Request $r)
    {
        $data = $r->validate(['id' => 'nullable|integer', 'version' => 'nullable|integer', 'sku' => 'required|string|max:80', 'name' => 'required|string|max:160', 'category' => 'required|in:'.implode(',', Shop::CATEGORIES), 'brand' => 'required|string|max:100', 'manufacturer' => 'required|string|max:100', 'stock' => 'required|integer|min:0|max:1000000', 'threshold' => 'required|integer|min:0|max:1000000', 'cap' => 'required|integer|min:1|max:99', 'price' => 'required|numeric|min:1|max:20000000|decimal:0,2', 'regular' => 'required|numeric|gte:price|max:20000000|decimal:0,2', 'hsn' => 'nullable|string|max:24', 'gst' => 'required|numeric|min:0|max:100', 'description' => 'required|string|max:3000', 'option' => 'nullable|string|max:150', 'specs' => 'required|json', 'image' => 'nullable|file|mimes:jpeg,png,webp|max:4096']);
        DB::transaction(function () use ($r, $data) {
            $v = DB::table('variants')->where('id', $r->id)->lockForUpdate()->first();
            if ($r->id) {
                Commerce::check($v && $v->version == $r->version && $v->sku === $r->sku, 'Reload the latest record. SKU is permanent.');
            }
            Commerce::check(! DB::table('variants')->where('sku', $r->sku)->where('id', '!=', $v->id ?? 0)->exists(), 'SKU already in use.');
            Commerce::check($r->stock >= ($v->reserved ?? 0), 'Stock cannot fall below reservations.');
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
            $meta['specs'] = $specs;
            $meta['option'] = $r->option ?? '';
            $meta['description'] = $r->description;
            $fields = $r->only('sku', 'name', 'brand', 'category', 'manufacturer', 'stock', 'threshold', 'cap', 'hsn', 'gst') + ['data' => json_encode($meta), 'published' => $r->boolean('published'), 'version' => ($v->version ?? 0) + 1, 'price' => round($r->price * 100), 'regular' => round($r->regular * 100), 'updated_at' => now()];
            if ($v) {
                DB::table('variants')->where('id', $v->id)->update($fields);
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
        if ($row->kind === 'quote') {
            abort_unless(in_array($row->status, ['open', 'revision requested']) && now()->lt(json_decode($row->details)->valid_until), 409);
            $status = 'verified';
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
        $d = $r->validate(['timeout' => 'required|integer|min:10|max:60', 'parts_freight' => 'nullable|integer|min:0|max:100000', 'pc_freight' => 'nullable|integer|min:0|max:100000']);
        foreach ($d as $key => $value) {
            if (is_null($value)) {
                DB::table('preferences')->where('name', $key)->delete();

                continue;
            }
            DB::table('preferences')->updateOrInsert(['name' => $key], ['value' => json_encode($key === 'timeout' ? (int) $value : $value * 100)]);
        }
        Commerce::log('Changed settings','Shop',$d);

        return back()->with('notice','Settings saved.');
    }
}
