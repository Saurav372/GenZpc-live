@php($offers = App\Promotions::offers())
@php($bundles = DB::table('bundles')->latest('id')->get())
<article class="card">
<div class="card-head"><div><h2>Bundles</h2><p class="hint">Fixed-price or discounted sets of two or more products.</p></div><span class="count">{{ $bundles->count() }}</span></div>
<div class="scroll"><table class="records"><thead><tr><th>Bundle</th><th>Runs</th><th>Offer</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($bundles as $bundle)
<tr><td data-heading="Bundle">#{{ $bundle->id }} · {{ $bundle->name }}</td><td data-heading="Runs">{{ $bundle->starts }} – {{ $bundle->ends }}</td>
<td data-heading="Offer">@if(isset($offers[$bundle->id]))₹{{ number_format($offers[$bundle->id]['price'] / 100, 2) }}@elseif($bundle->enabled)<span class="hint">Outside dates or needs pricing review</span>@else—@endif</td>
<td data-heading="Status"><span class="badge {{ ! $bundle->enabled ? 'orange' : (isset($offers[$bundle->id]) && $offers[$bundle->id]['available'] ? 'green' : 'red') }}">{{ ! $bundle->enabled ? 'Disabled' : (isset($offers[$bundle->id]) ? ($offers[$bundle->id]['available'] ? 'Available' : 'Out of stock') : 'Inactive') }}</span></td>
<td><form method="post" action="/admin/bundles">@csrf<button class="small" name="id" value="{{ $bundle->id }}">{{ $bundle->enabled ? 'Disable' : 'Enable' }}</button></form></td></tr>
@empty<tr><td colspan="5" class="empty">No bundles yet. Use “New bundle” to create one.</td></tr>@endforelse
</tbody></table></div></article>

@php($bundleProducts = $variants->where('published', true))
<x-sheet id="bundle-modal" kind="modal" title="New bundle" subtitle="Choose at least two products and how the bundle is priced. Stock comes from the components." action="/admin/bundles" submit="Create bundle" data-trim-empty>
<section class="sheet-section"><h3>Offer</h3>
<div class="fields">
<label>Bundle name<input name="name" required maxlength="120"></label>
<label>Short description<input name="description" required maxlength="1000"></label>
<label>Limit per purchase<input type="number" min="1" max="99" name="cap" value="1" required></label>
<label>Starts<input type="date" name="starts" required></label>
<label>Ends<input type="date" name="ends" required></label>
</div>
<div class="segment-radios"><label><input type="radio" name="method" value="fixed" checked> Fixed price ₹</label><label><input type="radio" name="method" value="percent"> Percentage off</label><label><input type="radio" name="method" value="flat"> Flat discount ₹</label></div>
<label>Value <small class="hint">(price in ₹, or % off)</small><input type="number" min="1" name="amount" required></label>
</section>
<section class="sheet-section"><h3>Components <small>Enter a quantity for each product in the bundle</small></h3>
<label class="query-row"><input type="search" data-filter="#bundle-modal .pick-list li" placeholder="Search {{ $bundleProducts->count() }} products by name, brand, SKU or spec…" aria-label="Search products"></label>
<ul class="pick-list">
@foreach($bundleProducts as $v)
@php($bMeta = json_decode($v->data ?? '{}', true) ?: [])
@php($bSpecs = implode(' ', array_map(fn ($x) => is_array($x) ? implode(' ', $x) : (string) $x, $bMeta['specs'] ?? [])))
<li data-search="{{ strtolower($v->name.' '.$v->brand.' '.$v->sku.' '.$v->category.' '.($bMeta['option'] ?? '').' '.$bSpecs) }}"><span>{{ $v->name }}<small>{{ $v->brand }} · {{ $v->sku }} · {{ $v->category }}</small></span><b>₹{{ number_format($v->price / 100) }}</b><input type="number" min="0" max="99" name="items[{{ $v->id }}]" placeholder="0" aria-label="Quantity of {{ $v->name }}"></li>
@endforeach
</ul>
</section>
</x-sheet>
