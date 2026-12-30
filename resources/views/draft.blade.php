@php
    $pickerProducts = $variants->where('published', true)->map(function ($v) {
        $data = json_decode($v->data, true) ?: [];

        return [
            'id' => $v->id,
            'name' => $v->name,
            'brand' => $v->brand,
            'sku' => $v->sku,
            'model' => $v->model,
            'category' => $v->category,
            'price' => (int) $v->price,
            'available' => max(0, $v->stock - $v->reserved),
            'purchasable' => $v->stock > $v->reserved,
            'image' => $data['image'] ?? null,
            'option' => $data['option'] ?? '',
            'specs' => $data['specs'] ?? [],
        ];
    })->values();
    $pickerCustomers = App\Models\User::where('role', 'customer')->latest('id')->limit(500)->get(['name', 'email']);
@endphp
<div id="draft-picker">
@if(session('share'))
@php($share = session('share'))
@php($waText = 'Hi'.($share['label'] ? ' '.explode(' · ', $share['label'])[0] : '').', here is your '.($share['quote'] ? 'PC quotation' : 'order').' from GENZPC. Open this private link, sign in or create an account, and it will appear in your account (valid 24 hours, works once): '.$share['url'])
<div class="share-box" role="status"><b>Private link ready</b>@if($share['label'])<small>For {{ $share['label'] }}</small>@endif
<div class="share-row"><input readonly value="{{ $share['url'] }}" aria-label="Private link" onclick="this.select()"><button type="button" class="small" onclick="navigator.clipboard.writeText(this.previousElementSibling.value).then(()=>{this.textContent='Copied';setTimeout(()=>this.textContent='Copy link',1800)})">Copy link</button>
<a class="btn wa" target="_blank" rel="noopener" href="https://wa.me/{{ $share['mobile'] ? '91'.$share['mobile'] : '' }}?text={{ rawurlencode($waText) }}">Open WhatsApp</a>@if(!empty($share['quote_id']))<a class="btn small" href="/admin/quotes/{{ $share['quote_id'] }}/pdf">Download PDF</a><a class="btn small" target="_blank" rel="noopener" href="/admin/quotes/{{ $share['quote_id'] }}/print?autoprint=1">Print</a>@endif</div>
<small class="hint">The customer opens the link, signs in or creates an account, and the order moves into their account. It cannot be reused by anyone else.</small></div>
@endif
<section class="card draft-cta"><div><h2>Taking an order by phone or WhatsApp?</h2>
<p>Choose the products for a customer and send them to review and pay from their own account. Nothing is charged and no stock is held until they check out.</p></div>
<button type="button" class="yellow" data-draft-open>@include('admin-icon', ['name' => 'plus', 'size' => 16]) Create order for customer</button></section>

<dialog class="draft-modal" aria-labelledby="draft-title">
<form method="post" action="/admin/draft" autocomplete="off">@csrf
<div class="draft-head"><div><h2 id="draft-title">Create order for a customer</h2><p>Pick the products, then send them to the customer. They review current prices and pay from their account.</p></div>
<button type="button" class="plain" data-draft-close aria-label="Close">@include('admin-icon', ['name' => 'close', 'size' => 20])</button></div>

<div class="draft-body">
<section class="draft-step"><h3><span>1</span> Who is it for?</h3>
<fieldset class="segment who"><legend class="sr">Customer type</legend>
<label class="check"><input type="radio" name="audience" value="registered" checked> Already has an account</label>
<label class="check"><input type="radio" name="audience" value="link"> New customer (send by WhatsApp link)</label></fieldset>
<div class="who-registered"><label>Customer email<input type="email" name="email" required list="draft-customers" placeholder="Start typing a name or email" value="{{ old('email') }}"></label>
<small class="hint">Pick from the list of registered customers.</small></div>
<div class="who-link" hidden><div class="fields"><label>Name <small class="hint">(optional)</small><input name="name" maxlength="100" placeholder="e.g. Rahul"></label>
<label>WhatsApp number <small class="hint">(optional)</small><input name="mobile" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" placeholder="10-digit mobile"></label>
<label>Email <small class="hint">(optional, also emails the link)</small><input type="email" name="alt_email" placeholder="name@example.com"></label></div>
<small class="hint">You get a private link to paste into WhatsApp. It works once, for 24 hours.</small></div>
<datalist id="draft-customers">@foreach($pickerCustomers as $customer)<option value="{{ $customer->email }}">{{ $customer->name }}</option>@endforeach</datalist>
</section>

