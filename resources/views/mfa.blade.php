@include('customer-header')
<h1>Staff verification</h1>
<article>
@if($secret)
<h2>Set up your authenticator</h2>
<p>In your authenticator app, add a time-based account named GENZPC. Enter this private setup key.</p>
<code style="overflow-wrap:anywhere">{{ $secret }}</code>
<p>Keep the key private. Setup finishes when you confirm the first code.</p>
@else
<p>Enter the current six-digit code from your authenticator.</p>
@endif
<form method="post" action="/staff/verify">@csrf
@if($secret)<label>Confirm your password<input required type="password" name="password" autocomplete="current-password"></label>@endif
<label>One-time code<input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required></label>
<button>Verify and open dashboard</button>
</form></article></body></html>
