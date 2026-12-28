// The primary sidebar stays short. Each section owns its related tools.
const sections = {
  Orders: ['Cancellations', 'Waiting', 'Builds'],
  Products: ['Categories', 'Attributes', 'Verification', 'Media', 'Imports'],
  Inventory: ['Movements', 'Reservations', 'Restock'],
  Customers: ['Groups', 'Recovery', 'Carts'],
  Quotes: ['Compatibility', 'Peripherals'],
  Promotions: ['Bundles', 'Redemptions'],
  Payments: ['Exceptions', 'Tally'],
  Shipping: ['Rates', 'Zones', 'Freight'],
  Content: ['SEO', 'Redirects', 'Subscribers'],
  Reports: ['Accounting', 'Exports', 'ExportLog'],
  Settings: ['Users', 'Permissions', 'Notifications', 'Mail', 'Providers', 'Activity', 'Guide'],
};
Object.assign(labels, {
  Verification: 'Specifications',
  Waiting: 'Awaiting stock',
  Builds: 'Custom builds',
  Freight: 'Shipping calculator',
  Rates: 'Shipping rates',
  Movements: 'Stock history',
  Restock: 'Restock alerts',
  Groups: 'Customer groups',
  Recovery: 'Account recovery',
  Carts: 'Abandoned carts',
  Tally: 'Tally references',
  Exceptions: 'Payment review',
  ExportLog: 'Export history',
  Providers: 'Integrations',
  Accounting: 'Accountant workbook',
  Permissions: 'Permissions',
  Guide: 'Decision guide',
  Mail: 'Email log',
  SEO: 'SEO',
  Activity: 'Activity log',
  Exports: 'Data exports',
  Imports: 'Excel import',
});
const parentOf = (n) => Object.keys(sections).find((k) => sections[k].includes(n)) || n;
const views = {},
  special = {},
  tools = {},
  editors = {},
  readOnly = ['Movements', 'Reservations', 'Activity', 'ExportLog', 'Redemptions'];
const stamp = (t = Date.now()) =>
  new Date(t).toLocaleString('en-IN', { timeZone: 'Asia/Kolkata', dateStyle: 'medium', timeStyle: 'short' }) +
  ' IST';
const iso = (t = Date.now()) => new Date(t + 19800000).toISOString().slice(0, 10);
const shortId = () => crypto.randomUUID().slice(0, 8).toUpperCase();
const maybe = (t, k, v = '', type = 'text') => field(t, k, v, type, false);
const choose = (t, k, a, v) => field(t, k, v, a);
const fold = (name, html, opened = false) =>
  '<details ' + (opened ? 'open' : '') + '><summary>' + esc(name) + '</summary>' + html + '</details>';
