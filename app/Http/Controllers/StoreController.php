<?php

namespace App\Http\Controllers;

use App\Commerce;
use App\Gateway;
use App\Models\User;
use App\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class StoreController extends Controller
{
    public function mobile(Request $r)
    {
        $r->validate(['mobile' => 'required|digits:10', 'otp' => 'nullable|digits:6']);
        $key = 'login-'.hash('sha256', $r->mobile);
        if (! $r->filled('otp')) {
            Commerce::check(! RateLimiter::tooManyAttempts($key, 1), 'Please wait one minute.');
            RateLimiter::hit($key, 60);
            $u = User::where(['role' => 'customer', 'mobile' => $r->mobile])->whereNotNull('mobile_verified_at')->first();
            session()->forget('login_code');
            if ($u) {
                $code = (string) random_int(100000, 999999);
                Gateway::deliverCode('mobile', $u->mobile, $code, "login-$u->id");
                session(['login_code' => ['user' => $u->id, 'mobile' => $u->mobile, 'hash' => Hash::make($code), 'expires' => time() + 300]]);
            }

            return back()->with('notice', 'If the mobile number is verified, a code has been requested.');
        }
        $data = session()->pull('login_code');
        Commerce::check($data && $data['expires'] > time() && $data['mobile'] === $r->mobile && Hash::check($r->otp, $data['hash']), 'Request another code and try again.');
        $u = User::where(['role' => 'customer', 'mobile' => $data['mobile']])->whereNotNull('mobile_verified_at')->findOrFail($data['user']);
        Auth::login($u);
        session()->regenerate();
        session()->forget('staff_verified');
        Shop::mergeBag($u);
        DB::table('requests')->whereNull('user_id')->whereIn('id', session('records', []))->update(['user_id' => $u->id]);

        return redirect()->intended('/account');
    }

    public function share(Request $r)
    {
        $r->validate(['ids' => 'required|array|min:1|max:8', 'ids.*' => 'integer|distinct']);
        $items = collect(Shop::catalog()['items'])->keyBy('id')->only($r->ids);
        abort_unless($items->count() === count($r->ids) && $items->unique('category')->count() === $items->count(), 422);
        $key = (string) Str::uuid();
        Cache::put('build-'.$key, ['ids' => $r->ids, 'parts' => $items->values()->all()], now()->addDay());

        return ['share' => $key];
    }

    public function catalog(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100', 'category' => 'nullable|string|max:100', 'limit' => 'sometimes|integer|min:1|max:60']);
        $items = collect(Shop::catalog()['items'])->filter(fn ($p) => (! $r->category || $p['category'] === $r->category) && (! $r->q || Str::contains(implode(' ', [$p['name'], $p['sku'], $p['brand']]), $r->q, true)))->values();
        $limit = $r->integer('limit', 20);

        return ['data' => $items->forPage(max(1, $r->integer('page', 1)), $limit)->values(), 'total' => $items->count(), 'currency' => 'INR', 'unit' => 'paise'];
    }

    public function xml(string $type)
    {
        $items = Shop::catalog()['items'];
        $xml = new \XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        if ($type === 'sitemap') {
            $xml->startElement('urlset');
            $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
            foreach ([url('/'), url('/policies'), ...array_map(fn ($p) => url('/?product='.$p['id']), $items)] as $link) {
                $xml->startElement('url');
                $xml->writeElement('loc', $link);
                $xml->endElement();
            }
        } else {
            $xml->startElement('rss');
            $xml->writeAttribute('version', '2.0');
            $xml->writeAttribute('xmlns:g', 'http://base.google.com/ns/1.0');
            $xml->startElement('channel');
            $xml->writeElement('title', 'GENZPC');
            $xml->writeElement('link', url('/'));
            $xml->writeElement('description', 'Computer hardware');
            foreach ($items as $p) {
                $xml->startElement('item');
                foreach (['id' => $p['sku'], 'title' => $p['name'].' '.$p['option'], 'brand' => $p['brand'], 'description' => $p['description'], 'condition' => 'new', 'price' => number_format($p['price'] / 100, 2, '.', '').' INR', 'availability' => $p['purchasable'] ? 'in_stock' : 'out_of_stock', 'link' => url('/?product='.$p['id']), 'image_link' => url($p['image'])] as $k => $value) {
                    $xml->writeElement('g:'.$k, $value);
                }
                $xml->endElement();
            }
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(),200,['Content-Type' => 'application/xml']);
    }
}
