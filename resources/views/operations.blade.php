@if($tab==='Staff')
@php($team = App\Models\User::where('role', '!=', 'customer')->orderByRaw("role = 'owner' desc")->orderBy('name')->get())
@php($allPermissions = array_values(array_unique(array_merge(...array_values(App\Staff::DEFAULTS)))))
<article class="card">
<div class="card-head"><div><h2>Team</h2><p class="hint">New staff set up an authenticator on first sign-in. Owners can only be changed from the server.</p></div><span class="count">{{ $team->count() }}</span></div>
<div class="scroll"><table class="records"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Sign-in security</th><th></th></tr></thead><tbody>
@foreach($team as $member)
<tr><td data-heading="Name">{{ $member->name }}</td><td data-heading="Email">{{ $member->email }}</td>
<td data-heading="Role"><span class="badge {{ $member->admin ? 'blue' : 'orange' }}">{{ App\Staff::ROLES[$member->role] ?? 'Disabled' }}</span>@if($member->permissions)<small class="hint" style="display:block">Custom permissions</small>@endif</td>
<td data-heading="Sign-in security"><span class="badge {{ $member->mfa_secret ? 'green' : 'orange' }}">{{ $member->mfa_secret ? 'Authenticator on' : 'Awaiting set-up' }}</span></td>
<td>@if($member->role !== 'owner')<button type="button" class="small ghost" data-open="staff-drawer" data-fill="{{ json_encode(['title' => 'Change access · '.$member->name, 'email' => $member->email, 'role' => $member->admin ? $member->role : 'disabled', 'custom' => (bool) $member->permissions, 'permissions' => $member->permissions ?? []]) }}">@include('admin-icon', ['name' => 'edit', 'size' => 14]) Change access</button>@endif</td></tr>
@endforeach
</tbody></table></div></article>

<x-sheet id="staff-drawer" title="Add staff member" subtitle="Use an existing staff email to change their access, or a new email to invite someone." action="/admin/staff" submit="Save access">
<section class="sheet-section"><h3>Person</h3>
<label>Staff email<input name="email" type="email" required autocomplete="off"></label>
<div class="fields">
<label>Name <small class="hint">(new staff only)</small><input name="name" autocomplete="off"></label>
<label>Temporary password <small class="hint">(new staff only)</small><input name="initial" minlength="14" type="password" autocomplete="new-password"></label>
</div>
<label>Role<select name="role">@foreach(App\Staff::ROLES as $key => $name) @continue($key === 'owner') <option value="{{ $key }}">{{ $name }}</option>@endforeach<option value="disabled">Disable access</option></select></label>
</section>
<section class="sheet-section"><h3>Permissions <small>Leave off to use the role defaults</small></h3>
<label class="check"><input type="checkbox" name="custom"> Use only the permissions ticked below</label>
<div class="perm-grid">@foreach($allPermissions as $permission)<label><input type="checkbox" name="permissions[]" value="{{ $permission }}"> {{ $permission }}</label>@endforeach</div>
</section>
<section class="sheet-section"><h3>Confirm</h3>
<label>Your password<input name="password" type="password" required autocomplete="current-password"></label>
</section>
</x-sheet>

@elseif($tab==='Inventory')
<article class="card"><div class="tools">@include('admin-icon', ['name' => 'search'])<input type="search" data-filter="[data-inv-item]" placeholder="Search {{ $variants->count() }} items by SKU, product, brand or spec…" aria-label="Search inventory"></div>
<div class="scroll"><table class="records"><thead><tr><th>Product</th><th>On hand</th><th>Reserved</th><th>Available</th><th>Alert at</th><th></th></tr></thead><tbody>
@foreach($variants as $v)
@php($meta = json_decode($v->data, true) ?: [])
@php($image = $meta['image'] ?? null)
@php($specBlob = implode(' ', array_map(fn ($x) => is_array($x) ? implode(' ', $x) : (string) $x, $meta['specs'] ?? [])))
@php($isLow = $low->contains('id', $v->id))
<tr data-inv-item data-search="{{ strtolower($v->sku.' '.$v->name.' '.$v->brand.' '.$v->category.' '.($meta['option'] ?? '').' '.$specBlob) }}"><td data-heading="Product"><div class="product">@if($image)<img src="{{ $image }}" loading="lazy" alt="">@endif<span>{{ $v->name }}<small>{{ $v->brand }} · {{ $v->sku }}</small></span></div></td>
<td data-heading="On hand">{{ $v->stock }}</td><td data-heading="Reserved">{{ $v->reserved }}</td>
<td data-heading="Available"><span class="badge {{ $isLow ? 'red' : 'green' }}">{{ $v->stock - $v->reserved }}{{ $isLow ? ' · Low' : '' }}</span></td>
<td data-heading="Alert at">{{ $v->threshold < 0 ? 'Default' : $v->threshold }}</td>
<td><button type="button" class="small ghost" data-open="stock-drawer" data-fill="{{ json_encode(['action' => '/admin/stock/'.$v->id, 'title' => 'Adjust stock', 'name' => $v->name, 'sku' => $v->sku, 'image' => $image, 'version' => $v->version, 'stock' => $v->stock, 'reserved' => $v->reserved, 'available' => $v->stock - $v->reserved, 'threshold' => $v->threshold < 0 ? '' : $v->threshold]) }}">@include('admin-icon', ['name' => 'edit', 'size' => 14]) Adjust</button></td></tr>
@endforeach
</tbody></table><p class="empty" data-filter-empty="[data-inv-item]" hidden>No matching inventory items.</p></div></article>

