<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Staff verification · GENZPC Admin</title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<style>
@font-face{font-family:Space;src:url(/panel/assets/font-5.woff2);font-weight:300 800}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#101114;color:#f4f5f7;font:15px Arial,sans-serif}
main{width:min(440px,100%)}
.logo{display:block;width:190px;margin:0 auto 24px}
.card{background:#191a1e;border:1px solid #32353b;border-radius:18px;padding:30px 28px;box-shadow:0 20px 50px #0006}
h1{font:700 25px Space,Arial,sans-serif;letter-spacing:-.04em;margin:0 0 8px}
h2{font:700 18px Space,Arial,sans-serif;margin:0 0 8px;color:#ffdb00}
p{margin:0 0 16px;color:#a7aebc;line-height:1.55;font-size:14px}
label{display:block;font-weight:600;font-size:13px;margin:0 0 16px}
input{display:block;width:100%;margin-top:7px;padding:12px;border:1px solid #3d4047;border-radius:8px;background:#22252a;color:#fff;font:inherit;font-weight:400}
input:focus{outline:2px solid #ffdb00;outline-offset:1px;border-color:#ffdb00}
button.primary{width:100%;margin-top:6px;padding:13px;border:0;border-radius:9px;background:#ffdb00;color:#121315;font:700 14px Arial,sans-serif;cursor:pointer}
button.primary:hover{background:#f2c900}
.qr-wrap{margin:16px auto;display:grid;place-items:center;background:#fff;padding:14px;border-radius:12px;width:fit-content}
details{margin:10px 0 16px;font-size:13px;color:#a7aebc}
summary{cursor:pointer}
code{display:block;margin-top:8px;padding:10px;background:#101114;border:1px solid #32353b;border-radius:8px;color:#ffdb00;overflow-wrap:anywhere}
.error{background:#432329;color:#ff9099;border-radius:9px;padding:11px 14px;margin:0 0 16px;font-size:13px;font-weight:600}
.foot{display:flex;justify-content:space-between;align-items:center;margin-top:18px;font-size:13px}
.foot a,.foot button{color:#a7aebc;background:none;border:0;padding:0;font:inherit;cursor:pointer;text-decoration:none}
.foot a:hover,.foot button:hover{color:#ffdb00}
</style>
</head>
<body>
<main>
<img class="logo" src="/panel/assets/logo.svg" alt="GENZPC">
<div class="card">
<h1>Staff verification</h1>
@if($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
@if(session('notice'))<p style="color:#ffdb00;font-weight:600">{{ session('notice') }}</p>@endif
@if($secret)
<h2>Set up your authenticator</h2>
<p>Scan this QR code in your authenticator app (Google Authenticator, Authy, 1Password).</p>
<div class="qr-wrap">{!! $qr !!}</div>
<details><summary>Can't scan? Enter setup key manually</summary><code>{{ $secret }}</code></details>
<p>Keep the key private. Setup finishes when you confirm the first code.</p>
@else
<p>Enter the current six-digit code from your authenticator app.</p>
@endif
<form method="post" action="/staff/verify">@csrf
@if($secret)<label>Confirm your password<input required type="password" name="password" autocomplete="current-password"></label>@endif
<label>One-time code<input name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" autofocus required></label>
<button class="primary">Verify and open dashboard</button>
</form>
</div>
<div class="foot">
<a href="{{ rtrim(config('app.url'), '/') }}/">← Back to store</a>
<form method="post" action="/admin/logout">@csrf<button type="submit">Sign out of staff account</button></form>
</div>
</main>
</body>
</html>
