<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>@unless(app()->isProduction())<meta name="robots" content="noindex,nofollow,noarchive">@endunless
<link rel="canonical" href="{{ $focus?url('/?product='.$focus['id']):url('/') }}">
<meta name="description" content="{{ $focus['description']??'Build a custom gaming or creator PC and compare hardware at GENZPC.' }}"><meta name="csrf-token" content="{{ csrf_token() }}">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{{ $focus?$focus['name'].' · GENZPC':'GENZPC — Custom PC & Gaming Hardware' }}</title>
  <link rel="icon" href="/favicon.svg" type="image/svg+xml">
  <link rel="icon" href="/favicon.ico" sizes="48x48">
  <link rel="apple-touch-icon" href="/apple-touch-icon.png">
  <link rel="stylesheet" href="/home/fonts.css">
  <link rel="stylesheet" href="/home/home.css">
  <link rel="stylesheet" href="/shop.css">
  <link rel="stylesheet" href="/home/build.css?v=qaFix1">
<style>.nav-logo .brand-emblem{width:clamp(148px,15vw,238px);height:auto;display:block}.nav-logo .brand-emblem-light{display:none;line-height:0}[data-theme="light"] .nav-logo .brand-emblem-dark{display:none!important}[data-theme="light"] .nav-logo .brand-emblem-light{display:block!important}@media(max-width:480px){.nav-logo .brand-emblem{width:clamp(128px,42vw,185px)!important}}</style><style>
  .key-phrase, #view-bag .bag h1 { color: var(--yellow); }
  [data-theme="light"] .key-phrase,
  [data-theme="light"] #view-bag .bag h1 {
    color: var(--yellow);
    -webkit-text-stroke: .85px #5a4300;
    paint-order: stroke fill;
  }
  /* Light Mode: important keywords use a thick yellow underline; large headlines keep the outlined yellow. */
  [data-theme="light"] .key-phrase:not(:is(h1,h2,h3):not(.featured-title) *) {
    color: var(--ink);
    background: none;
    -webkit-text-stroke: 0;
    paint-order: normal;
    text-shadow: none;
    font-weight: 700;
    text-decoration: underline;
    text-decoration-color: var(--yellow);
    text-decoration-thickness: .2em;
    text-underline-offset: .1em;
    text-decoration-skip-ink: none;
  }
  [data-theme="light"] :is(h1,h2,h3):not(.featured-title) .key-phrase,
  [data-theme="light"] #view-bag .bag h1 {
    -webkit-text-stroke: max(1.4px, .024em) #5a4300;
    text-shadow: none;
  }
