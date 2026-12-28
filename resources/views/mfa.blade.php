@include('customer-header')
<h1>Staff verification</h1>
<article>
@if($secret)
<h2>Set up your authenticator</h2>
<p>Scan this QR code in your authenticator app (Google Authenticator, Authy, 1Password).</p>
<div style="margin:16px 0">{!! $qr !!}</div>
<details style="margin:10px 0 16px"><summary style="cursor:pointer;color:#bbb">Can't scan? Enter setup key manually</summary><code style="display:block;margin-top:8px;overflow-wrap:anywhere">{{ $secret }}</code></details>
<p>Keep the key private. Setup finishes when you confirm the first code.</p>
@else
<p>Enter the current six-digit code from your authenticator.</p>
@endif
<form method="post" action="/staff/verify">@csrf
@if($secret)<label>Confirm your password<input required type="password" name="password" autocomplete="current-password"></label>@endif
<label>One-time code<input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required></label>
<button>Verify and open dashboard</button>
</form></article></body></html>
