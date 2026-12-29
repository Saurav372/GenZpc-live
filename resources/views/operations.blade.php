@if($tab==='Staff')
<article><h2>Staff access</h2><p>Use an existing staff email to change access. New staff enrol an authenticator on first sign-in.</p>
<form action="/admin/staff" method="post">@csrf
<div class="fields"><label>Staff email<input name="email" type="email" required></label><label>New staff name<input name="name"></label><label>Temporary password<input name="initial" minlength="14" type="password" autocomplete="new-password"></label>
<label>Role<select name="role">@foreach(App\Staff::ROLES as $key=>$name) @continue($key==='owner') <option value="{{ $key }}">{{ $name }}</option>@endforeach<option value="disabled">Disable access</option></select></label></div>
<details><summary>Override permissions</summary><label><input type="checkbox" name="custom"> Use only selected permissions</label>
<div class="fields">@foreach(array_unique(array_merge(...array_values(App\Staff::DEFAULTS))) as $p)
<label><input type="checkbox" name="permissions[]" value="{{ $p }}"> {{ $p }}</label>
@endforeach</div></details>
<label>Confirm your password<input name="password" type="password" required autocomplete="current-password"></label><button>Save access</button>
</form></article>
@foreach(App\Models\User::where('role','!=','customer')->get() as $staff)
<article><b>{{ $staff->name }} · {{ $staff->email }}</b> · {{ App\Staff::ROLES[$staff->role]??'Disabled' }} · {{ $staff->mfa_secret?'MFA enabled':'Awaiting enrolment' }}
@if($staff->permissions)<p>{{ implode(', ',$staff->permissions) }}</p>@endif</article>
@endforeach
@elseif($tab==='Inventory')
<article class="card"><div class="tools">@include('admin-icon', ['name' => 'search'])<input type="search" placeholder="Search {{ $variants->count() }} items by SKU or product name" aria-label="Search inventory" oninput="const t=this.value.trim().toLowerCase();document.querySelectorAll('[data-inv-item]').forEach(d=>d.hidden=t&&!d.dataset.invItem.includes(t))"></div></article>
@foreach($variants as $v)
<details data-inv-item="{{ strtolower($v->sku.' '.$v->name.' '.$v->category) }}"><summary>{{ $v->sku }} · {{ $v->name }} · {{ $v->stock-$v->reserved }} available {{ $low->contains('id',$v->id)?' · Low stock':'' }}</summary>
<form method="post" action="/admin/stock/{{ $v->id }}">@csrf<input type="hidden" name="version" value="{{ $v->version }}">
<div class="fields"><label>Physical inventory<input type="number" name="stock" min="{{ $v->reserved }}" required value="{{ $v->stock }}"></label>
<label>Alert level<input type="number" name="threshold" min="0" value="{{ $v->threshold<0?'':$v->threshold }}" placeholder="Use global default"></label>
<label>Reason<input name="reason" required></label></div><button>Adjust inventory</button></form></details>
@endforeach
@elseif($tab==='Catalogue')
<article class="card"><div class="tools">@include('admin-icon', ['name' => 'search'])<input type="search" placeholder="Search {{ $variants->count() }} items by SKU, product name or category" aria-label="Search catalogue" oninput="const t=this.value.trim().toLowerCase();document.querySelectorAll('[data-cat-item]').forEach(d=>d.hidden=t&&!d.dataset.catItem.includes(t))"></div></article>
@foreach($variants as $v)
<details data-cat-item="{{ strtolower($v->sku.' '.$v->name.' '.$v->category) }}"><summary>{{ $v->sku }} · {{ $v->name }} · ₹{{ number_format($v->price/100,2) }} · {{ $v->stock>$v->reserved?'In stock':'Out of stock' }}</summary>
@foreach(json_decode($v->data,true)['specs'] as $key=>$value)<p>{{ $key }} · {{ is_array($value)?implode(', ',$value):$value }}</p>@endforeach
</details>
@endforeach
@elseif($tab==='Reports')
@include('reports')
@elseif($tab==='Rules')
@include('rules')
@endif
