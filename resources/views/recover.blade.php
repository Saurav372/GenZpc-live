@include('customer-header')
<h1>Account recovery</h1>
<article><h2>1. Choose a recovery method</h2>
<form action="/recover" method="post">@csrf
<label>Original email<input name="email" type="email" required></label>
<button name="method" value="reset">Send reset code</button>
<button name="method" value="backup">Send backup email code</button>
<details><summary>Lost access to your original address?</summary>
<p>Enter a previously generated recovery code or the code sent to your verified backup email. Never share codes with staff.</p>
<label>Recovery or backup code<input name="proof" autocomplete="off"></label>
<label>Replacement email<input name="replacement" type="email"></label>
<button name="method" value="manual">Request admin review</button>
<p>After approval, request a new code at the replacement address within 24 hours.</p>
<button name="method" value="finish">Send replacement code</button></details>
</form></article>
<article><h2>2. Verify and change password</h2>
<form action="/recover/complete" method="post">@csrf
<label>Verification code<input required name="otp" inputmode="numeric" maxlength="6"></label>
<label>New password<input required name="password" type="password" minlength="10"></label>
<label>Repeat password<input required name="password_confirmation" type="password"></label>
<button name="purpose" value="reset">Reset via original email</button>
<button name="purpose" value="finish">Confirm new email and reset</button>
</form></article>
@include('customer-footer')
</body></html>
