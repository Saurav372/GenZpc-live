<?php

use App\Models\User;
use App\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', fn () => view('store', Shop::catalog()));
Route::get('/account', fn () => view('account', ['inbox' => auth()->user()?->admin ? DB::table('requests')->where('kind', '!=', 'build')->latest('id')->paginate(20) : []]))->name('login');
Route::post('/account', function (Request $r) {
    $credentials = $r->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:128']);
    if ($r->has('register')) {
        $r->validate(['name' => 'required|string|max:100', 'email' => 'unique:users', 'password' => 'min:10']);
        Auth::login(User::create($credentials + ['name' => $r->name]));
    } elseif (! Auth::attempt($credentials)) {
        return back()->withErrors(['email' => 'Incorrect email or password.']);
    }
    $r->session()->regenerate();
    if ($r->session()->has('bag') && ! $r->user()->bag) {
        $r->user()->forceFill(['bag' => json_encode(session('bag'))])->save();
    }
    DB::table('requests')->whereNull('user_id')->whereIn('id', session('records', []))->update(['user_id' => Auth::id()]);

    return redirect($r->user()->admin ? '/admin' : '/');
})->middleware('throttle:8,1');
Route::post('/logout', function (Request $r) {
    Auth::logout();
    $r->session()->invalidate();
    $r->session()->regenerateToken();

    return redirect('/');
});
Route::middleware('auth')->group(function () {
    Route::get('/admin', function () {
        abort_unless(auth()->user()->admin, 403);
        $row = DB::table('shop')->first();

        return view('admin', ['snapshot' => json_decode($row->state ?? 'null'), 'revision' => $row->revision]);
    });
    Route::post('/admin/save', function (Request $r) {
        abort_unless($r->user()->admin, 403);
        $data = $r->validate(['revision' => 'required|integer', 'state' => 'required|json', 'catalog' => 'required|json']);
        $catalog = json_decode($data['catalog'], true);
        validator($catalog, ['products' => 'present|array', 'products.*.sku' => 'required|string|distinct', 'products.*.price' => 'required|numeric|min:0', 'rules' => 'present|array'])->validate();
        $revision = $data['revision']++;
        abort_unless(DB::table('shop')->where('revision', $revision)->update($data), 409);

        return ['revision' => $data['revision']];
    });
});
Route::get('/shopping', fn () => Shop::bag());
Route::post('/shopping', function (Request $r) {
    $bag = $r->validate(['version' => 'required|integer', 'cart' => 'present|array|max:100', 'cart.*' => 'array:id,qty', 'cart.*.id' => 'required|integer|distinct', 'cart.*.qty' => 'required|integer|min:1|max:99', 'wish' => 'present|array|max:100', 'wish.*' => 'integer|distinct', 'rigs' => 'present|array|max:20', 'rigs.*' => 'array:key,ids', 'rigs.*.key' => 'required|uuid', 'rigs.*.ids' => 'required|array|size:8', 'rigs.*.ids.*' => 'integer']);
    abort_if($bag['version'] != Shop::bag()['version'], 409);
    $bag['version']++;
    if ($r->user()) {
        $r->user()->forceFill(['bag' => json_encode($bag)])->save();
    } else {
        session(['bag' => $bag]);
    }

    return Shop::bag();
});
Route::middleware('throttle:30,1')->group(function () {
    Route::post('/builds', function (Request $r) {
        $r->validate(['kind' => 'required|in:build,quote', 'ids' => 'required|array|min:1|max:8', 'ids.*' => 'integer|distinct']);
        $catalog = collect(Shop::catalog()['items'])->keyBy('id');
        $parts = collect($r->ids)->map(fn ($id) => $catalog->get($id));
        abort_if($parts->contains(null) || $parts->unique('category')->count() !== $parts->count(), 422);
        if ($r->kind === 'quote') {
            abort_if($parts->count() != 8 || $parts->contains('purchasable', false), 409);
        } else {
            abort_unless($r->user(), 401);
        }
        $data = ['parts' => $parts->values(), 'total' => $parts->sum('price'), 'status' => $r->kind === 'quote' ? 'Awaiting sales verification' : 'Saved', 'valid_until' => now('Asia/Kolkata')->endOfDay()->toIso8601String()];
        $share = (string) Str::uuid();
        $id = Shop::submit($r->kind, $data, $share);
        if (! $r->user()) {
            $r->session()->push('records', $id);
        }

        return compact('id', 'share') + $data;
    });
    Route::post('/build-inquiries', function (Request $r) {
        Shop::submit('Enquiry', $r->validate(['name' => 'required|string|max:120', 'contact' => 'required|string|max:255', 'use' => 'nullable|string|max:255', 'budget' => 'required|string|max:100', 'notes' => 'nullable|string|max:4000']));

        return ['ok' => true];
    });
    Route::post('/newsletter', function (Request $r) {
        Shop::submit('Newsletter', $r->validate(['email' => 'required|email|max:255']));

        return ['ok' => true];
    });
    Route::post('/restock/{id}', function (Request $r, int $id) {
        abort_unless(collect(Shop::catalog()['items'])->contains('id', $id), 404);
        Shop::submit('Restock', $r->validate(['email' => 'required|email|max:255', 'consent' => 'accepted']) + ['variant' => $id]);

        return ['ok' => true];
    })->whereNumber('id');
    Route::post('/reviews/{product}', fn () => abort(auth()->check() ? 403 : 401));
});
Route::get('/quotes/{share}', function ($share) {
    $row = DB::table('requests')->where('kind', 'quote')->where('share', $share)->where('created_at', '>', now()->subDay())->first();
    abort_unless($row,404);

    return Shop::record($row);
})->whereUuid('share');
