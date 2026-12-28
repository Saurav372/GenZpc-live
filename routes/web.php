<?php

use App\Commerce;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DeskController;
use App\Http\Middleware\StaffAccess;
use App\Models\User;
use App\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', function () {
    Commerce::expire();

    return view('store', Shop::catalog());
});
Route::get('/account', function () {
    Commerce::expire();

    return view('account');
})->name('login');
Route::post('/account', function (Request $r) {
    $credentials = $r->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:128']);
    if ($r->has('register')) {
        $r->validate(['name' => 'required|string|max:100', 'email' => 'unique:users', 'password' => 'min:10']);
        Auth::login(User::create($credentials + ['name' => $r->name]));
    } elseif (! Auth::attempt($credentials)) {
        return back()->withErrors(['email' => 'Incorrect email or password.']);
    }
    $r->session()->regenerate();
    Shop::mergeBag($r->user());
    session(['staff_activity' => time()]);
    DB::table('requests')->whereNull('user_id')->whereIn('id', session('records', []))->update(['user_id' => Auth::id()]);

    return $r->user()->admin ? redirect('/admin') : redirect()->intended('/');
})->middleware('throttle:8,1');
Route::post('/logout', function (Request $r) {
    Auth::logout();
    $r->session()->invalidate();
    $r->session()->regenerateToken();

    return redirect('/');
});
Route::middleware('auth')->group(function () {
    Route::post('/coupon', function (Request $r) {
        $r->validate(['code' => 'nullable|string|max:32']);
        session(['coupon' => strtoupper($r->code ?? '')]);

        return back()->with('notice', 'Best eligible standalone discount shown below.');
    });
    Route::get('/checkout', [CheckoutController::class, 'page']);
    Route::post('/checkout', [CheckoutController::class, 'place'])->block(10, 10);
    Route::post('/verify', [CheckoutController::class, 'verify'])->middleware('throttle:12,1')->block(10, 10);
    Route::post('/orders/{id}', [CheckoutController::class, 'change'])->whereNumber('id');
    Route::post('/orders/{id}/support', [CheckoutController::class, 'support'])->middleware('throttle:10,1');
    Route::post('/reviews/{product}', [CheckoutController::class, 'review'])->middleware('throttle:10,1');
    Route::post('/builds/{id}/decision', [CheckoutController::class, 'decide']);
    Route::middleware(StaffAccess::class)->prefix('admin')->group(function () {
        Route::get('/', [DeskController::class, 'index']);
        Route::post('/save', [DeskController::class, 'save']);
        Route::post('/promotions', function (Request $r) {
            $d = $r->validate(['code' => 'required|alpha_dash:ascii|max:32', 'percent' => 'required|integer|min:1|max:90', 'minimum' => 'required|integer|min:0|max:10000000', 'capacity' => 'required|integer|min:1|max:1000000', 'per_customer' => 'required|integer|min:1|max:10000', 'ends' => 'required|date|after:today']);
            $d['minimum'] *= 100;
            $d['code'] = strtoupper($d['code']);
            $d['automatic'] = $r->boolean('automatic');
            $d['ends'] = Carbon::parse($d['ends'], 'Asia/Kolkata')->endOfDay()->utc();
            Commerce::check(! DB::table('promotions')->where('code', $d['code'])->exists(), 'Code already used.');
            DB::table('promotions')->insert($d);
            Commerce::log('Created promotion', $d['code']);

            return back();
        });
        Route::post('/promotions/{id}', function (int $id) {
            $p = DB::table('promotions')->find($id);
            abort_unless($p, 404);
            DB::table('promotions')->where('id', $id)->update(['active' => ! $p->active]);
            Commerce::log('Toggle promotion', $p->code);

            return back();
        });
        Route::post('/settings', [DeskController::class, 'settings']);
        Route::post('/orders/{id}', [CheckoutController::class, 'change']);
        Route::post('/requests/{id}', [DeskController::class, 'respond']);
        Route::post('/extend', fn () => response()->noContent());
        Route::post('/reviews/{id}', function (int $id) {
            $row = DB::table('reviews')->find($id);
            abort_unless($row, 404);
            DB::table('reviews')->where('id', $id)->update(['approved' => ! $row->approved]);
            Commerce::log('Moderation', "Review $id");

            return back();
        });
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
})->block(10, 10);
Route::middleware('throttle:30,1')->group(function () {
    Route::post('/builds', function (Request $r) {
        $r->validate(['kind' => 'required|in:build,quote', 'ids' => 'required|array|min:1|max:8', 'ids.*' => 'integer|distinct']);
        $r->validate(['reference' => 'nullable|uuid']);
        if (auth()->check() && $r->reference && ($existing = DB::table('requests')->where(['user_id' => auth()->id(), 'reference' => $r->reference])->first())) {
            return Shop::record($existing);
        } $catalog = collect(Shop::catalog()['items'])->keyBy('id');
        $parts = collect($r->ids)->map(fn ($id) => $catalog->get($id));
        abort_if($parts->contains(null) || $parts->unique('category')->count() !== $parts->count(), 422);
        if ($r->kind === 'quote') {
            Shop::compatible($parts);
            abort_if($parts->count() != 8 || $parts->contains('purchasable', false), 409);
        } else {
            abort_unless($r->user(), 401);
        }
        $data = ['generated_at' => now()->toIso8601String(), 'link_until' => now()->addDay()->toIso8601String(), 'parts' => $parts->values(), 'total' => $parts->sum('price'), 'status' => $r->kind === 'quote' ? 'Awaiting sales verification' : 'Saved', 'valid_until' => now('Asia/Kolkata')->endOfDay()->toIso8601String()];
        $share = (string) Str::uuid();
        $id = Shop::submit($r->kind, $data, $share);
        DB::table('requests')->where('id', $id)->update(['signature' => Commerce::signature($parts), 'reference' => $r->reference]);
        if (! $r->user()) {
            $r->session()->push('records', $id);
        }

        return $r->expectsJson() ? compact('id', 'share') + $data : redirect('/account')->with('notice', 'Quote sent to sales.');
    });
    Route::post('/build-inquiries', function (Request $r) {
        Shop::submit('Enquiry', $r->validate(['name' => 'required|string|max:120', 'contact' => 'required|string|max:255', 'use' => 'nullable|string|max:255', 'budget' => 'required|string|max:100', 'notes' => 'nullable|string|max:4000']));

        return ['ok' => true];
    });
    Route::post('/newsletter', function (Request $r) {
        $r->validate(['email' => 'required|email|max:255']);
        Commerce::subscribe('Newsletter', $r->email);

        return ['ok' => true];
    });
    Route::post('/restock/{id}', function (Request $r, int $id) {
        $r->validate(['email' => 'required|email|max:255', 'consent' => 'accepted']);
        DB::transaction(function () use ($r, $id) {
            $v = DB::table('variants')->lockForUpdate()->find($id);
            abort_unless($v && $v->published && $v->stock <= $v->reserved, 409);
            Commerce::subscribe('Restock', $r->email, $id);
        });

        return ['ok' => true];
    })->whereNumber('id');

});
Route::get('/quotes/{share}', function ($share) {
    $row = DB::table('requests')->where('kind', 'quote')->where('share', $share)->where('created_at', '>', now()->subDay())->first();
    abort_unless($row, 404);

    return Shop::record($row);
})->whereUuid('share');
Route::view('/policies', 'policies');
Route::view('/unsubscribe/{token}', 'unsubscribe')->whereUuid('token');
Route::post('/unsubscribe/{token}', function ($token) {
    DB::table('requests')->whereIn('kind', ['Newsletter', 'Restock'])->where('share',$token)->update(['subscription' => null, 'status' => 'unsubscribed']);

    return redirect('/policies')->with('notice','Subscription stopped.');
})->whereUuid('token');
