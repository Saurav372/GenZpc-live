@include('customer-header', ['pageTitle' => auth('web')->check() ? auth('web')->user()->name.' · Account' : 'Sign In or Create Account'])

@guest('web')
  <div class="acc-hero">
    <div>
      <div class="acc-eyebrow"><i></i> GENZPC CUSTOMER PORTAL</div>
      <h1>BUILT FOR GAMERS.<br><span class="key-phrase">YOUR ACCOUNT.</span></h1>
      <p class="acc-sub">
        Browse, compare, add to cart, save wishlist items, and configure PCs without signing in. Sign in only when you want cross-device sync, order &amp; quotation management, or checkout — no authenticator step required for customers.
      </p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a class="btn ghost" href="/#builder">Open PC Builder ↗</a>
      <a class="btn ghost" href="/support">Order OTP Support</a>
    </div>
  </div>

  @php
    $otpTabActive = session()->has('login_code') || old('mobile');
  @endphp
  <div class="auth-grid">
    <!-- SIGN IN CARD -->
    <div class="auth-card">
      <div class="acc-eyebrow"><i></i> EXISTING CUSTOMER</div>
      <h2>Sign in to your account</h2>
      <div class="auth-tabs" role="tablist" aria-label="Sign in method">
        <button type="button" role="tab" data-auth-tab="email" class="{{ $otpTabActive ? '' : 'is-active' }}" aria-selected="{{ $otpTabActive ? 'false' : 'true' }}">Email &amp; Password</button>
        <button type="button" role="tab" data-auth-tab="otp" class="{{ $otpTabActive ? 'is-active' : '' }}" aria-selected="{{ $otpTabActive ? 'true' : 'false' }}">WhatsApp Mobile OTP</button>
      </div>

      <form method="post" action="/account" id="authPaneEmail" @if($otpTabActive) hidden @endif>
        @csrf
        <label>Email address
          <input name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required>
        </label>
        <label>Password
          <input name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required minlength="10">
        </label>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-top:6px">
          <button type="submit">Sign in →</button>
          <a href="/recover" style="font-size:13px">Forgot password or lost email?</a>
        </div>
      </form>

      <form method="post" action="/login/mobile" id="authPaneOtp" @unless($otpTabActive) hidden @endunless>
        @csrf
        <label>Verified 10-digit mobile number
          <input type="tel" name="mobile" maxlength="10" pattern="[6-9][0-9]{9}" inputmode="numeric" value="{{ old('mobile', session('login_code.mobile')) }}" placeholder="9876543210" required>
        </label>
        <label>WhatsApp 6-digit OTP <small>(leave empty first to request code)</small>
          <input name="otp" maxlength="6" inputmode="numeric" placeholder="Enter 6-digit code once received">
        </label>
        <button type="submit">{{ session()->has('login_code') ? 'Verify OTP & Sign in →' : 'Request WhatsApp Code / Sign in →' }}</button>
      </form>

      <div class="auth-divider">or</div>
      <a class="btn google-btn" href="/auth/google">
        <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.6 3.8-5.5 3.8-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.8 3.4 14.6 2.5 12 2.5 6.8 2.5 2.5 6.8 2.5 12s4.3 9.5 9.5 9.5c5.5 0 9.1-3.9 9.1-9.3 0-.6-.1-1.1-.2-1.6H12z"/></svg>
        Continue with Google
      </a>
    </div>

    <!-- CREATE ACCOUNT CARD -->
    <div class="auth-card">
      <div class="acc-eyebrow"><i></i> NEW TO GENZPC</div>
      <h2>Create customer account</h2>
      <form method="post" action="/account">
        @csrf
        <div class="field-row">
          <label>Full name
            <input name="name" value="{{ old('name') }}" placeholder="e.g. Rahul Sharma" autocomplete="name" required maxlength="100">
          </label>
          <label>Mobile <small>(optional now, verified at checkout)</small>
            <input name="mobile" type="tel" maxlength="10" pattern="[6-9][0-9]{9}" inputmode="numeric" value="{{ old('mobile') }}" placeholder="10-digit mobile">
          </label>
        </div>
        <label>Email address
          <input name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required>
        </label>
        <label>Password <small>(minimum 10 characters)</small>
          <input name="password" type="password" placeholder="At least 10 characters" autocomplete="new-password" required minlength="10">
        </label>
        <label class="check-row">
          <input type="checkbox" name="marketing_emails" value="1">
          <span>Email me occasional GENZPC hardware deals &amp; launch drops <small>(optional — independent of your orders)</small></span>
        </label>
        <button type="submit" name="register" value="1">Create account →</button>
      </form>

      <div class="policy-notes">
        <div><strong>Automatic Cart &amp; Wishlist Merge:</strong> Any items in your guest cart or 7-day wishlist merge straight into your account on sign-in.</div>
        <div><strong>Private Local PC Builds:</strong> Configurations saved in your browser stay private on this device until you choose which ones to import into your account.</div>
      </div>
    </div>
  </div>

  <script>
    document.querySelectorAll('[data-auth-tab]').forEach(function (tab) {
      tab.addEventListener('click', function () {
        var mode = tab.getAttribute('data-auth-tab');
        document.querySelectorAll('[data-auth-tab]').forEach(function (b) {
          var on = b.getAttribute('data-auth-tab') === mode;
          b.classList.toggle('is-active', on);
          b.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        document.getElementById('authPaneEmail').hidden = mode !== 'email';
        document.getElementById('authPaneOtp').hidden = mode !== 'otp';
      });
    });
  </script>
@else
  @php
    $u = auth('web')->user();
    $addr = json_decode($u->address ?? '{}', true) ?: [];
    $bag = json_decode($u->bag ?? 'null', true) ?: ['cart' => [], 'wish' => [], 'rigs' => []];
    $drafts = DB::table('drafts')->where('user_id', $u->id)->whereNull('accepted_at')->where('expires', '>', now())->latest('id')->get();
    $ordersList = DB::table('orders')->where('user_id', $u->id)->latest('id')->paginate(15);
    $allRequests = DB::table('requests')->where('user_id', $u->id)->whereIn('kind', ['quote', 'build', 'Enquiry', 'Support'])->latest('id')->get();
    $quotesList = $allRequests->where('kind', 'quote')->values();
    $savedBuilds = $allRequests->where('kind', 'build')->values();
    $supportList = $allRequests->whereIn('kind', ['Support', 'Enquiry'])->values();
    $emailLower = strtolower($u->email);
    $newsletterKey = hash('sha256', "Newsletter:$emailLower:");
    $isSubscribedNewsletter = DB::table('requests')->where('kind', 'Newsletter')->whereNotNull('subscription')->where(fn ($q) => $q->where('subscription', $newsletterKey)->orWhere('user_id', $u->id))->exists();
    $restockAlerts = DB::table('requests')->where('kind', 'Restock')->whereNotNull('subscription')->where(fn ($q) => $q->where('user_id', $u->id)->orWhere('details', 'like', '%"'.$emailLower.'"%'))->latest('id')->get();
    $catalogById = collect(App\Shop::catalog()['items'])->keyBy('id');
    $activeSection = request()->query('section', '');
    if (!in_array($activeSection, ['orders', 'builds', 'support', 'preferences'], true)) {
        $activeSection = 'orders';
    }
    $money = static fn (int $paise): string => '₹'.number_format($paise / 100, 2);
  @endphp

  <!-- SIGNED-IN HERO -->
  <div class="acc-hero">
    <div>
      <div class="acc-eyebrow"><i></i> CUSTOMER ACCOUNT · {{ strtoupper($u->email) }}</div>
      <h1>{{ $u->name }}</h1>
      <div class="status-pills">
        @if($u->email_verified_at)
          <span class="pill ok">✓ Email Verified</span>
        @else
          <a href="?section=preferences#verify-contacts" class="pill warn" data-jump-section="preferences">⚠ Email Unverified · Verify now</a>
        @endif

        @if($u->mobile_verified_at && $u->mobile)
          <span class="pill ok">✓ Mobile Verified (+91 {{ $u->mobile }})</span>
        @else
          <a href="?section=preferences#verify-contacts" class="pill warn" data-jump-section="preferences">⚠ Mobile Unverified · Required before checkout</a>
        @endif

        @if($u->backup_email)
          <span class="pill">Backup Email Active</span>
        @endif
        @if($u->recovery_hash)
          <span class="pill">Recovery Code Armed</span>
        @endif
      </div>
    </div>

    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
      <a class="btn ghost" href="/#builder">PC Builder ↗</a>
      <a class="btn ghost" href="/#bag">Cart ({{ count($bag['cart'] ?? []) + count($bag['rigs'] ?? []) }}) · Wishlist ({{ count($bag['wish'] ?? []) }})</a>
      <a class="btn" href="/checkout">Proceed to Checkout →</a>
    </div>
  </div>

  <!-- SALES SELECTIONS (ALWAYS PROMINENT WHEN PRESENT) -->
  @foreach($drafts as $draft)
    <article class="sales-draft-card">
      <div class="card-top">
        <div>
          <span class="pill gold">Prepared for you</span>
          <h2 style="margin-top:8px">Selection from Sales #{{ $draft->id }}</h2>
          <small>Expires {{ Illuminate\Support\Carbon::parse($draft->expires)->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST · Prices revalidate against live stock on cart import.</small>
        </div>
        <form method="post" action="/drafts/{{ $draft->id }}" style="margin:0">
          @csrf
          <button type="submit">Add to cart and review current prices →</button>
        </form>
      </div>
      @foreach(json_decode($draft->lines) as $line)
        <div class="pair">
          <span>{{ $line->qty }} × {{ $line->name }}</span>
          <b>{{ $money($line->price) }} each</b>
        </div>
      @endforeach
    </article>
  @endforeach

  <!-- QUICK KPI TILES -->
  <div class="acc-stats">
    <button type="button" class="stat-tile" data-acc-tab="orders">
      <small>Orders</small>
      <strong>{{ $ordersList->total() }}</strong>
    </button>
    <button type="button" class="stat-tile" data-acc-tab="builds">
      <small>PC Quotations &amp; Builds</small>
      <strong>{{ $quotesList->count() + $savedBuilds->count() }}</strong>
    </button>
    <button type="button" class="stat-tile" data-acc-tab="support">
      <small>Support &amp; Enquiries</small>
      <strong>{{ $supportList->count() }}</strong>
    </button>
    <button type="button" class="stat-tile" data-acc-tab="preferences">
      <small>Preferences &amp; Security</small>
      <strong>{{ ($u->email_verified_at ? 1 : 0) + ($u->mobile_verified_at ? 1 : 0) }}/2 Verified</strong>
    </button>
  </div>

  <!-- SECTION TABS -->
  <nav class="acc-nav" role="tablist" aria-label="Account sections">
    <button type="button" role="tab" data-acc-tab="orders" class="{{ $activeSection === 'orders' ? 'is-active' : '' }}">Orders ({{ $ordersList->total() }})</button>
    <button type="button" role="tab" data-acc-tab="builds" class="{{ $activeSection === 'builds' ? 'is-active' : '' }}">PC Quotations &amp; Saved Builds ({{ $quotesList->count() + $savedBuilds->count() }})</button>
    <button type="button" role="tab" data-acc-tab="support" class="{{ $activeSection === 'support' ? 'is-active' : '' }}">Support &amp; Warranty ({{ $supportList->count() }})</button>
    <button type="button" role="tab" data-acc-tab="preferences" class="{{ $activeSection === 'preferences' ? 'is-active' : '' }}">Preferences &amp; Security</button>
  </nav>

  <!-- 1. ORDERS PANEL -->
  <div class="acc-panel" data-acc-panel="orders" @if($activeSection !== 'orders') hidden @endif>
    <div class="card-top">
      <div>
        <h2>Your Orders</h2>
        <small>Custom PC builds require a 10% booking advance (balance before dispatch). Store Pickup requires a 10% advance online and 90% at store handover.</small>
      </div>
      <a class="btn ghost small" href="/policies">Cancellation &amp; Store Policies</a>
    </div>
    @include('orders', ['orders' => $ordersList, 'staff' => false])
  </div>

  <!-- 2. PC QUOTATIONS & SAVED CONFIGURATIONS PANEL -->
  <div class="acc-panel" data-acc-panel="builds" @if($activeSection !== 'builds') hidden @endif>
    <!-- DECISION 74: EXPLICIT LOCAL INDEXEDDB BUILD IMPORT -->
    <article class="card-panel" id="localBuildsBox" hidden style="border-color:var(--yellow)">
      <div class="card-top">
        <div>
          <span class="pill gold">Browser Storage · Decision 74</span>
          <h2 style="margin-top:8px">Import Locally Saved PC Configurations</h2>
          <small>These PC configurations are currently saved only in this browser's IndexedDB. Select the ones you want to import into your GENZPC account for permanent cross-device access.</small>
        </div>
        <button type="button" id="importSelectedBuildsBtn">Import Selected to Account →</button>
      </div>
      <div id="localBuildsList"></div>
      <small id="localBuildsStatus"></small>
    </article>

    <div class="card-top">
      <div>
        <h2>Custom PC Quotations</h2>
        <small>Quoted prices expire at 11:59 PM IST on the day of generation. Share &amp; PDF links remain accessible for 24 hours from generation.</small>
      </div>
      <a class="btn small" href="/#builder">+ New Custom PC Build</a>
    </div>

    @forelse($quotesList as $q)
      @php
        $d = json_decode($q->details);
        $quoteCode = 'GP-QT-'.str_pad((string) $q->id, 3, '0', STR_PAD_LEFT);
        $priceExpired = now()->gte($d->valid_until);
        $linkOpen = now()->lt(Illuminate\Support\Carbon::parse($q->created_at)->addDay());
        $advance = (int) round(($d->total ?? 0) * 0.10);
        $balance = (int) (($d->total ?? 0) - $advance);
        $statusTone = match ($q->status) {
            'verified', 'approved' => 'ok',
            'revision requested' => 'warn',
            default => '',
        };
      @endphp
      <article class="quote-card">
        <div class="card-top">
          <div>
            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
              <span class="pill gold">{{ $quoteCode }}</span>
              <span class="pill {{ $statusTone }}">{{ ucfirst($q->status) }}</span>
              <span class="pill {{ $priceExpired ? 'danger' : 'ok' }}">{{ $priceExpired ? 'Price Expired' : 'Price Valid Today (until 11:59 PM IST)' }}</span>
            </div>
            <h3 style="margin-top:10px">{{ $money((int) $d->total) }} <small style="font-weight:500">· 10% Booking Advance: {{ $money($advance) }} · 90% Balance: {{ $money($balance) }}</small></h3>
            <small>
              Generated {{ Illuminate\Support\Carbon::parse($q->created_at)->setTimezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST ·
              24h PDF/Share Link {{ $linkOpen ? 'active until '.Illuminate\Support\Carbon::parse($q->created_at)->addDay()->setTimezone('Asia/Kolkata')->format('d M Y, h:i A').' IST' : 'expired' }}
            </small>
          </div>

          <div style="display:flex;gap:6px;flex-wrap:wrap">
            @if($linkOpen)
              <a class="btn ghost small" href="/quotes/{{ $q->share }}/pdf">Download quotation PDF</a>
              <a class="btn ghost small" href="/quotes/{{ $q->share }}/print?autoprint=1" target="_blank" rel="noopener">Print quotation</a>
            @endif
          </div>
        </div>

        <div class="part-list">
          @foreach($d->parts as $p)
            <div><strong>{{ $p->name }}</strong>@if(!empty($p->option)) <small>· {{ $p->option }}</small>@endif</div>
          @endforeach
        </div>

        @if(!$priceExpired)
          @if($q->status === 'verified')
            <form method="post" action="/builds/{{ $q->id }}/decision" style="margin-top:10px">
              @csrf
              <button name="status" value="approved">Approve &amp; Proceed to 10% Booking</button>
              <button name="status" value="revision requested" class="ghost">Request revision</button>
            </form>
          @elseif($q->status === 'approved')
            <div style="margin-top:10px">
              <a class="btn" href="/checkout?quote={{ $q->id }}">Check out this build ({{ $money($advance) }} advance) →</a>
              <a class="btn ghost" href="/checkout">Review entire cart</a>
            </div>
          @endif
        @endif
      </article>
    @empty
      <article class="card-panel"><p style="margin:0">No custom PC quotations yet. Configure an 8-part rig in the <a href="/#builder">Custom PC Builder</a> to generate an instant PDF quotation.</p></article>
    @endforelse

    <h2 style="margin-top:28px">Account-Saved PC Configurations ({{ $savedBuilds->count() }})</h2>
    <small>Saved configurations preserve your selected components across devices and load live catalogue prices &amp; stock when reopened.</small>

    @forelse($savedBuilds as $b)
      @php
        $bd = json_decode($b->details);
        $liveParts = collect($bd->parts ?? [])->map(fn ($p) => $catalogById->get($p->id) ?? (array) $p);
        $liveTotal = $liveParts->sum(fn ($p) => (int) ($p['price'] ?? 0));
        $hasUnavailable = $liveParts->contains(fn ($p) => empty($p['purchasable']));
      @endphp
      <article class="build-card" style="margin-top:12px">
        <div class="card-top">
          <div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
              <strong>Saved Build #{{ $b->id }}</strong>
              @if($hasUnavailable)
                <span class="pill danger">Contains Unavailable Part · Replace in Builder</span>
              @else
                <span class="pill ok">All Parts In Stock</span>
              @endif
            </div>
            <small>Current live catalogue total: <strong>{{ $money($liveTotal) }}</strong> · Saved {{ Illuminate\Support\Carbon::parse($b->created_at)->setTimezone('Asia/Kolkata')->format('d M Y') }}</small>
          </div>
          <div style="display:flex;gap:6px;flex-wrap:wrap">
            <a class="btn small" href="/#builder">Open in PC Builder ↗</a>
            <form method="post" action="/account/builds/{{ $b->id }}/delete" style="margin:0">
              @csrf
              <button type="submit" class="ghost small">Remove</button>
            </form>
          </div>
        </div>
        <div class="part-list">
          @foreach($liveParts as $lp)
            <div>
              {{ $lp['name'] ?? 'Component' }}
              @if(empty($lp['purchasable'])) <span class="pill danger" style="padding:2px 6px;font-size:10px">Unavailable</span> @endif
            </div>
          @endforeach
        </div>
      </article>
    @empty
      <article class="card-panel" style="margin-top:12px"><p style="margin:0">No account-saved PC builds yet.</p></article>
    @endforelse
  </div>

  <!-- 3. SUPPORT & WARRANTY PANEL -->
  <div class="acc-panel" data-acc-panel="support" @if($activeSection !== 'support') hidden @endif>
    <div class="card-top">
      <div>
        <h2>Tech Support Tickets &amp; Sales Enquiries</h2>
        <small>To open a new post-purchase DOA, defect, or transit-damage ticket, expand "Technical support" on the relevant order in your Orders tab.</small>
      </div>
    </div>

    @forelse($supportList as $ticket)
      @php
        $td = json_decode($ticket->details);
        $orderRef = $td->order ?? null;
        $waEvidenceMsg = 'Hi GENZPC Support, here is the evidence for Ticket #'.$ticket->id.($orderRef ? ' (Order #'.$orderRef.')' : '').'.';
      @endphp
      <article class="ticket-card">
        <div class="card-top">
          <div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
              <span class="pill gold">{{ $ticket->kind === 'Support' ? 'Ticket #'.$ticket->id : 'Sales Enquiry #'.$ticket->id }}</span>
              @if($orderRef)<span class="pill">Order #{{ $orderRef }}</span>@endif
              <span class="pill {{ $ticket->status === 'resolved' ? 'ok' : 'warn' }}">{{ ucfirst($ticket->status) }}</span>
            </div>
            <p style="margin:10px 0 4px">{{ $td->message ?? $td->notes ?? '' }}</p>
            @if($ticket->reply)<p style="margin:6px 0;color:var(--yellow)"><strong>GENZPC:</strong> {{ $ticket->reply }}</p>@endif
          </div>

          @if($ticket->kind === 'Support')
            <div style="display:flex;gap:6px;flex-wrap:wrap">
              <button type="button" class="ghost small" onclick="navigator.clipboard.writeText('Ticket #{{ $ticket->id }}').then(()=>{this.textContent='Copied #{{ $ticket->id }}';setTimeout(()=>this.textContent='Copy Ticket ID',1800)})">Copy Ticket ID</button>
              <a class="btn wa-btn small" target="_blank" rel="noopener" href="{{ App\Shop::CONTACT['whatsapp_href'] }}?text={{ rawurlencode($waEvidenceMsg) }}">Open WhatsApp to Send Evidence ↗</a>
            </div>
          @endif
        </div>

        @if($ticket->kind === 'Support')
          <div class="evidence-box">
            <strong>Sharing unboxing video or photos?</strong> Mention <strong>Ticket #{{ $ticket->id }}</strong> on WhatsApp or cloud links.
            <em>If sharing a Google Drive link, please set access to "Anyone with the link can view" so our team can review it without delay.</em>
          </div>
          @include('thread', ['ticket' => $ticket, 'staff' => false])
        @endif
      </article>
    @empty
      <article class="card-panel"><p style="margin:0">No support tickets or enquiries submitted yet.</p></article>
    @endforelse

    <!-- DECISION 107: INFORMATIONAL WARRANTY CARD -->
    <article class="card-panel">
      <div class="acc-eyebrow"><i></i> WARRANTY &amp; RMA GUIDANCE</div>
      <h3>Manufacturer Warranty Assistance</h3>
      <p style="margin:6px 0 0;color:var(--muted);font-size:14px">
        Individual hardware components are covered under their respective manufacturer/brand warranty terms and durations. Keep your original GST invoice and product serial numbers safe. Physical damage, liquid spills, electrical surges, and unauthorized tampering/modification are excluded. For warranty or RMA assistance, contact the GENZPC team directly via <a href="{{ App\Shop::CONTACT['whatsapp_href'] }}" target="_blank" rel="noopener noreferrer">WhatsApp</a> or phone (<a href="{{ App\Shop::CONTACT['phone_href'] }}">{{ App\Shop::CONTACT['phone_display'] }}</a>) — DOA or hardware defects must be reported within <strong>7 calendar days</strong> of confirmed delivery or store handover with an uncut unboxing video.
      </p>
    </article>
  </div>

  <!-- 4. PREFERENCES, VERIFICATION & SECURITY PANEL -->
  <div class="acc-panel" data-acc-panel="preferences" @if($activeSection !== 'preferences') hidden @endif>
    <!-- CONTACT VERIFICATION BLOCK -->
    <article class="card-panel" id="verify-contacts">
      <div class="acc-eyebrow"><i></i> CHECKOUT ELIGIBILITY</div>
      <h2>Verified Contact Methods</h2>
      <p style="margin:0 0 14px;color:var(--muted);font-size:13.5px">
        Both a verified email address and a verified 10-digit Indian mobile number are required before placing an order. Existing verifications are reused automatically unless you change a contact below.
      </p>

      @if(!$u->email_verified_at || !$u->mobile_verified_at)
        <div class="grid-2" style="margin-bottom:16px">
          @if(!$u->email_verified_at)
            <form method="post" action="/verify" class="card-panel" style="margin:0;background:var(--surface-alt)">
              @csrf
              <input type="hidden" name="channel" value="email">
              <h3>Verify Email ({{ $u->email }})</h3>
              <button type="submit" class="ghost small">Send 6-digit Email Code</button>
              <label style="margin-top:12px">Enter 6-digit Email Code
                <input name="code" placeholder="6-digit code" inputmode="numeric" maxlength="6">
              </label>
              <button type="submit">Confirm Email</button>
            </form>
          @endif

          @if(!$u->mobile_verified_at)
            <form method="post" action="/verify" class="card-panel" style="margin:0;background:var(--surface-alt)">
              @csrf
              <input type="hidden" name="channel" value="mobile">
              <h3>Verify Mobile via WhatsApp OTP</h3>
              <label>10-digit Indian Mobile
                <input type="tel" name="mobile" value="{{ $u->mobile }}" placeholder="9876543210" maxlength="10" pattern="[6-9][0-9]{9}">
              </label>
              <button type="submit" class="ghost small">Request WhatsApp OTP</button>
              <label style="margin-top:12px">Enter 6-digit OTP
                <input name="code" placeholder="6-digit code" inputmode="numeric" maxlength="6">
              </label>
              <button type="submit">Confirm Mobile</button>
            </form>
          @endif
        </div>
      @endif

      <details>
        <summary>Change email address or mobile number</summary>
        <form method="post" action="/account/contact" style="margin-top:14px">
          @csrf
          <div class="field-row">
            <label>Email address
              <input type="email" name="email" value="{{ $u->email }}" required>
            </label>
            <label>10-digit Mobile number
              <input type="tel" name="mobile" value="{{ $u->mobile }}" maxlength="10" pattern="[6-9][0-9]{9}" placeholder="9876543210">
            </label>
          </div>
          <label>Confirm current password
            <input type="password" name="password" required autocomplete="current-password">
          </label>
          <small style="display:block;margin-bottom:10px">Changing an email or mobile resets verification only for the changed contact.</small>
          <button type="submit" class="ghost">Update Contact Details</button>
        </form>
      </details>
    </article>

    <div class="grid-2">
      <!-- PROFILE, DELIVERY DEFAULTS & NOTIFICATION PREFERENCES -->
      <article class="card-panel" style="margin:0">
        <div class="acc-eyebrow"><i></i> USER PREFERENCES</div>
        <h2>Delivery Defaults &amp; Notifications</h2>
        <form method="post" action="/account/preferences">
          @csrf
          <label>Display Name
            <input name="name" value="{{ $u->name }}" required maxlength="100">
          </label>

          <label>Default Street / Delivery Address
            <input name="address" value="{{ $addr['address'] ?? '' }}" maxlength="500" placeholder="House / Flat, Building, Street, Locality">
          </label>

          <div class="field-row">
            <label>City
              <input name="city" value="{{ $addr['city'] ?? '' }}" maxlength="100" placeholder="e.g. New Delhi">
            </label>
            <label>State
              <input name="state" value="{{ $addr['state'] ?? '' }}" maxlength="100" placeholder="e.g. Delhi">
            </label>
          </div>

          <div class="field-row">
            <label>6-digit Delivery PIN Code
              <input name="pin" value="{{ $addr['pin'] ?? '' }}" maxlength="6" pattern="[1-9][0-9]{5}" inputmode="numeric" placeholder="110019">
            </label>
            <label>Business GSTIN <small>(optional, for Tally record)</small>
              <input name="gstin" value="{{ $addr['gstin'] ?? '' }}" maxlength="15" style="text-transform:uppercase" placeholder="Optional 15-char GSTIN">
            </label>
          </div>

          <div style="margin:12px 0 6px;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase">Interface Theme Preference</div>
          <div class="theme-choice-group">
            <label class="theme-choice"><input type="radio" name="portal_theme_pref" value="dark" onchange="window.__setGenzTheme('dark')"> Dark Mode</label>
            <label class="theme-choice"><input type="radio" name="portal_theme_pref" value="light" onchange="window.__setGenzTheme('light')"> Light Mode</label>
          </div>

          <div style="margin:14px 0 6px;font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase">Email Communication Preferences</div>
          <label class="check-row">
            <input type="checkbox" name="cart_reminders" value="1" @checked($u->cart_reminders)>
            <span><strong>Abandoned Cart Reminder:</strong> Email me a reminder after 24 hours when I leave items in my cart.</span>
          </label>
          <label class="check-row">
            <input type="checkbox" name="marketing_emails" value="1" @checked($isSubscribedNewsletter)>
            <span><strong>Offers &amp; Launch Drops:</strong> Receive promotional deals &amp; newsletter updates (independent of transactional order emails).</span>
          </label>

          <button type="submit">Save Preferences →</button>
        </form>
      </article>

      <!-- ACCOUNT SECURITY, RECOVERY & RESTOCK ALERTS -->
      <div style="display:flex;flex-direction:column;gap:18px">
        <article class="card-panel" style="margin:0">
          <div class="acc-eyebrow"><i></i> ACCOUNT RECOVERY</div>
          <h2>Backup Email &amp; Recovery Code</h2>
          <p style="margin:0 0 12px;color:var(--muted);font-size:13.5px">
            Protect your account if you ever lose access to {{ $u->email }}. Manual account recovery requires either a single-use recovery code or a separately verified backup email, followed by Admin approval.
          </p>
          <form action="/account/recovery" method="post">
            @csrf
            <label>Current Password <small>(required for security changes)</small>
              <input type="password" required name="password" autocomplete="current-password">
            </label>
            <button name="method" value="code" class="ghost">{{ $u->recovery_hash ? 'Rotate Single-Use Recovery Code' : 'Generate Single-Use Recovery Code' }}</button>

            <hr style="border:0;border-top:1px solid var(--line);margin:16px 0">

            <label>Backup Email Address <small>(must differ from primary email)</small>
              <input name="backup" type="email" value="{{ $u->backup_email }}" placeholder="backup@example.com">
            </label>
            <button name="method" value="backup" class="ghost small">Send Verification Code</button>

            <label style="margin-top:12px">Backup Email 6-digit Code
              <input name="otp" maxlength="6" inputmode="numeric" placeholder="Enter 6-digit code">
            </label>
            <button name="method" value="confirm">Verify &amp; Save Backup Email</button>
          </form>
        </article>

        <article class="card-panel" style="margin:0">
          <div class="acc-eyebrow"><i></i> RESTOCK NOTIFICATIONS</div>
          <h2>Active Restock Alerts ({{ $restockAlerts->count() }})</h2>
          @forelse($restockAlerts as $alert)
            @php
              $ad = json_decode($alert->details);
              $prod = $catalogById->get($ad->variant ?? 0);
            @endphp
            <div class="pair" style="align-items:center">
              <span>
                <strong>{{ $prod['name'] ?? ('Product #'.($ad->variant ?? '')) }}</strong>
                <small style="display:block">One-time email alert to {{ $ad->email ?? $u->email }}</small>
              </span>
              <form method="post" action="/account/restock/{{ $alert->id }}/cancel" style="margin:0">
                @csrf
                <button type="submit" class="ghost small">Cancel</button>
              </form>
            </div>
          @empty
            <p style="margin:0;color:var(--muted);font-size:13.5px">No active out-of-stock alerts. Use "Notify Me" on any out-of-stock item in the catalogue to receive a one-time restock email.</p>
          @endforelse
        </article>
      </div>
    </div>
  </div>

  <script>
    (function () {
      function activateSection(name) {
        document.querySelectorAll('[data-acc-tab]').forEach(function (btn) {
          if (btn.classList.contains('stat-tile')) return;
          btn.classList.toggle('is-active', btn.getAttribute('data-acc-tab') === name);
        });
        document.querySelectorAll('[data-acc-panel]').forEach(function (panel) {
          panel.hidden = panel.getAttribute('data-acc-panel') !== name;
        });
        try {
          var url = new URL(window.location.href);
          url.searchParams.set('section', name);
          history.replaceState(null, '', url.toString());
        } catch (e) {}
      }
      document.querySelectorAll('[data-acc-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          activateSection(btn.getAttribute('data-acc-tab'));
        });
      });
      document.querySelectorAll('[data-jump-section]').forEach(function (link) {
        link.addEventListener('click', function (e) {
          e.preventDefault();
          activateSection(link.getAttribute('data-jump-section'));
          var target = document.getElementById('verify-contacts');
          if (target) target.scrollIntoView({ behavior: 'smooth' });
        });
      });

      // Decision 74: Read browser-only IndexedDB ('genzpc-builds') for explicit customer-confirmed import
      var catalogNames = @json($catalogById->map(fn ($i) => ['name' => $i['name'], 'price' => $i['price']])->all());
      var box = document.getElementById('localBuildsBox');
      var listEl = document.getElementById('localBuildsList');
      var importBtn = document.getElementById('importSelectedBuildsBtn');
      var statusEl = document.getElementById('localBuildsStatus');

      if (window.indexedDB && box && listEl) {
        var req = indexedDB.open('genzpc-builds', 1);
        req.onupgradeneeded = function () {
          if (!req.result.objectStoreNames.contains('builds')) {
            req.result.createObjectStore('builds', { keyPath: 'reference' });
          }
        };
        req.onsuccess = function () {
          var db = req.result;
          if (!db.objectStoreNames.contains('builds')) { db.close(); return; }
          var tx = db.transaction('builds', 'readonly');
          var getAll = tx.objectStore('builds').getAll();
          tx.oncomplete = function () {
            var builds = Array.isArray(getAll.result) ? getAll.result : [];
            db.close();
            var valid = builds.filter(function (b) {
              return b && b.reference && Array.isArray(b.ids) && b.ids.length > 0 && (b.schema_version === undefined || b.schema_version === 1);
            });
            if (!valid.length) return;
            box.hidden = false;
            listEl.innerHTML = valid.map(function (b, idx) {
              var names = b.ids.map(function (id) { return catalogNames[id] ? catalogNames[id].name : ('Part #' + id); });
              var sum = b.ids.reduce(function (acc, id) { return acc + (catalogNames[id] ? catalogNames[id].price : 0); }, 0);
              var inr = '₹' + (sum / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
              return '<label class="local-build-row">' +
                '<span style="display:flex;gap:10px;align-items:flex-start"><input type="checkbox" data-local-ref="' + b.reference.replace(/"/g, '') + '" checked>' +
                '<span><strong>Local Browser Build #' + (idx + 1) + ' (' + b.ids.length + ' parts · ' + inr + ')</strong>' +
                '<small style="display:block;margin-top:3px">' + names.join(' · ') + '</small></span></span></label>';
            }).join('');

            importBtn.onclick = async function () {
              var checked = Array.from(listEl.querySelectorAll('input[data-local-ref]:checked')).map(function (el) {
                return el.getAttribute('data-local-ref');
              });
              if (!checked.length) {
                statusEl.textContent = 'Select at least one local configuration to import.';
                return;
              }
              importBtn.disabled = true;
              statusEl.textContent = 'Importing selected configurations...';
              var token = document.querySelector('meta[name="csrf-token"]').content;
              var importedCount = 0;
              for (var i = 0; i < valid.length; i++) {
                var item = valid[i];
                if (checked.indexOf(item.reference) === -1) continue;
                var res = await fetch('/builds', {
                  method: 'POST',
                  headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
                  body: JSON.stringify({ kind: 'build', reference: item.reference, ids: item.ids })
                });
                if (res.ok) {
                  importedCount++;
                  await new Promise(function (resolve) {
                    var delOpen = indexedDB.open('genzpc-builds', 1);
                    delOpen.onsuccess = function () {
                      var d2 = delOpen.result;
                      var t2 = d2.transaction('builds', 'readwrite');
                      t2.objectStore('builds').delete(item.reference);
                      t2.oncomplete = function () { d2.close(); resolve(); };
                    };
                  });
                }
              }
              if (importedCount > 0) {
                window.location.href = '/account?section=builds';
              } else {
                importBtn.disabled = false;
                statusEl.textContent = 'One or more parts in the local build are unavailable. Open the PC Builder to review and replace unavailable parts.';
              }
            };
          };
        };
      }
    })();
  </script>
@endguest
@include('customer-footer')
</body></html>
