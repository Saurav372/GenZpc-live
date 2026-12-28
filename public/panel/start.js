// Cross-reference later decisions rather than creating duplicate admin modules.
const guideGroups = [
  [
    'Products',
    '1,6,8,10,108',
    'Demo',
    'One GST-inclusive price per SKU. Group variants and preserve each revision separately.',
  ],
  [
    'Attributes',
    '2,57',
    'Demo',
    'Manage category templates, units, required fields, comparison and filters.',
  ],
  [
    'Categories',
    '3',
    'Demo',
    'Maintain parent relationships, order, slugs and SEO without deleting product history.',
  ],
  [
    'Inventory',
    '4,110,111',
    'Demo',
    'Available quantity excludes active reservations. Manual changes require a reason.',
  ],
  [
    'Orders',
    '5,21,22,23,24,25,26,29,30,105',
    'Demo',
    'Serial numbers are optional. Physical collection ends cancellation eligibility. Review requests individually.',
  ],
  [
    'Media',
    '7,112',
    'Partial',
    'Preview SKU-matched WebP images. Original storage and responsive processing queues require a backend.',
  ],
  ['Reviews', '9', 'Demo', 'Validate completed order ownership before approval.'],
  [
    'Restock',
    '11,12',
    'Demo',
    'Email only at launch. Give paid waiting orders priority before sending alerts.',
  ],
  [
    'Promotions',
    '13,14,15,16,19',
    'Demo',
    'Test eligible savings, scheduling, audiences and limits. Bundles have their own pricing.',
  ],
  [
    'Redemptions',
    '17,18,20',
    'Partial',
    'Restore usage once after a completed offline cancellation refund. Atomic campaign holds need checkout services.',
  ],
  [
    'Content',
    '27,28,50,51,52,53,75,77,107',
    'Offline',
    'Publish policies. Handle all returns, exchanges, post-delivery refunds and warranty assistance offline.',
  ],
  [
    'Support',
    '31,32,33,34,35,36,37,38,39,40,43,45,76',
    'Demo',
    'Use order-linked tickets with logged priority, assignments, waiting states, resolution and reopening.',
  ],
  [
    'Support',
    '41,42,44',
    'Offline',
    'Evidence is handled externally. Do not store attachments, evidence URLs or tracking fields.',
  ],
  [
    'Enquiries',
    '46,47,48,49',
    'Demo',
    'Guest sales leads remain separate from support. Assign manually and track read and closed status.',
  ],
  [
    'Quotes',
    '54,61,62,63,64,65,78',
    'Partial',
    'Price expires at midnight IST. Shared links last 24 hours. Real customer approvals, payment and sharing require backend services.',
  ],
  [
    'Payments',
    '55',
    'Backend',
    'Absorb standard payment charges. Show financing costs before customer acceptance. No live gateway in this demo.',
  ],
  [
    'Compatibility',
    '56',
    'Demo',
    'Test attribute-based rules before publication. Technical sign-off is separate from sales verification.',
  ],
  [
    'Verification',
    '58,59',
    'Demo',
    'Record sources and verification. Changed hardware and specifications need review.',
  ],
  [
    'Peripherals',
    '60',
    'Demo',
    'Configure category suggestions and product overrides. Quote peripherals as separate lines.',
  ],
  [
    'Carts',
    '66,67,68,69,70,71,72,73,74',
    'Storefront',
    'Guest cart and wishlist, login merge, price acceptance and local build imports belong to the shopper experience.',
  ],
  [
    'Providers',
    '79',
    'Offline',
    'Record manual backup checks. No automated external backup service at launch.',
  ],
  [
    'Tally',
    '80',
    'Offline',
    'Keep invoice references here. Official billing and credit notes remain in Tally.',
  ],
  [
    'Accounting',
    '81,82,83,84,85,86',
    'Demo',
    'Four worksheets filtered by order date. Use up to three months per workbook.',
  ],
  [
    'ExportLog',
    '87,99',
    'Partial',
    'Review generated files. Production requires append-only server logs and enforced permissions.',
  ],
  [
    'Exports',
    '88,89,90,91,92,93,94,95,96,97',
    'Partial',
    'Local archive simulation. Two attempts per day, 15-minute window. No extra retention. Secure signed downloads and queues require a server.',
  ],
  [
    'Freight',
    '100,101,102,104',
    'Partial',
    'Test per-package rates and PIN zones. Live serviceability and delivery estimates require Shiprocket.',
  ],
  ['Shipping', '103', 'Demo', 'Pickup has zero shipping. Record 90% settlement before actual pickup.'],
  [
    'Notifications',
    '106',
    'Partial',
    'Preview email templates, retries and delivery logs. Provider delivery is disabled.',
  ],
  [
    'Imports',
    '109,113',
    'Demo',
    'Preview workbook changes, download rejections, confirm selected fields and review rollback history.',
  ],
];
const decisions = guideGroups
  .flatMap(([target, ids, scope, description]) =>
    ids.split(',').map((id) => [+id, decisionTitles[id], label(target), scope, description, target]),
  )
  .sort((a, b) => a[0] - b[0]);