<x-sheet id="stock-drawer" title="Adjust stock" subtitle="Record a physical count or correction. Stock can't go below what customers have reserved." action="/admin/stock/0" submit="Save adjustment">
<div class="sheet-summary"><img data-src="image" alt=""><span><b data-text="name"></b><small data-text="sku"></small></span></div>
<div class="sheet-stats"><div><small>On hand</small><b data-text="stock"></b></div><div><small>Reserved</small><b data-text="reserved"></b></div><div><small>Available</small><b data-text="available"></b></div></div>
<input type="hidden" name="version">
<label>New physical count<input type="number" name="stock" data-min="reserved" min="0" required></label>
<label>Low stock alert at<input type="number" name="threshold" min="0" placeholder="Use the shop default"></label>
<label>Reason<input name="reason" required maxlength="160" placeholder="e.g. Monthly count, damaged unit, supplier delivery"></label>
</x-sheet>

@elseif($tab==='Catalogue')
<article class="card"><div class="tools">@include('admin-icon', ['name' => 'search'])<input type="search" data-filter="[data-cat-item]" placeholder="Search {{ $variants->count() }} items by SKU, product, brand or spec…" aria-label="Search catalogue"></div>
<div class="scroll"><table class="records"><thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Availability</th><th></th></tr></thead><tbody>
@foreach($variants as $v)
@php($meta = json_decode($v->data, true) ?: [])
@php($specBlob = implode(' ', array_map(fn ($x) => is_array($x) ? implode(' ', $x) : (string) $x, $meta['specs'] ?? [])))
<tr data-cat-item data-search="{{ strtolower($v->sku.' '.$v->name.' '.$v->category.' '.$v->brand.' '.($meta['option'] ?? '').' '.$specBlob) }}"><td data-heading="Product"><div class="product">@if(! empty($meta['image']))<img src="{{ $meta['image'] }}" loading="lazy" alt="">@endif<span>{{ $v->name }}<small>{{ $v->brand }} · {{ $v->sku }}</small></span></div></td>
<td data-heading="Category">{{ $v->category }}</td><td data-heading="Price">₹{{ number_format($v->price / 100, 2) }}</td>
<td data-heading="Availability"><span class="badge {{ $v->stock > $v->reserved ? 'green' : 'red' }}">{{ $v->stock > $v->reserved ? 'In stock' : 'Out of stock' }}</span></td>
<td><button type="button" class="small ghost" data-open="specs-drawer" data-fill="{{ json_encode(['title' => $v->name, 'subtitle' => $v->brand.' · '.$v->sku.' · '.$v->category, 'image' => $meta['image'] ?? null, 'description' => $meta['description'] ?? '', 'specs' => $meta['specs'] ?? []]) }}">@include('admin-icon', ['name' => 'eye', 'size' => 14]) Specs</button></td></tr>
@endforeach
</tbody></table><p class="empty" data-filter-empty="[data-cat-item]" hidden>No matching catalogue items.</p></div></article>

<x-sheet id="specs-drawer" title="Specifications" subtitle=" ">
<div class="sheet-summary"><img data-src="image" alt=""><span><small data-text="description"></small></span></div>
<table class="spec-table"><tbody data-rows="specs"></tbody></table>
</x-sheet>

@elseif($tab==='Reports')
@include('reports')
@elseif($tab==='Rules')
@include('rules')
@endif
