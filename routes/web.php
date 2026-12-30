<?php

use App\Commerce;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\DeskController;
use App\Http\Controllers\GatewayController;
use App\Http\Controllers\OperationsController;
use App\Http\Controllers\RecoveryController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\StoreController;
use App\Http\Middleware\StaffAccess;
use App\Models\User;
use App\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/api/v1/products', [StoreController::class, 'catalog'])->middleware('throttle:90,1,catalog');
Route::get('/{type}.xml', [StoreController::class, 'xml'])->whereIn('type', ['sitemap', 'merchant']);
Route::post('/configuration', [StoreController::class, 'share'])->middleware('throttle:15,1,sharing');
Route::get('/configuration/{key}', function (string $key) {
    $config = cache()->get('build-'.$key);
    abort_unless($config, 404);

    return $config;
})->whereUuid('key');
Route::post('/login/mobile', [StoreController::class, 'mobile'])->middleware(['guest', 'throttle:5,5,mobile'])->block(10, 10);
Route::get('/', function () {
    Commerce::expire();

    $catalog = Shop::catalog();
    $focus = collect($catalog['items'])->firstWhere('id', request()->integer('product'));
    abort_if(request()->filled('product') && ! $focus, 404);

    return view('store', $catalog + ['focus' => $focus]);
});
Route::get('/s/{token}', [ServiceController::class, 'claim'])->whereUuid('token')->middleware('throttle:30,1,selection-link');
Route::get('/auth/google', fn () => redirect('/account')->with('notice', 'Google Sign-In will activate once Google OAuth credentials are configured. Use Email or WhatsApp OTP to sign in now.'));
Route::get('/account', function () {
    Commerce::expire();

    return view('account');
})->name('login');
Route::post('/account', function (Request $r) {
    $credentials = $r->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:128']);
    if ($r->has('register')) {
        $extra = $r->validate([
            'name' => 'required|string|max:100',
            'email' => 'unique:users',
            'password' => 'min:10',
            'mobile' => 'nullable|regex:/^[6-9][0-9]{9}$/|unique:users,mobile',
        ]);
        $user = User::create($credentials + ['name' => $extra['name']]);
        if (! empty($extra['mobile'])) {
            $user->forceFill(['mobile' => $extra['mobile']])->save();
        }
        Auth::guard('web')->login($user);
        if ($r->boolean('marketing_emails')) {
            Commerce::subscribe('Newsletter', $user->email);
        }
    } else {
        if (User::where('email', $credentials['email'])->where('admin', true)->exists()) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'This is a staff account. Sign in at /admin/login instead.']);
        }
        if (! Auth::guard('web')->attempt($credentials + ['admin' => false])) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'Incorrect email or password.']);
        }
    }
    $r->session()->regenerate();
    $customer = Auth::guard('web')->user();
    Shop::mergeBag($customer);
    DB::table('requests')->whereNull('user_id')->where('kind', 'quote')->whereIn('id', session('records', []))->update(['user_id' => $customer->id]);

    return redirect()->intended('/account');
})->middleware('throttle:8,1');
Route::get('/admin/login', fn () => Auth::guard('staff')->check() ? redirect('/admin') : view('admin-login'));
Route::post('/admin/login', function (Request $r) {
    $credentials = $r->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:128']);
    if (! Auth::guard('staff')->attempt($credentials + ['admin' => true])) {
        return back()->withInput($r->only('email'))->withErrors(['email' => 'Incorrect email or password, or this account has no staff access.']);
    }
    $r->session()->regenerate();
    session()->forget('staff_verified');
    session(['staff_activity' => time()]);

    return redirect('/admin');
})->middleware('throttle:8,1');
Route::post('/admin/logout', function (Request $r) {
    Auth::guard('staff')->logout();
    $r->session()->forget(['staff_verified', 'staff_activity', 'timeout']);
    $r->session()->regenerateToken();

    return redirect('/admin/login');
});
Route::post('/logout', function (Request $r) {
    if ($r->input('guard') === 'staff' || (! Auth::guard('web')->check() && Auth::guard('staff')->check())) {
        Auth::guard('staff')->logout();
        $r->session()->forget(['staff_verified', 'staff_activity', 'timeout']);
        $r->session()->regenerateToken();

        return redirect('/admin/login');
    }
    Auth::guard('web')->logout();
    $r->session()->regenerateToken();

    return redirect('/');
});
Route::view('/support', 'support');
Route::post('/support', [ServiceController::class, 'guest'])->middleware('throttle:6,5,guest-support')->block(10, 10);
Route::post('/tickets/{id}', [ServiceController::class, 'reply'])->middleware(['auth', 'throttle:12,1,tickets']);
Route::post('/drafts/{id}', [ServiceController::class, 'accept'])->middleware('auth');
Route::view('/recover', 'recover');
Route::post('/recover', [RecoveryController::class, 'start'])->middleware('throttle:5,5,recovery-start')->block(10, 10);
Route::post('/recover/complete', [RecoveryController::class, 'complete'])->middleware('throttle:5,5,recovery-complete')->block(10, 10);
Route::post('/account/recovery', [RecoveryController::class, 'enroll'])->middleware(['auth', 'throttle:8,5'])->block(10, 10);
Route::post('/payu/callback', [GatewayController::class, 'callback'])->middleware('throttle:60,1');
Route::post('/payu/{id}', [GatewayController::class, 'pay'])->whereNumber('id')->middleware(['auth', 'throttle:10,1']);
Route::get('/quotes/{share}/pdf', [OperationsController::class, 'quote'])->whereUuid('share')->middleware('throttle:20,1');
Route::get('/quotes/{share}/print', [OperationsController::class, 'quotePrint'])->whereUuid('share')->middleware('throttle:20,1');
Route::match(['get', 'post'], '/staff/verify', [OperationsController::class, 'mfa'])->middleware(['auth:staff', 'throttle:10,1']);
Route::middleware('auth:web')->group(function () {
    Route::post('/cart-reminders', function (Request $r) {
        $enabled = $r->boolean('enabled');
        $r->user()->forceFill(['cart_reminders' => $enabled, 'remind_at' => null])->save();
        Commerce::log('Cart reminder consent', 'Customer '.auth()->id(), ['enabled' => $enabled]);

        return back()->with('notice', 'Email preferences saved.');
    });
    Route::post('/account/preferences', function (Request $r) {
        $u = $r->user();
        abort_if($u->admin, 403);
        $d = $r->validate([
            'name' => 'required|string|max:100',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pin' => 'nullable|regex:/^[1-9][0-9]{5}$/',
            'gstin' => 'nullable|alpha_num:ascii|max:15',
        ]);
        $existing = json_decode($u->address ?? '{}', true) ?: [];
        $addressPayload = array_merge($existing, [
            'name' => $d['name'],
            'email' => $u->email,
            'mobile' => $u->mobile ?? '',
            'address' => trim((string) ($d['address'] ?? '')),
            'city' => trim((string) ($d['city'] ?? '')),
            'state' => trim((string) ($d['state'] ?? '')),
            'pin' => trim((string) ($d['pin'] ?? '')),
            'gstin' => strtoupper(trim((string) ($d['gstin'] ?? ''))),
        ]);
        $cartReminders = $r->boolean('cart_reminders');
        $u->forceFill([
            'name' => $d['name'],
            'address' => json_encode($addressPayload),
            'cart_reminders' => $cartReminders,
            'remind_at' => $cartReminders ? $u->remind_at : null,
        ])->save();

        $emailLower = strtolower($u->email);
        if ($r->boolean('marketing_emails')) {
            $unsubRow = DB::table('requests')->where('kind', 'Newsletter')->whereNull('subscription')->where('details', 'like', '%"'.$emailLower.'"%')->latest('id')->first();
            if ($unsubRow) {
                $key = hash('sha256', "Newsletter:$emailLower:");
                DB::table('requests')->where('id', $unsubRow->id)->update(['subscription' => $key, 'status' => 'open', 'user_id' => $u->id]);
            } else {
                Commerce::subscribe('Newsletter', $emailLower);
            }
        } else {
            $key = hash('sha256', "Newsletter:$emailLower:");
            DB::table('requests')->where('kind', 'Newsletter')->where(fn ($q) => $q->where('subscription', $key)->orWhere('user_id', $u->id))->update(['subscription' => null, 'status' => 'unsubscribed']);
        }
        Commerce::log('Account preferences updated', 'Customer '.$u->id, ['cart_reminders' => $cartReminders, 'marketing_emails' => $r->boolean('marketing_emails')]);

        return redirect('/account?section=preferences')->with('notice', 'Your account preferences and delivery defaults have been saved.');
    });
    Route::post('/account/contact', function (Request $r) {
        $u = $r->user();
        abort_if($u->admin, 403);
        $d = $r->validate([
            'password' => 'required|current_password',
            'email' => 'required|email|max:191|unique:users,email,'.$u->id,
            'mobile' => 'nullable|regex:/^[6-9][0-9]{9}$/|unique:users,mobile,'.$u->id,
        ]);
        $changed = [];
        if (strcasecmp($d['email'], $u->email) !== 0) {
            $u->email = strtolower($d['email']);
            $u->email_verified_at = null;
            $changed[] = 'email';
        }
        $nextMobile = $d['mobile'] ?: null;
        if ($nextMobile !== $u->mobile) {
            $u->mobile = $nextMobile;
            $u->mobile_verified_at = null;
            $changed[] = 'mobile';
        }
        if ($changed) {
            $u->save();
            Commerce::log('Contact details changed', 'Customer '.$u->id, ['changed' => $changed]);

            return redirect('/account?section=preferences')->with('notice', 'Contact updated. Verify any changed contact before placing an order.');
        }

        return redirect('/account?section=preferences')->with('notice', 'No contact changes detected; existing verifications preserved.');
    })->middleware('throttle:8,5');
    Route::post('/account/builds/{id}/delete', function (int $id) {
        DB::table('requests')->where(['id' => $id, 'user_id' => auth()->id(), 'kind' => 'build'])->delete();

        return redirect('/account?section=builds')->with('notice', 'Saved configuration removed from your account.');
    })->whereNumber('id');
    Route::post('/account/restock/{id}/cancel', function (int $id) {
        $u = auth()->user();
        $row = DB::table('requests')->where(['id' => $id, 'kind' => 'Restock'])->first();
        abort_unless($row && ($row->user_id === $u->id || strtolower(json_decode($row->details)->email ?? '') === strtolower($u->email)), 404);
        DB::table('requests')->where('id', $id)->update(['subscription' => null, 'status' => 'unsubscribed']);

        return redirect('/account?section=preferences')->with('notice', 'Restock alert cancelled.');
    })->whereNumber('id');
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
});
Route::middleware(StaffAccess::class)->prefix('admin')->group(function () {
    Route::get('/', [DeskController::class, 'index']);
    Route::post('/recovery/{id}', [RecoveryController::class, 'decide']);
    Route::post('/draft', [ServiceController::class, 'draft']);
    Route::post('/tickets/{id}', [ServiceController::class, 'reply']);
    Route::post('/parcel/{id}', [ServiceController::class, 'parcel']);
    Route::post('/data/preview', [DataController::class, 'preview']);
    Route::post('/data/apply/{id}', [DataController::class, 'apply']);
    Route::post('/data/export', [DataController::class, 'export'])->middleware('throttle:6,5,data');
    Route::get('/data/download/{id}', [DataController::class, 'download']);
    Route::post('/freight', [OperationsController::class, 'freight']);
    Route::post('/reports', [OperationsController::class, 'report']);
    Route::post('/invoice/{id}', [OperationsController::class, 'invoice']);
    Route::get('/packing/{id}', [OperationsController::class, 'packing']);
    Route::get('/quotes/{id}/pdf', [OperationsController::class, 'adminQuote'])->whereNumber('id');
    Route::get('/quotes/{id}/print', [OperationsController::class, 'adminQuotePrint'])->whereNumber('id');
    Route::post('/rules', [OperationsController::class, 'rules']);
    Route::post('/retry/{id}', [OperationsController::class, 'retry']);
    Route::post('/bundles', [OperationsController::class, 'bundle']);
    Route::post('/staff', [OperationsController::class, 'staff']);
    Route::post('/stock/{id}', [OperationsController::class, 'stock']);
    Route::post('/assign/{id}', [OperationsController::class, 'assign']);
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
    Route::post('/announcement', [DeskController::class, 'announcement']);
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
Route::get('/shopping', fn () => Shop::bag());
Route::post('/shopping', function (Request $r) {
    $bag = $r->validate(['bundles' => 'sometimes|array|max:30', 'bundles.*' => 'array:id,qty', 'bundles.*.id' => 'required|integer|distinct', 'bundles.*.qty' => 'required|integer|min:1|max:99', 'version' => 'required|integer', 'cart' => 'present|array|max:100', 'cart.*' => 'array:id,qty', 'cart.*.id' => 'required|integer|distinct', 'cart.*.qty' => 'required|integer|min:1|max:99', 'wish' => 'present|array|max:100', 'wish.*' => 'integer|distinct', 'rigs' => 'present|array|max:20', 'rigs.*' => 'array:key,ids', 'rigs.*.key' => 'required|uuid', 'rigs.*.ids' => 'required|array|size:8', 'rigs.*.ids.*' => 'integer']);
    DB::transaction(function () use ($r, $bag) {
        if ($r->user()) {
            $r->user()->setRawAttributes(User::lockForUpdate()->findOrFail(auth()->id())->getAttributes(), true);
        }
        $current = Shop::bag();
        abort_if($bag['version'] != $current['version'], 409);
        $bag['version']++;
        $bag['bundles'] ??= $current['bundles'];
        if ($r->user()) {
            $remind = $r->user()->cart_reminders && ($bag['cart'] || $bag['rigs'] || $bag['bundles']);
            $r->user()->forceFill(['bag' => json_encode($bag), 'remind_at' => $remind ? now()->addDay() : null])->save();
        } else {
            session(['bag' => $bag]);
        }
    });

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
    DB::table('requests')->whereIn('kind', ['Newsletter', 'Restock'])->where('share', $token)->update(['subscription' => null, 'status' => 'unsubscribed']);

    return redirect('/policies')->with('notice', 'Subscription stopped.');
})->whereUuid('token');