const phase = [
  ['Quotes', 'Same-day price and 24-hour link expiry'],
  ['Builds', 'Mixed carts and separate linked orders'],
  ['Cancellations', 'Whole-order fulfilment and cancellation holds'],
  ['Waiting', 'Late payments, priority stock and offline refunds'],
  ['Bundles', 'SKU identity, publication checks and component pricing'],
  ['Permissions', 'Sales Executive, stock thresholds and inactivity'],
  ['Recovery', 'Ownership checks, replacement verification and pickup'],
];
phase.forEach(([target, name], i) =>
  decisions.push([
    'B' + (i + 1),
    name,
    label(target),
    'Phase B',
    'Later owner decisions take precedence over earlier requirements.',
    target,
  ]),
);
decisions.push([
  'Launch',
  'Cash on delivery',
  label('Payments'),
  'Deferred',
  'Standalone delivery requires prepayment.',
  'Payments',
]);
headers.Guide = 'Decision|Topic|Open area|Scope';
views.Guide = () => decisions.map((r) => r.slice(0, 4));
editors.Guide = (i) => {
  let [id, title, area, scope, desc, target] = decisions[i];
  openDialog(
    'Decision ' + id,
    badge(scope) +
      '<h3>' +
      esc(title) +
      '</h3>' +
      note(desc) +
      btn('go:' + target, 'Open ' + area + ' ' + icon('arrow', 16), 'yellow'),
  );
};
function mount() {
  if (page === 'Accounting') accountForm();
  if (page === 'Imports') uploadForm();
  if (page === 'Media') mediaForm();
  if (page === 'Freight') freight();
  if (page === 'Guide') {
    $('#q').placeholder = 'Find a decision number, topic or area';
    $('#filter').options[0].text = 'All scopes';
    $('.tools').insertAdjacentHTML(
      'beforebegin',
      '<div class="guideIntro">111 confirmed decisions · 7 Phase B groups. D95 records a rejected proposal. D98 was never assigned. Select a row to open the relevant tool.</div>',
    );
  }
  if (page === 'Compatibility') $('#q').placeholder = 'Find a builder rule';
  const active = $('.tabs .chosen');
  if (active) active.parentNode.scrollLeft = active.offsetLeft - active.parentNode.offsetLeft - 16;
}
configure();
for (const j of db.jobs) if (['Ready', 'Preparing'].includes(j.state)) j.state = 'Expired';
let lastInput = Date.now(),
  expired = false;
const warning = document.createElement('div');
warning.id = 'warning';
warning.hidden = true;
warning.innerHTML = 'Your local session expires in two minutes. ' + btn('extend', 'Extend session', 'yellow');
document.body.append(warning);
function sessionInput() {
  if (!expired) {
    lastInput = Date.now();
    warning.hidden = true;
  }
}
for (const type of ['pointerdown', 'keydown', 'wheel', 'touchstart'])
  document.addEventListener(type, sessionInput, { passive: true });
setInterval(() => {
  const left = db.timeout * 60000 - (Date.now() - lastInput);
  if (!expired && left <= 0) {
    expired = true;
    warning.hidden = true;
    openDialog(
      'Session expired',
      note('The demo timed out. Production requires a fresh staff sign-in and MFA.') +
        btn('restart', 'Restart preview', 'yellow'),
    );
    $('dialog .plain').remove();
    modal.oncancel = (e) => e.preventDefault();
    $('dialog [data-act=restart]').onclick = () => location.reload();
  } else if (!expired) warning.hidden = left > 120000;
  for (const j of db.jobs)
    if (j.state === 'Ready' && Date.now() >= j.expires) {
      jobs.delete(j.id);
      j.state = 'Expired';
      persist();
      if (page === 'Exports') render();
    }
}, 1000);
window.addEventListener('popstate', () => {
  if (!expired) go(location.hash.slice(1) || 'Dashboard');
});
go(location.hash.slice(1) || 'Dashboard');

incomingQuotes();
