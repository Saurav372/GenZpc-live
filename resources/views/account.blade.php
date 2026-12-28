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
@else
<h1>{{ auth()->user()->name }}</h1>
@if(auth()->user()->admin)<a href="/admin">Open admin dashboard</a>@endif
<form method="post" action="/logout">@csrf<button>Sign out</button></form>

<p><a href="/checkout">Checkout & verification</a> · <a href="/policies">Store policies</a></p>
<h2>Orders</h2>
@include('orders',['orders'=>DB::table('orders')->where('user_id',auth()->id())->latest('id')->paginate(15),'staff'=>false])
<h2>Quotations & support</h2>
@forelse(DB::table('requests')->where('user_id',auth()->id())->whereIn('kind',['quote','Enquiry','Support'])->latest('id')->get() as $q)
@php($d=json_decode($q->details))
<article><strong>{{ ucfirst($q->kind) }} #{{ $q->id }} · {{ $q->status }}</strong>
@if($q->kind==='quote')
<p>₹{{ number_format($d->total/100,2) }} · {{ now()->gte($d->valid_until)?'Expired':'Valid today until midnight IST' }}</p>
@foreach($d->parts as $p)<div>{{ $p->name }} · {{ $p->option }}</div>@endforeach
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
@endif
</article>
@empty<p>Nothing submitted yet.</p>@endforelse
@endguest
</body></html>