const note = (t) => '<p class="hint">' + esc(t) + '</p>';
const card = (t, html) => '<article class="card padded module"><h2>' + esc(t) + '</h2>' + html + '</article>';
const job = (id, title, cls = '') => btn('tool:' + id, title, cls);
const linkTo = (n) => btn('go:' + n, icon(n, 17) + label(n) + '<b></b>' + icon('next', 16), 'task');
const money2 = (x) => Math.round(x * 100) / 100;
const listProducts = () => db.products.map((p) => p.sku + ' · ' + p.name);
const skuOf = (s) => s.split(' · ')[0];
const customerNames = () => [...new Set([...people, ...db.orders.map((o) => o.customer)])];
const bySKU = (sku) => db.products.find((p) => p.sku === sku);
const statuses = ['Active', 'Disabled'];
function subNav(n) {
  const root = parentOf(n);
  if (!sections[root]) return '';
  return (
    '<div class="tabs">' +
    [root, ...sections[root]].map((x) => btn('go:' + x, label(x), x === n ? 'chosen' : '')).join('') +
    '</div>'
  );
}
function pageActions(n, add) {
  if (special[n]) return '';
  let html =
    {
      Products: job('revision', 'New revision'),
      Promotions: job('testPromo', 'Test offer'),
      Orders: job('orderDemo', 'New order'),
      Reports: job('print', 'Print / PDF') + job('reportBook', 'Excel'),
      Mail: job('retryAll', 'Retry failed'),
      Content: job('sitemap', 'Sitemap'),
      Compatibility: job('ruleTest', 'Test rules'),
    }[n] || '';
  if (!['Permissions', 'Providers'].includes(n))
    html += btn('export', icon('export', 16) + 'Export', add ? '' : 'yellow');
  if (add && !['Providers'].includes(n))
    html += btn(
      'edit:' + n + ':-1',
      icon('plus', 17) +
        'Add ' +
        ({
          Categories: 'category',
          Enquiries: 'enquiry',
          Users: 'staff',
          Content: 'page',
          Compatibility: 'rule',
          SEO: 'entry',
          Recovery: 'request',
          Restock: 'alert',
          Peripherals: 'mapping',
          Support: 'ticket',
          Mail: 'email',
          Redirects: 'redirect',
        }[n] || n.slice(0, -1).toLowerCase()),
      'yellow',
    );
  return html;
}
function miniTable(cols, data) {
  return (
    '<div class="scroll"><table><thead><tr>' +
    cols.map((c) => '<th>' + esc(c) + '</th>').join('') +
    '</tr></thead><tbody>' +
    data.map((r) => '<tr>' + r.map((x) => '<td>' + esc(x) + '</td>').join('') + '</tr>').join('') +
    '</tbody></table></div>'
  );
}
function addon(r) {
  return r[7] || {};
}
function put(n, i, r) {
  if (i < 0) db.records[n].unshift(r);
  else db.records[n][i] = r;
  save(label(n) + ' · ' + r[0] + ' · ' + r[2]);
}
function configure() {
  const R = db.records;
  R.Bundles.forEach((r) => {
    r[7] ??= {};
    r[7].id ??= 'B-' + shortId();
  });
  db.config ??= {
    display: 10,
    reserve: 15,
    stack: 'No',
    limit: 5,
    divisor: 5000,
    robots: 'User-agent: *\nDisallow: /admin/',
    business: 'GENZPC',
    phone: '',
    address: '',
    gst: '',
    guest: 7,
  };
  db.movements ??= [];
  db.exports ??= [];
  db.imports ??= [];
  db.jobs ??= [];
  db.permissions ??= {};
  const initial = {
    Groups: [['Creator', 'Diya Bose', 'Active']],
    Recovery: [['Customer 001', 'Pending ownership check', 'Pending']],
    Carts: [['Ishita Rao', 'PC components', 'Pending']],
    Restock: [['DEMO-1005', 'demo@example.test', 'Waiting', null, null, null, null, { consent: 'Yes' }]],
    Exceptions: [['GZ-10841', 'Duplicate provider event', 'Review']],
    Mail: [['Order confirmation', 'example@example.test', 'Failed']],
    Peripherals: [['Keyboards', 'Gaming', 'Active']],
    Rates: [
      ['STANDARD', 'Delhi', 'Active'],
      ['BULKY_PART', 'Delhi', 'Active'],
      ['FULL_PC', 'Delhi', 'Active'],
    ],
    Zones: [['Delhi', '110', 'Serviceable']],
    SEO: [['Homepage', '/', 'Index']],
    Redirects: [['/shop', '/catalog', 'Active']],
    Subscribers: [['demo@example.test', 'Newsletter', 'Subscribed']],
    Providers: [
      'PayU',
      'Shiprocket',
      'Email',
      'WhatsApp OTP',
      'Google sign-in',
      'Search Console',
      'Analytics',
      'Meta Pixel',
      'Cloudflare Access',
      'Redis queue',
      'Scheduled cleanup',
      'Manual backups',
    ].map((x) => [x, 'Demo configuration', 'Offline']),
  };
  for (const [n, a] of Object.entries(initial)) R[n] ??= a;
  if (!db.expanded) {
    for (const name of [
      'About us',
      'Contact',
      'FAQ',
      'Blog',
      'Privacy policy',
      'Terms & conditions',
      'Shipping policy',
      'Return & refund policy',
      'Cookie policy',
      'Cancellation policy',
      'Warranty policy',
      'Grievance redressal',
    ])
      R.Content.push([name, 'Awaiting approved copy', 'Draft']);
    R.Notifications.push(
      ...[
        'Dispatch',
        'Cancellation',
        'Pickup ready',
        'Order delivered',
        'Payment received',
        'Recovery notice',
      ].map((x) => [x, 'Email', 'Enabled']),
    );
    R.Rates.forEach(
      (r, i) =>
        (r[7] = {
          base: [90, 350, 1500][i],
          kg: 20,
          handling: 0,
          insurance: 0,
          tax: 0,
          free: 'No',
          min: 0,
          max: 100,
          priority: 1,
        }),
    );
    R.Compatibility[0][7] = {
      attr: 'Socket',
      other: 'Socket',
      op: '=',
      severity: 'Critical',
      left: db.products[1].category,
      right: db.products[2].category,
    };
    R.Promotions[0][7] = {
      amount: 5,
      method: 'Percentage',
      kind: 'Coupon',
      min: 0,
      eligibility: 'Everyone',
      uses: 1,
    };
    R.Restock[0][0] = db.products[4].sku;
    db.expanded = true;
  }
  db.products.forEach((p) => {
    if (!p.verified || p.verified === 'Needs review') p.verified = 'Unverified';
    p.revision ??= '1';
    p.group ??= p.sku;
  });
  db.orders.forEach((o, i) => {
    if (o.lines) return;
    const p = db.products.find((x) => x.name === o.product) || db.products.find((x) => x.image === o.image);
    o.lines = [{ sku: p?.sku, name: o.product, qty: 1, price: o.total, gst: p?.gst, hsn: p?.hsn || '' }];
    o.log = [];
    o.events = [{ amount: paid(o), at: o.created, ref: 'DEMO-' + o.id }];
    o.requests = [];
    if (i === 0) o.promo = 'BUILD5';
    if (i === 5 && o.status === 'Awaiting stock') {
      let x = db.products[4];
      o.lines = [{ sku: x.sku, name: x.name, qty: 1, price: o.total, gst: x.gst }];
      o.product = x.name;
      o.image = x.image;
    }
    if (['Ready for pickup', 'Processing', 'Ready for dispatch'].includes(o.status) && p && freeStock(p) > 0)
      o.hold = true;
  });
  for (let r of R.Quotes) {
    r[7] ??= {};
    r[7].id ??= 'Q-' + shortId();
  }
  upgradeBuilder();
  if (!savedPanel) persist();
}
special.Settings = () =>
  '<div class="settings">' +
  card(
    'Store settings',
    form(
      field('Low-stock alert threshold', 'threshold', db.threshold, 'number') +
        field('Inactivity timeout · 10–60 minutes', 'timeout', db.timeout, 'number') +
        fold(
          'Availability & checkout',
          field('Show “Only X left” up to', 'display', db.config.display, 'number') +
            field('Payment reservation in minutes', 'reserve', db.config.reserve, 'number') +
            field('Purchase limit per SKU', 'limit', db.config.limit, 'number') +
            choose('Allow promotion stacking', 'stack', ['No', 'Yes'], db.config.stack) +
            field('Volumetric divisor', 'divisor', db.config.divisor, 'number') +
            note(
              'Guest carts and wishlists expire after seven days. Delivery is prepaid. Pickup requires a 10% advance.',
            ),
        ) +
        fold(
          'Business details',
          field('Store name', 'business', db.config.business) +
            maybe('Support phone', 'phone', db.config.phone) +
            maybe('Registered address', 'address', db.config.address, 'textarea') +
            maybe('GSTIN', 'gst', db.config.gst),
        ) +
        fold(
          'Robots.txt',
          field('Crawler rules', 'robots', db.config.robots, 'textarea') +
            job('robots', 'Download robots.txt'),
        ),
      (v) => {
        if (v.timeout < 10 || v.timeout > 60 || +v.reserve < 1 || +v.limit < 1 || +v.divisor < 1)
          return 'Check the timeout, hold duration, divisor and limit.';
        const changes = [];
        for (const k in v) {
          const target = ['threshold', 'timeout'].includes(k) ? db : db.config;
          if (String(target[k]) !== v[k]) {
            changes.push(k + ' ' + target[k] + ' → ' + v[k]);
            target[k] = typeof target[k] === 'number' ? +v[k] : v[k];
          }
        }
        save('Settings · ' + (changes.join(', ') || 'No changes'));
      },
    ),
  ) +
  card(
    'Administration',
    ['Guide', 'Users', 'Permissions', 'Notifications', 'Mail', 'Providers', 'Activity'].map(linkTo).join('') +
      note(
        'Local Super Admin preview. Use sample data only. No live messages, transactions or changes to the storefront.',
      ),
  ) +
  '</div>';
