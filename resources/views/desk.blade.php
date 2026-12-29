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
@endphp
<title>{{ $label($tab) }} · GENZPC Admin</title>
<script>document.documentElement.dataset.theme = localStorage.getItem('genzpc-admin-theme') === 'dark' ? 'dark' : 'light';</script>
<link rel="icon" href="/panel/assets/logo.svg">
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
<form class="search" role="search" id="jump">@include('admin-icon', ['name' => 'search', 'size' => 17])<input name="find" list="admin-pages" placeholder="Search anything..." aria-label="Search admin" autocomplete="off"><kbd>Ctrl K</kbd>
<datalist id="admin-pages">@foreach($tabs as $name)<option value="{{ $label($name) }}" data-tab="{{ $name }}"></option>@endforeach</datalist></form>
<a class="store" href="{{ rtrim(config('app.url'), '/') }}/" target="_blank" rel="noopener">Storefront @include('admin-icon', ['name' => 'external', 'size' => 16])</a>
<button type="button" id="theme" class="plain" aria-label="Switch theme"></button>
@if(in_array('Inbox', $tabs))<a class="plain{{ $openRequests ? ' bell' : '' }}" href="/admin?tab=Inbox" title="{{ $openRequests }} open requests">@include('admin-icon', ['name' => 'bell', 'size' => 21])<span class="sr">Notifications</span></a>@endif
@unless(App\Gateway::enabled())<span class="demo">Test payments</span>@endunless
<form method="post" action="/logout" class="signout">@csrf<button class="plain" title="Sign out">@include('admin-icon', ['name' => 'logout', 'size' => 19])<span class="sr">Sign out</span></button></form>
</header>

