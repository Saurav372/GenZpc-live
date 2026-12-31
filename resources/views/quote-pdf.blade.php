@php
    $fmt = static fn (int $paise): string => '₹ '.number_format($paise / 100, 2);
    $iconShield = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><path fill="#e11d48" d="M8 1l6 2.3v4.4c0 3.9-2.5 6.4-6 7.8-3.5-1.4-6-3.9-6-7.8V3.3L8 1z"/><path fill="#fbbf24" d="M8 2.4v11.5c2.6-1.2 4.6-3.2 4.6-6.2V4.2L8 2.4z"/></svg>');
    $iconBolt = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><path fill="#fff000" d="M9.5 1L3 9h4.2L6.2 15 13 6.8H8.7L9.5 1z"/></svg>');
    $iconPin = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><path fill="#ef4444" d="M8 1C5.2 1 3 3.2 3 6c0 3.8 5 9 5 9s5-5.2 5-9c0-2.8-2.2-5-5-5z"/><circle cx="8" cy="6" r="2" fill="#fff"/></svg>');
    $iconPhone = 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16"><rect x="4" y="1" width="8" height="14" rx="1.6" fill="#60a5fa"/><rect x="5" y="2.6" width="6" height="9.6" fill="#0f172a"/><circle cx="8" cy="13.6" r=".7" fill="#0f172a"/></svg>');
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $quoteNo }} — GENZ PC Custom PC Quotation</title>
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<style>
  @page {
    size: A4 landscape;
    margin: 5.5mm 9mm;
  }
  * {
    box-sizing: border-box;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  html, body {
    margin: 0;
    padding: 0;
    font-family: "DejaVu Sans", Arial, Helvetica, sans-serif;
    font-size: 7.2pt;
    line-height: 1.16;
    color: #0b0c0e;
    background: {{ !empty($isPrint) && empty($inFrame) ? '#e9ebef' : '#ffffff' }};
  }
  @if(!empty($isPrint))
  .print-toolbar {
    background: #0d0e11;
    color: #ffffff;
    padding: 10px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    font-size: 13px;
    border-bottom: 2px solid #fff000;
  }
  .print-toolbar .actions {
    display: flex;
    gap: 10px;
  }
  .print-toolbar button,
  .print-toolbar a {
    font: 700 12px/1 "DejaVu Sans", Arial, sans-serif;
    text-transform: uppercase;
    letter-spacing: .04em;
    padding: 9px 15px;
    border: 1px solid #fff000;
    background: #fff000;
    color: #080808;
    text-decoration: none;
    cursor: pointer;
  }
  .print-toolbar a.secondary {
    background: transparent;
    color: #ffffff;
    border-color: rgba(255,255,255,.35);
  }
  .page-wrap {
    width: {{ empty($inFrame) ? '277mm' : '100%' }};
    margin: {{ empty($inFrame) ? '14px auto 24px' : '0' }};
    background: #ffffff;
    padding: {{ empty($inFrame) ? '8mm 10mm' : '0' }};
    box-shadow: {{ empty($inFrame) ? '0 8px 30px rgba(0,0,0,.16)' : 'none' }};
  }
  @media print {
    html, body {
      background: #ffffff !important;
    }
    .print-toolbar {
      display: none !important;
    }
    .page-wrap {
      width: 100% !important;
      margin: 0 !important;
      padding: 0 !important;
      box-shadow: none !important;
    }
  }
  @else
  .page-wrap {
    width: 100%;
  }
  @endif

  table.q-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
  }
  table.q-table td,
  table.q-table th {
    border: 0.65pt solid #26292e;
    padding: 1.5pt 4.5pt;
    vertical-align: middle;
    word-wrap: break-word;
  }

  /* Header block */
  .hdr-logo-cell {
    background: #141416;
    text-align: center;
    padding: 3pt 6pt !important;
  }
  .hdr-logo-cell img {
    width: 128pt;
    max-width: 95%;
    height: auto;
    display: inline-block;
  }
  .hdr-title-cell {
    background: #fff000;
    color: #080808;
    font-size: 11.8pt;
    font-weight: 700;
    text-align: center;
    letter-spacing: 0.3pt;
    padding: 3pt 6pt !important;
  }
  .hdr-sub-cell {
    background: #080808;
    color: #ffffff;
    font-size: 6.9pt;
    font-weight: 700;
    text-align: center;
    padding: 2.2pt 6pt !important;
    letter-spacing: 0.12pt;
  }
  .hdr-sub-cell img.ico {
    width: 8pt;
    height: 8pt;
    vertical-align: -1.1pt;
    margin-right: 2pt;
  }
  .hdr-sub-sep {
    display: inline-block;
    width: 10pt;
  }

  /* Customer / Quote meta rows */
  .meta-lbl {
    background: #ffffff;
    font-size: 7.3pt;
    font-weight: 400;
    text-align: center;
    color: #15171a;
    padding: 2.4pt 3pt !important;
  }
  .meta-val-left {
    background: #ffffff;
    font-size: 8pt;
    font-weight: 700;
    text-align: left;
    padding: 2.4pt 7pt !important;
    color: #080808;
  }
  .meta-val-right {
    background: #ffffff;
    font-size: 8pt;
    font-weight: 700;
    text-align: center;
    padding: 2.4pt 5pt !important;
    color: #080808;
  }

  table.q-table thead.col-anchor th {
    border: none !important;
    padding: 0 !important;
    height: 0 !important;
    line-height: 0 !important;
    font-size: 0 !important;
    background: transparent !important;
  }
  table.q-table tr.gap-row td {
    border-left: none !important;
    border-right: none !important;
    background: #ffffff !important;
    height: 3.5pt;
    padding: 0 !important;
    font-size: 1pt;
    line-height: 1pt;
  }
  .gap-sm {
    height: 3.5pt;
  }

  /* Main items table */
  .th-dark {
    background: #080808;
    color: #ffffff;
    font-weight: 700;
    font-size: 7.4pt;
    text-align: center;
    padding: 2.8pt 4pt !important;
  }
  tr.row-odd td {
    background: #dfe2e7;
  }
  tr.row-even td {
    background: #ffffff;
  }
  .c-sno {
    text-align: center;
    font-size: 7.5pt;
  }
  .c-cat {
    text-align: center;
    font-weight: 700;
    font-size: 7.4pt;
  }
  .c-prod {
    text-align: left;
    font-size: 7.4pt;
    padding-left: 6pt !important;
  }
  .c-prod .sku-tag {
    color: #4b5058;
    font-size: 6.6pt;
  }
  .c-qty {
    text-align: center;
    font-weight: 700;
    font-size: 7.5pt;
  }
  .c-price {
    text-align: center;
    font-size: 7.5pt;
  }
  .c-amt {
    text-align: center;
    font-weight: 700;
    font-size: 7.5pt;
  }
  .muted-dash {
    color: #8b9098;
    font-weight: 400;
  }

  /* Summary & Payment Breakdown */
  .sum-banner-grey {
    background: #d9dce1;
    font-weight: 700;
    font-size: 7.5pt;
    text-align: center;
    letter-spacing: 0.15pt;
  }
  .sum-lbl-left {
    background: #ffffff;
    text-align: center;
    font-size: 7.4pt;
  }
  .sum-val-left {
    background: #ffffff;
    text-align: center;
    font-weight: 700;
    font-size: 7.8pt;
  }
  .sum-notes-yellow {
    background: #fff000;
    color: #080808;
    font-weight: 700;
    font-size: 8.6pt;
    text-align: center;
    padding: 4pt 8pt !important;
  }
  .sum-lbl-right {
    background: #eceef1;
    font-weight: 700;
    font-size: 7.2pt;
    text-align: center;
  }
  .sum-val-right {
    background: #ffffff;
    font-weight: 700;
    font-size: 7.6pt;
    text-align: center;
  }
  .sum-grand-lbl,
  .sum-grand-val {
    background: #080808 !important;
    color: #fff000 !important;
    font-weight: 700;
    font-size: 8.2pt;
    text-align: center;
    padding: 3.2pt 5pt !important;
  }

  /* Terms & Conditions */
  .tc-head {
    background: #080808;
    color: #fff000;
    font-weight: 700;
    font-size: 8.6pt;
    text-align: center;
    letter-spacing: 0.3pt;
    padding: 2.3pt 6pt !important;
  }
  .tc-body {
    background: #ffffff;
    font-size: 6.25pt;
    line-height: 1.24;
    padding: 3.2pt 6pt !important;
    text-align: left;
  }
  .tc-body div {
    margin: 0 0 0.6pt 0;
  }
  .tc-body div:last-child {
    margin-bottom: 0;
  }

  /* Bottom yellow bar */
  .ftr-yellow {
    background: #fff000;
    color: #080808;
    font-weight: 700;
    font-size: 8.5pt;
    text-align: center;
    padding: 2.4pt 6pt !important;
    letter-spacing: 0.2pt;
  }
