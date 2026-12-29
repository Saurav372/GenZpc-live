<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Staff sign in · GENZPC Admin</title>
<meta name="robots" content="noindex,nofollow">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<style>
@font-face{font-family:Space;src:url(/panel/assets/font-5.woff2);font-weight:300 800}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:#101114;color:#f4f5f7;font:15px Arial,sans-serif}
main{width:min(420px,100%)}
.logo{display:block;width:190px;margin:0 auto 28px}
form{background:#191a1e;border:1px solid #32353b;border-radius:18px;padding:30px 28px;box-shadow:0 20px 50px #0006}
h1{font:700 26px Space,Arial,sans-serif;letter-spacing:-.04em;margin:0 0 6px}
p{margin:0 0 22px;color:#a7aebc;line-height:1.55;font-size:14px}
label{display:block;font-weight:600;font-size:13px;margin:0 0 16px}
input{display:block;width:100%;margin-top:7px;padding:12px;border:1px solid #3d4047;border-radius:8px;background:#22252a;color:#fff;font:inherit;font-weight:400}
input:focus{outline:2px solid #ffdb00;outline-offset:1px;border-color:#ffdb00}
button{width:100%;margin-top:6px;padding:13px;border:0;border-radius:9px;background:#ffdb00;color:#121315;font:700 14px Arial,sans-serif;cursor:pointer}
button:hover{background:#f2c900}
.error{background:#432329;color:#ff9099;border-radius:9px;padding:11px 14px;margin:0 0 18px;font-size:13px;font-weight:600}
.back{display:block;text-align:center;margin-top:20px;color:#a7aebc;font-size:13px;text-decoration:none}
.back:hover{color:#ffdb00}
</style>
</head>
<body>
<main>
<img class="logo" src="/panel/assets/logo.svg" alt="GENZPC">
<form method="post" action="/admin/login">@csrf
<h1>Staff sign in</h1>
<p>Sign in with your staff account. You'll confirm with your authenticator code next.</p>
@if($errors->any())<div class="error" role="alert">{{ $errors->first() }}</div>@endif
<label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></label>
<label>Password<input type="password" name="password" required autocomplete="current-password"></label>
<button>Sign in</button>
</form>
<a class="back" href="{{ rtrim(config('app.url'), '/') }}/">← Back to the store</a>
</main>
</body>
</html>
