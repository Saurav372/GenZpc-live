<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Account · GENZPC</title><link rel="icon" href="/favicon.svg" type="image/svg+xml"><link rel="icon" href="/favicon.ico" sizes="48x48"><link rel="apple-touch-icon" href="/apple-touch-icon.png"><link rel="stylesheet" href="/home/fonts.css">
<style>
*{box-sizing:border-box}body{margin:auto;width:min(92%,880px);padding:7vh 0;background:#101114;color:#eee;font:16px/1.55 system-ui}a{color:#ffd333}h1{letter-spacing:-.055em;font-size:clamp(32px,6vw,56px)}section{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:22px}article,section form{border:1px solid #393a3d;background:#191a1e;padding:24px;border-radius:14px;margin:12px 0;overflow-wrap:anywhere}input,button{font:inherit;background:#101114;color:white;border:1px solid #444;padding:12px;border-radius:7px;margin:5px 0 16px;width:100%}button{background:#ffcf26;color:black;cursor:pointer;font-weight:750;width:auto;padding-inline:22px}small{color:#bbb}h2{margin-top:0}
.pair{display:flex;justify-content:space-between;gap:12px;padding:10px 0;border-bottom:1px solid #383838}.pair b{white-space:nowrap}summary{cursor:pointer}button:hover{background:white}details{margin:12px 0}</style></head><body>
<a href="/">← GENZPC STORE</a>

@if(session('notice'))<article>{{ session('notice') }}</article>@endif
@if($errors->any())<article role="alert">{{ $errors->first() }}</article>@endif