const specs = {
  Categories: [
    'Category',
    'URL slug',
    statuses,
    () => [
      ['parent', 'Parent category', ['None', ...db.records.Categories.map((x) => x[0])]],
      ['rank', 'Sort position', 'number'],
      ['description', 'Description', 'textarea'],
      ['image', 'Image reference'],
      ['meta', 'SEO title'],
    ],
  ],
  Attributes: [
    'Attribute',
    'Data type',
    ['Active', 'Disabled'],
    () => [
      ['category', 'Template category', db.records.Categories.map((x) => x[0])],
      ['unit', 'Unit'],
      ['choices', 'Allowed values'],
      ['required', 'Required for technical review', ['No', 'Yes']],
      ['filter', 'Show in filters', ['Yes', 'No']],
      ['compare', 'Compare', ['Yes', 'No']],
    ],
  ],
  Peripherals: [
    'Peripheral category',
    'Builder use',
    statuses,
    () => [
      ['sku', 'Suggested variant', ['Automatic', ...listProducts()]],
      ['override', 'Product override', ['None', ...listProducts()]],
    ],
  ],
  Groups: ['Group', 'Customer names', statuses],
  Users: [
    'Staff member',
    'Role',
    statuses,
    () => [
      ['email', 'Work email', 'email'],
      ['mfa', 'MFA', ['Enrolled', 'Enrolment pending']],
      ['access', 'Access', ['Allowed', 'Suspended']],
    ],
  ],
  Providers: [
    'Service',
    'Operational notes',
    ['Offline', 'Sandbox', 'Needs attention'],
    () => [
      ['checked', 'Last manual check', 'date'],
      ['owner', 'Responsible staff'],
      ['retry', 'Retry count', 'number'],
    ],
  ],
  Notifications: [
    'Event',
    'Channel',
    ['Enabled', 'Disabled'],
    () => [
      ['subject', 'Subject'],
      ['template', 'Email body', 'textarea'],
    ],
  ],
  Subscribers: ['Email', 'Consent source', ['Subscribed', 'Unsubscribed']],
  Carts: [
    'Customer',
    'Saved items',
    ['Pending', 'Reminded', 'Recovered', 'Expired'],
    () => [
      ['consent', 'Marketing consent', ['No', 'Yes']],
      ['email', 'Email', 'email'],
    ],
  ],
  Zones: [
    'Zone',
    'PIN prefixes · comma separated',
    ['Serviceable', 'Manual check', 'Unavailable'],
    () => [['days', 'Estimated business days', 'number']],
  ],
  Rates: [
    'Shipping class',
    'Zone',
    statuses,
    () => [
      ['base', 'Base charge (₹)', 'number'],
      ['kg', 'Per kg (₹)', 'number'],
      ['max', 'Maximum kg for slab', 'number'],
      ['handling', 'Handling (₹)', 'number'],
      ['insurance', 'Insurance (₹)', 'number'],
      ['tax', 'Freight GST (%)', 'number'],
      ['priority', 'Priority', 'number'],
      ['free', 'Free shipping', ['No', 'Yes']],
      ['min', 'Free above (₹)', 'number'],
    ],
  ],
  Content: [
    'Page title',
    'Page copy',
    ['Draft', 'Published', 'Archived'],
    () => [
      ['type', 'Type', ['Page', 'Blog', 'FAQ', 'Banner', 'Policy', 'Guide']],
      ['slug', 'URL slug'],
      ['image', 'Banner image reference'],
      ['position', 'Position', 'number'],
    ],
  ],
  SEO: [
    'Page',
    'Path',
    ['Index', 'No index'],
    () => [
      ['title', 'Meta title'],
      ['description', 'Meta description', 'textarea'],
      ['canonical', 'Canonical URL'],
      ['schema', 'Schema.org JSON', 'textarea'],
      ['og', 'Open Graph image'],
      ['alt', 'Image alt text'],
      ['crumb', 'Breadcrumbs'],
    ],
  ],
  Redirects: ['Old path', 'New path', statuses],
  Reviews: [
    'Buyer',
    'Review',
    ['Pending', 'Approved', 'Hidden'],
    () => [
      ['order', 'Verified purchase order'],
      ['stars', 'Stars', ['5', '4', '3', '2', '1']],
      ['reply', 'Public reply', 'textarea'],
    ],
  ],
  Exceptions: [
    'Order ID',
    'Issue',
    ['Review', 'Resolved'],
    () => [
      ['reference', 'Payment reference'],
      ['reason', 'Resolution / retry note', 'textarea'],
    ],
  ],
  Restock: [
    'SKU',
    'Email',
    ['Waiting', 'Queued', 'Unsubscribed'],
    () => [['consent', 'Explicit email consent', ['No', 'Yes']]],
  ],
  Enquiries: [
    'Customer',
    'Requirements',
    ['Unread', 'Read', 'Closed'],
    () => [
      ['mobile', 'Mobile', 'tel'],
      ['email', 'Email', 'email'],
      [
        'type',
        'Enquiry type',
        [
          'Product enquiry',
          'Custom PC build',
          'Gaming PC',
          'Workstation',
          'Bulk / business',
          'Pricing / availability',
          'Other',
        ],
      ],
      ['product', 'Product or category'],
      ['owner', 'Assigned to', ['Unassigned', ...staff()]],
      ['note', 'Internal note', 'textarea'],
    ],
  ],
};
const staff = () => db.records.Users.filter((x) => x[2] === 'Active').map((x) => x[0]);
for (let [n, [a, b]] of Object.entries(specs)) headers[n] = a + '|' + b + '|Status';
headers.Enquiries = 'Customer|Requirements|Assignee|Status';
function extraFields(fields, x) {
  return fields.map(([key, title, type = 'text']) => maybe(title, key, x[key] ?? '', type)).join('');
}
function genericEditor(n, i) {
  const r = db.records[n][i] || [],
    x = addon(r),
    [a, b, states, fields] = specs[n],
    old = r[0];
  const typeA =
    n === 'Rates'
      ? ['STANDARD', 'BULKY_PART', 'FULL_PC']
      : n === 'Restock'
        ? db.products.map((p) => p.sku)
        : n === 'Subscribers'
          ? 'email'
          : 'text';
  const typeB =
    {
      Users: roles,
      Rates: db.records.Zones.map((z) => z[0]),
      Restock: 'email',
      Notifications: ['Email', 'Manual phone', 'WhatsApp OTP'],
      Attributes: ['Text', 'Number', 'Boolean', 'List', 'Number · GB'],
    }[n] || 'textarea';
  const intro = {
    Providers: 'Local status only. Never enter credentials or secrets.',
    Reviews: 'Approve only verified purchases.',
    Users: 'Role and MFA states are simulated. No credentials are stored.',
    Enquiries: 'Guest sales enquiry. No order is required.',
  }[n];
  editor(
    label(n),
    (intro ? note(intro) : '') +
      field(a, 'name', old, typeA) +
      field(b, 'detail', r[1], typeB) +
      choose('Status', 'state', states, r[2]) +
      extraFields(fields?.() || [], x) +
      (r[5]?.length ? fold('History', r[5].map(note).join('')) : ''),
    (v) => {
      if (!v.name.trim() || !v.detail.trim()) return 'Complete the required fields.';
      if (n === 'Enquiries' && !v.mobile) return 'Enter the mobile number.';
      if (n === 'SEO' && v.schema) {
        try {
          JSON.parse(v.schema);
        } catch {
          return 'Invalid schema JSON.';
        }
      }
      if (
        n === 'Reviews' &&
        v.state === 'Approved' &&
        !db.orders.some(
          (o) => o.customer === v.name && o.id === v.order && ['Delivered', 'Picked up'].includes(o.status),
        )
      )
        return 'Enter a completed order for this customer.';
      if (n === 'Rates' && (!+v.max || v.base === '' || v.kg === '' || (v.free === 'Yes' && v.min === '')))
        return 'Check slab, rate and free-shipping threshold.';
      if (n === 'Categories') {
        if (db.records.Categories.some((a, j) => j !== i && a[0] === v.name))
          return 'This category already exists.';
        let parent = v.parent;
        const seen = new Set([old, v.name]);
        while (parent && parent !== 'None') {
          if (seen.has(parent)) return 'Choose a parent outside this category branch.';
          seen.add(parent);
          parent = db.records.Categories.find((a) => a[0] === parent)?.[7]?.parent;
        }
        if (old && old !== v.name) {
          db.products.forEach((p) => {
            if (p.category === old) p.category = v.name;
          });
          for (const c of db.records.Categories) if (c[7]?.parent === old) c[7].parent = v.name;
        }
      }
      if (n === 'Restock' && v.state !== 'Unsubscribed') {
        if (v.state === 'Queued' && r[2] !== 'Queued')
          return 'Email is queued automatically after replenishment.';
        if (v.state === 'Waiting' && (freeStock(bySKU(v.name)) > 0 || v.consent !== 'Yes'))
          return 'Use an unavailable SKU with explicit consent.';
        if (
          db.records.Restock.some(
            (a, j) =>
              j !== i &&
              a[0] === v.name &&
              a[1].toLowerCase() === v.detail.toLowerCase() &&
              a[2] === 'Waiting',
          )
        )
          return 'Already subscribed.';
      }
      if (n === 'Carts' && v.state === 'Reminded' && r[2] !== 'Reminded') {
        if (v.consent !== 'Yes' || !v.email) return 'Check consent and email.';
        mail('Cart reminder', v.email);
      }
      if (n === 'Exceptions' && v.state === 'Resolved' && !v.reason) return 'Add a resolution note.';
      if (n === 'Exceptions' && v.state === 'Resolved') {
        const o = db.orders.find((a) => a.id === v.name);
        if (o?.promotionHold) {
          o.promotionHold = false;
          if (o.status === 'Payment review') o.status = 'Processing';
          if (o.previous === 'Payment review') o.previous = 'Processing';
          o.log.unshift(stamp() + ' · ' + v.reason);
        }
      }
      if (n === 'Enquiries') {
        r[4] = v.owner;
        r[5] ??= [];
        r[5].unshift(stamp() + ' · ' + v.owner + ' · ' + v.state + ' · ' + v.note);
      }
      r[0] = v.name;
      r[1] = v.detail;
      r[2] = v.state;
      r[7] = v;
      put(n, i, r);
    },
  );
}
function mail(event, to) {
  db.records.Mail.unshift([event, to, 'Queued', stamp()]);
}
views.Mail = () => db.records.Mail.map((r) => [r[0], r[1], r[3] || '—', r[2]]);
headers.Mail = 'Event|Recipient|Last attempt|Status';
editors.Mail = (i) => {
  let r = db.records.Mail[i] || [];
  editor(
    'Email preview',
    note('Messages stay in this browser.') +
      field('Subject', 'subject', r[0]) +
      field('Recipient', 'to', r[1], 'email') +
      note(db.records.Notifications.find((a) => a[0] === r[0])?.[7]?.template || 'Default demo template'),
    (v) => put('Mail', i, [v.subject, v.to, 'Simulated', stamp()]),
    i < 0 ? 'Simulate send' : r[2] === 'Failed' ? 'Retry locally' : 'Simulate resend',
  );
};
tools.retryAll = () => {
  for (let r of db.records.Mail)
    if (['Failed', 'Queued'].includes(r[2])) {
      r[2] = 'Simulated';
      r[3] = stamp();
    }
  save('Email delivery simulated');
};
headers.Activity = 'Time|Staff|Change|Source';
views.Activity = () => db.activity.map((r) => [r.at, r.user, r.note, 'Demo']);
const rights = [
  'Catalogue editing',
  'Stock adjustments',
  'Order fulfilment',
  'Manage payments',
  'Manage quotations',
  'Technical sign-off',
  'Ticket assignment',
  'Ticket closure',
  'Manage rules',
  'Account recovery approval',
  'Accounting export',
  'Business export',
  'System export',
  'Global settings',
];
const defaults = [
  [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13],
  [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11],
  [0, 5],
  [2],
  [],
  [2],
  [10],
  [6, 7],
  [4],
];
headers.Permissions = 'Role|Granted actions|Scope';
views.Permissions = () => roles.map((r, i) => [r, (db.permissions[r] || defaults[i]).length, 'Demo']);
editors.Permissions = (i) => {
  const allowed = db.permissions[roles[i]] || defaults[i];
  editor(
    roles[i],
    note(
      'Permission preview. The active demo user is Super Admin. Server enforcement requires staff authentication.',
    ) +
      rights
        .map(
          (x, j) =>
            '<label class="check"><input type="checkbox" name="r' +
            j +
            '" ' +
            (allowed.includes(j) ? 'checked ' : '') +
            (!i || !defaults[i].includes(j) ? 'disabled' : '') +
            '>' +
            x +
            '</label>',
        )
        .join(''),
    (v) => {
      if (i) db.permissions[roles[i]] = defaults[i].filter((j) => v['r' + j]);
      save('Permission review · ' + roles[i]);
    },
  );
};