<div class="draft-grid">
<section class="draft-catalogue draft-step" aria-label="Products"><h3><span>2</span> Choose products</h3>
<div class="draft-filters">@include('admin-icon', ['name' => 'search', 'size' => 16])<input type="search" data-draft-search placeholder="Search {{ $pickerProducts->count() }} products by name, SKU or category" aria-label="Search products">
<select data-draft-category aria-label="Category"><option value="">All categories</option>@foreach($pickerProducts->pluck('category')->unique()->sort() as $category)<option>{{ $category }}</option>@endforeach</select></div>
<ul class="draft-results" data-draft-results></ul>
<p class="empty" data-draft-none hidden>No products match your search.</p>
</section>
<section class="draft-basket draft-step" aria-label="Selected products"><h3><span>3</span> Review</h3>
<fieldset class="segment kind"><legend class="sr">Send as</legend>
<label class="check"><input type="radio" name="type" value="parts" checked> Parts order</label>
<label class="check"><input type="radio" name="type" value="build"> PC build quotation</label></fieldset>
<div class="draft-basket-head"><b>Selected products</b><button type="button" class="small plain" data-draft-clear>Clear all</button></div>
<ul class="draft-lines" data-draft-lines></ul>
<p class="empty" data-draft-empty>Nothing selected yet. Add products from the list.</p>
<p class="hint" data-draft-hint hidden></p>
</section>
</div>
</div>

<div class="draft-foot"><div class="draft-sum"><span><b data-draft-count>0</b> items</span><span>Total <b data-draft-sum>₹0</b> <small>incl. GST</small></span></div>
<div class="draft-foot-actions"><button type="button" data-draft-close>Cancel</button><button class="yellow" data-draft-send disabled>Send to customer account</button></div></div>
</form>
</dialog>