<main>
@if(session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif
@if($errors->any())<p class="notice error" role="alert">{{ $errors->first() }}</p>@endif
<div class="row heading"><h1>{{ $label($tab) }}</h1><div class="actions">
@if($tab === 'Dashboard')
<form method="get" action="/admin" class="range">@include('admin-icon', ['name' => 'calendar', 'size' => 16])<input type="hidden" name="tab" value="Dashboard"><select name="range" aria-label="Period" onchange="this.form.submit()">@foreach([7, 14, 30] as $days)<option value="{{ $days }}" @selected($range === $days)>Last {{ $days }} days</option>@endforeach</select></form>
@elseif($tab === 'Products' && App\Staff::can('catalog.edit'))
<a class="btn yellow" href="/admin?tab=Products#product-form" onclick="document.getElementById('product-form').open=true">@include('admin-icon', ['name' => 'plus', 'size' => 16]) Add product</a>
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
<div class="orders">@include('orders', ['staff' => true])</div>

@elseif(in_array($tab, ['Catalogue', 'Inventory', 'Staff', 'Reports', 'Rules']))
@include('operations')

@elseif($tab === 'Products')
<details id="product-form" class="card module" @if($edit || $errors->any()) open @endif><summary>{{ $edit ? 'Edit '.$edit->sku : 'Add product' }}</summary>
@php($meta = json_decode($edit->data ?? '{}'))
<form action="/admin/save" method="post" enctype="multipart/form-data">@csrf
<input type="hidden" name="id" value="{{ $edit->id ?? '' }}"><input type="hidden" name="version" value="{{ $edit->version ?? '' }}">
<div class="fields">
@foreach(['sku' => 'SKU (automatic)', 'part_number' => 'Manufacturer part number', 'model' => 'Model', 'revision' => 'Revision', 'name' => 'Product', 'brand' => 'Brand', 'manufacturer' => 'Manufacturer', 'option' => 'Variant', 'regular' => 'Regular price ₹', 'price' => 'Selling price ₹', 'stock' => 'On hand', 'threshold' => 'Low stock threshold', 'cap' => 'Purchase limit', 'gst' => 'GST %', 'hsn' => 'HSN'] as $key => $fieldLabel)
<label>{{ $fieldLabel }}<input name="{{ $key }}" value="{{ old($key, ($edit && in_array($key, ['price', 'regular']) ? $edit->$key / 100 : ($edit->$key ?? $meta->$key ?? null)) ?? (['cap' => 99, 'gst' => 18, 'threshold' => 3][$key] ?? '')) }}" @readonly($key === 'sku') @required(! in_array($key, ['sku', 'hsn', 'option', 'threshold', 'model', 'part_number', 'revision']))></label>
@endforeach
<label>MRP ₹ if applicable<input type="number" step=".01" name="mrp" value="{{ isset($edit->mrp) ? $edit->mrp / 100 : '' }}"></label>
<label>Group with an existing SKU<select name="group_id"><option value="">Keep grouping</option>@foreach($variants as $candidate)<option value="{{ $candidate->id }}">{{ $candidate->sku }} · {{ $candidate->name }}</option>@endforeach</select></label>
<label>Category<select name="category">@foreach(App\Shop::CATEGORIES as $c)<option @selected(old('category', $edit->category ?? '') === $c)>{{ $c }}</option>@endforeach</select></label>
<label>Image<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
</div>
@php($parcel = json_decode($edit->parcel ?? '{}', true))
<details><summary>Shipping package · use complete PC packaging for a case used in a build</summary>
<select name="parcel[class]">@foreach(['STANDARD', 'BULKY_PART', 'FULL_PC'] as $class)<option @selected(($parcel['class'] ?? '') === $class)>{{ $class }}</option>@endforeach</select>
<div class="fields">@foreach(['kg', 'length', 'width', 'height'] as $key)<label>{{ ucfirst($key) }} {{ $key === 'kg' ? '' : '(cm)' }}<input name="parcel[{{ $key }}]" type="number" step=".01" value="{{ $parcel[$key] ?? '' }}"></label>@endforeach</div></details>
<label>Description<textarea name="description" required>{{ old('description', $meta->description ?? '') }}</textarea></label>
<label>Specifications · JSON<textarea name="specs" rows="6">{{ old('specs', json_encode($meta->specs ?? (object) [], JSON_PRETTY_PRINT)) }}</textarea></label>
<label class="check"><input type="checkbox" name="verify_specs"> Confirm specifications verified</label>
@if($edit)<details><summary>Previous revisions</summary>
@foreach(DB::table('variant_revisions')->where('variant_id', $edit->id)->latest('id')->limit(20)->get() as $revision)
<details><summary>{{ $revision->created_at }} UTC · Staff #{{ $revision->user_id }}</summary><textarea readonly rows="10">{{ json_encode(json_decode($revision->snapshot), JSON_PRETTY_PRINT) }}</textarea></details>
@endforeach</details>@endif
<label class="check"><input type="checkbox" name="published" @checked($edit->published ?? false)> Published</label>
<div class="form-actions"><button>Save product</button> <a class="btn" href="/admin?tab=Products">Cancel</a></div></form></details>
<article class="card"><div class="tools">@include('admin-icon', ['name' => 'search'])<input id="q" type="search" placeholder="Search by product, SKU or category" aria-label="Search products">
<select id="state" aria-label="Status"><option value="">All statuses</option><option>Published</option><option>Draft</option><option>Low stock</option></select></div>
<div class="scroll"><table class="records"><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>On hand</th><th>Reserved</th><th>Available</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($variants as $v)
@php($image = json_decode($v->data)->image ?? null)
@php($isLow = $low->contains('id', $v->id))
<tr data-state="{{ $v->published ? 'Published' : 'Draft' }}{{ $isLow ? ' Low stock' : '' }}"><td data-heading="Product"><div class="product">@if($image)<img src="{{ $image }}" loading="lazy" alt="">@endif<span>{{ $v->name }}<small>{{ $v->sku }}</small></span></div></td><td data-heading="Category">{{ $v->category }}</td><td data-heading="Price">₹{{ number_format($v->price / 100, 2) }}</td><td data-heading="On hand">{{ $v->stock }}</td><td data-heading="Reserved">{{ $v->reserved }}</td><td data-heading="Available"><span>{{ $v->stock - $v->reserved }} @if($isLow)<span class="badge red">Low</span>@endif</span></td><td data-heading="Status"><span class="badge {{ $v->published ? 'green' : 'orange' }}">{{ $v->published ? 'Published' : 'Draft' }}</span></td><td><a class="plain" href="/admin?tab=Products&edit={{ $v->id }}#product-form">@include('admin-icon', ['name' => 'next', 'size' => 16])<span class="sr">Edit {{ $v->name }}</span></a></td></tr>
@endforeach
</tbody></table><p class="empty" hidden>No matching products.</p></div></article>

@elseif(in_array($tab, ['Inbox', 'Quotes']))
@if($tab === 'Quotes' && App\Staff::can('sales.reply')) @include('draft') @endif
@forelse($requests as $row)
@php($data = json_decode($row->details, true))
<article class="request"><div class="row"><h2>{{ ucfirst($row->kind) }} #{{ $row->id }}</h2><span class="badge {{ $tone($row->status) }}">{{ ucfirst($row->status) }}</span></div><small>{{ $row->created_at }} UTC</small>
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
<div class="pager">@include('pager', ['pages' => $requests])</div>

@elseif($tab === 'Promotions')
@include('bundles')
<details class="card module"><summary>New standalone promotion</summary>
<form method="post" action="/admin/promotions">@csrf<div class="fields">
@foreach(['code' => 'Campaign code', 'percent' => 'Percentage off', 'minimum' => 'Minimum spend ₹', 'capacity' => 'Redemption limit', 'per_customer' => 'Uses per customer', 'ends' => 'Last day IST'] as $key => $fieldLabel)
<label>{{ $fieldLabel }}<input name="{{ $key }}" type="{{ $key === 'ends' ? 'date' : ($key === 'code' ? 'text' : 'number') }}" required></label>
@endforeach</div>
<label class="check"><input type="checkbox" name="automatic"> Apply automatically</label> <div class="form-actions"><button>Create</button></div></form></details>
@php($promotions = DB::table('promotions')->latest('id')->get())
<article class="card"><div class="row padded"><h2>Standalone promotions</h2><span class="count">{{ $promotions->count() }}</span></div>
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
<article class="card"><div class="tools">@include('admin-icon', ['name' => 'search'])<input id="q" type="search" placeholder="Search records" aria-label="Search records">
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

const jump = document.querySelector('#jump'), find = jump.elements.find, search = document.querySelector('#q'), state = document.querySelector('#state');
document.addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); find.focus(); } });
jump.onsubmit = e => {
  e.preventDefault();
  const term = find.value.trim().toLowerCase(), page = [...jump.querySelectorAll('option')].find(o => o.value.toLowerCase() === term || o.dataset.tab.toLowerCase() === term);
  if (page) { location.href = '/admin?tab=' + encodeURIComponent(page.dataset.tab); return; }
  if (search) { search.value = find.value; filterRows(); search.focus(); }
};
find.addEventListener('change', () => { const page = [...jump.querySelectorAll('option')].find(o => o.value === find.value); if (page) location.href = '/admin?tab=' + encodeURIComponent(page.dataset.tab); });
function filterRows() {
  const card = search.closest('.card'), term = search.value.toLowerCase(), wanted = state ? state.value : '';
  let shown = 0;
  card.querySelectorAll('tbody tr[data-state]').forEach(row => { row.hidden = !(row.textContent.toLowerCase().includes(term) && (!wanted || row.dataset.state.includes(wanted))); shown += !row.hidden; });
  const none = card.querySelector('p.empty'); if (none) none.hidden = shown > 0 || !card.querySelector('tbody tr[data-state]');
}
if (search) { search.addEventListener('input', filterRows); if (state) state.addEventListener('change', filterRows); }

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
