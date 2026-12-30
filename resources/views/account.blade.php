@include('customer-header')
@guest
<h1>Your account</h1>

<section>
@foreach([false,true] as $new)
<form method="post" action="/account">@csrf
<h2>{{ $new?'Create account':'Sign in' }}</h2>
@if($new)<label>Name<input name="name" required></label>@endif
<label>Email<input name="email" type="email" required></label>
<label>Password<input name="password" type="password" autocomplete="{{ $new?'new-password':'current-password' }}" required minlength="10"></label>
<button @if($new) name="register" value="1" @endif>{{ $new?'Create account':'Sign in' }}</button>
</form>
@endforeach
</section>
<details><summary>Sign in with a verified mobile number</summary><form action="/login/mobile" method="post">@csrf
<label>Registered mobile<input type="tel" name="mobile" maxlength="10" required></label>
<label>WhatsApp code<input name="otp" maxlength="6" inputmode="numeric" placeholder="Leave empty to request a code"></label>
<button>Request code or sign in</button></form></details>
<a href="/recover">Forgot password or lost access?</a>
@else
<h1>{{ auth()->user()->name }}</h1>
@if(auth()->user()->admin)<a href="/admin">Open admin dashboard</a>@endif
<form method="post" action="/logout">@csrf<button>Sign out</button></form>

<p><a href="/checkout">Checkout & verification</a> · <a href="/policies">Store policies</a></p>
@if(!auth()->user()->admin)<details><summary>Recovery settings</summary><form action="/account/recovery" method="post">@csrf
<label>Current password<input type="password" required name="password"></label>
<button name="method" value="code">Generate a single-use recovery code</button>
<label>Backup email<input name="backup" type="email" value="{{ auth()->user()->backup_email }}"></label>
<button name="method" value="backup">Send verification code</button>
<label>Backup email code<input name="otp" maxlength="6"></label>
<button name="method" value="confirm">Confirm backup email</button></form></details>@endif
@foreach(DB::table('drafts')->where('user_id',auth()->id())->whereNull('accepted_at')->where('expires','>',now())->get() as $draft)
<article><h2>Selection from Sales #{{ $draft->id }}</h2>
@foreach(json_decode($draft->lines) as $line)<p>{{ $line->qty }} × {{ $line->name }} · ₹{{ number_format($line->price/100,2) }} each</p>@endforeach
<form method="post" action="/drafts/{{ $draft->id }}">@csrf<button>Add to cart and review current prices</button></form></article>
@endforeach
<form method="post" action="/cart-reminders">@csrf<label><input type="checkbox" name="enabled" style="width:auto" @checked(auth()->user()->cart_reminders)> Email me a reminder after one day with items in my cart.</label> <button>Save</button></form>
<h2>Orders</h2>
@include('orders',['orders'=>DB::table('orders')->where('user_id',auth()->id())->latest('id')->paginate(15),'staff'=>false])
<h2>Quotations & support</h2>
@forelse(DB::table('requests')->where('user_id',auth()->id())->whereIn('kind',['quote','Enquiry','Support'])->latest('id')->get() as $q)
@php($d=json_decode($q->details))
<article><strong>{{ ucfirst($q->kind) }} #{{ $q->id }} · {{ $q->status }}</strong>
@if($q->kind==='quote')
<p>₹{{ number_format($d->total/100,2) }} · {{ now()->gte($d->valid_until)?'Expired':'Valid today until midnight IST' }}</p>
@foreach($d->parts as $p)<div>{{ $p->name }} · {{ $p->option }}</div>@endforeach
@if(now()->lt(Illuminate\Support\Carbon::parse($q->created_at)->addDay()))<p><a href="/quotes/{{ $q->share }}/pdf">Download quotation PDF</a> · <a href="/quotes/{{ $q->share }}/print?autoprint=1" target="_blank" rel="noopener">Print quotation</a></p>@endif
@if(now()->lt($d->valid_until))
@if($q->status==='verified')
<form method="post" action="/builds/{{ $q->id }}/decision">@csrf
<button name="status" value="approved">Approve</button> <button name="status" value="revision requested">Request revision</button></form>
@elseif($q->status==='approved')
<p><a href="/checkout?quote={{ $q->id }}">Check out this build</a> · <a href="/checkout">Review entire cart</a></p>
@endif
@endif
@else
<p>{{ $d->message??$d->notes??'' }}</p><p>{{ $q->reply }}</p>
@if($q->kind==='Support') @include('thread',['ticket'=>$q,'staff'=>false]) @endif
@endif
</article>
@empty<p>Nothing submitted yet.</p>@endforelse
@endguest
</body></html>