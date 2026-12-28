<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Account · GENZPC</title><link rel="stylesheet" href="/home/fonts.css">
<style>
*{box-sizing:border-box}body{margin:auto;width:min(92%,880px);padding:7vh 0;background:#101114;color:#eee;font:16px/1.55 system-ui}a{color:#ffd333}h1{letter-spacing:-.055em;font-size:clamp(32px,6vw,56px)}section{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:22px}article,section form{border:1px solid #393a3d;background:#191a1e;padding:24px;border-radius:14px;margin:12px 0;overflow-wrap:anywhere}input,button{font:inherit;background:#101114;color:white;border:1px solid #444;padding:12px;border-radius:7px;margin:5px 0 16px;width:100%}button{background:#ffcf26;color:black;cursor:pointer;font-weight:750;width:auto;padding-inline:22px}small{color:#bbb}h2{margin-top:0}
</style></head><body>
<a href="/">← GENZPC STORE</a>
@guest
<h1>Your account</h1>
@if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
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
@if(auth()->user()->admin)
<h2>Website inbox</h2>
@forelse($inbox as $row)
<article><small>#{{ $row->id }} · {{ date_create($row->created_at,new DateTimeZone('UTC'))->setTimezone(new DateTimeZone('Asia/Kolkata'))->format('d M Y, H:i') }} IST</small>
<h2>{{ $row->kind }}</h2>
@foreach(json_decode($row->details,true) as $key=>$value)
@if($key==='parts')
@foreach($value as $part)<div>{{ $part['sku'] }} · {{ $part['name'] }}</div>@endforeach
@else
<div><b>{{ ucfirst($key) }}</b> {{ $key==='total'?'₹'.number_format($value/100,2):$value }}</div>
@endif
@endforeach
</article>
@empty<p>No website requests yet.</p>@endforelse
@if($inbox->previousPageUrl())<a href="{{ $inbox->previousPageUrl() }}">Newer</a>@endif
@if($inbox->nextPageUrl())<a href="{{ $inbox->nextPageUrl() }}">Older</a>@endif
@endif
@endguest
</body></html>