<script>
(() => {
  const root = document.querySelector('#draft-picker'), dialog = root.querySelector('dialog'), products = @json($pickerProducts), byId = new Map(products.map(p => [String(p.id), p]));
  const form = dialog.querySelector('form'), results = root.querySelector('[data-draft-results]'), lines = root.querySelector('[data-draft-lines]');
  const search = root.querySelector('[data-draft-search]'), category = root.querySelector('[data-draft-category]'), send = root.querySelector('[data-draft-send]');
  const picked = new Map(), rupees = paise => '₹' + Math.round(paise / 100).toLocaleString('en-IN');
  const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
  const type = () => form.querySelector('[name=type]:checked').value;
  const thumb = p => p.image ? '<img src="' + esc(p.image) + '" alt="">' : '<span class="noimg"></span>';
  root.querySelectorAll('[data-draft-open]').forEach(b => b.addEventListener('click', () => { dialog.showModal(); (form.elements.audience.value === 'link' ? form.elements.name : form.elements.email).focus(); }));
  dialog.querySelectorAll('[data-draft-close]').forEach(b => b.addEventListener('click', () => dialog.close()));
  dialog.addEventListener('click', e => { if (e.target === dialog) dialog.close(); });
  function renderResults() {
    const term = search.value.trim(), cat = category.value;
    let pool = cat ? products.filter(p => p.category === cat) : products;
    const hits = term && window.GenZSearch
      ? window.GenZSearch.search(pool, term)
      : (term ? pool.filter(p => (p.name + ' ' + p.sku + ' ' + p.category).toLowerCase().includes(term.toLowerCase())) : pool);
    results.innerHTML = hits.slice(0, 60).map(p => {
      const have = picked.get(String(p.id)) || 0, out = p.available < 1;
      const nm = term && window.GenZSearch ? window.GenZSearch.highlight(esc(p.name), term) : esc(p.name);
      const sub = [p.brand, p.sku, p.option || p.category].filter(Boolean).join(' · ');
      const subHtml = term && window.GenZSearch ? window.GenZSearch.highlight(esc(sub), term) : esc(sub);
      return '<li><span class="draft-thumb">' + thumb(p) + '</span><span class="draft-name">' + nm + '<small>' + subHtml + '</small></span>'
        + '<span class="draft-price">' + rupees(p.price) + '<small class="' + (out ? 'bad' : '') + '">' + (out ? 'Out of stock' : p.available + ' available') + '</small></span>'
        + '<button type="button" class="small" data-add="' + p.id + '"' + (out || have >= Math.min(99, p.available) ? ' disabled' : '') + '>' + (have ? 'Add more' : 'Add') + '</button></li>';
    }).join('');
    root.querySelector('[data-draft-none]').hidden = hits.length > 0;
    if (hits.length > 60) results.insertAdjacentHTML('beforeend', '<li class="more">Showing 60 of ' + hits.length + '. Refine your search to narrow the list.</li>');
  }
  function renderBasket() {
    let count = 0, sum = 0;
    lines.innerHTML = [...picked].map(([id, qty]) => {
      const p = byId.get(id); count += qty; sum += qty * p.price;
      return '<li><span class="draft-thumb">' + thumb(p) + '</span><span class="draft-name">' + esc(p.name) + '<small>' + esc(p.sku) + ' · ' + rupees(p.price) + ' each</small></span>'
        + '<span class="stepper"><button type="button" data-step="-1:' + id + '" aria-label="Decrease">−</button><input type="number" name="items[' + id + ']" value="' + qty + '" min="1" max="' + Math.min(99, p.available) + '" data-qty="' + id + '" aria-label="Quantity"><button type="button" data-step="1:' + id + '" aria-label="Increase">+</button></span>'
        + '<span class="draft-line-total">' + rupees(qty * p.price) + '</span><button type="button" class="plain" data-remove="' + id + '" aria-label="Remove">✕</button></li>';
    }).join('');
    root.querySelector('[data-draft-empty]').hidden = picked.size > 0;
    root.querySelector('[data-draft-count]').textContent = count;
    root.querySelector('[data-draft-sum]').textContent = rupees(sum);
    const build = type() === 'build', hint = root.querySelector('[data-draft-hint]');
    hint.hidden = false;
    hint.textContent = build ? 'A PC quotation needs exactly 8 components, one per slot. Selected: ' + count + '/8.' : 'The customer can still change quantities before paying.';
    send.disabled = !picked.size || (build && count !== 8);
    send.textContent = form.elements.audience.value === 'link' ? 'Create private link' : 'Send to customer account';
    renderResults();
  }
  function audience() {
    const link = form.elements.audience.value === 'link', email = form.elements.email, alt = form.elements.alt_email;
    root.querySelector('.who-registered').hidden = link; root.querySelector('.who-link').hidden = !link;
    email.disabled = link; email.required = !link; alt.disabled = !link;
    renderBasket();
  }
  function change(id, qty) {
    const p = byId.get(id), max = Math.min(99, p.available);
    qty = Math.max(0, Math.min(max, qty | 0));
    qty ? picked.set(id, qty) : picked.delete(id);
    renderBasket();
  }
  dialog.addEventListener('click', e => {
    const el = e.target.closest('button'); if (!el) return;
    if (el.dataset.add) change(el.dataset.add, (picked.get(el.dataset.add) || 0) + 1);
    else if (el.dataset.step) { const [d, id] = el.dataset.step.split(':'); change(id, (picked.get(id) || 0) + +d); }
    else if (el.dataset.remove) change(el.dataset.remove, 0);
    else if ('draftClear' in el.dataset) { picked.clear(); renderBasket(); }
  });
  dialog.addEventListener('change', e => { if (e.target.dataset.qty) change(e.target.dataset.qty, +e.target.value); });
  form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('[data-draft-search],[data-qty]')) e.preventDefault(); });
  search.addEventListener('input', renderResults);
  search.addEventListener('keydown', e => { if (e.key === 'Escape' && search.value) { e.preventDefault(); e.stopPropagation(); search.value = ''; renderResults(); } });
  category.addEventListener('change', renderResults);
  form.querySelectorAll('[name=type]').forEach(r => r.addEventListener('change', renderBasket));
  form.querySelectorAll('[name=audience]').forEach(r => r.addEventListener('change', audience));
  form.addEventListener('submit', () => { if (form.elements.audience.value === 'link') { form.elements.alt_email.name = 'email'; form.elements.email.disabled = true; } });
  audience();
})();
</script>
</div>