</style>
<link href="v2.css?v=mega3Sec4" rel="stylesheet"><script>(function(){try{localStorage.removeItem('genzpc-theme');if(sessionStorage.getItem('genzpc-theme')==='light')document.documentElement.setAttribute('data-theme','light');else document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();</script></head>
<body>
  @php($announce = App\Shop::announcements())
  @if($announce['enabled'] && count($announce['items']))
  <div class="announce-bar" id="announceBar" role="region" aria-label="Store announcements">
    <div class="announce-slider">
      @if(count($announce['items']) > 1)
      <button type="button" class="announce-nav" data-announce-dir="-1" aria-label="Previous announcement">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
      </button>
      @endif
      <div class="announce-viewport">
        <div class="announce-track" id="announceTrack">
          @foreach($announce['items'] as $idx => $msg)
          <div class="announce-slide{{ $idx === 0 ? ' is-active' : '' }}" data-announce-slide="{{ $idx }}" @if($idx > 0) aria-hidden="true" @endif>
            <svg class="announce-bolt" width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 10-12h-7l0-8z"/></svg>
            <span class="announce-text">{{ $msg }}</span>
          </div>
          @endforeach
        </div>
      </div>
      @if(count($announce['items']) > 1)
      <button type="button" class="announce-nav" data-announce-dir="1" aria-label="Next announcement">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
      </button>
      @endif
    </div>
    <button type="button" class="announce-close" aria-label="Dismiss announcement" onclick="document.getElementById('announceBar').hidden=true;try{sessionStorage.setItem('genzpc-announce-closed','1')}catch(e){}">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
    </button>
  </div>
  <script>(function(){try{if(sessionStorage.getItem('genzpc-announce-closed')==='1'){var b=document.getElementById('announceBar');if(b)b.hidden=true;}}catch(e){}})();</script>
  @endif
  <div class="ambient-drift" aria-hidden="true"></div>
  <div class="home-brand-flow" aria-hidden="true">
    <video id="homeBrandFlowVideo" muted loop playsinline preload="none" poster="/home/brand-flow-poster.jpg" data-src="/home/brand-flow.mp4" data-save-data="{{ strtolower((string) request()->header('Save-Data', '')) === 'on' ? '1' : '0' }}"></video>
  </div>

  <nav class="networks" aria-label="Social media"><a href="{{ App\Shop::CONTACT['facebook'] }}" aria-label="Facebook" target="_blank" rel="noopener noreferrer"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></a><a href="{{ App\Shop::CONTACT['instagram'] }}" aria-label="Instagram" target="_blank" rel="noopener noreferrer"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".7"/></svg></a><a href="{{ App\Shop::CONTACT['youtube'] }}" aria-label="YouTube" target="_blank" rel="noopener noreferrer"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="4"/><polygon points="10 9 15.5 12 10 15 10 9"/></svg></a></nav>
<nav class="positions" aria-label="Section navigation" hidden></nav>
<div class="site-frame">
    <!-- GLOBAL 2-ROW TOP NAVIGATION BAR -->
    <header class="top-nav">
      <div class="header-row-1">
        <button class="mobile-menu-btn" id="mobileMenuBtn" type="button" aria-label="Open navigation menu" aria-expanded="false">
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.95" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3.5 6.5h17M3.5 12h17M3.5 17.5h17"/></svg>
        </button>

        <div class="nav-left-cluster">
          <button class="nav-cell nav-logo" type="button" data-route="home" aria-label="GENZPC Home">
            <span class="sr-only-brand">GENZPC.</span>
            <svg xmlns="http://www.w3.org/2000/svg" class="brand-emblem brand-emblem-dark" viewBox="128 290 1365 244" aria-hidden="true" style="width:clamp(138px,12.8vw,204px);color:var(--ink,#fff)">
              <path fill="none" stroke="currentColor" stroke-width="6.5" d="M412 511H135V390L243 309H1485V448L1405 511H1244"/>
              <path fill="currentColor" d="M377 375H310C259 375 259 449 310 449H367Q378 449 378 438V405H323L328 418H362V435H310C281 435 281 388 310 388H369ZM482 375H569L563 388H482ZM482 405H557L549 418H482ZM482 426H498V435H569V449H482ZM666 449V383Q666 368 683 376L753 430V375H768V442Q768 456 751 448L682 394V449Z"/>
              <path fill="var(--logo-accent,#ffec00)" fill-rule="evenodd" d="M132 496H323L308 519H132ZM1289 318L1306 295H1488V318ZM869 375H945Q958 375 952 388L883 435H954L945 449H865Q851 449 858 436L925 388H861ZM1087 375H1162C1196 375 1196 423 1162 423H1103V449H1087ZM1103 388V410H1161C1176 410 1176 388 1161 388ZM1375 375H1308C1258 375 1258 449 1308 449H1374V435H1308C1279 435 1279 388 1308 388H1368Z"/>
              <g fill="none" stroke="currentColor" stroke-width="4" stroke-linejoin="round" stroke-linecap="square">
                <path transform="translate(447 499)" d="M0 0H16M8 0V28"/>
                <path transform="translate(484 499)" d="M1 0V28M15 0V28M1 14H15"/>
                <path transform="translate(521 499)" d="M15 0H1V28H15M1 14H13"/>
                <path transform="translate(596 499)" d="M1 28V0L15 28V0"/>
                <path transform="translate(633 499)" d="M15 0H1V28H15M1 14H13"/>
                <path transform="translate(671 499)" d="M0 0L16 28M16 0L0 28"/>
                <path transform="translate(708 499)" d="M0 0H16M8 0V28"/>
                <path transform="translate(783 499)" d="M15 7Q15 0 8 0T1 7V21Q1 28 8 28T15 21V15H9"/>
                <path transform="translate(820 499)" d="M15 0H1V28H15M1 14H13"/>
                <path transform="translate(857 499)" d="M1 28V0L15 28V0"/>
                <path transform="translate(932 499)" d="M15 7Q15 0 8 0T1 7Q1 11 8 14T15 21Q15 28 8 28T1 21"/>
                <path transform="translate(969 499)" d="M0 0H16M8 0V28"/>
                <path transform="translate(1007 499)" d="M0 28L8 0L16 28M3 19H13"/>
                <path transform="translate(1044 499)" d="M1 28V0L15 28V0"/>
                <path transform="translate(1081 499)" d="M1 0V28H8Q15 28 15 21V7Q15 0 8 0Z"/>
                <path transform="translate(1119 499)" d="M0 28L8 0L16 28M3 19H13"/>
                <path transform="translate(1156 499)" d="M1 28V0H8Q15 0 15 7T8 14H1M8 14L16 28"/>
                <path transform="translate(1194 499)" d="M1 0V28H8Q15 28 15 21V7Q15 0 8 0Z"/>
              </g>
            </svg>
            <picture class="brand-emblem-light" aria-hidden="true">
              <source srcset="/brand/genzpc-logo-light.webp" type="image/webp">
              <img src="/brand/genzpc-logo-light.png" alt="" width="1789" height="327" decoding="async" class="brand-emblem" style="width:clamp(138px,12.8vw,204px)">
            </picture>
          </button>
        </div>

        <div class="header-search" id="headerSearchWrap" role="search">
          <div class="header-search-box">
            <svg class="header-search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/></svg>
            <input id="headerSearchInput" type="search" placeholder="Search products, brands and components..." aria-label="Search products, brands and components" autocomplete="off" spellcheck="false" aria-controls="headerSearchDropdown" aria-expanded="false">
            <button type="button" id="headerSearchClear" class="header-search-clear" aria-label="Clear search" hidden>&times;</button>
          </div>
          <div class="header-search-dropdown" id="headerSearchDropdown" role="listbox" aria-label="Live product suggestions" hidden></div>
        </div>

        <div class="nav-actions-group">
          <button class="nav-cell theme-toggle" type="button" role="switch" data-theme-toggle aria-label="Toggle Dark and Light mode">
            <svg class="theme-switch-icon theme-label-light" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
            <span class="theme-switch-track" aria-hidden="true"><span class="theme-switch-thumb"></span></span>
            <svg class="theme-switch-icon theme-label-dark" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
          </button>
          <span class="nav-util-sep" aria-hidden="true"></span>
          <button class="nav-cell nav-util-inline" type="button" data-do="account" aria-label="Sign in">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></svg>
            <span class="nav-util-label">SIGN IN</span>
          </button>
          <span class="nav-util-sep" aria-hidden="true"></span>
          <button class="nav-cell nav-util-inline" type="button" data-do="cart" aria-label="Cart">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2.5 3h2.6l2.2 11.2a1.8 1.8 0 0 0 1.8 1.4h8.7a1.8 1.8 0 0 0 1.7-1.3L21 7H6"/></svg>
            <span class="nav-util-label">CART (0)</span>
            <span class="nav-cart-badge" id="navCartBadge" hidden>0</span>
          </button>
          <button class="nav-cell nav-cta glow-target" type="button" data-route="builder">
            <span>BUILD YOUR PC</span>
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
          </button>
        </div>
      </div>

      <div class="header-row-2">
        <div class="nav-links-group">
          <div class="nav-mega-wrap" id="shopMegaWrap">
            <button type="button" class="nav-cell nav-link nav-mega-trigger nav-all-cats" id="shopMegaTrigger" aria-expanded="false" aria-haspopup="true" aria-controls="shopMegaMenu">
              <svg class="all-cats-bars" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M4 6.5h16M4 12h16M4 17.5h16"/></svg>
              <span>ALL CATEGORIES</span>
              <svg class="nav-mega-caret" viewBox="0 0 10 10" fill="currentColor" aria-hidden="true"><polygon points="1.5,3 8.5,3 5,7.6"/></svg>
            </button>
          </div>

          <button class="nav-cell nav-link" type="button" data-route="builder">CUSTOM PC</button>
          <button class="nav-cell nav-link" type="button" data-route="builds">PREBUILT PCS</button>

          <div class="nav-sub-wrap" data-sub-wrap>
            <button type="button" class="nav-cell nav-link nav-sub-trigger" aria-expanded="false" aria-haspopup="true">
              <span>COMPONENTS</span>
              <svg class="nav-mega-caret" viewBox="0 0 10 10" fill="currentColor" aria-hidden="true"><polygon points="1.5,3 8.5,3 5,7.6"/></svg>
            </button>
            <div class="nav-sub-menu" role="menu" hidden>
              <button type="button" class="nav-sub-item" data-mega-cat="Processors">Processors (CPU)</button>
              <button type="button" class="nav-sub-item" data-mega-cat="Motherboards">Motherboards</button>
              <button type="button" class="nav-sub-item" data-mega-cat="Graphics cards">Graphics Cards (GPU)</button>
              <button type="button" class="nav-sub-item" data-mega-cat="Memory">RAM / Memory</button>
              <button type="button" class="nav-sub-item" data-mega-cat="Storage">NVMe SSD &amp; Storage</button>
              <button type="button" class="nav-sub-item" data-mega-cat="Cooling">CPU Coolers &amp; Fans</button>
              <button type="button" class="nav-sub-item" data-mega-cat="Power supplies">Power Supplies (PSU)</button>
              <button type="button" class="nav-sub-item" data-mega-cat="Cases">PC Cases &amp; Cabinets</button>
            </div>
          </div>

          <div class="nav-sub-wrap" data-sub-wrap>
            <button type="button" class="nav-cell nav-link nav-sub-trigger" aria-expanded="false" aria-haspopup="true">
              <span>PERIPHERALS</span>
              <svg class="nav-mega-caret" viewBox="0 0 10 10" fill="currentColor" aria-hidden="true"><polygon points="1.5,3 8.5,3 5,7.6"/></svg>
            </button>
            <div class="nav-sub-menu" role="menu" hidden>
              <button type="button" class="nav-sub-item" data-mega-cat="Peripherals" data-mega-q="Monitor" data-mega-fallback="Peripherals">Gaming Monitors</button>
              <button type="button" class="nav-sub-item" data-mega-cat="Peripherals" data-mega-q="Keyboard" data-mega-fallback="Peripherals">Mechanical Keyboards</button>
              <button type="button" class="nav-sub-item" data-mega-cat="Peripherals" data-mega-q="Mouse" data-mega-fallback="Peripherals">Gaming Mice</button>
              <button type="button" class="nav-sub-item" data-mega-cat="Peripherals" data-mega-q="Headset" data-mega-fallback="Peripherals">Headsets &amp; Audio</button>
              <button type="button" class="nav-sub-item" data-mega-cat="Peripherals">All Peripherals</button>
            </div>
          </div>

          <button type="button" class="nav-cell nav-link" data-mega-cat="Accessories">ACCESSORIES</button>

          <button class="nav-cell nav-link nav-link-deals" type="button" data-nav-deals>
            <svg class="deals-flame" width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 2.2c.3 2.5-.7 4.4-2.2 5.9-1.6 1.6-2.8 3.2-2.8 5.4 0 1.8 1.2 3.3 3 3.5-.7-.9-.9-2.2-.2-3.3.7-1.1 2.1-1.6 2.5-3 1.9 1.3 3.2 3.4 3.2 5.7 0 3.2-2.4 5.6-5.5 5.6C7.7 22 5 19 5 15.1c0-3.4 1.9-6.1 4.4-8.5 1.5-1.4 3.1-2.7 4.1-4.4Z"/></svg>
            <span>DEALS</span>
          </button>

          <button class="nav-cell nav-link" type="button" data-route="contact">CONTACT</button>
          <button class="nav-cell nav-link" type="button" data-route="about">ABOUT US</button>
        </div>
      </div>

      <!-- 3-SECTION MEGA MENU (SIDEBAR + SUBCATEGORIES + FEATURED PC CARD) -->
      <div class="shop-mega" id="shopMegaMenu" role="region" aria-label="Shop categories" hidden>
        <div class="mega-layout">
          <!-- LEFT SIDEBAR: MAIN CATEGORIES -->
          <div class="mega-sidebar" role="tablist" aria-orientation="vertical" aria-label="Main product categories">
            <button type="button" class="mega-tab is-active" role="tab" aria-selected="true" data-mega-tab="components" data-mega-all>
              <span class="mega-tab-left">
                <svg class="mega-tab-ico" width="20" height="20" aria-hidden="true"><use href="#mm-cpu"/></svg>
                <span>Components</span>
              </span>
              <svg class="mega-tab-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
            <button type="button" class="mega-tab" role="tab" aria-selected="false" data-mega-tab="prebuilts" data-route="builds">
              <span class="mega-tab-left">
                <svg class="mega-tab-ico" width="20" height="20" aria-hidden="true"><use href="#mm-monitor"/></svg>
                <span>Prebuilt PCs</span>
              </span>
              <svg class="mega-tab-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
            <button type="button" class="mega-tab" role="tab" aria-selected="false" data-mega-tab="peripherals" data-mega-cat="Peripherals">
              <span class="mega-tab-left">
                <svg class="mega-tab-ico" width="20" height="20" aria-hidden="true"><use href="#mm-headset"/></svg>
                <span>Peripherals</span>
              </span>
              <svg class="mega-tab-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
            <button type="button" class="mega-tab" role="tab" aria-selected="false" data-mega-tab="accessories" data-mega-cat="Accessories">
              <span class="mega-tab-left">
                <svg class="mega-tab-ico" width="20" height="20" aria-hidden="true"><use href="#mm-layers"/></svg>
                <span>Accessories</span>
              </span>
              <svg class="mega-tab-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
            <button type="button" class="mega-tab" role="tab" aria-selected="false" data-mega-tab="deals" data-nav-deals>
              <span class="mega-tab-left">
                <svg class="mega-tab-ico" width="20" height="20" aria-hidden="true"><use href="#mm-tag"/></svg>
                <span>Deals</span>
              </span>
              <svg class="mega-tab-chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </button>
          </div>

          <!-- MIDDLE SECTION: ORGANISED SUBCATEGORIES WITH YELLOW OUTLINE ICONS -->
          <div class="mega-center">
            <!-- PANEL 1: COMPONENTS -->
            <div class="mega-panel is-active" role="tabpanel" data-mega-panel="components">
              <div class="mega-subgrid">
                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Processors">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-cpu"/></svg>
                    <span>Processors</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Processors" data-mega-q="Intel Core">Intel Core</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Processors" data-mega-q="Ryzen">AMD Ryzen</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Motherboards">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-board"/></svg>
                    <span>Motherboards</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Motherboards" data-mega-q="LGA" data-mega-fallback="Motherboards">Intel Boards</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Motherboards" data-mega-q="AM" data-mega-fallback="Motherboards">AMD Boards</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Graphics cards">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-gpu"/></svg>
                    <span>Graphics Cards</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Graphics cards" data-mega-q="GeForce">NVIDIA GeForce</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Graphics cards" data-mega-q="Radeon">AMD Radeon</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Memory">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-ram"/></svg>
                    <span>RAM</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Memory" data-mega-q="DDR4">DDR4 RAM</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Memory" data-mega-q="DDR5">DDR5 RAM</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Storage">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-ssd"/></svg>
                    <span>SSDs</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Storage" data-mega-q="NVMe">NVMe SSDs</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Storage" data-mega-q="SATA" data-mega-fallback="Storage">SATA SSDs</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Cases">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-case"/></svg>
                    <span>PC Cases</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Cases" data-mega-q="Mid" data-mega-fallback="Cases">Mid Tower</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Cases" data-mega-q="Full" data-mega-fallback="Cases">Full Tower</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Cooling">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-cooler"/></svg>
                    <span>CPU Coolers</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Cooling" data-mega-q="Air" data-mega-fallback="Cooling">Air Coolers</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Cooling" data-mega-q="Liquid" data-mega-fallback="Cooling">Liquid Coolers</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Power supplies">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-psu"/></svg>
                    <span>Power Supplies</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Power supplies" data-mega-q="Modular" data-mega-fallback="Power supplies">Fully Modular</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Power supplies" data-mega-q="Bronze" data-mega-fallback="Power supplies">Non-Modular</button>
                  </div>
                </div>
              </div>
              <div class="mega-panel-foot">
                <button type="button" class="mega-view-all" data-mega-all>
                  <span>View all components</span>
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </button>
              </div>
            </div>

            <!-- PANEL 2: PREBUILT PCS -->
            <div class="mega-panel" role="tabpanel" data-mega-panel="prebuilts">
              <div class="mega-subgrid">
                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-route="builds">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-gpu"/></svg>
                    <span>Gaming Rigs</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-route="builds">Esports 1080p Builds</button>
                    <button type="button" class="mega-sublink" data-route="builds">1440p &amp; 4K Ultra Rigs</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-route="builds">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-monitor"/></svg>
                    <span>Creator PCs</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-route="builds">4K Editing &amp; VFX</button>
                    <button type="button" class="mega-sublink" data-route="builds">3D &amp; Streaming Rigs</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-route="builds">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-cpu"/></svg>
                    <span>AI &amp; Workstations</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-route="builds">Threadripper &amp; Xeon</button>
                    <button type="button" class="mega-sublink" data-route="builds">Multi-GPU Local AI</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-route="builder">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-case"/></svg>
                    <span>Custom Assembly</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-route="builder">3D Interactive Builder</button>
                    <button type="button" class="mega-sublink" data-route="contact">Request Custom Quote</button>
                  </div>
                </div>
              </div>
              <div class="mega-panel-foot">
                <button type="button" class="mega-view-all" data-route="builds">
                  <span>View all prebuilt PCs</span>
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </button>
              </div>
            </div>

            <!-- PANEL 3: PERIPHERALS -->
            <div class="mega-panel" role="tabpanel" data-mega-panel="peripherals">
              <div class="mega-subgrid">
                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Peripherals" data-mega-q="Monitor" data-mega-fallback="Peripherals">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-monitor"/></svg>
                    <span>Monitors</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Peripherals" data-mega-q="IPS" data-mega-fallback="Peripherals">High-Refresh IPS</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Peripherals" data-mega-q="Monitor" data-mega-fallback="Peripherals">QHD &amp; 4K Gaming</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Peripherals" data-mega-q="Keyboard" data-mega-fallback="Peripherals">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-keyboard"/></svg>
                    <span>Keyboards</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Peripherals" data-mega-q="Mechanical" data-mega-fallback="Peripherals">Mechanical Switches</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Peripherals" data-mega-q="Wireless" data-mega-fallback="Peripherals">Wireless &amp; TKL</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Peripherals" data-mega-q="Mouse" data-mega-fallback="Peripherals">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-mouse"/></svg>
                    <span>Gaming Mice</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Peripherals" data-mega-q="Mouse" data-mega-fallback="Peripherals">Ultra-Light Esports</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Peripherals" data-mega-q="Wireless Mouse" data-mega-fallback="Peripherals">Wireless Gaming</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Peripherals" data-mega-q="Headset" data-mega-fallback="Peripherals">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-headset"/></svg>
                    <span>Audio &amp; Headsets</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Peripherals" data-mega-q="Headset" data-mega-fallback="Peripherals">Gaming Headsets</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Peripherals" data-mega-q="Mic" data-mega-fallback="Peripherals">Streaming Audio</button>
                  </div>
                </div>
              </div>
              <div class="mega-panel-foot">
                <button type="button" class="mega-view-all" data-mega-cat="Peripherals">
                  <span>View all peripherals</span>
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </button>
              </div>
            </div>

            <!-- PANEL 4: ACCESSORIES -->
            <div class="mega-panel" role="tabpanel" data-mega-panel="accessories">
              <div class="mega-subgrid">
                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Accessories" data-mega-q="Cable" data-mega-fallback="Accessories">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-cable"/></svg>
                    <span>Cables &amp; Mods</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Accessories" data-mega-q="Cable" data-mega-fallback="Accessories">Sleeved Extensions</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Accessories" data-mega-q="HDMI" data-mega-fallback="Accessories">DisplayPort &amp; HDMI</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Cooling" data-mega-q="ARGB" data-mega-fallback="Accessories">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-cooler"/></svg>
                    <span>ARGB Fans &amp; Hubs</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Cooling" data-mega-q="Fan" data-mega-fallback="Cooling">120mm / 140mm Fans</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Accessories" data-mega-q="Hub" data-mega-fallback="Accessories">PWM &amp; ARGB Hubs</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Accessories" data-mega-q="Thermal" data-mega-fallback="Accessories">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-layers"/></svg>
                    <span>Thermal &amp; Mounts</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Accessories" data-mega-q="Thermal" data-mega-fallback="Accessories">Thermal Paste &amp; Pads</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Accessories" data-mega-q="Mount" data-mega-fallback="Accessories">GPU Brackets &amp; Stands</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Accessories" data-mega-q="UPS" data-mega-fallback="Accessories">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-psu"/></svg>
                    <span>Power &amp; Connectivity</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Accessories" data-mega-q="UPS" data-mega-fallback="Accessories">UPS &amp; Surge Backup</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Accessories" data-mega-q="USB" data-mega-fallback="Accessories">Adapters &amp; Wi-Fi</button>
                  </div>
                </div>
              </div>
              <div class="mega-panel-foot">
                <button type="button" class="mega-view-all" data-mega-cat="Accessories">
                  <span>View all accessories</span>
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </button>
              </div>
            </div>

            <!-- PANEL 5: DEALS -->
            <div class="mega-panel" role="tabpanel" data-mega-panel="deals">
              <div class="mega-subgrid">
                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Graphics cards" data-mega-deals="1">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-gpu"/></svg>
                    <span>GPU Markdowns</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Graphics cards" data-mega-q="RTX" data-mega-deals="1">GeForce RTX Offers</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Graphics cards" data-mega-q="Radeon" data-mega-deals="1">Radeon RX Offers</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Processors" data-mega-deals="1">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-cpu"/></svg>
                    <span>CPU &amp; Board Deals</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Processors" data-mega-deals="1">Processor Discounts</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Motherboards" data-mega-deals="1">Motherboard Deals</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Storage" data-mega-deals="1">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-ssd"/></svg>
                    <span>RAM &amp; SSD Drops</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Memory" data-mega-deals="1">DDR4 &amp; DDR5 Deals</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Storage" data-mega-deals="1">NVMe SSD Offers</button>
                  </div>
                </div>

                <div class="mega-group">
                  <button type="button" class="mega-group-head" data-mega-cat="Cooling" data-mega-deals="1">
                    <svg class="mega-sub-ico" width="24" height="24" aria-hidden="true"><use href="#mm-cooler"/></svg>
                    <span>Cases &amp; Cooling</span>
                  </button>
                  <div class="mega-sublinks">
                    <button type="button" class="mega-sublink" data-mega-cat="Cooling" data-mega-deals="1">AIO &amp; Air Coolers</button>
                    <button type="button" class="mega-sublink" data-mega-cat="Cases" data-mega-deals="1">Airflow Cabinets</button>
                  </div>
                </div>
              </div>
              <div class="mega-panel-foot">
                <button type="button" class="mega-view-all" data-nav-deals>
                  <span>View all hardware deals</span>
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                </button>
              </div>
            </div>
          </div>

          <!-- RIGHT SECTION: FEATURED PC CARD -->
          <div class="mega-featured">
            <img src="/studio.webp" alt="Custom Gaming PC with illuminated yellow RGB fans" decoding="async">
            <div class="mega-featured-overlay">
              <div class="mega-featured-title">Build your own PC</div>
              <button type="button" class="mega-featured-cta" data-route="builder">
                <span>Start building</span>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
              </button>
            </div>
          </div>
        </div>
      </div>
    </header>
    <div class="mega-backdrop" id="megaBackdrop" aria-hidden="true"></div>

    <nav class="mobile-drawer" id="mobileDrawer" aria-label="Mobile navigation">
      <button data-route="home">HOME <span>&#8599;</span></button>
      <button data-route="catalog">ALL CATEGORIES <span>&#8599;</span></button>
      <button data-route="builder">CUSTOM PC <span>&#8599;</span></button>
      <button data-route="builds">PREBUILT PCS <span>&#8599;</span></button>
      <button type="button" data-mega-cat="Graphics cards">COMPONENTS (CPU / GPU / RAM) <span>&#8599;</span></button>
      <button type="button" data-mega-cat="Peripherals">PERIPHERALS <span>&#8599;</span></button>
      <button type="button" data-mega-cat="Accessories">ACCESSORIES <span>&#8599;</span></button>
      <button type="button" data-nav-deals>DEALS <span>&#8599;</span></button>
      <button data-route="contact">CONTACT <span>&#8599;</span></button>
      <button data-route="about">ABOUT US <span>&#8599;</span></button>
      <button data-route="guides">GUIDES <span>&#8599;</span></button>
      <button data-route="faqs">FAQS <span>&#8599;</span></button>
      <button data-do="cart">CART (0) <span>&#8599;</span></button>
      <button data-do="wish">WISHLIST · 0 <span>&#8599;</span></button>
      <button data-do="saved">SAVED BUILDS <span>&#8599;</span></button>
      <button data-do="account">SIGN IN <span>&#8599;</span></button>
      <button class="theme-toggle" type="button" role="switch" data-theme-toggle aria-label="Toggle Dark and Light mode">
        <span style="display:inline-flex;align-items:center;gap:8px">
          <svg class="theme-switch-icon theme-label-light" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></svg>
          <span class="theme-switch-track" aria-hidden="true"><span class="theme-switch-thumb"></span></span>
          <svg class="theme-switch-icon theme-label-dark" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        </span>
      </button>
      <button class="mobile-cta" data-route="builder">BUILD YOUR PC <span>&gt;</span></button>
    </nav>

    <main id="siteMain">
      <!-- PC BUILDER -->
      <section id="view-builder" class="view-section">
        <div class="bench">
          <div class="studio">
            <div class="studioTop"><span>GENZPC / ASSEMBLY</span><span id="installed"></span></div>
            <div id="machine" aria-label="Drag to rotate your PC"></div>
          </div>
          <div class="picker">
            <div class="buildTitle"><h1>BUILD YOUR <span class="key-phrase">PC.</span></h1><strong id="total"></strong></div>
            <div id="slots"></div>
            <div class="choiceHead">
              <div class="choiceHeading"><h2 id="choiceTitle">Processors</h2><span id="choiceCount" class="choiceCount" hidden></span></div>
              <div class="builderSearch" role="search">
                <svg width="15" height="15" aria-hidden="true"><use href="#search"/></svg>
                <input id="builderSearch" type="search" placeholder="Search processors…" aria-label="Search components in selected category" autocomplete="off" spellcheck="false">
                <button type="button" id="builderSearchClear" class="builderSearchClear" aria-label="Clear search" hidden>&times;</button>
              </div>
            </div>
            <div id="choices"></div>
            <div id="checks" role="status"></div>
            <div id="buildActions"></div>
          </div>
        </div>
      </section>

      <!-- BAG (CART / WISHLIST / SAVED) -->
      <section id="view-bag" class="view-section">
        <div class="bag">
          <div class="shopNav"></div>
          <div id="bagContents"></div>
        </div>
      </section>

      <!-- 1. HOME PAGE -->
      <section id="view-home" class="view-section active">
        <div class="showcase">
 <div class="photo-stage tile glow-target" aria-label="Featured systems" role="region">
  <img data-photo="studio" fetchpriority="high" alt="Panoramic gaming PC with illuminated fans, headphones and keyboard">
  <div class="slides"><button aria-label="Previous build"><svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="M20 12H4m7-7-7 7 7 7"/></svg></button><span aria-live="off">01 / 03</span><button aria-label="Next build"><svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="M4 12h16m-7-7 7 7-7 7"/></svg></button></div>
  <div class="caption"><small>01 &nbsp; / &nbsp; GAMING SERIES</small><h2>APEX GAMING RIGS</h2>
   <div class="choices"><button data-route="builds">EXPLORE BUILDS &nbsp; ↗</button><button data-route="contact">CUSTOM SPEC &nbsp; →</button></div>
  </div>
 </div>
 <div class="intro tile glow-target"><div class="hero-eyebrow"><span class="yellow-bullet"></span> THE NEXT GEN STANDARD / 2026</div>
 <h1 class="hero-headline">BUILT FOR <span class="key-phrase">GAMERS.</span><br>MADE FOR <span class="key-phrase">CREATORS.</span></h1>
 <p>YOUR COMPLETE PC &amp; GAMING TECHNOLOGY DESTINATION.<br>PLAY WITHOUT LIMITS.</p></div>
 <button class="prebuilt tile glow-target" data-route="builder"><img data-photo="bespoke" alt=""><span>CUSTOM PC &amp; PREBUILDS &nbsp; ↗</span></button>
 <div class="proof tile glow-target"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg><div>4–6 HR DELHI/NCR DELIVERY<small>EXPRESS DISPATCH</small></div></div>
 <div class="proof tile glow-target"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg><div>100% SEALED GENUINE PARTS<small>AUTHENTICITY GUARANTEED</small></div></div>
</div>
<div class="band"><div class="tile glow-target"><small>[ NOW ]</small><span>YOUR PASSION. YOUR <span class="key-phrase">PERFORMANCE.</span> YOUR TECHNOLOGY.</span></div><button class="tile glow-target" data-route="contact"><i></i>CUSTOM BUILDS OPEN &nbsp; ↗</button></div>
<div class="featured-grid">
          <div class="featured-sidebar">
            <div>
              <h2 class="featured-title">FEATURED<br><span class="key-phrase">RIGS</span></h2>
              <span class="featured-arrow-down">&#8595;</span>
            </div>
            <button class="sidebar-link" data-route="builds">
              <span>SEE ALL BUILDS</span>
              <span>&#8599;</span>
            </button>
          </div>

          <div class="featured-rows">
            <div class="build-row glow-target" data-build-id="01">
              <div class="build-num">01</div>
              <div class="build-meta">
                <div class="build-row-title">APEX GAMING<br>RIGS</div>
                <div class="build-row-cat">HIGH-FPS / IMMERSIVE PLAY</div>
                <p class="build-row-summary">Esports &amp; 1080p/1440p/4K builds starting from <span class="key-phrase price">₹50,000+</span>.</p>
              </div>
              <div class="build-thumb">
                <img data-photo="apex" alt="Apex Gaming Rig" />
              </div>
            </div>

            <div class="build-row glow-target" data-build-id="02">
              <div class="build-num">02</div>
              <div class="build-meta">
                <div class="build-row-title">CREATOR<br>WORKSTATIONS</div>
                <div class="build-row-cat">RENDER / EDIT / STREAM</div>
                <p class="build-row-summary">Multi-core editing, 3D &amp; streaming workstations starting from <span class="key-phrase price">₹90,000+</span>.</p>
              </div>
              <div class="build-thumb">
                <img data-photo="creator" alt="Creator Workstation Setup" />
              </div>
            </div>

            <div class="build-row glow-target" data-build-id="03">
              <div class="build-num">03</div>
              <div class="build-meta">
                <div class="build-row-title">BESPOKE<br>CUSTOM BUILDS</div>
                <div class="build-row-cat">TAILORED TO YOUR BUDGET</div>
                <p class="build-row-summary">Hand-picked around <span class="key-phrase">target budget</span>, desk footprint, and aesthetic direction.</p>
              </div>
              <div class="build-thumb">
                <img data-photo="bespoke" alt="Bespoke Custom PC Hardware" />
              </div>
            </div>

            <div class="build-row glow-target" data-build-id="04">
              <div class="build-num">04</div>
              <div class="build-meta">
                <div class="build-row-title">AI, THREADRIPPER &amp; XEON WORKSTATIONS</div>
                <div class="build-row-cat">ENTERPRISE / 3D / LOCAL AI</div>
                <p class="build-row-summary"><span class="key-phrase">Multi-GPU &amp; ECC memory</span> ready for LLM training, rendering, CAD &amp; 24/7 studio workloads.</p>
              </div>
              <div class="build-thumb">
                <img data-photo="tower" alt="AI and Threadripper Workstation" />
              </div>
            </div>
          </div>
        </div>

        <!-- 1.5 BUILD ARCHITECTURE (3-COLUMN HAIRLINE CARDS) -->
        <!-- 1.3 KEY STATS BENTO STRIP -->
        <div class="bento-strip">
          <div class="bento-cell glow-target">
            <span class="bento-kicker">01 / PRICING</span>
            <div class="bento-title">BEST VALUE</div>
            <p class="bento-desc">Better Pricing Than Competitors</p>
          </div>
          <div class="bento-cell glow-target">
            <span class="bento-kicker">02 / DELIVERY</span>
            <div class="bento-title">4–6 HRS</div>
            <p class="bento-desc">Delhi/NCR Express Delivery (+ Pan-India Shipping)</p>
          </div>
          <div class="bento-cell glow-target">
            <span class="bento-kicker">03 / VALIDATION</span>
            <div class="bento-title">QC TESTED</div>
            <p class="bento-desc">Thermal &amp; Stability Stress-Test on Every PC</p>
          </div>
          <div class="bento-cell glow-target">
            <span class="bento-kicker">04 / WARRANTY</span>
            <div class="bento-title">100% GENUINE</div>
            <p class="bento-desc">Sealed Hardware (GST Invoice &amp; Brand Warranty)</p>
          </div>
        </div>

        <!-- 1.4 FEATURED BUILDS SECTION -->
        <section class="arch-section" aria-label="Build architecture">
          <div class="arch-header">
            <span class="yellow-bullet"></span>
            <span>02 / BUILD ARCHITECTURE — FROM SPEC TO PLAY.</span>
          </div>
          <div class="arch-grid">
            <div class="arch-card glow-target">
              <div class="arch-step">01</div>
              <div class="arch-title">SPEC &amp; ADVISE</div>
              <p class="arch-desc">Tell us your games, creative software, or budget. We balance <span class="key-phrase">CPU, GPU, memory, and airflow</span> with zero bottlenecking or upselling.</p>
            </div>
            <div class="arch-card is-featured glow-target">
              <div class="arch-step">02</div>
              <div class="arch-title">BUILD &amp; TUNE</div>
              <p class="arch-desc">Precision assembly using <span class="key-phrase">factory-sealed components</span>, clean cable routing, XMP/EXPO profiling, BIOS tuning, and thermal/stability stress tests.</p>
            </div>
            <div class="arch-card glow-target">
              <div class="arch-step">03</div>
              <div class="arch-title">PLAY &amp; CREATE</div>
              <p class="arch-desc">Hand-delivered in <span class="key-phrase">4–6 hours</span> across Delhi/NCR or double-boxed Pan-India insured shipping with GST invoice and recorded serial sheet.</p>
            </div>
          </div>
        </section>

        <!-- 1.6 BRAND PHILOSOPHY & OFFERINGS SPLIT SECTION -->
        <div class="split-section">
          <div class="asterisk-cell">
            <div class="asterisk-box" aria-hidden="true">
              <svg width="92" height="92" viewBox="0 0 100 100" fill="currentColor">
                <rect x="42" y="5" width="16" height="90" />
                <rect x="5" y="42" width="90" height="16" />
                <rect x="42" y="5" width="16" height="90" transform="rotate(45 50 50)" />
                <rect x="42" y="5" width="16" height="90" transform="rotate(-45 50 50)" />
              </svg>
            </div>
          </div>

          <div class="philosophy-cell">
            <h2 class="philosophy-headline">BUILT TO<br><span class="key-phrase">PERFORM.</span></h2>
            <p class="philosophy-copy">
              WE DELIVER <span class="key-phrase">TRANSPARENT PRICING</span>, QUALITY HARDWARE, HONEST HARDWARE PAIRING, AND 4–6 HR DELHI/NCR EXPRESS DELIVERY. FROM YOUR FIRST SETUP TO YOUR ULTIMATE BATTLESTATION, WE ENGINEER SYSTEMS THAT DELIVER <span class="key-phrase">REAL VALUE</span>.
            </p>
            <button class="sidebar-link" data-route="about" style="max-width: 220px;">
              <span>OUR COMMITMENT &gt;</span>
              <span>&#8599;</span>
            </button>
          </div>

          <div class="vertical-label-cell">
            <span class="vertical-label-text">WHAT WE OFFER</span>
            <span style="font-size:20px;">&#8594;</span>
          </div>

          <div class="accordion-cell" id="homeAccordion">
            <div class="acc-item">
              <button class="acc-trigger" type="button">
                <span class="acc-num">01</span>
                <span>CUSTOM PC BUILDS</span>
                <span class="acc-icon">+</span>
              </button>
              <div class="acc-panel">
                <span class="key-phrase">100% tailored</span> configurations engineered around your specific workload, aesthetic, and budget—stress-tested before delivery.
              </div>
            </div>
            <div class="acc-item">
              <button class="acc-trigger" type="button">
                <span class="acc-num">02</span>
                <span>GAMING &amp; CREATOR PCS</span>
                <span class="acc-icon">+</span>
              </button>
              <div class="acc-panel">
                High-FPS competitive gaming rigs and heavy-duty creator workstations built for <span class="key-phrase">4K editing</span>, 3D rendering, and streaming.
              </div>
            </div>
            <div class="acc-item">
              <button class="acc-trigger" type="button">
                <span class="acc-num">03</span>
                <span>PC COMPONENTS</span>
                <span class="acc-icon">+</span>
              </button>
              <div class="acc-panel">
                Latest-generation processors, graphics cards, motherboards, high-speed <span class="key-phrase">DDR5 RAM</span>, NVMe SSDs, and precision cooling.
              </div>
            </div>
            <div class="acc-item">
              <button class="acc-trigger" type="button">
                <span class="acc-num">04</span>
                <span>PERIPHERALS &amp; GEAR</span>
                <span class="acc-icon">+</span>
              </button>
              <div class="acc-panel">
                Responsive <span class="key-phrase">mechanical keyboards</span>, ultra-light gaming mice, studio-grade headsets, and complete desk accessories.
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- 2. ABOUT PAGE -->
      <section id="view-about" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> 02 / ABOUT GENZPC</div>
            <h1 class="page-h1">TECHNOLOGY<br><span class="key-phrase">WITHOUT LIMITS.</span></h1>
          </div>
          <p class="page-intro">
            AT GENZPC, WE DON'T JUST SELL HARDWARE—WE HELP YOU <span class="key-phrase">BUILD EXPERIENCES</span>, ACHIEVE GOALS, AND UNLOCK NEW POSSIBILITIES.
          </p>
        </div>

        <div class="grid-2">
          <div class="grid-cell">
            <span class="cell-tag">01 / OUR MISSION</span>
            <p class="cell-big-text">
              TO MAKE QUALITY TECHNOLOGY <span class="key-phrase">ACCESSIBLE TO EVERYONE</span> BY UNITING RELIABLE HARDWARE, PERFORMANCE-DRIVEN SYSTEMS, AND COMPETITIVE VALUE.
            </p>
          </div>
          <div class="grid-cell">
            <span class="cell-tag yellow">02 / OUR VISION</span>
            <p class="cell-big-text">
              TO BE THE MOST TRUSTED DESTINATION FOR <span class="key-phrase">GAMERS, CREATORS, AND TECH ENTHUSIASTS</span> THROUGH UNMATCHED QUALITY AND SERVICE.
            </p>
          </div>
        </div>

        <div class="commitment-banner">
          <div class="commitment-label">OUR<br>COMMITMENT</div>
          <p class="commitment-statement">
            WE BELIEVE TRUST IS BUILT THROUGH <span class="key-phrase">TRANSPARENCY</span>, QUALITY, AND A CUSTOMER-FIRST APPROACH. YOUR REQUIREMENTS MATTER TO US—WHETHER YOU ARE BUILDING YOUR FIRST PC OR UPGRADING YOUR ULTIMATE BATTLESTATION.
          </p>
        </div>

        <div class="section-bar">WHY CHOOSE GENZPC — 4 PILLARS</div>

        <div class="grid-4">
          <div class="grid-4-cell glow-target">
            <div class="grid-4-num">01</div>
            <div class="grid-4-title">HONEST GUIDANCE</div>
            <p class="grid-4-desc">Straightforward advice to help you choose the exact hardware you need—<span class="key-phrase">no unnecessary upselling</span>.</p>
          </div>
          <div class="grid-4-cell glow-target">
            <div class="grid-4-num">02</div>
            <div class="grid-4-title">CURATED HARDWARE</div>
            <p class="grid-4-desc">Every processor, graphics card, and component is carefully selected for <span class="key-phrase">proven reliability</span>.</p>
          </div>
          <div class="grid-4-cell glow-target">
            <div class="grid-4-num">03</div>
            <div class="grid-4-title">VALUE ENGINEERED</div>
            <p class="grid-4-desc">Performance and value-focused configurations built to maximize output <span class="key-phrase">within your budget</span>.</p>
          </div>
          <div class="grid-4-cell glow-target">
            <div class="grid-4-num">04</div>
            <div class="grid-4-title">CUSTOMER FIRST</div>
            <p class="grid-4-desc">Dedicated support and transparency from initial consultation to <span class="key-phrase">post-build setup</span>.</p>
          </div>
        </div>
      </section>

      <!-- 3. CATALOG / WHAT WE OFFER PAGE -->
      <section id="view-catalog" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> 03 / WHAT WE OFFER</div>
            <h1 class="page-h1">EVERYTHING<br>UNDER <span class="key-phrase">ONE ROOF.</span></h1>
          </div>
          <p class="page-intro">
            FROM HIGH-PERFORMANCE RIGS TO ESSENTIAL ACCESSORIES, EXPLORE OUR <span class="key-phrase">COMPLETE HARDWARE LINEUP</span>.
          </p>
        </div>

        <div class="catalog-grid-view">
          <button type="button" class="catalog-card glow-target" data-catalog-cat="builds">
            <div class="catalog-card-num">01</div>
            <div>
              <h2 class="catalog-card-title">GAMING PCS</h2>
              <p class="catalog-card-desc">Competitive esports and <span class="key-phrase">1440p/4K</span> rigs engineered for sustained frame rates and low thermals.</p>
            </div>
          </button>
          <button type="button" class="catalog-card glow-target" data-catalog-cat="builder">
            <div class="catalog-card-num">02</div>
            <div>
              <h2 class="catalog-card-title">CUSTOM PC BUILDS</h2>
              <p class="catalog-card-desc">100% custom-configured builds with <span class="key-phrase">live compatibility checks</span> and 3D inspection.</p>
            </div>
          </button>
          <button type="button" class="catalog-card glow-target" data-catalog-cat="builds">
            <div class="catalog-card-num">03</div>
            <div>
              <h2 class="catalog-card-title">CREATOR &amp; WORKSTATION PCS</h2>
              <p class="catalog-card-desc">Threadripper, Xeon, and <span class="key-phrase">multi-GPU</span> workstations built for 4K editing, 3D rendering, CAD, and local AI.</p>
            </div>
          </button>
          <button type="button" class="catalog-card glow-target" data-catalog-cat="shop">
            <div class="catalog-card-num">04</div>
            <div>
              <h2 class="catalog-card-title">PC COMPONENTS</h2>
              <p class="catalog-card-desc"><span class="key-phrase">Factory-sealed</span> processors, GPUs, motherboards, DDR5 memory, NVMe SSDs, PSUs, and cooling.</p>
            </div>
          </button>
          <button type="button" class="catalog-card glow-target" data-catalog-cat="shop">
            <div class="catalog-card-num">05</div>
            <div>
              <h2 class="catalog-card-title">GAMING PERIPHERALS</h2>
              <p class="catalog-card-desc">Mechanical keyboards, precision gaming mice, studio headsets, and <span class="key-phrase">high-refresh monitors</span>.</p>
            </div>
          </button>
          <button type="button" class="catalog-card glow-target" data-catalog-cat="shop">
            <div class="catalog-card-num">06</div>
            <div>
              <h2 class="catalog-card-title">PC ACCESSORIES</h2>
              <p class="catalog-card-desc">Sleeved cables, vertical GPU mounts, thermal pastes, fan controllers, and <span class="key-phrase">desk essentials</span>.</p>
            </div>
          </button>
        </div>

        <section id="shop" aria-label="Shop components">
          <div class="bar">
            <label class="query"><svg><use href="#search"/></svg><input type="search" id="query" aria-label="Search components" placeholder="Search components, brands or specs"></label>
            <div class="tools">
              <button id="compareBtn"><svg><use href="#compare"/></svg>Compare <b id="count">0</b></button>
              <button id="filter" aria-label="Filters"><svg><use href="#filters"/></svg>Filters<span id="applied"></span></button><select aria-label="Sort products" id="sort"><option value="low" selected>Price: low to high</option><option value="high">Price: high to low</option><option value="deals">Biggest discount</option><option value="featured">Featured</option><option value="rating">Top rated</option><option value="az">Name: A–Z</option></select>
              <a href="#home" data-do="account" aria-label="Account"><svg><use href="#account"/></svg></a>
            </div>
          </div>
          <div class="chips" id="categories"></div>
          <div class="results" aria-live="polite" id="summary" hidden></div>
          <div id="cards"></div>
        </section>
      </section>

      <!-- 4. BUILDS SHOWCASE PAGE -->
      <section id="view-builds" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> 01B / SIGNATURE LINEUP</div>
            <h1 class="page-h1">FEATURED<br><span class="key-phrase">RIGS</span> &amp; TIERS.</h1>
          </div>
          <p class="page-intro">
            SELECT A BASE ARCHITECTURE OR <span class="key-phrase">START FROM SCRATCH</span> WITH OUR BUILD SPECIALISTS.
          </p>
        </div>

        <div class="featured-rows" style="border-bottom: var(--border);">
          <div class="build-row glow-target" data-build-id="01">
            <div class="build-num">01</div>
            <div class="build-meta">
              <div class="build-row-title">TIER 01 · APEX GAMING RIGS</div>
              <div class="build-row-cat">STARTING FROM <span class="key-phrase price">₹50,000+</span> (ESPORTS &amp; 1080P/1440P/4K)</div>
              <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
                <button class="btn-brutal yellow" type="button" data-prefill="GAMING"><span>SPEC THIS TIER</span><span>&#8599;</span></button>
                <button class="btn-brutal" type="button" data-route="builder"><span>OPEN 3D BUILDER</span><span>&gt;</span></button>
              </div>
            </div>
            <div class="build-thumb">
              <img data-photo="apex" alt="Apex Gaming Rig" />
            </div>
          </div>

          <div class="build-row is-highlight glow-target" data-build-id="02">
            <div class="build-num">02</div>
            <div class="build-meta">
              <div class="build-row-title">TIER 02 · CREATOR WORKSTATIONS</div>
              <div class="build-row-cat">STARTING FROM <span class="key-phrase price">₹90,000+</span> (EDITING, 3D &amp; STREAMING)</div>
              <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
                <button class="btn-brutal yellow" type="button" data-prefill="WORKSTATION"><span>SPEC THIS TIER</span><span>&#8599;</span></button>
                <button class="btn-brutal" type="button" data-route="builder"><span>OPEN 3D BUILDER</span><span>&gt;</span></button>
              </div>
            </div>
            <div class="build-thumb">
              <img data-photo="creator" alt="Creator Workstation" />
            </div>
          </div>

          <div class="build-row glow-target" data-build-id="03">
            <div class="build-num">03</div>
            <div class="build-meta">
              <div class="build-row-title">TIER 03 · BESPOKE CUSTOM BUILDS</div>
              <div class="build-row-cat">CUSTOM FROM <span class="key-phrase price">₹45,000+</span> (OR QUOTE ON REQUEST)</div>
              <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
                <button class="btn-brutal yellow" type="button" data-prefill="CONTENT CREATION"><span>SPEC THIS TIER</span><span>&#8599;</span></button>
                <button class="btn-brutal" type="button" data-route="builder"><span>OPEN 3D BUILDER</span><span>&gt;</span></button>
              </div>
            </div>
            <div class="build-thumb">
              <img data-photo="bespoke" alt="Bespoke Custom Build" />
            </div>
          </div>

          <div class="build-row is-highlight glow-target" data-build-id="04">
            <div class="build-num">04</div>
            <div class="build-meta">
              <div class="build-row-title">TIER 04 · AI, THREADRIPPER &amp; XEON WORKSTATIONS</div>
              <div class="build-row-cat"><span class="key-phrase">QUOTE ON REQUEST</span> (ENTERPRISE &amp; GST INVOICING AVAILABLE)</div>
              <div style="display:flex;flex-wrap:wrap;gap:8px;margin-top:8px;">
                <button class="btn-brutal yellow" type="button" data-prefill="WORKSTATION"><span>REQUEST ENTERPRISE QUOTE</span><span>&#8599;</span></button>
                <button class="btn-brutal" type="button" data-route="builder"><span>OPEN 3D BUILDER</span><span>&gt;</span></button>
              </div>
            </div>
            <div class="build-thumb">
              <img data-photo="tower" alt="AI Threadripper Xeon Workstation" />
            </div>
          </div>
        </div>
      </section>

      <!-- 5. GUIDES & BRAND CONSISTENCY PAGE -->
      <section id="view-guides" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> 05 / BRAND &amp; BUYER GUIDES</div>
            <h1 class="page-h1">PLAY WITHOUT<br><span class="key-phrase">LIMITS.</span></h1>
          </div>
          <p class="page-intro">
            <span class="key-phrase">OFFICIAL GENZPC LOGO</span>, DARK/LIGHT EDITORIAL TOKENS, AND HAIRLINE BENTO RULES FOR CLIENT REVIEW.
          </p>
        </div>

        <div class="grid-2">
          <div class="grid-cell">
            <span class="cell-tag yellow">BRAND TAGLINES</span>
            <div style="display:flex; flex-direction:column; gap:14px; margin-top:8px;">
              <div style="border:var(--border); padding:16px; background:var(--surface); font-weight:700; text-transform:uppercase;">
                01 / GENZPC – BUILT FOR <span class="key-phrase">GAMERS.</span> MADE FOR <span class="key-phrase">CREATORS.</span>
              </div>
              <div style="border:var(--border); padding:16px; background:var(--surface); font-weight:700; text-transform:uppercase;">
                02 / YOUR PASSION. YOUR <span class="key-phrase">PERFORMANCE.</span> YOUR TECHNOLOGY.
              </div>
              <div style="border:var(--border); padding:16px; background:var(--yellow); color:#080808; font-weight:700; text-transform:uppercase;">
                03 / PLAY WITHOUT LIMITS.
              </div>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:10px;margin-top:20px;">
              <button type="button" class="btn-brutal" data-route="faqs"><span>READ FAQS</span><span>&#8599;</span></button>
              <button type="button" class="btn-brutal" data-route="warranty"><span>WARRANTY POLICY</span><span>&#8599;</span></button>
              <button type="button" class="btn-brutal" data-route="shipping"><span>SHIPPING &amp; RETURNS</span><span>&#8599;</span></button>
            </div>
          </div>
          <div class="grid-cell">
            <span class="cell-tag">OFFICIAL BRAND TOKENS</span>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:8px;">
              <div style="border:var(--border); padding:14px; background:#080808; color:#FFFFFF;">
                <div style="font-size:11px; font-weight:700;">PITCH BLACK</div>
                <div style="font-family:var(--font-display); font-size:24px;">#080808</div>
              </div>
              <div style="border:var(--border); padding:14px; background:#141414; color:#FFFFFF;">
                <div style="font-size:11px; font-weight:700;">CHARCOAL SURFACE</div>
                <div style="font-family:var(--font-display); font-size:24px;">#141414</div>
              </div>
              <div style="border:var(--border); padding:14px; background:#FFD400; color:#080808;">
                <div style="font-size:11px; font-weight:700;">BRAND YELLOW-GOLD</div>
                <div style="font-family:var(--font-display); font-size:24px;">#FFD400</div>
              </div>
              <div style="border:var(--border); padding:14px; background:#FFFFFF; color:#080808;">
                <div style="font-size:11px; font-weight:700;">CRISP WHITE</div>
                <div style="font-family:var(--font-display); font-size:24px;">#FFFFFF</div>
              </div>
            </div>
            <p style="font-size:12px; font-weight:600; text-transform:uppercase; margin:16px 0 0; color:var(--muted);">
              EDITORIAL HAIRLINE GRID (DARK &amp; LIGHT) · GEOMETRIC SANS-SERIF (SPACE GROTESK) + ANTON DISPLAY · 0PX RADIUS
            </p>
          </div>
        </div>
      </section>

      <!-- 6. BUILD YOUR PC / CONTACT PAGE -->
      <section id="view-contact" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> 04 / BUILD YOUR PC</div>
            <h1 class="page-h1">START YOUR<br><span class="key-phrase">BUILD.</span></h1>
          </div>
          <p class="page-intro">
            TELL US YOUR BUDGET, YOUR GAMES, OR YOUR WORKLOAD. OUR SPECIALISTS WILL SPEC OUT <span class="key-phrase">YOUR IDEAL RIG</span>.
          </p>
        </div>

        <div class="contact-layout">
          <div class="form-panel">
            <form id="buildInquiryForm" novalidate>
              <div class="form-field">
                <label class="form-label" for="fieldName">01 / YOUR NAME</label>
                <input class="form-input" id="fieldName" type="text" placeholder="ENTER YOUR FULL NAME" required />
              </div>

              <div class="form-field">
                <label class="form-label" for="fieldContact">02 / EMAIL / PHONE</label>
                <input class="form-input" id="fieldContact" type="text" placeholder="{{ App\Shop::CONTACT['email'] }} OR {{ App\Shop::CONTACT['phone_display'] }}" required />
              </div>

              <div class="form-field">
                <span class="form-label">03 / PRIMARY USE</span>
                <div class="tag-group" id="primaryUseTags">
                  <button type="button" class="use-tag selected" data-use="GAMING">GAMING</button>
                  <button type="button" class="use-tag" data-use="CONTENT CREATION">CONTENT CREATION</button>
                  <button type="button" class="use-tag" data-use="WORKSTATION">WORKSTATION</button>
                  <button type="button" class="use-tag" data-use="UPGRADE">UPGRADE</button>
                </div>
              </div>

              <div class="form-field">
                <label class="form-label" for="fieldBudget">04 / TARGET BUDGET (INR)</label>
                <input class="form-input" id="fieldBudget" type="text" placeholder="E.G. ₹50,000 – ₹3,00,000+" required />
              </div>

              <div class="form-field">
                <label class="form-label" for="fieldNotes">05 / SPECIFIC PARTS OR REQUIREMENTS</label>
                <textarea class="form-textarea" id="fieldNotes" rows="4" placeholder="MENTION GAMES, SOFTWARE (BLENDER, PREMIERE), CASE SIZE, OR PREFERRED GPU/CPU"></textarea>
              </div>

              <button type="submit" class="btn-brutal yellow glow-target">
                <span>GET MY CUSTOM SPEC</span>
                <span>&#8594;</span>
              </button>
            </form>

            <div class="spec-receipt" id="specReceipt" role="status"></div>
          </div>

          <aside class="contact-sidebar">
            <div>
              <span class="cell-tag">HOW IT WORKS</span>
              <h3 style="font-family:var(--font-display); font-size:34px; line-height:0.95; margin:8px 0 16px; text-transform:uppercase;">
                ZERO UPSELLING.<br>PURE <span class="key-phrase">PERFORMANCE.</span>
              </h3>
              <p style="font-size:13px; line-height:1.5; font-weight:600; text-transform:uppercase;">
                EVERY CONSULTATION INCLUDES A LINE-BY-LINE PART BREAKDOWN, THERMAL &amp; BOTTLENECK CHECK, AND <span class="key-phrase">TRANSPARENT PRICING</span>.
              </p>
              <div style="margin-top:20px; padding-top:18px; border-top:var(--border); font-size:13px; line-height:1.65;">
                <div><strong>EMAIL:</strong> <a href="mailto:{{ App\Shop::CONTACT['email'] }}" style="color:inherit;text-decoration:none">{{ App\Shop::CONTACT['email'] }}</a></div>
                <div><strong>WHATSAPP / PHONE:</strong> <a href="{{ App\Shop::CONTACT['phone_href'] }}" style="color:inherit;text-decoration:none">{{ App\Shop::CONTACT['phone_display'] }}</a> · <a href="{{ App\Shop::CONTACT['whatsapp_href'] }}" target="_blank" rel="noopener noreferrer" style="color:var(--yellow);text-decoration:none">WhatsApp &#8599;</a></div>
                <div><strong>STORE:</strong> {{ App\Shop::CONTACT['address'] }}</div>
                <div><strong>SOCIAL:</strong> <a href="{{ App\Shop::CONTACT['facebook'] }}" target="_blank" rel="noopener noreferrer" style="color:inherit">Facebook</a> · <a href="{{ App\Shop::CONTACT['instagram'] }}" target="_blank" rel="noopener noreferrer" style="color:inherit">Instagram</a> · <a href="{{ App\Shop::CONTACT['youtube'] }}" target="_blank" rel="noopener noreferrer" style="color:inherit">YouTube</a></div>
              </div>
            </div>
            <div style="border-top:var(--border); padding-top:18px; font-size:12px; font-weight:700; text-transform:uppercase; color:var(--yellow);">
              STATUS: CUSTOM BUILDS OPEN &#9679; 4–6 HR DELHI/NCR DELIVERY
            </div>
          </aside>
        </div>
      </section>

      <!-- EXTRA PAGE 1: FAQS -->
      <section id="view-faqs" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> EXTRA / FAQS</div>
            <h1 class="page-h1">FREQUENTLY<br>ASKED <span class="key-phrase">QUESTIONS.</span></h1>
          </div>
          <p class="page-intro">
            PRE-SALE TRUST, <span class="key-phrase">TESTING STANDARDS</span>, DELIVERY WINDOWS, AND PAYMENT CLARITY.
          </p>
        </div>

        <div class="policy-grid">
          <article class="policy-cell">
            <h2>Q1 / QUOTE &amp; PRICING</h2>
            <p>Use the Interactive PC Builder for <span class="key-phrase">live pricing</span> or message us on <a href="{{ App\Shop::CONTACT['whatsapp_href'] }}" target="_blank" rel="noopener noreferrer" style="color:inherit">WhatsApp ({{ App\Shop::CONTACT['phone_display'] }})</a> for a transparent line-by-line GST quote.</p>
          </article>
          <article class="policy-cell">
            <h2>Q2 / CUSTOM PARTS</h2>
            <p>100% custom-configured builds with <span class="key-phrase">zero forced bundles</span>. Every component is chosen for your exact workload and budget.</p>
          </article>
          <article class="policy-cell">
            <h2>Q3 / GENUINE PARTS</h2>
            <p>Every component is brand-new, <span class="key-phrase">factory-sealed</span>, and delivered with an official GST invoice and manufacturer warranty.</p>
          </article>
          <article class="policy-cell">
            <h2>Q4 / TESTING &amp; TUNING</h2>
            <p>Clean cable management, XMP/EXPO memory profiling, and multi-hour <span class="key-phrase">thermal &amp; stability stress testing</span> before dispatch.</p>
          </article>
          <article class="policy-cell">
            <h2>Q5 / DELIVERY COVERAGE</h2>
            <p><span class="key-phrase">4–6 hour express delivery</span> across Delhi/NCR post-QC, plus multi-layer double-boxed insured Pan-India shipping.</p>
          </article>
          <article class="policy-cell">
            <h2>Q6 / PAYMENTS</h2>
            <p>UPI, Net Banking, Cards, and <span class="key-phrase">GST bank transfers</span> supported.</p>
          </article>
        </div>
      </section>

      <!-- EXTRA PAGE 2: WARRANTY & SUPPORT POLICY -->
      <section id="view-warranty" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> EXTRA / WARRANTY &amp; SUPPORT</div>
            <h1 class="page-h1">WARRANTY &amp;<br><span class="key-phrase">SUPPORT</span> POLICY.</h1>
          </div>
          <p class="page-intro">
            OFFICIAL BRAND WARRANTY COVERAGE, SERIAL TRACKING, AND <span class="key-phrase">POST-BUILD TECHNICAL ASSISTANCE</span>.
          </p>
        </div>

        <div class="policy-grid">
          <article class="policy-cell">
            <h2>COMPONENT WARRANTY</h2>
            <p>All parts carry official brand/manufacturer warranty (typically <span class="key-phrase">1–5 years</span> depending on the component).</p>
          </article>
          <article class="policy-cell">
            <h2>SERIAL &amp; WARRANTY SHEET</h2>
            <p>Every custom build is handed over with a <span class="key-phrase">recorded serial-number list</span> alongside your official GST invoice for seamless claims.</p>
          </article>
          <article class="policy-cell">
            <h2>POST-BUILD SUPPORT</h2>
            <p><span class="key-phrase">Free remote and WhatsApp troubleshooting</span> (<a href="{{ App\Shop::CONTACT['phone_href'] }}" style="color:inherit;text-decoration:none">{{ App\Shop::CONTACT['phone_display'] }}</a> / <a href="mailto:{{ App\Shop::CONTACT['email'] }}" style="color:inherit;text-decoration:none">{{ App\Shop::CONTACT['email'] }}</a>) for setup, drivers, and diagnostics.</p>
          </article>
          <article class="policy-cell">
            <h2>CARRY-IN / PICKUP SUPPORT</h2>
            <p><span class="key-phrase">Delhi/NCR</span> RMA coordination and bench diagnostics at 307, 3rd Floor, 93 Ashok Bhawan, Nehru Place, New Delhi - 110019. Physical/liquid damage or unauthorized overclocking voids warranty.</p>
          </article>
        </div>
      </section>

      <!-- EXTRA PAGE 3: SHIPPING, RETURNS & CANCELLATION -->
      <section id="view-shipping" class="view-section">
        <div class="page-hero">
          <div>
            <div class="page-kicker"><span class="yellow-bullet"></span> EXTRA / SHIPPING &amp; RETURNS</div>
            <h1 class="page-h1">SHIPPING, RETURNS<br>&amp; <span class="key-phrase">CANCELLATION.</span></h1>
          </div>
          <p class="page-intro">
            EXPRESS DELHI/NCR HANDOVER, PAN-INDIA INSURED TRANSIT, AND <span class="key-phrase">DOA PROTECTION</span> TERMS.
          </p>
        </div>

        <div class="policy-grid">
          <article class="policy-cell">
            <h2>LOCAL DELIVERY (DELHI/NCR)</h2>
            <p><span class="key-phrase">4–6 hour express delivery</span> window post-QC completion, or scheduled store pickup at Nehru Place, New Delhi.</p>
          </article>
          <article class="policy-cell">
            <h2>PAN-INDIA INSURED SHIPPING</h2>
            <p>Multi-layer foam protection inside double-boxed packaging with <span class="key-phrase">full transit insurance</span> and live tracking ID.</p>
          </article>
          <article class="policy-cell">
            <h2>UNBOXING VIDEO MANDATE</h2>
            <p>A <span class="key-phrase">continuous, uncut unboxing video</span> from sealed outer packaging is required for any transit damage or missing-item claims.</p>
          </article>
          <article class="policy-cell">
            <h2>RETURNS &amp; CANCELLATION</h2>
            <p><strong>Returns:</strong> Custom builds are <span class="key-phrase">non-returnable once dispatched</span>, except DOA parts verified <span class="key-phrase">within 48 hours</span>. <strong>Cancellation:</strong> Allowed <span class="key-phrase">before assembly begins</span>; a restocking fee may apply after component unboxing.</p>
          </article>
        </div>
      </section>
    </main>

    <!-- PERSISTENT GLOBAL FOOTER -->
    <footer class="site-footer">
      <button class="footer-cta glow-target" data-route="contact">
        <span>LET'S BUILD<br>SOMETHING<br>POWERFUL.</span>
        <span class="footer-cta-arrow">&#8594;</span>
      </button>

      <div class="footer-newsletter">
        <div class="footer-label">SUBSCRIBE FOR DROPS &amp; DEALS</div>
        <form class="newsletter-form" id="newsletterForm">
          <input type="email" id="newsletterEmail" placeholder="ENTER YOUR EMAIL" required />
          <button type="submit">SUBSCRIBE</button>
        </form>
      </div>

      <div class="footer-socials">
        <div class="footer-label">FOLLOW US</div>
        <div class="social-links">
          <a class="social-btn" href="{{ App\Shop::CONTACT['facebook'] }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook">FB.</a>
          <a class="social-btn" href="{{ App\Shop::CONTACT['instagram'] }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram">IG.</a>
          <a class="social-btn" href="{{ App\Shop::CONTACT['youtube'] }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube">YT.</a>
          <a class="social-btn" href="{{ App\Shop::CONTACT['whatsapp_href'] }}" target="_blank" rel="noopener noreferrer" aria-label="WhatsApp">WA.</a>
        </div>
      </div>
    </footer>

    <div class="footer-legal-bar">
      <div>307, 3RD FLOOR, 93 ASHOK BHAWAN, NEHRU PLACE, NEW DELHI - 110019 · <a href="mailto:{{ App\Shop::CONTACT['email'] }}" style="color:inherit;text-decoration:none">{{ strtoupper(App\Shop::CONTACT['email']) }}</a> · <a href="{{ App\Shop::CONTACT['phone_href'] }}" style="color:inherit;text-decoration:none">{{ App\Shop::CONTACT['phone_display'] }}</a></div>
      <div class="footer-policy-links"><a href="/support" style="color:inherit">ORDER SUPPORT</a><a href="/policies" style="color:inherit">STORE POLICIES</a>
        <button type="button" data-route="faqs">FAQS</button>
        <button type="button" data-route="warranty">WARRANTY &amp; SUPPORT</button>
        <button type="button" data-route="shipping">SHIPPING, RETURNS &amp; CANCELLATION</button>
      </div>
    </div>
  </div>

  <!-- MODAL FOR RIG DETAILS & BRAND SYSTEM -->
  <div class="modal-backdrop" id="infoModal" role="dialog" aria-modal="true">
    <div class="modal-box">
      <div class="modal-header">
        <span id="modalTitle">SPEC PREVIEW</span>
        <button class="modal-close" id="modalCloseBtn" type="button" aria-label="Close modal">&#10005;</button>
      </div>
      <div class="modal-body" id="modalBody"></div>
    </div>
  </div>

  <div class="toast-bar" id="toastBar" role="status"></div>
<svg xmlns="http://www.w3.org/2000/svg" style="display:none" aria-hidden="true">
<symbol id="search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/></symbol>
<symbol id="compare" viewBox="0 0 24 24"><path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/></symbol>
<symbol id="account" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 20a7 7 0 0 1 14 0"/></symbol>
<symbol id="arrow" viewBox="0 0 24 24"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></symbol>
<symbol id="next" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
<symbol id="filters" viewBox="0 0 24 24"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="17" x2="20" y2="17"/><circle cx="9" cy="7" r="2"/><circle cx="15" cy="17" r="2"/></symbol>
<symbol id="grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
<symbol id="gpu" viewBox="0 0 24 24"><path d="M1 3h2v18M3 5h17q2 0 2 2v9H3m3 0v3h9v-3"/><circle cx="8" cy="10.5" r="3"/><circle cx="17" cy="10.5" r="3"/></symbol>
<symbol id="cpu" viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 8h8v8H8zM8 1v3m4-3v3m4-3v3M8 20v3m4-3v3m4-3v3M1 8h3m-3 4h3m-3 4h3m16-8h3m-3 4h3m-3 4h3"/></symbol>
<symbol id="board" viewBox="0 0 24 24"><rect x="3" y="2" width="18" height="20" rx="2"/><path d="M6 6h7v7H6zM17 6v7M6 17h8m3 0h1"/></symbol>
<symbol id="ram" viewBox="0 0 24 24"><path d="M2 6h20v11H2zM5 10v3m5-3v3m4-3v3m5-3v3M5 17v2m4-2v2m6-2v2m4-2v2"/></symbol>
<symbol id="drive" viewBox="0 0 24 24"><path d="M2 14 5 5h14l3 9M2 14h20v6H2zM6 17h.1m4 0h.1"/></symbol>
<symbol id="fan" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="2"/><path d="M12 10Q8 2 16 6Q19 9 14 12Q22 9 18 16Q15 19 12 14Q15 22 8 18Q5 15 10 12Q2 15 6 8Q9 5 12 10"/></symbol>
<symbol id="close" viewBox="0 0 24 24"><path d="m6 6 12 12M6 18 18 6"/></symbol>
<symbol id="check" viewBox="0 0 24 24"><path d="m4 12 5 5L20 6"/></symbol>
<symbol id="mm-cpu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="5" width="14" height="14" rx="2"/><rect x="9" y="9" width="6" height="6" rx="1"/><path d="M9 2v3M12 2v3M15 2v3M9 19v3M12 19v3M15 19v3M2 9h3M2 12h3M2 15h3M19 9h3M19 12h3M19 15h3"/></symbol>
<symbol id="mm-board" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><rect x="6.5" y="6.5" width="6.5" height="6.5" rx="1"/><path d="M16.5 6.5v6.5M6.5 16.5h7M16.5 16.5h1"/></symbol>
<symbol id="mm-gpu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4v15M2 6h18a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H2M6 18v2h8v-2"/><circle cx="8.5" cy="12" r="2.7"/><circle cx="16" cy="12" r="2.7"/></symbol>
<symbol id="mm-ram" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="9" rx="1.8"/><path d="M6 10.5v2.5M10 10.5v2.5M14 10.5v2.5M18 10.5v2.5M5 16v2.5M9.5 16v2.5M14.5 16v2.5M19 16v2.5"/></symbol>
<symbol id="mm-ssd" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="12" rx="2"/><path d="M7 10h4M7 14h2M17 10h.01M17 14h.01"/></symbol>
<symbol id="mm-case" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2.5" width="14" height="19" rx="2"/><path d="M8.5 6.5h7M8.5 9.5h4"/><circle cx="12" cy="16" r="2"/></symbol>
<symbol id="mm-cooler" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="12" cy="12" r="5.5"/><circle cx="12" cy="12" r="1.5"/><path d="M12 6.5v4M12 13.5v4M6.5 12h4M13.5 12h4"/></symbol>
<symbol id="mm-psu" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="2"/><circle cx="9" cy="12" r="3.5"/><path d="M16 9.5h2.5M16 12.5h2.5M16 15.5h1.5"/></symbol>
<symbol id="mm-monitor" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="12.5" rx="2"/><path d="M8.5 20h7M12 16.5V20"/></symbol>
<symbol id="mm-headset" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M4 13v-1a8 8 0 0 1 16 0v1"/><rect x="3" y="13" width="4" height="6" rx="1.5"/><rect x="17" y="13" width="4" height="6" rx="1.5"/></symbol>
<symbol id="mm-layers" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 4.5-9 4.5-9-4.5L12 3Z"/><path d="m3 12 9 4.5 9-4.5"/><path d="m3 16.5 9 4.5 9-4.5"/></symbol>
<symbol id="mm-tag" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M12.6 3H6a3 3 0 0 0-3 3v6.6a2 2 0 0 0 .6 1.4l7.4 7.4a2.2 2.2 0 0 0 3.1 0l6.3-6.3a2.2 2.2 0 0 0 0-3.1L14 3.6a2 2 0 0 0-1.4-.6Z"/><circle cx="8" cy="8" r="1.2"/></symbol>
<symbol id="mm-keyboard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M6.5 10h.01M10 10h.01M14 10h.01M17.5 10h.01M8 14h8"/></symbol>
<symbol id="mm-mouse" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><rect x="6.5" y="3" width="11" height="18" rx="5.5"/><path d="M12 7v3.5"/></symbol>
<symbol id="mm-cable" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3v4M10 3v4M6 7h5v3a2.5 2.5 0 0 1-5 0V7ZM8.5 12.5v3a4 4 0 0 0 8 0v-4"/><rect x="14.5" y="7.5" width="4" height="4" rx="1"/></symbol>
</svg>
<dialog id="modal"><button class="close" aria-label="Close"><svg><use href="#close"/></svg></button><div id="content"></div></dialog>
<div id="toast" role="status" hidden></div>
<script>
const offers={{ Js::from($offers) }}, items={{ Js::from($items) }}, groups={{ Js::from($categories) }}, initial={{ (int)request()->query("product",0) }}, liveRules={{ Js::from($rules) }};
</script>
<script src="home.js?v=mega3Sec2"></script>
<script src="/home/search.js?v=elastic2"></script>
<script src="shop.js?v=twoRowHeader1"></script>
<script src="/home/assembly.js"></script>
<script src="/home/compat.js?v=elastic2"></script><script src="/home/builder-link.js"></script><script src="/home/build.js?v=twoRowHeader1"></script>
<script src="v2.js?v=twoRowHeader2"></script></body></html>