</style>
</head>
<body>
@if(!empty($isPrint) && empty($inFrame))
<div class="print-toolbar">
  <div><strong>{{ $quoteNo }}</strong> · GENZ PC Custom PC Quotation</div>
  <div class="actions">
    <button type="button" onclick="window.print()">Print / Save PDF</button>
    <a class="secondary" href="{{ $pdfUrl }}">Download PDF</a>
  </div>
</div>
@endif

<div class="page-wrap">
  <!-- UNIFIED 6-COLUMN HEADER + CUSTOMER DETAILS + 16-ROW COMPONENT TABLE + SUMMARY -->
  <table class="q-table">
    <colgroup>
      <col style="width:5.5%">
      <col style="width:20.5%">
      <col style="width:41%">
      <col style="width:5.5%">
      <col style="width:14.5%">
      <col style="width:13%">
    </colgroup>
    <thead class="col-anchor">
      <tr>
        <th style="width:5.5%"></th>
        <th style="width:20.5%"></th>
        <th style="width:41%"></th>
        <th style="width:5.5%"></th>
        <th style="width:14.5%"></th>
        <th style="width:13%"></th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td colspan="2" rowspan="2" class="hdr-logo-cell">
          @if(!empty($logoSrc))
            <img src="{{ $logoSrc }}" alt="GENZ PC">
          @else
            <strong style="color:#fff000;font-size:13pt">GENZ PC</strong>
          @endif
        </td>
        <td colspan="4" class="hdr-title-cell">GENZ PC &mdash; CUSTOM PC QUOTATION</td>
      </tr>
      <tr>
        <td colspan="4" class="hdr-sub-cell">
          <img class="ico" src="{{ $iconShield }}" alt="">GENZ PC
          <span class="hdr-sub-sep"></span>
          <img class="ico" src="{{ $iconBolt }}" alt="">THE NEXT GEN STANDARD
          <span class="hdr-sub-sep"></span>
          <img class="ico" src="{{ $iconPin }}" alt="">Delhi NCR (4&ndash;6 Hr Delivery)
          <span class="hdr-sub-sep"></span>
          <img class="ico" src="{{ $iconPhone }}" alt="">{{ App\Shop::CONTACT['phone_display'] }} &middot; @genzpc26
        </td>
      </tr>
      <tr>
        <td class="meta-lbl">Customer<br>Name :</td>
        <td colspan="2" class="meta-val-left">{{ $customerName }}</td>
        <td class="meta-lbl">Quote Date:</td>
        <td colspan="2" class="meta-val-right">{{ $quoteDate }}</td>
      </tr>
      <tr>
        <td class="meta-lbl">Contact :</td>
        <td colspan="2" class="meta-val-left">{{ $customerContact }}</td>
        <td class="meta-lbl">Quote No.:</td>
        <td colspan="2" class="meta-val-right">{{ $quoteNo }}</td>
      </tr>
      <tr class="gap-row"><td colspan="6">&nbsp;</td></tr>
      <tr>
        <th class="th-dark" style="width:5.5%">S.No.</th>
        <th class="th-dark" style="width:20.5%">Component Category</th>
        <th class="th-dark" style="width:40.5%">Selected Product Name / Model</th>
        <th class="th-dark" style="width:5.5%">Qty</th>
        <th class="th-dark" style="width:15%">Unit Price (₹)</th>
        <th class="th-dark" style="width:13%">Amount (₹)</th>
      </tr>
      @foreach($slots as $num => $slot)
        @php($item = $slot['item'])
        <tr class="{{ $num % 2 === 1 ? 'row-odd' : 'row-even' }}">
          <td class="c-sno">{{ $num }}</td>
          <td class="c-cat">{{ $slot['label'] }}</td>
          <td class="c-prod">
            @if($item)
              {{ $item['name'] }}
            @endif
          </td>
          <td class="c-qty">
            @if($item)
              {{ $item['qty'] }}
            @else
              <span class="muted-dash">&mdash;</span>
            @endif
          </td>
          <td class="c-price">
            @if($item)
              {{ $fmt($item['unit']) }}
            @else
              <span class="muted-dash">&mdash;</span>
            @endif
          </td>
          <td class="c-amt">
            @if($item)
              {{ $fmt($item['amount']) }}
            @else
              <span class="muted-dash">&mdash;</span>
            @endif
          </td>
        </tr>
      @endforeach

      <!-- SUMMARY BLOCK -->
      <tr>
        <td colspan="4" class="sum-banner-grey">PAYMENT BREAKDOWN &amp; NOTES</td>
        <td class="sum-lbl-right">SUBTOTAL (EXCL. GST)</td>
        <td class="sum-val-right">{{ $fmt($exclGst) }}</td>
      </tr>
      <tr>
        <td colspan="2" class="sum-lbl-left">Booking Advance (10%):</td>
        <td colspan="2" class="sum-val-left">{{ $fmt($advance) }}</td>
        <td class="sum-lbl-right">GST TAX AMOUNT (18%)</td>
        <td class="sum-val-right">{{ $fmt($gstTax) }}</td>
      </tr>
      <tr>
        <td colspan="2" class="sum-lbl-left">Remaining Balance (90%):</td>
        <td colspan="2" class="sum-val-left">{{ $fmt($balance) }}</td>
        <td class="sum-lbl-right">GST INCLUDED AMOUNT</td>
        <td class="sum-val-right">{{ $fmt($grossTotal) }}</td>
      </tr>
      <tr>
        <td colspan="4" rowspan="2" class="sum-notes-yellow">
          Notes: Prices valid for same day only. 10% advance confirms your custom build order.
        </td>
        <td class="sum-lbl-right">DISCOUNT (IF ANY)</td>
        <td class="sum-val-right">{{ $fmt($discount) }}</td>
      </tr>
      <tr>
        <td class="sum-grand-lbl">GRAND TOTAL</td>
        <td class="sum-grand-val">{{ $fmt($grandTotal) }}</td>
      </tr>
    </tbody>
  </table>

  <div class="gap-sm"></div>

  <!-- TERMS & CONDITIONS -->
  <table class="q-table">
    <tr>
      <th class="tc-head">TERMS &amp; CONDITIONS</th>
    </tr>
    <tr>
      <td class="tc-body">
        <div><strong>1. Price &amp; Validity:</strong> Prices are inclusive of GST and valid for the same day only due to daily hardware market fluctuations.</div>
        <div><strong>2. Booking &amp; Advance:</strong> Order confirmation requires a 10% booking advance (non-refundable once components are procured/unsealed for custom assembly).</div>
        <div><strong>3. Balance Payment:</strong> Remaining 90% balance must be cleared prior to dispatch or at the time of studio pickup/handover.</div>
        <div><strong>4. 100% Genuine &amp; Sealed Parts:</strong> All components are brand-new, factory-sealed, and carry official manufacturer warranty across India (empty boxes &amp; accessories provided with every custom build).</div>
        <div><strong>5. Unboxing Video Mandatory:</strong> An uncut, continuous unboxing video from seal-break to first boot/inspection is mandatory for any transit-damage or DOA claim within 24 hours of delivery.</div>
        <div><strong>6. Custom Build &amp; Testing:</strong> Every custom PC undergoes stress-testing, BIOS/driver setup, and thermal verification before dispatch; assembly takes 24&ndash;48 hours (4&ndash;6 hour express delivery available in Delhi NCR for ready stock).</div>
        <div><strong>7. Warranty &amp; Returns:</strong> Opened or custom-assembled parts are non-returnable; post-delivery technical/warranty support is covered directly under official brand service centres with GENZ PC assistance.</div>
      </td>
    </tr>
  </table>

  <div class="gap-sm"></div>

  <!-- BOTTOM BRAND FOOTER -->
  <table class="q-table">
    <tr>
      <td class="ftr-yellow">GENZ PC &mdash; THE NEXT GEN STANDARD | Delhi NCR | {{ App\Shop::CONTACT['phone_display'] }} | @genzpc26</td>
    </tr>
  </table>
</div>

@if(!empty($isPrint) && !empty($autoPrint))
<script>
  window.addEventListener('load', function () {
    setTimeout(function () { window.print(); }, 150);
  });
</script>
@endif
</body>
</html>
