<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $tab }} · GENZPC Admin</title>
<link rel="stylesheet" href="/panel/admin.css"><link rel="stylesheet" href="/desk.css"></head>
<body>
@php($sales=auth()->user()->role==='sales')
@php($low=$variants->filter(fn($v)=>$v->stock-$v->reserved<=$v->threshold))
@php($prefs=DB::table('preferences')->pluck('value','name'))
<aside><a class="logo" href="/admin"><img src="/panel/assets/logo.svg" alt="GENZPC"></a><nav>
@foreach($tabs as $name)
@continue($sales && !in_array($name,['Dashboard','Quotes','Inbox']))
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
@continue($sales && !in_array($name,['Quotes','Inbox']))
<a href="/admin?tab={{ $name }}"><small>{{ ['Inventory'=>'Low stock','Payments'=>'Net collections','Quotes'=>'Quotes awaiting sales','Inbox'=>'Open requests'][$name]??$name }}</small><strong>{{ $value }}</strong></a>
@endforeach
</div>
@if(!$sales)
<h2>Recent orders</h2>
@forelse($orders->take(5) as $order)<a class="pair entry" href="/admin?tab=Orders"><b>#{{ $order->id }} · {{ $order->kind }}</b><span>{{ $order->status }}</span>₹{{ number_format($order->total/100,2) }}</a>@empty<article>No orders have been placed yet.</article>@endforelse
<h2>Stock alerts</h2>
@foreach($low as $v)<a class="pair entry" href="/admin?tab=Products&edit={{ $v->id }}">{{ $v->name }} · {{ $v->sku }}<b>{{ $v->stock-$v->reserved }} available</b></a>@endforeach
@endif
@elseif($tab==='Orders')
@include('orders',['staff'=>true])
@elseif(in_array($tab,['Products','Inventory']))
<details @if($edit || $errors->any()) open @endif><summary>{{ $edit?'Edit '.$edit->sku:'+ Add product' }}</summary>
@php($meta=json_decode($edit->data??'{}'))
<form action="/admin/save" method="post" enctype="multipart/form-data">@csrf
<input type="hidden" name="id" value="{{ $edit->id??'' }}"><input type="hidden" name="version" value="{{ $edit->version??'' }}">
<div class="fields">
@foreach(['sku'=>'SKU','name'=>'Product','brand'=>'Brand','manufacturer'=>'Manufacturer','option'=>'Variant','regular'=>'Regular price ₹','price'=>'Selling price ₹','stock'=>'On hand','threshold'=>'Low stock threshold','cap'=>'Purchase limit','gst'=>'GST %','hsn'=>'HSN'] as $key=>$label)
<label>{{ $label }}<input name="{{ $key }}" value="{{ old($key,($edit && in_array($key,['price','regular'])?$edit->$key/100:($edit->$key??$meta->$key??null))??(['cap'=>99,'gst'=>18,'threshold'=>3][$key]??'')) }}" @readonly($edit && $key==='sku') @required(!in_array($key,['hsn','option']))></label>
@endforeach
<label>Category<select name="category">@foreach(App\Shop::CATEGORIES as $c)<option @selected(old('category',$edit->category??'')===$c)>{{ $c }}</option>@endforeach</select></label>
<label>Image<input type="file" name="image" accept="image/png,image/jpeg,image/webp"></label>
</div>
<label>Description<textarea name="description" required>{{ old('description',$meta->description??'') }}</textarea></label>
<label>Specifications · JSON<textarea name="specs" rows="6">{{ old('specs',json_encode($meta->specs??(object)[],JSON_PRETTY_PRINT)) }}</textarea></label>
<label><input type="checkbox" name="published" @checked($edit->published??false)> Published</label>
<button>Save product</button> <a href="/admin?tab=Products">Cancel</a></form></details>
<input id="filter" placeholder="Filter by product, SKU or category" type="search" oninput="document.querySelectorAll('tbody tr').forEach(row=>row.hidden=!row.textContent.toLowerCase().includes(this.value.toLowerCase()))">
<article class="scroll"><table><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Reserved</th><th>Available</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($variants as $v)
<tr><td><b>{{ $v->name }}</b><br>{{ $v->sku }}</td><td>{{ $v->category }}</td><td>₹{{ number_format($v->price/100,2) }}</td><td>{{ $v->stock }}</td><td>{{ $v->reserved }}</td><td>{{ $v->stock-$v->reserved }} {{ $v->stock-$v->reserved<=$v->threshold?' · Low':'' }}</td><td>{{ $v->published?'Published':'Draft' }}</td><td><a href="/admin?tab=Products&edit={{ $v->id }}">Edit ↗</a></td></tr>
@endforeach
</tbody></table></article>
@elseif(in_array($tab,['Inbox','Quotes']))
@forelse($requests as $row)
@php($data=json_decode($row->details,true))
<article><small>{{ $row->created_at }} UTC · {{ $row->status }}</small><h2>{{ ucfirst($row->kind) }} #{{ $row->id }}</h2>
@foreach($data as $key=>$value)
@if($key==='parts')@foreach($value as $p)<div>{{ $p['sku'] }} · {{ $p['name'] }}</div>@endforeach
@elseif(is_scalar($value))<p><b>{{ ucfirst(str_replace('_',' ',$key)) }}</b> {{ $key==='total'?'₹'.number_format($value/100,2):$value }}</p>@endif
@endforeach
@if($row->reply)<p>{{ $row->reply }}</p>@endif
@if(in_array($row->status,['open','revision requested']))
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
@elseif($tab==='Settings')
<article><h2>Checkout and staff sessions</h2><form action="/admin/settings" method="post">@csrf
<label>Admin timeout in minutes<input type="number" min="10" max="60" required name="timeout" value="{{ $prefs['timeout']??30 }}"></label>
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
