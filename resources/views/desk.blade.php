<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
@php
    $labels = ['Quotes' => 'PC quotations', 'Staff' => 'Staff & roles', 'Audit' => 'Activity log', 'Rules' => 'Builder rules', 'Outbox' => 'Email outbox', 'Data' => 'Data imports', 'Recovery' => 'Account recovery'];
    $label = fn (string $name): string => $labels[$name] ?? $name;
    $sales = ! App\Staff::can('Orders');
    $prefs = DB::table('preferences')->pluck('value', 'name');
    $groups = ['Workspace' => ['Dashboard', 'Orders', 'Products', 'Inventory', 'Customers', 'Catalogue'], 'Sales' => ['Quotes', 'Inbox', 'Promotions', 'Payments', 'Reviews'], 'Management' => ['Reports', 'Outbox', 'Audit', 'Staff', 'Data', 'Recovery', 'Rules', 'Settings']];
    $openRequests = in_array('Inbox', $tabs) ? DB::table('requests')->where('status', 'open')->whereNotIn('kind', ['build', 'quote'])->count() : 0;
    $tone = fn ($state): string => match (true) {
        (bool) preg_match('/^(paid|published|delivered|collected|picked up|approved|verified|sent|resolved|captured|completed|applied|ready|in stock|enabled|active|mfa enabled|available)$/i', (string) $state) => 'green',
        (bool) preg_match('/(stock|failed|cancel|expired|hidden|rejected|declined|disabled|refund)/i', (string) $state) => 'red',
        (bool) preg_match('/(processing|dispatched|assembling|packed|review|logged|waiting|preview|queued|pickup)/i', (string) $state) => 'blue',
        default => 'orange',
    };
    $user = auth()->user();
    $initials = collect(preg_split('/\s+/', trim($user->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    $pageKeywords = [
        'Dashboard' => 'overview metrics revenue chart queue alerts',
        'Orders' => 'shipments tracking packing slip tally invoice fulfilment',
        'Products' => 'add edit sku price gst hsn image specs catalog',
        'Inventory' => 'stock reserved low threshold count warehouse',
        'Customers' => 'buyers accounts email mobile verified users',
        'Catalogue' => 'specifications hardware browse parts',
        'Quotes' => 'pc quotations custom builds sales verify pdf',
        'Inbox' => 'support tickets enquiries assign reply',
        'Promotions' => 'coupons discount codes bundles offers campaigns',
        'Payments' => 'transactions payu collections utr settlements',
        'Reviews' => 'ratings moderation customer feedback stars',
        'Reports' => 'accounting gst export tally csv excel',
        'Outbox' => 'emails messages smtp notifications retry failed',
        'Audit' => 'activity log journal staff history security',
        'Staff' => 'team roles permissions mfa authenticator access',
        'Data' => 'imports exports csv archive backup',
        'Recovery' => 'account recovery backup email reset approval',
        'Rules' => 'builder compatibility rules socket clearance wattage',
        'Settings' => 'timeout thresholds delivery freight rates zones',
    ];
    $omniPages = array_map(fn (string $name): array => ['tab' => $name, 'label' => $label($name), 'keywords' => $pageKeywords[$name] ?? ''], $tabs);
    $canSeeProducts = count(array_intersect(['Products', 'Catalogue', 'Inventory'], $tabs)) > 0;
    $productTargetTab = in_array('Products', $tabs, true) ? 'Products' : (in_array('Catalogue', $tabs, true) ? 'Catalogue' : 'Inventory');
    $omniProducts = $canSeeProducts ? $variants->map(function ($v) {
        $d = json_decode($v->data ?? '{}', true) ?: [];

        return [
            'id' => (int) $v->id,
            'sku' => $v->sku,
            'name' => $v->name,
            'brand' => $v->brand,
            'category' => $v->category,
            'price' => (int) $v->price,
            'stock' => max(0, (int) $v->stock - (int) $v->reserved),
            'purchasable' => $v->stock > $v->reserved,
            'option' => $d['option'] ?? '',
            'image' => $d['image'] ?? '',
        ];
    })->values()->all() : [];
@endphp
<title>{{ $label($tab) }} · GENZPC Admin</title>
<script>document.documentElement.dataset.theme = localStorage.getItem('genzpc-admin-theme') === 'dark' ? 'dark' : 'light';</script>
<link rel="icon" href="/favicon.svg" type="image/svg+xml"><link rel="icon" href="/favicon.ico" sizes="48x48"><link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="stylesheet" href="/panel/admin.css"><link rel="stylesheet" href="/desk.css">
</head>
<body>

<aside>
<a class="logo" href="/admin"><img src="/panel/assets/logo.svg" alt="GENZPC"></a>
<nav aria-label="Admin sections">
@foreach($groups as $group => $items)
@php($visible = array_values(array_intersect($items, $tabs)))
@continue(! count($visible))
<small>{{ $group }}</small>
@foreach($visible as $name)
<a href="/admin?tab={{ $name }}" class="{{ $tab === $name ? 'active' : '' }}" @if($tab === $name) aria-current="page" @endif>@include('admin-icon', ['name' => $name]){{ $label($name) }}
@if($name === 'Inventory' && $low->count())<em>{{ $low->count() }}</em>@elseif($name === 'Inbox' && $openRequests)<em>{{ $openRequests }}</em>@endif</a>
@endforeach
@endforeach
</nav>
<a class="profile" href="/admin"><span class="avatar">{{ $initials ?: 'GZ' }}</span><span>{{ $user->name }}<small>{{ App\Staff::ROLES[$user->role] ?? 'Staff' }}</small></span>@include('admin-icon', ['name' => 'next', 'size' => 16])</a>
</aside>
<div id="shade" data-act="menu"></div>

<div class="shell">
<header>
<button type="button" class="plain mobile" data-act="menu">@include('admin-icon', ['name' => 'menu'])<span class="sr">Menu</span></button>
<span class="crumb">Admin panel &nbsp; / &nbsp; <b>{{ $label($tab) }}</b></span>
<form class="search" role="search" id="jump">@include('admin-icon', ['name' => 'search', 'size' => 17])<input name="find" placeholder="Search pages, products, SKUs or specs…" aria-label="Search admin" autocomplete="off" spellcheck="false"><kbd>Ctrl K</kbd>
<div id="omni-results" class="omni-results" role="listbox" hidden></div></form>
<a class="store" href="{{ rtrim(config('app.url'), '/') }}/" target="_blank" rel="noopener">Storefront @include('admin-icon', ['name' => 'external', 'size' => 16])</a>
<button type="button" id="theme" class="plain" aria-label="Switch theme"></button>
@if(in_array('Inbox', $tabs))<a class="plain{{ $openRequests ? ' bell' : '' }}" href="/admin?tab=Inbox" title="{{ $openRequests }} open requests">@include('admin-icon', ['name' => 'bell', 'size' => 21])<span class="sr">Notifications</span></a>@endif
@unless(App\Gateway::enabled())<span class="demo">Test payments</span>@endunless
<form method="post" action="/admin/logout" class="signout">@csrf<button class="plain" title="Sign out">@include('admin-icon', ['name' => 'logout', 'size' => 19])<span class="sr">Sign out</span></button></form>
</header>

<main>
@if(session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif
@if($errors->any())<p class="notice error" role="alert">{{ $errors->first() }}</p>@endif
<div class="row heading"><h1>{{ $label($tab) }}</h1><div class="actions">
@if($tab === 'Dashboard')
<form method="get" action="/admin" class="range">@include('admin-icon', ['name' => 'calendar', 'size' => 16])<input type="hidden" name="tab" value="Dashboard"><select name="range" aria-label="Period" onchange="this.form.submit()">@foreach([7, 14, 30] as $days)<option value="{{ $days }}" @selected($range === $days)>Last {{ $days }} days</option>@endforeach</select></form>
@elseif($tab === 'Products' && App\Staff::can('catalog.edit'))
@if($edit)<a class="btn yellow" href="/admin?tab=Products&add=1">@include('admin-icon', ['name' => 'plus', 'size' => 16]) Add product</a>
@else<button type="button" class="yellow" data-open="product-form">@include('admin-icon', ['name' => 'plus', 'size' => 16]) Add product</button>@endif
@elseif($tab === 'Promotions' && App\Staff::can('promo.edit'))
<button type="button" data-open="promotion-drawer">@include('admin-icon', ['name' => 'plus', 'size' => 16]) New coupon</button>
<button type="button" class="yellow" data-open="bundle-modal">@include('admin-icon', ['name' => 'plus', 'size' => 16]) New bundle</button>
@elseif($tab === 'Staff')
<button type="button" class="yellow" data-open="staff-drawer" data-fill='{"title":"Add staff member"}'>@include('admin-icon', ['name' => 'plus', 'size' => 16]) Add staff</button>
@elseif($tab === 'Data')
<button type="button" data-open="export-drawer">@include('admin-icon', ['name' => 'download', 'size' => 16]) Export archive</button>
@elseif($tab === 'Rules')
<button type="button" id="btn-open-raw-rules">Advanced JSON</button>
<button type="button" class="yellow" id="btn-add-rule">@include('admin-icon', ['name' => 'plus', 'size' => 16]) Add rule</button>
@endif
</div></div>

@if($tab === 'Dashboard')
@if(count($dashboard['metrics']))
<div class="metrics">
@foreach($dashboard['metrics'] as $metric)
<article class="card metric"><div><span class="tile {{ $metric['tone'] }}">@include('admin-icon', ['name' => $metric['icon']])</span>{{ $metric['label'] }}</div>
<strong>{{ $metric['value'] }}</strong>
<small><b class="{{ $metric['delta'] < 0 ? 'negative' : '' }}">{{ $metric['delta'] < 0 ? '↘' : '↗' }} {{ number_format(abs($metric['delta']), 1) }}%</b> vs prior {{ $range }} days</small>
<svg class="spark {{ $metric['tone'] }}" viewBox="0 0 100 40" aria-hidden="true"><path d="{{ $metric['spark'] }}" stroke="currentColor" stroke-width="2.4" fill="none"/></svg></article>
@endforeach
</div>
@endif
<div class="split{{ $dashboard['chart'] ? '' : ' single' }}">
@if($dashboard['chart'])
@php($chart = $dashboard['chart'])
<article class="card chart"><div class="row"><h2>Revenue overview</h2><div class="legend"><span>Current</span><span>Previous</span></div></div>
<div class="plot">
@foreach($chart['grid'] as $i => $gridLabel)<div class="gridline" style="top:{{ $i * 25 }}%"><span>{{ $gridLabel }}</span></div>@endforeach
<svg viewBox="0 0 700 200" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="fade" x2="0" y2="1"><stop stop-color="#ffd000" stop-opacity=".39"/><stop offset="1" stop-color="#ffda22" stop-opacity=".02"/></linearGradient></defs>
<path d="{{ $chart['current'] }} L700 200H0Z" fill="url(#fade)"/><path d="{{ $chart['previous'] }}" stroke="#a7adb6" stroke-width="2" stroke-dasharray="5 5" fill="none"/><path d="{{ $chart['current'] }}" stroke="#edb700" stroke-width="3" fill="none"/></svg>
@foreach($chart['points'] as $point)<div class="pt" style="left:{{ $point['x'] }}%;top:{{ $point['y'] }}%" title="{{ $point['title'] }}">@if($range <= 7 || $loop->last)<i></i>@endif</div>@endforeach
<div class="axis">@foreach($chart['axis'] as $day)<span>{{ $day }}</span>@endforeach</div>
</div></article>
@endif
<article class="card queue"><div class="row"><h2>Needs attention</h2><span class="count">{{ collect($dashboard['queue'])->sum('count') }}</span></div>
@foreach($dashboard['queue'] as $task)
<a class="task" href="/admin?tab={{ $task['tab'] }}"><span class="tile {{ $task['tone'] }}">@include('admin-icon', ['name' => $task['icon'], 'size' => 17])</span>{{ $task['label'] }}<b>{{ $task['count'] }}</b>@include('admin-icon', ['name' => 'next', 'size' => 15])</a>
@endforeach
</article>
</div>
@if(! $sales)
<article class="card"><div class="row padded"><h2>Recent orders</h2><a class="plain" href="/admin?tab=Orders">View all @include('admin-icon', ['name' => 'arrow', 'size' => 16])</a></div>
<div class="scroll"><table class="records"><thead><tr><th>Order</th><th>Customer</th><th>Type</th><th>Date</th><th>Amount</th><th>Payment</th><th>Status</th></tr></thead><tbody>
@forelse($orders->take(5) as $order)
@php($contact = json_decode($order->contact))
@php($payment = $order->paid >= $order->total ? 'Paid' : ($order->paid > 0 ? 'Part paid' : 'Unpaid'))
<tr><td data-heading="Order"><a href="/admin?tab=Orders">#{{ $order->id }}</a></td><td data-heading="Customer">{{ $contact->name ?? '—' }}</td><td data-heading="Type">{{ $order->kind }}</td><td data-heading="Date">{{ Illuminate\Support\Carbon::parse($order->created_at, 'UTC')->setTimezone('Asia/Kolkata')->format('j M') }}</td><td data-heading="Amount">₹{{ number_format($order->total / 100, 2) }}</td><td data-heading="Payment"><span class="badge {{ $tone($payment) }}">{{ $payment }}</span></td><td data-heading="Status"><span class="badge {{ $tone($order->status) }}">{{ $order->status }}</span></td></tr>
@empty
<tr><td colspan="7" class="empty">No orders have been placed yet.</td></tr>
@endforelse
</tbody></table></div></article>
@endif
@if(in_array('Inventory', $tabs) && $low->count())
<article class="card"><div class="row padded"><h2>Stock alerts</h2><a class="plain" href="/admin?tab=Inventory">Manage inventory @include('admin-icon', ['name' => 'arrow', 'size' => 16])</a></div>
<div class="scroll"><table class="records"><thead><tr><th>Product</th><th>SKU</th><th>Available</th><th>Status</th></tr></thead><tbody>
@foreach($low->take(8) as $v)
<tr><td data-heading="Product">{{ $v->name }}</td><td data-heading="SKU">{{ $v->sku }}</td><td data-heading="Available">{{ $v->stock - $v->reserved }}</td><td data-heading="Status"><span class="badge red">{{ $v->stock - $v->reserved > 0 ? 'Low stock' : 'Out of stock' }}</span></td></tr>
@endforeach
</tbody></table></div></article>
@endif

@elseif($tab === 'Orders')
@if(App\Staff::can('sales.reply')) @include('draft') @endif
@if($orders->count())<article class="card"><div class="tools">@include('admin-icon', ['name' => 'search'])<input type="search" data-filter=".orders article.order" placeholder="Search orders by #ID, customer, email, mobile, PIN, SKU, product or status…" aria-label="Search orders"></div></article>@endif
<div class="orders">@include('orders', ['staff' => true])</div>
<p class="card empty" data-filter-empty=".orders article.order" hidden>No matching orders on this page.</p>

@elseif(in_array($tab, ['Catalogue', 'Inventory', 'Staff', 'Reports', 'Rules']))
@include('operations')

@elseif($tab === 'Products')
@php($meta = json_decode($edit->data ?? '{}'))
@php($parcel = json_decode($edit->parcel ?? '{}', true))
@php($value = fn (string $key, $default = '') => old($key, ($edit && in_array($key, ['price', 'regular']) ? $edit->$key / 100 : ($edit->$key ?? $meta->$key ?? null)) ?? $default))
<x-sheet id="product-form" kind="modal" :title="$edit ? 'Edit '.$edit->name : 'Add product'" :subtitle="$edit ? 'SKU '.$edit->sku.' · changes are saved as a new revision' : 'Fill in the details customers see in the store and the specs the PC builder checks.'" action="/admin/save" enctype="multipart/form-data" submit="Save product" :open="(bool) ($edit || request('add') || $errors->any())">
<input type="hidden" name="id" value="{{ $edit->id ?? '' }}"><input type="hidden" name="version" value="{{ $edit->version ?? '' }}">
<section class="sheet-section"><h3>Product</h3>
<div class="fields">
<label>Product name<input name="name" value="{{ $value('name') }}" required></label>
<label>Brand<input name="brand" value="{{ $value('brand') }}" required></label>
<label>Manufacturer<input name="manufacturer" value="{{ $value('manufacturer') }}" required></label>
<label>Category<select name="category">@foreach(App\Shop::CATEGORIES as $c)<option @selected(old('category', $edit->category ?? '') === $c)>{{ $c }}</option>@endforeach</select></label>
<label>Variant <small class="hint">(e.g. 16 GB, White)</small><input name="option" value="{{ $value('option') }}"></label>
<label>SKU <small class="hint">(automatic)</small><input name="sku" value="{{ $value('sku') }}" readonly></label>
<label>Manufacturer part number<input name="part_number" value="{{ $value('part_number') }}"></label>
<label>Model<input name="model" value="{{ $value('model') }}"></label>
<label>Revision<input name="revision" value="{{ $value('revision') }}"></label>
</div></section>
<section class="sheet-section"><h3>Price &amp; stock</h3>
<div class="fields">
<label>Selling price ₹<input name="price" value="{{ $value('price') }}" required></label>
<label>Regular price ₹<input name="regular" value="{{ $value('regular') }}" required></label>
<label>MRP ₹ <small class="hint">(if applicable)</small><input type="number" step=".01" name="mrp" value="{{ isset($edit->mrp) ? $edit->mrp / 100 : '' }}"></label>
<label>On hand<input name="stock" value="{{ $value('stock') }}" required></label>
<label>Low stock alert at<input name="threshold" value="{{ $value('threshold', 3) }}"></label>
<label>Purchase limit<input name="cap" value="{{ $value('cap', 99) }}" required></label>
<label>GST %<input name="gst" value="{{ $value('gst', 18) }}" required></label>
<label>HSN<input name="hsn" value="{{ $value('hsn') }}"></label>
</div></section>
<section class="sheet-section"><h3>Image &amp; grouping</h3>
<div class="fields">
<label>Product image<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
<label>Group with an existing SKU<select name="group_id"><option value="">Keep grouping</option>@foreach($variants as $candidate)<option value="{{ $candidate->id }}">{{ $candidate->sku }} · {{ $candidate->name }}</option>@endforeach</select></label>
</div>
@if(! empty($meta->image))<div class="sheet-summary"><img src="{{ $meta->image }}" alt=""><span><b>Current image</b><small>Upload a new file to replace it.</small></span></div>@endif
</section>
<section class="sheet-section"><h3>Description &amp; specifications</h3>
<label>Description<textarea name="description" rows="4" required>{{ old('description', $meta->description ?? '') }}</textarea></label>
<label>Specifications <small class="hint">(JSON, used by the PC builder)</small><textarea name="specs" rows="8">{{ old('specs', json_encode($meta->specs ?? (object) [], JSON_PRETTY_PRINT)) }}</textarea></label>
<label class="check"><input type="checkbox" name="verify_specs"> Specifications verified</label>
</section>
<section class="sheet-section"><h3>Shipping package <small>Use complete PC packaging for a case used in a build</small></h3>
<div class="segment-radios">@foreach(['STANDARD' => 'Standard', 'BULKY_PART' => 'Bulky part', 'FULL_PC' => 'Complete PC'] as $class => $classLabel)<label><input type="radio" name="parcel[class]" value="{{ $class }}" @checked(($parcel['class'] ?? 'STANDARD') === $class)> {{ $classLabel }}</label>@endforeach</div>
<div class="fields">@foreach(['kg' => 'Weight (kg)', 'length' => 'Length (cm)', 'width' => 'Width (cm)', 'height' => 'Height (cm)'] as $key => $parcelLabel)<label>{{ $parcelLabel }}<input name="parcel[{{ $key }}]" type="number" step=".01" value="{{ $parcel[$key] ?? '' }}"></label>@endforeach</div>
</section>
@if($edit)
@php($revisions = DB::table('variant_revisions')->where('variant_id', $edit->id)->latest('id')->limit(20)->get())
@if($revisions->count())
<section class="sheet-section"><h3>Previous revisions <small>{{ $revisions->count() }} saved</small></h3>
<table class="spec-table"><tbody>
@foreach($revisions as $revision)
<tr><th>{{ $revision->created_at }} UTC</th><td>Staff #{{ $revision->user_id }}</td><td style="text-align:right"><button type="button" class="small ghost" data-open="revision-drawer" data-fill="{{ json_encode(['title' => 'Revision · '.$revision->created_at.' UTC', 'snapshot' => json_encode(json_decode($revision->snapshot), JSON_PRETTY_PRINT)]) }}">@include('admin-icon', ['name' => 'eye', 'size' => 14]) View</button></td></tr>
@endforeach
</tbody></table></section>
@endif
@endif
<x-slot:footer>
<label class="check" style="margin-right:auto"><input type="checkbox" name="published" @checked($edit->published ?? false)> Published in the store</label>
<button type="button" class="ghost" data-close>Cancel</button><button type="submit" class="yellow">Save product</button>
</x-slot:footer>
</x-sheet>
<x-sheet id="revision-drawer" title="Revision">
<textarea name="snapshot" rows="28" readonly aria-label="Revision snapshot"></textarea>
</x-sheet>
<article class="card"><div class="tools">@include('admin-icon', ['name' => 'search'])<input id="q" type="search" placeholder="Search {{ $variants->count() }} products by name, brand, SKU, category or spec…" aria-label="Search products"><span id="q-count" class="count" hidden></span>
<select id="state" aria-label="Status"><option value="">All statuses</option><option>Published</option><option>Draft</option><option>Low stock</option></select></div>
<div class="scroll"><table class="records"><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>On hand</th><th>Reserved</th><th>Available</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($variants as $v)
@php($vData = json_decode($v->data ?? '{}', true) ?: [])
@php($image = $vData['image'] ?? null)
@php($specText = implode(' ', array_map(fn ($x) => is_array($x) ? implode(' ', $x) : (string) $x, $vData['specs'] ?? [])))
@php($isLow = $low->contains('id', $v->id))
<tr data-state="{{ $v->published ? 'Published' : 'Draft' }}{{ $isLow ? ' Low stock' : '' }}" data-elastic="{{ strtolower($v->name.' '.$v->brand.' '.$v->sku.' '.$v->category.' '.($vData['option'] ?? '').' '.$specText) }}"><td data-heading="Product"><div class="product">@if($image)<img src="{{ $image }}" loading="lazy" alt="">@endif<span>{{ $v->name }}<small>{{ $v->brand }} · {{ $v->sku }}</small></span></div></td><td data-heading="Category">{{ $v->category }}</td><td data-heading="Price">₹{{ number_format($v->price / 100, 2) }}</td><td data-heading="On hand">{{ $v->stock }}</td><td data-heading="Reserved">{{ $v->reserved }}</td><td data-heading="Available"><span>{{ $v->stock - $v->reserved }} @if($isLow)<span class="badge red">Low</span>@endif</span></td><td data-heading="Status"><span class="badge {{ $v->published ? 'green' : 'orange' }}">{{ $v->published ? 'Published' : 'Draft' }}</span></td><td><a class="plain" href="/admin?tab=Products&edit={{ $v->id }}#product-form">@include('admin-icon', ['name' => 'next', 'size' => 16])<span class="sr">Edit {{ $v->name }}</span></a></td></tr>
@endforeach
</tbody></table><p class="empty" hidden>No matching products.</p></div></article>

@elseif(in_array($tab, ['Inbox', 'Quotes']))
@if($tab === 'Quotes' && App\Staff::can('sales.reply')) @include('draft') @endif
@if($requests->count())<article class="card"><div class="tools">@include('admin-icon', ['name' => 'search'])<input type="search" data-filter="article.request" placeholder="Search {{ strtolower($label($tab)) }} by #ID, SKU, component, customer or status…" aria-label="Search {{ strtolower($label($tab)) }}"></div></article>@endif
@forelse($requests as $row)
@php($data = json_decode($row->details, true))
<article class="request"><div class="row"><h2>{{ $row->kind === 'quote' ? 'Quotation GP-QT-'.str_pad((string) $row->id, 3, '0', STR_PAD_LEFT) : ucfirst($row->kind).' #'.$row->id }}</h2><div class="row" style="gap:8px">@if($row->kind === 'quote')<a class="btn small" href="/admin/quotes/{{ $row->id }}/pdf">Download PDF</a><a class="btn small" target="_blank" rel="noopener" href="/admin/quotes/{{ $row->id }}/print?autoprint=1">Print</a>@endif<span class="badge {{ $tone($row->status) }}">{{ ucfirst($row->status) }}</span></div></div><small>{{ $row->created_at }} UTC</small>
@foreach($data as $key => $value)
@if($key === 'parts')@foreach($value as $p)<div>{{ $p['sku'] }} · {{ $p['name'] }}</div>@endforeach
@elseif(is_scalar($value))<p><b>{{ ucfirst(str_replace('_', ' ', $key)) }}</b> {{ $key === 'total' ? '₹'.number_format($value / 100, 2) : $value }}</p>@endif
@endforeach
@if($row->reply)<p>{{ $row->reply }}</p>@endif
@if($row->kind === 'Enquiry')
<form method="post" action="/admin/assign/{{ $row->id }}" class="inline">@csrf<select name="assigned_to"><option value="">Unassigned</option>
@foreach(App\Models\User::where('admin', true)->whereIn('role', ['owner', 'sales', 'admin'])->get() as $agent)<option value="{{ $agent->id }}" @selected($row->assigned_to === $agent->id)>{{ $agent->name }}</option>@endforeach
</select><button>Assign</button></form>@endif
@if($row->kind === 'Support')
@include('thread', ['ticket' => $row, 'staff' => true])
@elseif(in_array($row->status, ['open', 'revision requested']))
<form method="post" action="/admin/requests/{{ $row->id }}" class="inline">@csrf
@if($row->kind === 'quote')
@if(now()->lt($data['valid_until']))<button>Verify quotation</button>@else<p>Expired · request fresh pricing</p>@endif
@else<input name="reply" required placeholder="Resolution or account reply"><button>Resolve</button>@endif
</form>
@endif
</article>
@empty<article class="card empty">No requests yet.</article>@endforelse
<p class="card empty" data-filter-empty="article.request" hidden>No matching {{ strtolower($label($tab)) }} on this page.</p>
<div class="pager">@include('pager', ['pages' => $requests])</div>

@elseif($tab === 'Promotions')
@include('bundles')
<x-sheet id="promotion-drawer" title="New coupon" subtitle="A percentage discount customers apply at checkout, or that applies automatically." action="/admin/promotions" submit="Create coupon">
<label>Campaign code<input name="code" type="text" required placeholder="e.g. WINTER10" style="text-transform:uppercase"></label>
<div class="fields">
<label>Percentage off<input name="percent" type="number" min="1" required></label>
<label>Minimum spend ₹<input name="minimum" type="number" min="0" required></label>
<label>Redemption limit<input name="capacity" type="number" min="1" required></label>
<label>Uses per customer<input name="per_customer" type="number" min="1" value="1" required></label>
</div>
<label>Last day (IST)<input name="ends" type="date" required></label>
<label class="check"><input type="checkbox" name="automatic"> Apply automatically when the cart qualifies</label>
</x-sheet>
@php($promotions = DB::table('promotions')->latest('id')->get())
<article class="card"><div class="row padded"><h2>Coupons</h2><span class="count">{{ $promotions->count() }}</span></div>
<div class="scroll"><table class="records"><thead><tr><th>Code</th><th>Discount</th><th>Type</th><th>Used</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($promotions as $promo)
<tr><td data-heading="Code">{{ $promo->code }}</td><td data-heading="Discount">{{ $promo->percent }}% off</td><td data-heading="Type">{{ $promo->automatic ? 'Automatic' : 'Coupon' }}</td><td data-heading="Used">{{ DB::table('orders')->where('promotion_id', $promo->id)->whereNull('restored_at')->count() }}/{{ $promo->capacity }}</td><td data-heading="Status"><span class="badge {{ $promo->active ? 'green' : 'orange' }}">{{ $promo->active ? 'Active' : 'Paused' }}</span></td>
<td><form method="post" action="/admin/promotions/{{ $promo->id }}">@csrf<button class="small">{{ $promo->active ? 'Pause' : 'Enable' }}</button></form></td></tr>
@empty<tr><td colspan="6" class="empty">No promotions yet.</td></tr>@endforelse
</tbody></table></div></article>

@elseif($tab === 'Data')
@include('data')

@elseif($tab === 'Recovery')
@forelse(DB::table('recoveries')->latest('id')->get() as $review)
<article><div class="row"><h2>Case #{{ $review->id }} · Customer #{{ $review->user_id }}</h2><span class="badge {{ $tone($review->status) }}">{{ ucfirst($review->status) }}</span></div>
<p>Replacement email · {{ $review->replacement }}</p>
@if($review->status === 'pending')
<form action="/admin/recovery/{{ $review->id }}" method="post">@csrf
<p>Recovery proof verified. Confirm ownership independently before approving.</p>
<input type="password" required name="password" placeholder="Your admin password">
<button name="decision" value="approved">Approve</button><button name="decision" value="rejected">Reject</button></form>
@endif</article>
@empty<article class="card empty">No recovery requests.</article>@endforelse

@elseif($tab === 'Settings')
<div class="settings">
<article class="card padded"><h2>Checkout and staff sessions</h2><form action="/admin/settings" method="post">@csrf
<label>Admin timeout in minutes<input type="number" min="10" max="60" required name="timeout" value="{{ $prefs['timeout'] ?? 30 }}"></label>
<label>Default low-stock threshold<input type="number" name="global_threshold" value="{{ $prefs['global_threshold'] ?? 3 }}"></label>
<label>Public remaining-stock threshold<input type="number" name="visible_threshold" value="{{ $prefs['visible_threshold'] ?? 10 }}"></label>
<p class="hint">Local freight per order. Leave blank to block unconfirmed delivery.</p>
@foreach(['parts_freight' => 'Standalone order', 'pc_freight' => 'Custom PC'] as $key => $fieldLabel)
<label>{{ $fieldLabel }} ₹<input type="number" min="0" name="{{ $key }}" value="{{ isset($prefs[$key]) ? $prefs[$key] / 100 : '' }}"></label>
@endforeach
<div class="form-actions"><button>Save settings</button></div></form></article>
@php($ann = App\Shop::announcements())
<article class="card padded"><h2>Top announcement marquee</h2><p class="hint">Scrolling announcement strip shown at the top of the storefront. Enter one announcement message per line.</p>
<form action="/admin/announcement" method="post">@csrf
<label class="check"><input type="checkbox" name="enabled" value="1" @checked($ann['enabled'])> Show top announcement marquee on storefront</label>
<label>Announcement lines<textarea name="lines" rows="5" maxlength="2000">{{ implode("\n", $ann['items']) }}</textarea></label>
<div class="form-actions"><button>Save announcement bar</button></div></form></article>
<article class="card padded"><h2>Delivery zones &amp; package rates</h2><p class="hint">List PIN prefixes in priority order. First matching class and prefix wins. Charges are GST inclusive in rupees. Set free_above to null to disable. The local flat rates apply only without rules and Shiprocket.</p>
<form action="/admin/freight" method="post">@csrf<textarea name="rules" rows="12" placeholder='[{"class":"STANDARD","prefix":"11","divisor":5000,"max_kg":5,"rate":0,"handling":0,"insurance":0,"gst":0,"free_above":null}]'>{{ json_encode(json_decode($prefs['freight_rules'] ?? '[]'), JSON_PRETTY_PRINT) }}</textarea><div class="form-actions"><button>Save rates</button></div></form></article>
</div>

@else
<?php
[$table, $columns] = match ($tab) {
    'Customers' => ['users', ['id', 'name', 'email', 'mobile', 'email_verified_at', 'mobile_verified_at']],
    'Reviews' => ['reviews', ['id', 'user_id', 'product', 'rating', 'body', 'approved']],
    'Payments' => ['transactions', ['order_id', 'reference', 'channel', 'amount', 'created_at']],
    'Outbox' => ['messages', ['recipient', 'subject', 'body', 'status', 'created_at']],
    'Audit' => ['journal', ['user_id', 'action', 'subject', 'details', 'created_at']]};
$headings = ['id' => 'ID', 'user_id' => $tab === 'Audit' ? 'Staff' : 'Customer', 'order_id' => 'Order', 'email_verified_at' => 'Email status', 'mobile_verified_at' => 'Mobile status', 'approved' => 'Status', 'created_at' => 'Date (UTC)'];
$rows = DB::table($table)->when($tab === 'Customers', fn ($q) => $q->where('admin', false))->latest('id')->paginate(40)->withQueryString();
$stateOf = fn ($record) => match ($tab) { 'Outbox' => ucfirst($record->status), 'Reviews' => $record->approved ? 'Published' : 'Pending', 'Customers' => $record->email_verified_at ? 'Verified' : 'Not verified', default => null };
$states = $rows->getCollection()->map($stateOf)->filter()->unique()->values();
?>
<article class="card"><div class="tools">@include('admin-icon', ['name' => 'search'])<input id="q" type="search" placeholder="Search {{ strtolower($label($tab)) }}…" aria-label="Search records"><span id="q-count" class="count" hidden></span>
@if($states->count())<select id="state" aria-label="Status"><option value="">All statuses</option>@foreach($states as $state)<option>{{ $state }}</option>@endforeach</select>@endif</div>
<div class="scroll"><table class="records"><thead><tr>@foreach($columns as $c)<th>{{ $headings[$c] ?? ucfirst(str_replace('_', ' ', $c)) }}</th>@endforeach @if(in_array($tab, ['Outbox', 'Reviews']))<th></th>@endif</tr></thead><tbody>
@forelse($rows as $record)
<tr data-state="{{ $stateOf($record) }}">@foreach($columns as $c)
@php($heading = $headings[$c] ?? ucfirst(str_replace('_', ' ', $c)))
@if($c === 'amount')<td data-heading="{{ $heading }}">₹{{ number_format($record->$c / 100, 2) }}</td>
@elseif($c === 'status')<td data-heading="{{ $heading }}"><span class="badge {{ $tone($record->status) }}">{{ ucfirst($record->status) }}</span></td>
@elseif($c === 'approved')<td data-heading="{{ $heading }}"><span class="badge {{ $record->approved ? 'green' : 'orange' }}">{{ $record->approved ? 'Published' : 'Pending' }}</span></td>
@elseif(in_array($c, ['email_verified_at', 'mobile_verified_at']))<td data-heading="{{ $heading }}"><span class="badge {{ $record->$c ? 'green' : 'orange' }}">{{ $record->$c ? 'Verified' : 'Not verified' }}</span></td>
@elseif($c === 'rating')<td data-heading="{{ $heading }}">{{ str_repeat('★', (int) $record->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $record->rating)) }}</td>
@else<td data-heading="{{ $heading }}">{{ $record->$c }}</td>@endif
@endforeach
@if($tab === 'Outbox')<td>@if(in_array($record->status, ['failed', 'logged', 'sent']))<form method="post" action="/admin/retry/{{ $record->id }}">@csrf<button class="small">Resend</button></form>@endif</td>@endif
@if($tab === 'Reviews')<td><form method="post" action="/admin/reviews/{{ $record->id }}">@csrf<button class="small">{{ $record->approved ? 'Hide' : 'Publish' }}</button></form></td>@endif</tr>
@empty
<tr><td colspan="{{ count($columns) + 1 }}" class="empty">No records yet.</td></tr>
@endforelse
</tbody></table><p class="empty" hidden>No matching records.</p></div>
<div class="row padded pager"><span>{{ $rows->total() ? $rows->firstItem().'–'.$rows->lastItem().' of '.$rows->total() : '0 records' }}</span><div>@include('pager', ['pages' => $rows])</div></div></article>
@endif
</main></div>

<dialog id="idle"><div class="row"><h2>Session expires in two minutes</h2></div><p>Stay signed in to keep working in the admin panel.</p><button id="extend" class="yellow">Extend session</button></dialog>
<div id="toast" role="status"></div>
<script src="/home/search.js?v=elastic2"></script>
<script>
const root = document.documentElement, themeButton = document.querySelector('#theme');
const themeIcons = {sun: @json(view('admin-icon', ['name' => 'sun', 'size' => 20])->render()), moon: @json(view('admin-icon', ['name' => 'moon', 'size' => 20])->render())};
function paintTheme() {
  const dark = root.dataset.theme === 'dark';
  themeButton.innerHTML = dark ? themeIcons.sun : themeIcons.moon;
  themeButton.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
  themeButton.setAttribute('aria-label', themeButton.title);
}
paintTheme();
themeButton.onclick = () => { root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark'; localStorage.setItem('genzpc-admin-theme', root.dataset.theme); paintTheme(); };
document.querySelectorAll('[data-act=menu]').forEach(el => el.addEventListener('click', () => document.body.classList.toggle('menu')));

const escHtml = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
function fillSheet(sheet, data) {
  const form = sheet.querySelector('form.sheet-frame');
  for (const [key, value] of Object.entries(data)) {
    if (key === 'action' && form) { form.action = value; continue; }
    if (key === 'title') { sheet.querySelector('.sheet-head h2').textContent = value; continue; }
    sheet.querySelectorAll('[name="' + key + '"]').forEach(el => { if (el.type === 'checkbox') el.checked = !!value; else el.value = value ?? ''; });
    if (Array.isArray(value)) sheet.querySelectorAll('[name="' + key + '[]"]').forEach(el => { el.checked = value.includes(el.value); });
    sheet.querySelectorAll('[data-text="' + key + '"]').forEach(el => { el.textContent = value ?? ''; });
    sheet.querySelectorAll('[data-src="' + key + '"]').forEach(el => { el.src = value || ''; el.hidden = !value; });
    sheet.querySelectorAll('[data-min="' + key + '"]').forEach(el => { el.min = value; });
    sheet.querySelectorAll('[data-rows="' + key + '"]').forEach(el => {
      el.innerHTML = Object.entries(value || {}).map(([k, v]) => '<tr><th>' + escHtml(k) + '</th><td>' + escHtml(Array.isArray(v) ? v.join(', ') : v) + '</td></tr>').join('') || '<tr><td>No specifications recorded.</td></tr>';
    });
  }
}
document.addEventListener('click', e => {
  const opener = e.target.closest('[data-open]');
  if (opener) {
    const sheet = document.getElementById(opener.dataset.open);
    if (!sheet) return;
    e.preventDefault();
    const form = sheet.querySelector('form.sheet-frame');
    if (form && !sheet.hasAttribute('data-autoopen')) form.reset();
    if (opener.dataset.fill) fillSheet(sheet, JSON.parse(opener.dataset.fill));
    if (!sheet.open) sheet.showModal();
    sheet.querySelector('.sheet-body input:not([type=hidden]):not([readonly]), .sheet-body textarea:not([readonly]), .sheet-body select')?.focus();
    return;
  }
  if (e.target.closest('dialog.sheet [data-close]')) e.target.closest('dialog').close();
});
document.querySelectorAll('dialog.sheet').forEach(sheet => {
  sheet.addEventListener('click', e => { if (e.target === sheet && sheet.classList.contains('drawer')) sheet.close(); });
  sheet.addEventListener('close', () => sheet.removeAttribute('data-autoopen'));
});
document.querySelectorAll('dialog.sheet[data-autoopen]').forEach(sheet => sheet.showModal());
function applyDataFilter(filter) {
  const term = filter.value.trim();
  const selector = filter.dataset.filter;
  let shown = 0, total = 0;
  document.querySelectorAll(selector).forEach(el => {
    total++;
    const hay = el.dataset.search || el.textContent;
    const match = !term || (window.GenZSearch ? window.GenZSearch.matchText(hay, term) : hay.toLowerCase().includes(term.toLowerCase()));
    el.hidden = !match;
    if (match) shown++;
  });
  document.querySelectorAll('[data-filter-empty="' + selector + '"]').forEach(emptyEl => {
    emptyEl.hidden = !(total > 0 && shown === 0);
  });
}
document.addEventListener('input', e => {
  const filter = e.target.closest('[data-filter]');
  if (filter) applyDataFilter(filter);
  const qty = e.target.closest('.pick-list input');
  if (qty) qty.closest('li').classList.toggle('has-qty', +qty.value > 0);
});
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    const filter = e.target.closest('[data-filter]');
    if (filter && filter.value) { e.preventDefault(); filter.value = ''; applyDataFilter(filter); }
  }
});
document.addEventListener('submit', e => {
  if (e.target.closest('[data-trim-empty]')) e.target.querySelectorAll('.pick-list input').forEach(el => { if (!(+el.value > 0)) el.disabled = true; });
});

const jump = document.querySelector('#jump'), find = jump.elements.find, omniBox = document.querySelector('#omni-results');
const search = document.querySelector('#q'), qCount = document.querySelector('#q-count'), state = document.querySelector('#state');
const pageFilterInput = search || document.querySelector('main [data-filter]');
const OMNI_PAGES = @json($omniPages), OMNI_PRODUCTS = @json($omniProducts), PRODUCT_TAB = @json($productTargetTab);
let omniLinks = [], omniActive = 0;

function inrAdmin(paise) { return '₹' + Math.round((Number(paise) || 0) / 100).toLocaleString('en-IN'); }

function filterRows() {
  if (!search) return;
  const card = search.closest('.card'), term = search.value.trim(), wanted = state ? state.value : '';
  let shown = 0, total = 0;
  card.querySelectorAll('tbody tr[data-state]').forEach(row => {
    total++;
    const hay = row.dataset.elastic || row.textContent;
    const matchQ = !term || (window.GenZSearch ? window.GenZSearch.matchText(hay, term) : hay.toLowerCase().includes(term.toLowerCase()));
    row.hidden = !(matchQ && (!wanted || row.dataset.state.includes(wanted)));
    shown += !row.hidden;
  });
  if (qCount) { qCount.hidden = !term && !wanted; qCount.textContent = shown + ' / ' + total; }
  const none = card.querySelector('p.empty'); if (none) none.hidden = shown > 0 || !total;
}
if (search) {
  search.addEventListener('input', filterRows);
  search.addEventListener('keydown', e => { if (e.key === 'Escape' && search.value) { e.preventDefault(); search.value = ''; filterRows(); } });
  if (state) state.addEventListener('change', filterRows);
}

function closeOmni() { omniBox.hidden = true; omniLinks = []; omniActive = 0; }
function highlightOmni() {
  omniLinks.forEach((el, i) => el.classList.toggle('active', i === omniActive));
  omniLinks[omniActive]?.scrollIntoView({ block: 'nearest' });
}
function renderOmni() {
  const term = find.value.trim();
  if (!term) {
    const quick = OMNI_PAGES.slice(0, 7).map(p =>
      `<a class="omni-item" href="/admin?tab=${encodeURIComponent(p.tab)}"><span class="omni-tag">Page</span><b>${escHtml(p.label)}</b></a>`
    ).join('');
    omniBox.innerHTML = `<div class="omni-group"><small>Quick jump</small>${quick}</div>`;
    omniBox.hidden = false;
    omniLinks = [...omniBox.querySelectorAll('.omni-item')];
    omniActive = 0;
    highlightOmni();
    return;
  }

  const matchedPages = OMNI_PAGES
    .map(p => ({ p, s: window.GenZSearch ? window.GenZSearch.scoreText(p.label + ' ' + p.tab + ' ' + p.keywords, term) : (p.label.toLowerCase().includes(term.toLowerCase()) ? 1 : 0) }))
    .filter(x => x.s > 0)
    .sort((a, b) => b.s - a.s)
    .slice(0, 5)
    .map(x => x.p);

  const matchedProducts = (window.GenZSearch && OMNI_PRODUCTS.length)
    ? window.GenZSearch.search(OMNI_PRODUCTS, term).slice(0, 6)
    : [];

  let html = '';
  if (pageFilterInput) {
    html += `<div class="omni-group"><button type="button" class="omni-item omni-filter-here" data-filter-here="${escHtml(term)}"><span class="omni-tag yellow">This tab</span><span>Filter current list for <b>“${escHtml(term)}”</b></span></button></div>`;
  }
  if (matchedPages.length) {
    html += `<div class="omni-group"><small>Admin sections</small>` + matchedPages.map(p => {
      const lbl = window.GenZSearch ? window.GenZSearch.highlight(escHtml(p.label), term) : escHtml(p.label);
      return `<a class="omni-item" href="/admin?tab=${encodeURIComponent(p.tab)}"><span class="omni-tag">Page</span><b>${lbl}</b></a>`;
    }).join('') + `</div>`;
  }
  if (matchedProducts.length) {
    html += `<div class="omni-group"><small>Products (${matchedProducts.length}${matchedProducts.length === 6 ? '+' : ''})</small>` + matchedProducts.map(p => {
      const href = PRODUCT_TAB === 'Products'
        ? `/admin?tab=Products&edit=${p.id}#product-form`
        : `/admin?tab=${encodeURIComponent(PRODUCT_TAB)}&q=${encodeURIComponent(p.sku)}`;
      const nm = window.GenZSearch ? window.GenZSearch.highlight(escHtml(p.name), term) : escHtml(p.name);
      const sub = window.GenZSearch ? window.GenZSearch.highlight(escHtml(`${p.brand} · ${p.sku} · ${p.category}`), term) : escHtml(`${p.brand} · ${p.sku} · ${p.category}`);
      return `<a class="omni-item omni-prod" href="${href}">${p.image ? `<img src="${escHtml(p.image)}" alt="">` : '<span class="omni-noimg"></span>'}<span class="omni-meta"><b>${nm}</b><small>${sub}</small></span><span class="omni-price">${escHtml(inrAdmin(p.price))}<small class="${p.stock > 0 ? '' : 'bad'}">${p.stock > 0 ? p.stock + ' in stock' : 'Out'}</small></span></a>`;
    }).join('') + `</div>`;
  }
  if (!html) {
    html = `<div class="omni-empty">No matching admin sections or products for “${escHtml(term)}”.</div>`;
  }
  omniBox.innerHTML = html;
  omniBox.hidden = false;
  omniLinks = [...omniBox.querySelectorAll('.omni-item')];
  omniActive = 0;
  highlightOmni();
}

function applyFilterHere(val) {
  closeOmni();
  if (!pageFilterInput) return;
  pageFilterInput.value = val;
  if (pageFilterInput === search) filterRows();
  else applyDataFilter(pageFilterInput);
  pageFilterInput.focus();
}

find.addEventListener('focus', renderOmni);
find.addEventListener('input', renderOmni);
find.addEventListener('keydown', e => {
  if (e.key === 'Escape') { e.preventDefault(); find.value = ''; closeOmni(); find.blur(); return; }
  if (omniBox.hidden || !omniLinks.length) return;
  if (e.key === 'ArrowDown') { e.preventDefault(); omniActive = (omniActive + 1) % omniLinks.length; highlightOmni(); }
  else if (e.key === 'ArrowUp') { e.preventDefault(); omniActive = (omniActive - 1 + omniLinks.length) % omniLinks.length; highlightOmni(); }
});
jump.addEventListener('submit', e => {
  e.preventDefault();
  const chosen = omniLinks[omniActive];
  if (chosen) {
    if (chosen.dataset.filterHere !== undefined) applyFilterHere(chosen.dataset.filterHere);
    else if (chosen.href) location.href = chosen.href;
    return;
  }
  if (pageFilterInput && find.value.trim()) applyFilterHere(find.value.trim());
});
omniBox.addEventListener('click', e => {
  const btn = e.target.closest('[data-filter-here]');
  if (btn) applyFilterHere(btn.dataset.filterHere);
});
document.addEventListener('click', e => { if (!jump.contains(e.target)) closeOmni(); });
document.addEventListener('keydown', e => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); find.focus(); find.select(); renderOmni(); }
});

const urlQuery = new URLSearchParams(location.search).get('q');
if (urlQuery && pageFilterInput) {
  pageFilterInput.value = urlQuery;
  if (pageFilterInput === search) filterRows();
  else applyDataFilter(pageFilterInput);
}

const idle = document.querySelector('#idle'), limit = {{ session('timeout', 30) }} * 60000;
let tick = Date.now();
async function extend() {
  const res = await fetch('/admin/extend', {method: 'POST', headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}', Accept: 'application/json'}});
  if (!res.ok || res.redirected) { location.href = '/admin/login'; return; }
  tick = Date.now(); idle.close();
}
document.querySelector('#extend').onclick = extend;
for (const event of ['pointerdown', 'keydown', 'wheel']) document.addEventListener(event, e => { if (e.isTrusted && Date.now() - tick > 60000 && !idle.open) extend(); });
setInterval(() => { if (Date.now() - tick >= limit) location.reload(); else if (Date.now() - tick >= limit - 120000 && !idle.open) idle.showModal(); }, 1000);
@if(session('notice'))
const toast = document.querySelector('#toast'); toast.textContent = @json(session('notice')); toast.classList.add('show'); setTimeout(() => toast.classList.remove('show'), 3500);
@endif
</script>
</body></html>
