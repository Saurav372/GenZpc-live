<details><summary>Promotional bundles</summary>
<form method="post" action="/admin/bundles">@csrf
<div class="fields">
<label>Bundle name<input name="name" required></label>
<label>Description<input name="description" required></label>
<label>Pricing<select name="method"><option value="fixed">Fixed price ₹</option><option value="percent">Percentage off</option><option value="flat">Flat discount ₹</option></select></label>
<label>Value<input type="number" min="1" name="amount" required></label>
<label>Limit per purchase<input type="number" min="1" max="99" name="cap" value="1"></label>
<label>Starts<input type="date" name="starts" required></label><label>Ends<input type="date" name="ends" required></label>
</div>
<h3>Component quantities</h3>
<div class="fields">@foreach($variants as $v)@continue(!$v->published)
<label>{{ $v->name }} · {{ $v->sku }}<input type="number" min="0" max="99" name="items[{{ $v->id }}]" placeholder="0"></label>
@endforeach</div><button>Create bundle</button></form></details>
@php($offers=App\Promotions::offers())
@foreach(DB::table('bundles')->get() as $bundle)
<article class="pair"><b>#{{ $bundle->id }} · {{ $bundle->name }}</b>
<span>{{ $bundle->starts }} – {{ $bundle->ends }}</span>
@if(isset($offers[$bundle->id]))<span>₹{{ number_format($offers[$bundle->id]['price']/100,2) }} · {{ $offers[$bundle->id]['available']?'Available':'Out of stock' }}</span>
@elseif($bundle->enabled)<span>Outside dates or pricing needs review</span>@endif
<form method="post" action="/admin/bundles">@csrf<button name="id" value="{{ $bundle->id }}">{{ $bundle->enabled?'Disable':'Enable' }}</button></form></article>
@endforeach
