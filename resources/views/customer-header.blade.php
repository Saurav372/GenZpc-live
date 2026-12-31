<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $pageTitle ?? 'Customer Account' }} · GENZPC</title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="stylesheet" href="/home/fonts.css">
<link rel="stylesheet" href="/account.css?v=sunMoon1">
<script>
  (function () {
    try {
      localStorage.removeItem('genzpc-theme');
      var saved = sessionStorage.getItem('genzpc-theme');
      document.documentElement.setAttribute('data-theme', saved === 'light' ? 'light' : 'dark');
    } catch (e) {}
  })();
</script>
</head>
<body>
  <header class="portal-nav">
    <a class="portal-brand" href="/" aria-label="GENZPC Store">
      <svg xmlns="http://www.w3.org/2000/svg" class="brand-emblem brand-emblem-dark" viewBox="128 290 1365 244" aria-hidden="true" style="color:var(--ink,#fff)">
        <path fill="none" stroke="currentColor" stroke-width="6.5" d="M412 511H135V390L243 309H1485V448L1405 511H1244"/>
        <path fill="currentColor" d="M377 375H310C259 375 259 449 310 449H367Q378 449 378 438V405H323L328 418H362V435H310C281 435 281 388 310 388H369ZM482 375H569L563 388H482ZM482 405H557L549 418H482ZM482 426H498V435H569V449H482ZM666 449V383Q666 368 683 376L753 430V375H768V442Q768 456 751 448L682 394V449Z"/>
        <path fill="#ffec00" fill-rule="evenodd" d="M132 496H323L308 519H132ZM1289 318L1306 295H1488V318ZM869 375H945Q958 375 952 388L883 435H954L945 449H865Q851 449 858 436L925 388H861ZM1087 375H1162C1196 375 1196 423 1162 423H1103V449H1087ZM1103 388V410H1161C1176 410 1176 388 1161 388ZM1375 375H1308C1258 375 1258 449 1308 449H1374V435H1308C1279 435 1279 388 1308 388H1368Z"/>
        <g fill="none" stroke="currentColor" stroke-width="4" stroke-linejoin="round" stroke-linecap="square">
          <path transform="translate(447 499)" d="M0 0H16M8 0V28"/><path transform="translate(484 499)" d="M1 0V28M15 0V28M1 14H15"/><path transform="translate(521 499)" d="M15 0H1V28H15M1 14H13"/><path transform="translate(596 499)" d="M1 28V0L15 28V0"/><path transform="translate(633 499)" d="M15 0H1V28H15M1 14H13"/><path transform="translate(671 499)" d="M0 0L16 28M16 0L0 28"/><path transform="translate(708 499)" d="M0 0H16M8 0V28"/><path transform="translate(783 499)" d="M15 7Q15 0 8 0T1 7V21Q1 28 8 28T15 21V15H9"/><path transform="translate(820 499)" d="M15 0H1V28H15M1 14H13"/><path transform="translate(857 499)" d="M1 28V0L15 28V0"/><path transform="translate(932 499)" d="M15 7Q15 0 8 0T1 7Q1 11 8 14T15 21Q15 28 8 28T1 21"/><path transform="translate(969 499)" d="M0 0H16M8 0V28"/><path transform="translate(1007 499)" d="M0 28L8 0L16 28M3 19H13"/><path transform="translate(1044 499)" d="M1 28V0L15 28V0"/><path transform="translate(1081 499)" d="M1 0V28H8Q15 28 15 21V7Q15 0 8 0Z"/><path transform="translate(1119 499)" d="M0 28L8 0L16 28M3 19H13"/><path transform="translate(1156 499)" d="M1 28V0H8Q15 0 15 7T8 14H1M8 14L16 28"/><path transform="translate(1194 499)" d="M1 0V28H8Q15 28 15 21V7Q15 0 8 0Z"/>
        </g>
      </svg>
      <picture class="brand-emblem-light" aria-hidden="true">
        <source srcset="/brand/genzpc-logo-light.webp" type="image/webp">
        <img src="/brand/genzpc-logo-light.png" alt="" width="1789" height="327" decoding="async" class="brand-emblem">
      </picture>
    </a>

    <nav class="portal-links" aria-label="Customer navigation">
      <a href="/">← Store</a>
      <a href="/#catalog">Catalog</a>
      <a href="/#builder">PC Builder</a>
      <a href="/support" class="{{ request()->is('support') ? 'is-active' : '' }}">Support</a>
      <a href="/policies" class="{{ request()->is('policies') ? 'is-active' : '' }}">Policies</a>
      <a href="/account" class="{{ request()->is('account') ? 'is-active' : '' }}">Account</a>
      @auth('web')
        <a href="/checkout" class="cta-outline {{ request()->is('checkout') ? 'is-active' : '' }}">Checkout →</a>
      @endauth
      <button type="button" id="portalThemeBtn" class="portal-theme-switch" role="switch" aria-label="Toggle Dark and Light mode">
        <svg class="theme-switch-icon theme-label-light" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
        <span class="theme-switch-track" aria-hidden="true"><span class="theme-switch-thumb"></span></span>
        <svg class="theme-switch-icon theme-label-dark" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
      </button>
      @auth('web')
        <form method="post" action="/logout">@csrf<button type="submit">Sign out</button></form>
      @endauth
    </nav>
  </header>

  <script>
    (function () {
      var btn = document.getElementById('portalThemeBtn');
      function syncThemeBtn() {
        var cur = document.documentElement.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
        if (btn) btn.setAttribute('aria-checked', cur === 'dark' ? 'true' : 'false');
        document.querySelectorAll('input[name="portal_theme_pref"]').forEach(function (r) {
          r.checked = r.value === cur;
        });
      }
      syncThemeBtn();
      document.addEventListener('DOMContentLoaded', syncThemeBtn);
      if (btn) {
        btn.addEventListener('click', function () {
          var next = document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
          document.documentElement.setAttribute('data-theme', next);
          try { sessionStorage.setItem('genzpc-theme', next); } catch (e) {}
          syncThemeBtn();
        });
      }
      window.__setGenzTheme = function (mode) {
        document.documentElement.setAttribute('data-theme', mode);
        try { sessionStorage.setItem('genzpc-theme', mode); } catch (e) {}
        syncThemeBtn();
      };
    })();
  </script>

  @if(session('notice'))
    <div class="portal-flash" role="status">{{ session('notice') }}</div>
  @endif
  @if($errors->any())
    <div class="portal-flash is-error" role="alert">{{ $errors->first() }}</div>
  @endif
