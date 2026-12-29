@php
    $pickerProducts = $variants->where('published', true)->map(function ($v) {
        $data = json_decode($v->data);

        return ['id' => $v->id, 'name' => $v->name, 'sku' => $v->sku, 'category' => $v->category, 'price' => (int) $v->price, 'available' => max(0, $v->stock - $v->reserved), 'image' => $data->image ?? null, 'option' => $data->option ?? ''];
    })->values();
    $pickerCustomers = App\Models\User::where('role', 'customer')->latest('id')->limit(500)->get(['name', 'email']);
@endphp
<details class="card module draft" id="draft-picker" @if(session('share')) open @endif><summary>Prepare customer selection</summary>
@if(session('share'))
@php($share = session('share'))
@php($waText = 'Hi'.($share['label'] ? ' '.explode(' · ', $share['label'])[0] : '').', here is your '.($share['quote'] ? 'PC quotation' : 'selection').' from GENZPC. Open this private link, sign in or create an account, and it will appear in your account (valid 24 hours, works once): '.$share['url'])
<div class="share-box" role="status"><b>Private link ready</b>@if($share['label'])<small>For {{ $share['label'] }}</small>@endif
<div class="share-row"><input readonly value="{{ $share['url'] }}" aria-label="Private link" onclick="this.select()"><button type="button" class="small" onclick="navigator.clipboard.writeText(this.previousElementSibling.value).then(()=>{this.textContent='Copied';setTimeout(()=>this.textContent='Copy link',1800)})">Copy link</button>
<a class="btn wa" target="_blank" rel="noopener" href="https://wa.me/{{ $share['mobile'] ? '91'.$share['mobile'] : '' }}?text={{ rawurlencode($waText) }}">Open WhatsApp</a></div>
<small class="hint">The customer opens the link, signs in or creates an account, and the selection moves into their account. It cannot be reused by anyone else.</small></div>
@endif
<form method="post" action="/admin/draft" autocomplete="off">@csrf
<fieldset class="segment who"><legend>Customer</legend>
<label class="check"><input type="radio" name="audience" value="registered" checked> Registered customer</label>
<label class="check"><input type="radio" name="audience" value="link"> New customer (WhatsApp link)</label></fieldset>
<div class="draft-top">
<div class="who-registered"><label>Customer email<input type="email" name="email" required list="draft-customers" placeholder="Search customer by name or email" value="{{ old('email') }}"><small class="hint">Must be a registered customer account.</small></label></div>
<div class="who-link" hidden><div class="fields"><label>Name <small class="hint">(optional)</small><input name="name" maxlength="100" placeholder="e.g. Rahul"></label>
<label>WhatsApp number <small class="hint">(optional)</small><input name="mobile" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" placeholder="10-digit mobile"></label>
<label>Email <small class="hint">(optional, also emails the link)</small><input type="email" name="alt_email" placeholder="name@example.com"></label></div></div>
<datalist id="draft-customers">@foreach($pickerCustomers as $customer)<option value="{{ $customer->email }}">{{ $customer->name }}</option>@endforeach</datalist>
<fieldset class="segment"><legend>Send as</legend>
<label class="check"><input type="radio" name="type" value="parts" checked> Standalone order</label>
<label class="check"><input type="radio" name="type" value="build"> PC quotation</label></fieldset>
</div>
<div class="draft-grid">
<section class="draft-catalogue" aria-label="Products">
<div class="draft-filters">@include('admin-icon', ['name' => 'search', 'size' => 16])<input type="search" data-draft-search placeholder="Search {{ $pickerProducts->count() }} products by name, SKU or category" aria-label="Search products">
<select data-draft-category aria-label="Category"><option value="">All categories</option>@foreach($pickerProducts->pluck('category')->unique()->sort() as $category)<option>{{ $category }}</option>@endforeach</select></div>
<ul class="draft-results" data-draft-results></ul>
<p class="empty" data-draft-none hidden>No products match your search.</p>
</section>
<section class="draft-basket" aria-label="Selected products">
<div class="row"><h3>Selection</h3><button type="button" class="small plain" data-draft-clear>Clear all</button></div>
<ul class="draft-lines" data-draft-lines></ul>
<p class="empty" data-draft-empty>Add products from the list.</p>
<dl class="draft-total"><div><dt>Items</dt><dd data-draft-count>0</dd></div><div><dt>Total (incl. GST)</dt><dd data-draft-sum>₹0</dd></div></dl>
<p class="hint" data-draft-hint hidden>PC quotation needs exactly 8 components, one per slot.</p>
<button class="yellow" data-draft-send disabled>Send to customer account</button>
</section>
</div>
</form>
<script>
(() => {
  const root = document.querySelector('#draft-picker'), products = @json($pickerProducts), byId = new Map(products.map(p => [String(p.id), p]));
  const form = root.querySelector('form'), results = root.querySelector('[data-draft-results]'), lines = root.querySelector('[data-draft-lines]');
  const search = root.querySelector('[data-draft-search]'), category = root.querySelector('[data-draft-category]'), send = root.querySelector('[data-draft-send]');
  const picked = new Map(), rupees = paise => '₹' + Math.round(paise / 100).toLocaleString('en-IN');
  const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[c]));
  const type = () => form.querySelector('[name=type]:checked').value;
  const thumb = p => p.image ? '<img src="' + esc(p.image) + '" alt="">' : '<span class="noimg"></span>';
  function renderResults() {
    const term = search.value.trim().toLowerCase(), cat = category.value;
    const hits = products.filter(p => (!cat || p.category === cat) && (!term || (p.name + ' ' + p.sku + ' ' + p.category).toLowerCase().includes(term)));
    results.innerHTML = hits.slice(0, 60).map(p => {
      const have = picked.get(String(p.id)) || 0, out = p.available < 1;
      return '<li><span class="draft-thumb">' + thumb(p) + '</span><span class="draft-name">' + esc(p.name) + '<small>' + esc(p.sku) + ' · ' + esc(p.category) + '</small></span>'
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
    const build = type() === 'build';
    root.querySelector('[data-draft-hint]').hidden = !build;
    root.querySelector('[data-draft-hint]').textContent = 'PC quotation needs exactly 8 components, one per slot. Selected: ' + count + '/8.';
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
  root.addEventListener('click', e => {
    const el = e.target.closest('button'); if (!el) return;
    if (el.dataset.add) change(el.dataset.add, (picked.get(el.dataset.add) || 0) + 1);
    else if (el.dataset.step) { const [d, id] = el.dataset.step.split(':'); change(id, (picked.get(id) || 0) + +d); }
    else if (el.dataset.remove) change(el.dataset.remove, 0);
    else if ('draftClear' in el.dataset) { picked.clear(); renderBasket(); }
  });
  root.addEventListener('change', e => { if (e.target.dataset.qty) change(e.target.dataset.qty, +e.target.value); });
  form.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('[data-draft-search],[data-qty]')) e.preventDefault(); });
  search.addEventListener('input', renderResults); category.addEventListener('change', renderResults);
  form.querySelectorAll('[name=type]').forEach(r => r.addEventListener('change', renderBasket));
  form.querySelectorAll('[name=audience]').forEach(r => r.addEventListener('change', audience));
  form.addEventListener('submit', () => { if (form.elements.audience.value === 'link') { form.elements.alt_email.name = 'email'; form.elements.email.disabled = true; } });
  audience();
})();
</script>
</details>
