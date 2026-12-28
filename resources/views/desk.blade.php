<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $tab }} · GENZPC Admin</title>
<link rel="stylesheet" href="/panel/admin.css"><link rel="stylesheet" href="/desk.css"></head>
<body>
@php($sales=!App\Staff::can('Orders'))
@php($low=$variants->filter(fn($v)=>$v->stock-$v->reserved<=($v->threshold<0?(int)(DB::table('preferences')->where('name','global_threshold')->value('value')??3):$v->threshold)))
@php($prefs=DB::table('preferences')->pluck('value','name'))
<aside><a class="logo" href="/admin"><img src="/panel/assets/logo.svg" alt="GENZPC"></a><nav>
@foreach($tabs as $name)

@if($name==='Dashboard')<small>Workspace</small>@elseif($name==='Quotes')<small>Service</small>@elseif($name==='Payments')<small>Operations</small>@endif
<a href="/admin?tab={{ $name }}" class="{{ $tab===$name?'selected':'' }}">{{ $name }} @if($name==='Inventory' && $low->count())<em>{{ $low->count() }}</em>@endif</a>
@endforeach
</nav><a class="profile" href="/account">{{ auth()->user()->name }} · Account ↗</a></aside>
<div class="shell"><header><button id="menu" onclick="document.body.classList.toggle('expanded')">☰ Menu</button><b>GENZPC / {{ $tab }}</b><a href="/" target="_blank">Storefront ↗</a><form method="post" action="/logout">@csrf<button>Sign out</button></form></header>
<main>
@if(session('notice'))<article role="status">{{ session('notice') }}</article>@endif
@if($errors->any())<article role="alert">{{ $errors->first() }}</article>@endif
<div class="pair"><h1>{{ $tab }}</h1><small>LOCAL · TEST PAYMENTS</small></div>
@if($tab==='Dashboard')
<div class="tiles">
@foreach(['Orders'=>$orders->total(),'Products'=>$variants->count(),'Inventory'=>$low->count(),'Quotes'=>DB::table('requests')->where(['kind'=>'quote','status'=>'open'])->count(),'Inbox'=>DB::table('requests')->where('status','open')->whereNotIn('kind',['build','quote'])->count(),'Payments'=>'₹'.number_format(DB::table('transactions')->sum('amount')/100,2)] as $name=>$value)
@continue(!in_array($name,$tabs))
<a href="/admin?tab={{ $name }}"><small>{{ ['Inventory'=>'Low stock','Payments'=>'Net collections','Quotes'=>'Quotes awaiting sales','Inbox'=>'Open requests'][$name]??$name }}</small><strong>{{ $value }}</strong></a>
@endforeach
</div>
@if(!$sales)
<h2>Recent orders</h2>
@forelse($orders->take(5) as $order)<a class="pair entry" href="/admin?tab=Orders"><b>#{{ $order->id }} · {{ $order->kind }}</b><span>{{ $order->status }}</span>₹{{ number_format($order->total/100,2) }}</a>@empty<article>No orders have been placed yet.</article>@endforelse
@endif
@if(in_array('Inventory',$tabs))<h2>Stock alerts</h2>
@foreach($low as $v)<a class="pair entry" href="/admin?tab=Products&edit={{ $v->id }}">{{ $v->name }} · {{ $v->sku }}<b>{{ $v->stock-$v->reserved }} available</b></a>@endforeach
@endif
@elseif($tab==='Orders')
@if(App\Staff::can('sales.reply')) @include('draft') @endif
@include('orders',['staff'=>true])
@elseif(in_array($tab,['Catalogue','Inventory','Staff','Reports','Rules']))
@include('operations')
@elseif($tab==='Products')
<details @if($edit || $errors->any()) open @endif><summary>{{ $edit?'Edit '.$edit->sku:'+ Add product' }}</summary>
@php($meta=json_decode($edit->data??'{}'))
<form action="/admin/save" method="post" enctype="multipart/form-data">@csrf
<input type="hidden" name="id" value="{{ $edit->id??'' }}"><input type="hidden" name="version" value="{{ $edit->version??'' }}">
<div class="fields">
@foreach(['sku'=>'SKU (automatic)','part_number'=>'Manufacturer part number','model'=>'Model','revision'=>'Revision','name'=>'Product','brand'=>'Brand','manufacturer'=>'Manufacturer','option'=>'Variant','regular'=>'Regular price ₹','price'=>'Selling price ₹','stock'=>'On hand','threshold'=>'Low stock threshold','cap'=>'Purchase limit','gst'=>'GST %','hsn'=>'HSN'] as $key=>$label)
<label>{{ $label }}<input name="{{ $key }}" value="{{ old($key,($edit && in_array($key,['price','regular'])?$edit->$key/100:($edit->$key??$meta->$key??null))??(['cap'=>99,'gst'=>18,'threshold'=>3][$key]??'')) }}" @readonly($key==='sku') @required(!in_array($key,['sku','hsn','option','threshold','model','part_number','revision']))></label>
@endforeach
<label>MRP ₹ if applicable<input type="number" step=".01" name="mrp" value="{{ isset($edit->mrp)?$edit->mrp/100:'' }}"></label>
<label>Group with an existing SKU<select name="group_id"><option value="">Keep grouping</option>@foreach($variants as $candidate)<option value="{{ $candidate->id }}">{{ $candidate->sku }} · {{ $candidate->name }}</option>@endforeach</select></label>
<label>Category<select name="category">@foreach(App\Shop::CATEGORIES as $c)<option @selected(old('category',$edit->category??'')===$c)>{{ $c }}</option>@endforeach</select></label>
<label>Image<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
</div>
@php($parcel=json_decode($edit->parcel??'{}',true))
<details><summary>Shipping package · use complete PC packaging for a case used in a build</summary>
<select name="parcel[class]">@foreach(['STANDARD','BULKY_PART','FULL_PC'] as $class)<option @selected(($parcel['class']??'')===$class)>{{ $class }}</option>@endforeach</select>
<div class="fields">@foreach(['kg','length','width','height'] as $key)<label>{{ ucfirst($key) }} {{ $key==='kg'?'':'(cm)' }}<input name="parcel[{{ $key }}]" type="number" step=".01" value="{{ $parcel[$key]??'' }}"></label>@endforeach</div></details>
<label>Description<textarea name="description" required>{{ old('description',$meta->description??'') }}</textarea></label>
<label>Specifications · JSON<textarea name="specs" rows="6">{{ old('specs',json_encode($meta->specs??(object)[],JSON_PRETTY_PRINT)) }}</textarea></label>
<label><input type="checkbox" name="verify_specs"> Confirm specifications verified</label>
@if($edit)<details><summary>Previous revisions</summary>
@foreach(DB::table('variant_revisions')->where('variant_id',$edit->id)->latest('id')->limit(20)->get() as $revision)
<details><summary>{{ $revision->created_at }} UTC · Staff #{{ $revision->user_id }}</summary><textarea readonly rows="10">{{ json_encode(json_decode($revision->snapshot),JSON_PRETTY_PRINT) }}</textarea></details>
@endforeach</details>@endif
<label><input type="checkbox" name="published" @checked($edit->published??false)> Published</label>
<button>Save product</button> <a href="/admin?tab=Products">Cancel</a></form></details>
<input id="filter" placeholder="Filter by product, SKU or category" type="search" oninput="document.querySelectorAll('tbody tr').forEach(row=>row.hidden=!row.textContent.toLowerCase().includes(this.value.toLowerCase()))">
<article class="scroll"><table><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Reserved</th><th>Available</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($variants as $v)
<tr><td><b>{{ $v->name }}</b><br>{{ $v->sku }}</td><td>{{ $v->category }}</td><td>₹{{ number_format($v->price/100,2) }}</td><td>{{ $v->stock }}</td><td>{{ $v->reserved }}</td><td>{{ $v->stock-$v->reserved }} {{ $v->stock-$v->reserved<=$v->threshold?' · Low':'' }}</td><td>{{ $v->published?'Published':'Draft' }}</td><td><a href="/admin?tab=Products&edit={{ $v->id }}">Edit ↗</a></td></tr>
@endforeach
</tbody></table></article>
@elseif(in_array($tab,['Inbox','Quotes']))
@if($tab==='Quotes' && App\Staff::can('sales.reply')) @include('draft') @endif
@forelse($requests as $row)
@php($data=json_decode($row->details,true))
<article><small>{{ $row->created_at }} UTC · {{ $row->status }}</small><h2>{{ ucfirst($row->kind) }} #{{ $row->id }}</h2>
@foreach($data as $key=>$value)
@if($key==='parts')@foreach($value as $p)<div>{{ $p['sku'] }} · {{ $p['name'] }}</div>@endforeach
@elseif(is_scalar($value))<p><b>{{ ucfirst(str_replace('_',' ',$key)) }}</b> {{ $key==='total'?'₹'.number_format($value/100,2):$value }}</p>@endif
@endforeach
@if($row->reply)<p>{{ $row->reply }}</p>@endif
@if($row->kind==='Enquiry')
<form method="post" action="/admin/assign/{{ $row->id }}">@csrf<select name="assigned_to"><option value="">Unassigned</option>
@foreach(App\Models\User::where('admin',true)->whereIn('role',['owner','sales','admin'])->get() as $agent)<option value="{{ $agent->id }}" @selected($row->assigned_to===$agent->id)>{{ $agent->name }}</option>@endforeach
</select><button>Assign</button></form>@endif
@if($row->kind==='Support')
@include('thread',['ticket'=>$row,'staff'=>true])
@elseif(in_array($row->status,['open','revision requested']))
<form method="post" action="/admin/requests/{{ $row->id }}">@csrf
@if($row->kind==='quote')
@if(now()->lt($data['valid_until']))<button>Verify quotation</button>@else<p>Expired · request fresh pricing</p>@endif
@else<input name="reply" required placeholder="Resolution or account reply"><button>Resolve</button>@endif
</form>
@endif
</article>
@empty<article>No requests yet.</article>@endforelse
@include('pager',['pages'=>$requests])
@elseif($tab==='Promotions')
@include('bundles')
<details><summary>New standalone promotion</summary>
<form method="post" action="/admin/promotions">@csrf<div class="fields">
@foreach(['code'=>'Campaign code','percent'=>'Percentage off','minimum'=>'Minimum spend ₹','capacity'=>'Redemption limit','per_customer'=>'Uses per customer','ends'=>'Last day IST'] as $key=>$label)
<label>{{ $label }}<input name="{{ $key }}" type="{{ $key==='ends'?'date':($key==='code'?'text':'number') }}" required></label>
@endforeach</div>
<label><input type="checkbox" name="automatic"> Apply automatically</label> <button>Create</button></form></details>
@foreach(DB::table('promotions')->latest('id')->get() as $promo)
<article class="pair"><b>{{ $promo->code }} · {{ $promo->percent }}% off · {{ $promo->automatic?'Automatic':'Coupon' }}</b>
<span>{{ DB::table('orders')->where('promotion_id',$promo->id)->whereNull('restored_at')->count() }}/{{ $promo->capacity }} used</span>
<form method="post" action="/admin/promotions/{{ $promo->id }}">@csrf<button>{{ $promo->active?'Pause':'Enable' }}</button></form></article>
@endforeach
@elseif($tab==='Data')
@include('data')
@elseif($tab==='Recovery')
@foreach(DB::table('recoveries')->latest('id')->get() as $review)
<article><b>Case #{{ $review->id }} · Customer #{{ $review->user_id }} · {{ $review->status }}</b>
<p>Replacement email · {{ $review->replacement }}</p>
@if($review->status==='pending')
<form action="/admin/recovery/{{ $review->id }}" method="post">@csrf
<p>Recovery proof verified. Confirm ownership independently before approving.</p>
<input type="password" required name="password" placeholder="Your admin password">
<button name="decision" value="approved">Approve</button><button name="decision" value="rejected">Reject</button></form>
@endif</article>
@endforeach
@elseif($tab==='Settings')
<details><summary>Delivery zones & package rates</summary><p>List PIN prefixes in priority order. First matching class and prefix wins. Charges are GST inclusive in rupees. Set free_above to null to disable. The local flat rates apply only without rules and Shiprocket.</p>
<form action="/admin/freight" method="post">@csrf<textarea name="rules" rows="10" placeholder='[{"class":"STANDARD","prefix":"11","divisor":5000,"max_kg":5,"rate":0,"handling":0,"insurance":0,"gst":0,"free_above":null}]'>{{ json_encode(json_decode($prefs['freight_rules']??'[]'),JSON_PRETTY_PRINT) }}</textarea><button>Save rates</button></form></details>
<article><h2>Checkout and staff sessions</h2><form action="/admin/settings" method="post">@csrf
<label>Admin timeout in minutes<input type="number" min="10" max="60" required name="timeout" value="{{ $prefs['timeout']??30 }}"></label>
<label>Default low-stock threshold<input type="number" name="global_threshold" value="{{ $prefs['global_threshold']??3 }}"></label>
<label>Public remaining-stock threshold<input type="number" name="visible_threshold" value="{{ $prefs['visible_threshold']??10 }}"></label>
<p>Local freight per order. Leave blank to block unconfirmed delivery.</p>
@foreach(['parts_freight'=>'Standalone order','pc_freight'=>'Custom PC'] as $key=>$label)
<label>{{ $label }} ₹<input type="number" min="0" name="{{ $key }}" value="{{ isset($prefs[$key])?$prefs[$key]/100:'' }}"></label>
@endforeach
<button>Save settings</button></form></article>
@else
<?php
[$table,$columns]=match($tab){
'Customers'=>['users',['id','name','email','mobile','email_verified_at','mobile_verified_at']],
'Reviews'=>['reviews',['id','user_id','product','rating','body','approved']],
'Payments'=>['transactions',['order_id','reference','channel','amount','created_at']],
'Outbox'=>['messages',['recipient','subject','body','status','created_at']],
'Audit'=>['journal',['user_id','action','subject','details','created_at']]};
$rows=DB::table($table)->when($tab==='Customers',fn($q)=>$q->where('admin',false))->latest('id')->paginate(40)->withQueryString();
?>
<article class="scroll"><table><thead><tr>@foreach($columns as $c)<th>{{ ucfirst(str_replace('_',' ',$c)) }}</th>@endforeach</tr></thead><tbody>
@forelse($rows as $record)<tr>@foreach($columns as $c)<td>{{ $c==='amount'?'₹'.number_format($record->$c/100,2):$record->$c }}</td>@endforeach
@if($tab==='Outbox' && in_array($record->status,['failed','logged','sent']))<td><form method="post" action="/admin/retry/{{ $record->id }}">@csrf<button>Resend</button></form></td>@endif
@if($tab==='Reviews')<td><form method="post" action="/admin/reviews/{{ $record->id }}">@csrf<button>{{ $record->approved?'Hide':'Publish' }}</button></form></td>@endif</tr>
@empty<tr><td>No records yet.</td></tr>@endforelse
</tbody></table></article>@include('pager',['pages'=>$rows])
@endif
</main></div>
<dialog id="idle"><h2>Session expires in two minutes</h2><button id="extend">Extend session</button></dialog>
<script>
const idle=document.querySelector('#idle'),limit={{ session('timeout',30) }}*60000;
let tick=Date.now();
async function extend(){
 const res=await fetch('/admin/extend',{method:'POST',headers:{'X-CSRF-TOKEN':'{{ csrf_token() }}',Accept:'application/json'}});
 if(!res.ok||res.redirected){location.href='/account';return}
 tick=Date.now();idle.close()
}
document.querySelector('#extend').onclick=extend;
for(const event of ['pointerdown','keydown','wheel'])document.addEventListener(event,e=>{if(e.isTrusted&&Date.now()-tick>60000&&!idle.open)extend()});
setInterval(()=>{if(Date.now()-tick>=limit)location.reload();else if(Date.now()-tick>=limit-120000&&!idle.open)idle.showModal()},1000);
</script></body></html>
