<details><summary>Prepare customer selection</summary>
<form method="post" action="/admin/draft">@csrf
<input type="email" name="email" required placeholder="Customer email">
<select name="type"><option value="parts">Standalone order for customer checkout</option><option value="build">Sales-verified PC quotation</option></select>
<div class="fields">@foreach($variants as $v) @continue(!$v->published)
<label>{{ $v->name }} · {{ $v->sku }}<input type="number" name="items[{{ $v->id }}]" min="0" max="99" placeholder="0"></label>
@endforeach</div><button>Send to customer account</button>
</form></details>
