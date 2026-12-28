const $ = (s) => document.querySelector(s),
  modal = $('dialog'),
  key = 'genzpc-admin-v1';
const paths = {
  sun: 'M17 12a5 5 0 1 1-10 0 5 5 0 1 1 10 0 M12 1v2 M12 21v2 M1 12h2 M21 12h2 M4 4l1.5 1.5 M18.5 18.5 20 20 M4 20l1.5-1.5 M18.5 5.5 20 4',
  moon: 'M21 14A9.5 9.5 0 0 1 10 3a9.5 9.5 0 1 0 11 11Z',
  Dashboard: 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
  Orders: 'M4 7h16l1 14H3z M8 9V6a4 4 0 0 1 8 0v3',
  Products: 'M12 2 3 7v10l9 5 9-5V7z M3 7l9 5 9-5 M12 12v10 M7 5l9 5',
  Inventory: 'M3 10l9-7 9 7v11H3z M7 21V11h10v10 M7 15h10 M7 18h10',
  Customers: 'M15 21v-2a6 5 0 0 0-12 0v2 M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0 M17 4q6 4 0 7 M18 15q4 1 3 6',
  Payments: 'M2 5h20v14H2z M2 10h20 M6 15h3',
  Shipping:
    'M2 17V5h13v12H8 M15 9h4l3 5v3h-1 M15 17h1 M8 18a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0 M21 18a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0',
  Promotions: 'M3 3h9l10 10-9 9L3 12z M9 8a1 1 0 1 0-2 0 1 1 0 1 0 2 0',
  Reports: 'M3 3v18h18 M8 16v-5 M13 16V5 M18 16V9',
  Quotes: 'M5 2h10l4 4v16H5z M14 2v6h5 M9 12h6 M9 16h4',
  Support: 'M3 14v-3a9 9 0 0 1 18 0v6q0 4-8 4 M3 12h4v6H3z M21 12h-4v6h4z',
  Settings:
    'M3 6h5m4 0h9M3 18h10m4 0h4 M12 6a2 2 0 1 1-4 0 2 2 0 1 1 4 0 M17 18a2 2 0 1 1-4 0 2 2 0 1 1 4 0 M3 12h11m4 0h3 M18 12a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
  search: 'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0 M15 15l6 6',
  bell: 'M3 18q2-3 2-8a7 7 0 0 1 14 0q0 5 2 8z M10 21h4',
  money: 'M6 4h13 M6 9h13 M7 4q13 0 6 8-2 2-7 1l9 8',
  calendar: 'M3 5h18v16H3z M3 10h18 M8 3v4 M16 3v4',
  export: 'M12 3v12m-5-5 5 5 5-5 M4 15v6h16v-6',
  arrow: 'M4 12h16m-6-6 6 6-6 6',
  next: 'M9 6l6 6-6 6',
  menu: 'M3 5h18M3 12h18M3 19h18',
  close: 'M6 6l12 12M6 18 18 6',
  Content: 'M3 4h18v16H3zM3 9h18M9 9v11',
  Reviews: 'M12 2l3 7 7 1-5 5 1 7-6-4-6 4 1-7-5-5 7-1z',
  Enquiries: 'M3 4h18v14H9l-6 4zM8 9h8M8 13h5',
  Activity: 'M2 12h5l3-8 4 16 3-8h5',
  external: 'M14 3h7v7 M21 3 10 14 M10 5H4v15h15v-6',
  plus: 'M12 4v16M4 12h16',
};
function icon(n, size = 19) {
  return `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="${paths[n] || paths.Quotes}"/></svg>`;
}
const esc = (x) =>
  String(x ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');
const money = (x) => '₹' + Number(x).toLocaleString('en-IN', { maximumFractionDigits: 2 }),
  date = (x, opts = { day: 'numeric', month: 'short' }) =>
    new Date(x).toLocaleDateString('en-GB', { ...opts, timeZone: 'Asia/Kolkata' });
const day = 86400000,
  now = Date.now(),
  roles = [
    'Super Admin',
    'Admin',
    'Product Manager',
    'Order Manager',
    'Inventory Manager',
    'Warehouse Staff',
    'Accountant',
    'Customer Support',
    'Sales Executive',
  ];
const people = [
  'Aarav Sharma',
  'Ishita Rao',
  'Kabir Singh',
  'Neha Patel',
  'Arjun Mehta',
  'Vihaan Kapoor',
  'Diya Bose',
  'Anika Sen',
  'Rohan Joshi',
  'Aditya Roy',
  'Yash Gupta',
  'Meera Verma',
  'Ansh Jain',
  'Vikram Das',
  'Aanya Shah',
  'Anuj Kumar',
];
function seed() {
  const products = catalog.map((p, i) => ({
    sku: p.sku,
    name: p.name,
    brand: p.brand,
    manufacturer: p.brand,
    category: p.category,
    price: p.price / 100,
    regular: p.regular / 100,
    stock: [2, 15, 3, 24, 0, 1][i] ?? i + 4,
    threshold: '',
    image: 'assets' + p.image,
    description: p.description,
    gst: 18,
    status: 'Published',
    specs: JSON.stringify(p.specs),
    option: p.option,
  }));
  const orders = [];
  for (let d = 0; d < 60; d++) {
    const count = [9, 6, 11, 7, 8, 5, 7, 6, 8, 5, 7, 6, 4, 6][d] || 4 + (d % 6);
    for (let j = 0; j < count; j++) {
      let i = orders.length,
        p = products[(i * 7 + d) % products.length],
        pickup = i % 13 === 3;
      orders.push({
        id: 'GZ-' + (10842 - i),
        customer: people[(i + Math.floor(i / 16)) % 16],
        product: p.name,
        image: p.image,
        total: p.price,
        created: now - d * day - j * 2 * 60000,
        method: pickup ? 'Pickup' : 'Delivery',
        payment: pickup && i < 16 ? 'Advance paid' : 'Paid',
        status:
          [
            'Processing',
            'Shipped',
            'Delivered',
            'Ready for pickup',
            'Processing',
            'Awaiting stock',
            'Processing',
            'Shipped',
          ][i] || (i < 16 ? (pickup ? 'Ready for pickup' : 'Shipped') : pickup ? 'Picked up' : 'Delivered'),
        tally: '',
        tracking: '',
      });
    }
  }
  return {
    products,
    orders,
    threshold: 3,
    timeout: 30,
    activity: [],
    records: {
      Quotes: [
        ['Aarav Sharma', 'Gaming PC · RTX 5070', 'Pending verification', 145000],
        ['Neha Patel', 'Creator workstation', 'Pending verification', 210000],
        ['Rohan Joshi', '1440p gaming system', 'Verified', 118000],
      ],
      Enquiries: [
        ['Anika Sen', 'Video editing build under ₹1.5 lakh', 'Unread'],
        ['Kabir Singh', 'AM5 platform upgrade', 'Read'],
      ],
      Support: [
        ['Diya Bose', 'Display loses signal', 'Open'],
        ['Anuj Kumar', 'Memory configuration', 'Open'],
        ['Meera Verma', 'Delivery tracking', 'Resolved'],
      ],
      Promotions: [
        ['BUILD5', '5% off eligible standalone items', 'Active'],
        ['Studio launch', 'Creator campaign', 'Draft'],
      ],
      Content: [
        ['Homepage', 'Built for gamers. Made for creators.', 'Published'],
        ['Buying guide', 'Choosing a graphics card', 'Draft'],
      ],
      Reviews: [
        ['Kabir Singh', 'Excellent cooling and tidy cable management.', 'Pending'],
        ['Arjun Mehta', 'Quick delivery and setup.', 'Approved'],
      ],
      Users: [
        ['Saurav', 'Super Admin', 'Active'],
        ['Nisha', 'Sales Executive', 'Active'],
        ['Karan', 'Customer Support', 'Active'],
      ],
      Categories: [...new Set(products.map((p) => p.category))].map((n) => [n, 'Hardware', 'Active']),
      Attributes: [
        ['Memory (GB)', 'Number · GB', 'Active'],
        ['Interface', 'Text', 'Active'],
      ],
      Compatibility: [['CPU socket', 'Processor and motherboard sockets must match', 'Active']],
      Notifications: [
        ['Order confirmation', 'Email', 'Enabled'],
        ['Back in stock', 'Email', 'Enabled'],
      ],
    },
  };
}
let db = savedPanel || seed(),
  range = 7,
  page = '',
  filter = '',
  query = '',
  offset = 0;
db.records.Bundles ??= [
  [
    'AM5 starter kit',
    'Fixed price',
    'Active',
    42000,
    [
      [db.products[1].sku, 1],
      [db.products[2].sku, 1],
    ],
  ],
];
db.records.Quotes.forEach((r) => (r[6] ??= now));
localStorage.setItem(key, JSON.stringify(db));
function persist() {
  try {
    publishBuilder();
    syncAdmin(JSON.stringify(db),localStorage.getItem("pc-public"));
    localStorage.setItem(key, JSON.stringify(db));
    return true;
  } catch {
    db = JSON.parse(localStorage.getItem(key));
    alert('Browser storage is full. The last change was not saved.');
    return false;
  }
}
function audit(note) {
  db.activity.unshift({ at: stamp(), user: 'Saurav', note });
}
function save(note) {
  audit(note);
  if (!persist()) return;
  modal.close();
  render();
  toast(note);
}
let timer;
function toast(t) {
  $('#toast').textContent = t;
  $('#toast').classList.add('show');
  clearTimeout(timer);
  timer = setTimeout(() => $('#toast').classList.remove('show'), 3000);
}
const groups = {
  Workspace: ['Dashboard', 'Orders', 'Products', 'Inventory', 'Customers'],
  Sales: ['Quotes', 'Enquiries', 'Promotions', 'Payments', 'Shipping'],
  Management: ['Support', 'Reviews', 'Content', 'Reports', 'Settings'],
};
const labels = {
  Quotes: 'PC quotations',
  Support: 'Tech support',
  Users: 'Staff & roles',
  Activity: 'Activity log',
  Compatibility: 'Builder rules',
};
const label = (n) => labels[n] || n;
const btn = (act, t, cls = '') => `<button type="button" class="${cls}" data-act="${act}">${t}</button>`;
function openDialog(title, body) {
  modal.className = '';
  modal.innerHTML =
    `<div class="row"><h2>${esc(title)}</h2>${btn('close', icon('close') + '<span class="sr">Close</span>', 'plain')}</div>` +
    body;
  if (!modal.open) modal.showModal();
  modal.scrollTop = 0;
}
function queue() {
  return [
    [
      'Inventory',
      'Low stock',
      'Low stock items',
      'red',
      db.products.filter((p) => stock(p) === 'Low stock').length,
    ],
    [
      'Quotes',
      'Pending verification',
      'Quotes to verify',
      'purple',
      db.records.Quotes.filter((r) => quoteState(r) === 'Pending verification').length,
    ],
    [
      'Orders',
      'Processing',
      'Orders to process',
      'blue',
      db.orders.filter((r) => r.status === 'Processing').length,
    ],
    ['Support', 'Open', 'Open tickets', 'orange', db.records.Support.filter((r) => r[2] === 'Open').length],
    [
      'Enquiries',
      'Unread',
      'New enquiries',
      'green',
      db.records.Enquiries.filter((r) => r[2] === 'Unread').length,
    ],
  ];
}
function tasks() {
  return queue()
    .map(([n, f, t, c, count]) =>
      btn(
        'go:' + n + ':' + f,
        `<span class="tile ${c}">${icon(n, 17)}</span>${t}<b>${count}</b>${icon('next', 15)}`,
        'task',
      ),
    )
    .join('');
}
function shell() {
  $('aside').innerHTML =
    '<div class="logo"><img src="assets/logo.svg" alt="GENZPC"></div><nav>' +
    Object.entries(groups)
      .map(
        ([g, items]) =>
          '<small>' +
          g +
          '</small>' +
          items
            .map((n) =>
              btn(
                'go:' + n,
                icon(n) + label(n) + (n === 'Orders' ? '<em>' + queue()[2][4] + '</em>' : ''),
                parentOf(page) === n ? 'active' : '',
              ),
            )
            .join(''),
      )
      .join('') +
    '</nav>' +
    btn(
      'go:Settings',
      '<span class="avatar">SA</span><span>Saurav<small>Super Admin</small></span>' + icon('next', 16),
      'profile',
    );
  $('header').innerHTML =
    btn('menu', icon('menu') + '<span class="sr">Menu</span>', 'plain mobile') +
    '<span class="crumb">Sample data &nbsp; / &nbsp; <b>' +
    label(page) +
    '</b></span>' +
    btn('search', icon('search', 17) + '<span>Search anything...</span><kbd>Ctrl K</kbd>', 'search') +
    '<a class="store" href="/#home" target="_blank" rel="noopener">Storefront ' +
    icon('external', 16) +
    '</a>' +
    btn('alerts', icon('bell', 21) + '<span class="sr">Notifications</span>', 'plain bell') +
    '<span class="demo">Demo</span>';
  $('.bell').insertAdjacentHTML('beforebegin', '<button type="button" id="theme" class="plain"></button>');
  const button = $('#theme'),
    root = document.documentElement;
  function updateThemeButton() {
    const dark = root.dataset.theme === 'dark';
    button.innerHTML = icon(dark ? 'sun' : 'moon', 20);
    button.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
    button.setAttribute('aria-label', button.title);
  }
  updateThemeButton();
  button.onclick = () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    localStorage.setItem('genzpc-admin-theme', root.dataset.theme);
    updateThemeButton();
  };
}

function points(a, w, h, max = Math.max(...a, 1)) {
  let dx = w / (a.length - 1),
    y = (i) => h - (h * a[i]) / max,
    s = 'M0 ' + y(0);
  for (let i = 1; i < a.length; i++) {
    let x = dx * (i - 0.5);
    s += ' C' + x + ' ' + y(i - 1) + ' ' + x + ' ' + y(i) + ' ' + i * dx + ' ' + y(i);
  }
  return s;
}
function graph(a, b) {
  const max = Math.ceil(Math.max(...a, ...b, 1) / 40000) * 40000;
  const line = points(a, 700, 200, max);
  return `<div class="plot">${[0, 1, 2, 3, 4].map((i) => '<div class="gridline" style="top:' + i * 25 + '%"><span>' + money((max * (4 - i)) / 4) + '</span></div>').join('')}
 <svg viewBox="0 0 700 200" preserveAspectRatio="none"><defs><linearGradient id="fade" x2="0" y2="1"><stop stop-color="#ffd000" stop-opacity=".39"/><stop offset="1" stop-color="#ffda22" stop-opacity=".02"/></linearGradient></defs>
 <path d="${line} L700 200H0Z" fill="url(#fade)"/><path d="${points(b, 700, 200, max)}" stroke="#a7adb6" stroke-width="2" stroke-dasharray="5 5" fill="none"/><path d="${line}" stroke="#edb700" stroke-width="3" fill="none"/></svg>
 ${a.map((v, i) => `<div class="pt" style="left:${(100 * i) / (range - 1)}%;top:${100 - (100 * v) / max}%" title="${date(now - (range - 1 - i) * day)} · ${money(v)}">${range <= 7 || i === range - 1 ? '<i></i>' : ''}</div>`).join('')}
 <div class="axis">${Array.from({ length: 7 }, (_, i) => '<span>' + date(now - Math.round(((range - 1) * (6 - i)) / 6) * day) + '</span>').join('')}</div></div>`;
}
const paid = (o) => o.received ?? o.total * (o.payment === 'Paid' ? 1 : 0.1),
  sum = (a) => Math.round(a.reduce((n, o) => n + paid(o), 0) * 100) / 100;
function period(start) {
  return db.orders.filter((o) => {
    let d = Math.floor((now + 19800000) / day) - Math.floor((o.created + 19800000) / day);
    return d >= start && d < start + range;
  });
}
const indiaDay = (t) => Math.floor((t + 19800000) / day);
function daily(list, fn, start = 0) {
  const buckets = Array.from({ length: range }, () => []);
  for (const order of list) buckets[range - 1 + start + indiaDay(order.created) - indiaDay(now)].push(order);
  return buckets.map(fn);
}
function reports() {
  const orders = reportOrders(),
    grouped = new Map();
  for (const o of orders) {
    if (!grouped.has(o.product)) grouped.set(o.product, []);
    grouped.get(o.product).push(o);
  }
  return [...grouped.values()]
    .sort((a, b) => sum(b) - sum(a))
    .map((a) => [a[0].product, a.length, money(sum(a)), money(a.reduce((s, o) => s + due(o), 0))]);
}
const reportHead = ['Product', 'Orders', 'Received', 'Outstanding'];
function reportView() {
  return (
    '<article class="card"><div class="row padded"><h2>Sales by product</h2><b>' +
    money(sum(reportOrders())) +
    ' received</b></div><div class="scroll"><table><thead><tr>' +
    reportHead.map((h) => '<th>' + h + '</th>').join('') +
    '</tr></thead><tbody>' +
    reports()
      .map((r) => '<tr>' + r.map((c) => '<td>' + esc(c) + '</td>').join('') + '</tr>')
      .join('') +
    '</tbody></table></div></article>'
  );
}
function dashboard() {
  if (page === 'Reports') return reportView();
  let a = period(0),
    b = period(range),
    series = daily(a, sum),
    prev = daily(b, sum, range);
  const metrics = [
    ['Total revenue', 'money', 'gold', sum, money],
    ['Total orders', 'Orders', 'blue', (x) => x.length, String],
    ['Customers', 'Customers', 'purple', (x) => new Set(x.map((o) => o.customer)).size, String],
    [
      'Avg. order value',
      'Activity',
      'green',
      (x) => Math.round(x.reduce((n, o) => n + o.total, 0) / (x.length || 1)),
      money,
    ],
  ];
  return `<div class="metrics">${metrics
    .map(([name, ic, c, fn, fmt]) => {
      let v = fn(a),
        old = fn(b),
        delta = old ? ((v - old) / old) * 100 : 0;
      return `<article class="card metric"><div><span class="tile ${c}">${icon(ic)}</span>${name}</div><strong>${fmt(v)}</strong><small><b class="${delta < 0 ? 'negative' : ''}">${delta < 0 ? '↘' : '↗'} ${Math.abs(delta).toFixed(1)}%</b> vs prior ${range} days</small>
 <svg class="spark ${c}" viewBox="0 0 100 40"><path d="${points(daily(a, fn), 100, 40)}" stroke="currentColor" stroke-width="2.4" fill="none"/></svg></article>`;
    })
    .join('')}</div>
 <div class="split"><article class="card chart"><div class="row"><h2>Revenue overview</h2><div class="legend"><span>Current</span><span>Previous</span></div></div>${graph(series, prev)}</article>
 <article class="card queue"><div class="row"><h2>Needs attention</h2><span class="count">${queue().reduce((s, x) => s + x[4], 0)}</span></div>${tasks()}</article></div>
 <article class="card"><div class="row padded"><h2>Recent orders</h2>${btn('go:Orders', 'View all ' + icon('arrow', 16), 'plain')}</div>${table('Orders', rows('Orders').slice(0, 5))}</article>`;
}
const status = {
  Quotes: ['Pending verification', 'Verified', 'Approved', 'Booked'],
  Support: ['Open', 'In progress', 'Resolved'],
  Enquiries: ['Unread', 'Read', 'Closed'],
  Reviews: ['Pending', 'Approved', 'Hidden'],
  Notifications: ['Enabled', 'Disabled'],
  Content: ['Draft', 'Published'],
  Promotions: ['Draft', 'Active', 'Paused'],
};
function badge(s) {
  return (
    '<span class="badge ' +
    (/^(Paid|Active|Published|Delivered|Picked up|Approved|Verified|Enabled|In stock|Resolved|Booked)$/.test(
      s,
    )
      ? 'green'
      : /stock|Unread|Hidden/.test(s)
        ? 'red'
        : /Shipped|Processing|Read/.test(s)
          ? 'blue'
          : 'orange') +
    '">' +
    esc(s) +
    '</span>'
  );
}
function product(p) {
  return (
    '<div class="product">' +
    (p.image ? '<img src="' + esc(p.image) + '" alt="">' : '') +
    '<span>' +
    esc(p.product || p.name) +
    '</span></div>'
  );
}
function stock(p) {
  return freeStock(p) <= Number(p.threshold === '' ? db.threshold : p.threshold) ? 'Low stock' : 'In stock';
}
function bundleInfo(r) {
  let total = 0,
    available = Infinity;
  for (let [sku, qty] of r[4]) {
    let p = db.products.find((x) => x.sku === sku);
    total += p.price * qty;
    available = Math.min(available, p.status === 'Published' ? Math.floor(freeStock(p) / qty) : 0);
  }
  let price =
    Math.round(
      100 *
        (r[1] === 'Fixed price' ? r[3] : r[1] === 'Flat discount' ? total - r[3] : total * (1 - r[3] / 100)),
    ) / 100;
  let status =
    price <= 0 || price >= total
      ? 'Review pricing'
      : campaign(r) !== 'Active'
        ? campaign(r)
        : available
          ? 'Active'
          : 'Out of stock';
  return [r[0], money(total), money(price), money(total - price), available, status];
}
function bundleEditor(i) {
  let bundles = db.records.Bundles,
    r = bundles[i] || ['', 'Fixed price', 'Active', '', []];
  let html =
    field('Bundle name', 'title', r[0]) +
    field('Pricing method', 'method', r[1], ['Fixed price', 'Percentage discount', 'Flat discount']) +
    field('Amount (₹) or percentage', 'amount', r[3], 'number') +
    field('Status', 'state', r[2], ['Active', 'Paused']) +
    '<p>Set quantities for at least two variants. Stock comes from the components. Coupons do not apply.</p>';
  html += fold(
    'Presentation & schedule',
    note('ID ' + (addon(r).id || 'Assigned on save')) +
      extraFields(
        [
          ['description', 'Description', 'textarea'],
          ['banner', 'Banner reference'],
          ['gallery', 'Gallery references'],
          ['start', 'Starts (IST)', 'datetime-local'],
          ['end', 'Ends (IST)', 'datetime-local'],
          ['limit', 'Maximum units', 'number'],
          ['home', 'Homepage', ['No', 'Yes']],
          ['detail', 'Product pages', ['Yes', 'No']],
        ],
        addon(r),
      ),
  );
  db.products.forEach(
    (p, j) =>
      (html += field(
        esc(p.name + ' · ' + p.sku + ' · ' + money(p.price)),
        'qty' + j,
        r[4].find((x) => x[0] === p.sku)?.[1] || 0,
        'number',
      )),
  );
  editor('Product bundle', html, (v) => {
    let parts = db.products.flatMap((p, j) => (+v['qty' + j] > 0 ? [[p.sku, +v['qty' + j]]] : []));
    if (parts.length < 2) return 'Select two or more variants.';
    if (v.start && v.end && v.end <= v.start) return 'Check start and end dates.';
    let next = [
      v.title,
      v.method,
      v.state,
      +v.amount,
      parts,
      null,
      null,
      { ...v, id: addon(r).id || 'B-' + shortId() },
    ];
    if (bundleInfo(next)[5] === 'Review pricing')
      return 'The bundle must cost more than zero and less than its components.';
    if (i < 0) bundles.unshift(next);
    else bundles[i] = next;
    save('Bundle saved · ' + v.title);
  });
}
function rows(n) {
  const row = (i, cells, state = '', raw = cells) => ({ i, cells, state, raw: raw.map(String) });
  if (views[n])
    return views[n]().map((a, i) => row(i, [...a.slice(0, -1).map(esc), badge(a.at(-1))], a.at(-1), a));
  if (n === 'Bundles')
    return db.records.Bundles.map((r, i) => {
      let a = bundleInfo(r);
      return row(i, [...a.slice(0, 5).map(esc), badge(a[5])], a[5], a);
    });
  if (n === 'Products' || n === 'Inventory')
    return db.products.map((p, i) => {
      let s = n === 'Inventory' ? stock(p) : p.status,
        r =
          n === 'Inventory'
            ? [
                p.name,
                p.sku,
                p.stock,
                reserved(p),
                freeStock(p),
                p.threshold === '' ? 'Default (' + db.threshold + ')' : p.threshold,
                s,
              ]
            : [p.name, p.sku, p.category, money(p.price), s];
      return row(i, [product(p), ...r.slice(1, -1).map(esc), badge(s)], s, r);
    });
  if (['Orders', 'Shipping', 'Payments'].includes(n))
    return db.orders.map((o, i) => {
      let s = n === 'Payments' ? o.payment : o.status,
        r =
          n === 'Payments'
            ? [o.id, o.customer, money(paid(o)), money(due(o)), o.tally || '—', s]
            : n === 'Shipping'
              ? [o.id, o.customer, o.method, o.tracking || '—', s]
              : [o.id, o.customer, o.product, date(o.created), money(o.total), o.payment, s];
      let cells = r.map(esc);
      cells[cells.length - 1] = badge(s);
      if (n === 'Orders') {
        cells[2] = product(o);
        cells[5] = badge(o.payment);
      }
      return row(i, cells, s, r);
    });
  if (n === 'Customers')
    return customerNames().map((name, i) => {
      let a = db.orders.filter((o) => o.customer === name);
      return row(i, [
        esc(name),
        a.length,
        money(sum(a)),
        date(a[0]?.created || now),
        people.includes(name) ? 'Verified' : 'Not checked',
      ]);
    });

  return db.records[n].map((r, i) => {
    let raw = [
      r[0],
      r[1],
      ...(n === 'Quotes' ? [money(r[3])] : []),
      ...(['Support', 'Enquiries'].includes(n) ? [r[4] || 'Unassigned'] : []),
      r[2],
    ];
    return row(i, [...raw.slice(0, -1).map(esc), badge(r[2])], r[2], raw);
  });
}
const headers = {
  Orders: 'Order ID|Customer|Product|Date|Amount|Payment|Status',
  Inventory: 'Product|SKU|On hand|Reserved|Available|Alert at|Availability',
  Products: 'Product|SKU|Category|Price|Status',
  Customers: 'Customer|Orders|Paid|Last order|Email & phone',
  Payments: 'Order ID|Customer|Received|Due|Tally ref.|Payment',
  Shipping: 'Order ID|Customer|Method|Tracking|Status',
  Quotes: 'Customer|Configuration|Amount|Stage',
  Support: 'Customer|Issue|Assignee|Status',
  Enquiries: 'Customer|Enquiry|Assignee|Status',
  Users: 'Staff|Role|Status',
  Reviews: 'Customer|Review|Status',
  Activity: 'Time|Staff|Change',
};
headers.Bundles = 'Bundle|Components|Offer|Savings|Available|Status';
function table(n, list) {
  const titles = (headers[n] || 'Name|Details|Status').split('|');
  return (
    '<div class="scroll"><table class="records"><thead><tr>' +
    titles.map((h) => '<th>' + h + '</th>').join('') +
    '<th></th></tr></thead><tbody>' +
    list
      .map(
        (r) =>
          `<tr ${readOnly.includes(n) ? '' : 'data-act="edit:' + n + ':' + r.i + '"'}>${r.cells.map((c, j) => '<td data-heading="' + esc(titles[j]) + '">' + c + '</td>').join('')}<td>${readOnly.includes(n) ? '' : btn('edit:' + n + ':' + r.i, icon('next', 16) + '<span class="sr">Open ' + esc(r.raw[0]) + '</span>', 'plain')}</td></tr>`,
      )
      .join('') +
    '</tbody></table>' +
    (list.length ? '' : '<p class="empty">No records found.</p>') +
    '</div>'
  );
}
function selected(n) {
  const target = n === 'Guide' ? query.trim().match(/^(?:decision\s*|d)?(\d+)$/i) : null;
  return rows(n).filter(
    (r) =>
      (!filter || r.state === filter) &&
      (target ? r.raw[0] === target[1] : r.raw.join(' ').toLowerCase().includes(query.toLowerCase())),
  );
}
function listView() {
  let a = selected(page);
  if (offset >= a.length) offset = 0;
  $('#list').innerHTML =
    table(page, a.slice(offset, offset + 12)) +
    '<div class="row padded"><span>' +
    (a.length ? offset + 1 : 0) +
    '–' +
    Math.min(offset + 12, a.length) +
    ' of ' +
    a.length +
    '</span><div>' +
    (offset ? btn('prev', 'Previous') : '') +
    (a.length > offset + 12 ? btn('next', 'Next') : '') +
    '</div></div>';
}
function options(a, v) {
  return a.map((x) => '<option ' + (x === v ? 'selected' : '') + '>' + esc(x) + '</option>').join('');
}
function field(t, k, v = '', type = 'text', req = true) {
  return (
    '<label>' +
    t +
    (Array.isArray(type)
      ? '<select name="' + k + '">' + options(type, v) + '</select>'
      : type === 'textarea'
        ? '<textarea name="' + k + '" ' + (req ? 'required' : '') + '>' + esc(v) + '</textarea>'
        : '<input name="' +
          k +
          '" value="' +
          esc(v) +
          '" type="' +
          type +
          '" ' +
          (type === 'number' ? 'min="0" step="1" ' : '') +
          (req ? 'required' : '') +
          '>') +
    '</label>'
  );
}

function render() {
  shell();
  let dash = page === 'Dashboard' || page === 'Reports',
    canAdd = page === 'Products' || (db.records[page] && page !== 'Reviews');
  let actions =
    page === 'Reports'
      ? job('period', reportRange ? reportRange.join(' – ') : 'Last ' + range + ' days')
      : dash
        ? '<label class="range">' +
          icon('calendar', 16) +
          '<select aria-label="Period" id="range">' +
          [7, 14, 30]
            .map(
              (d) =>
                '<option value="' +
                d +
                '" ' +
                (range === d ? 'selected' : '') +
                '>Last ' +
                d +
                ' days</option>',
            )
            .join('') +
          '</select></label>'
        : '';
  actions += pageActions(page, canAdd);

  $('main').innerHTML =
    '<div class="row heading"><h1>' +
    label(page) +
    '</h1><div class="actions">' +
    actions +
    '</div></div>' +
    subNav(page) +
    (special[page]
      ? special[page]()
      : dash
        ? dashboard()
        : `<article class="card"><div class="tools">${icon('search')}<input id="q" placeholder="Search records" aria-label="Search records" value="${esc(query)}"><select id="filter" aria-label="Status"><option value="">All statuses</option>${options(
            [
              ...new Set(
                rows(page)
                  .map((r) => r.state)
                  .filter(Boolean),
              ),
            ],
            filter,
          )}</select></div><div id="list"></div></article>`);
  if ($('#list')) listView();
  if ($('#q'))
    $('#q').oninput = (e) => {
      query = e.target.value;
      offset = 0;
      listView();
    };
  if ($('#filter'))
    $('#filter').onchange = (e) => {
      filter = e.target.value;
      offset = 0;
      listView();
    };
  if ($('#range'))
    $('#range').onchange = (e) => {
      range = +e.target.value;
      render();
    };
  if (page === 'Settings') bind($('main form'));
  mount();
}
function go(n, f = '') {
  if (
    ![
      ...Object.values(groups).flat(),
      ...Object.keys(db.records),
      ...Object.keys(views),
      ...Object.keys(special),
    ].includes(n)
  )
    n = 'Dashboard';
  if (location.hash !== '#' + n) history.pushState(null, '', '/admin#' + n);
  page = n;
  filter = f;
  offset = 0;
  query = '';
  modal.close();
  document.body.classList.remove('menu');
  render();
  window.scrollTo(0, 0);
}

let submit;
function form(html, fn, title = 'Save changes') {
  submit = fn;
  return '<form>' + html + '<p role="alert"></p><button class="yellow">' + title + '</button></form>';
}
function bind(el) {
  const fn = submit;
  el.addEventListener(
    'invalid',
    (e) => {
      for (let d = e.target.closest('details'); d; d = d.parentElement.closest('details')) d.open = true;
    },
    true,
  );
  el.onsubmit = (e) => {
    e.preventDefault();
    let err = fn(Object.fromEntries(new FormData(el)));
    if (err) el.querySelector('[role=alert]').textContent = err;
  };
}
function editor(title, html, fn, button) {
  openDialog(title, form(html, fn, button));
  bind($('dialog form'));
}
function edit(n, i) {
  if (readOnly.includes(n)) return;
  if (editors[n]) return editors[n](i);
  return genericEditor(n, i);
}
function search() {
  if (expired) return;
  openDialog(
    'Search admin',
    '<input id="find" placeholder="Search orders, SKUs, people or pages" aria-label="Search admin"><div id="results"></div>',
  );
  const box = $('#find');
  box.focus();
  box.oninput = () => {
    let q = box.value.toLowerCase(),
      out = [];
    const match = q.trim().match(/^(?:decision\s*|d)(\d+)$/);
    if (match) {
      let j = decisions.findIndex((d) => d[0] == match[1]);
      if (j >= 0)
        out.push(btn('edit:Guide:' + j, 'Decision ' + match[1] + ' · ' + esc(decisions[j][1]), 'task'));
    }
    for (let n of [
      ...new Set([
        ...Object.values(groups).flat(),
        ...Object.keys(db.records),
        ...Object.keys(views),
        ...Object.keys(special),
      ]),
    ]) {
      if (label(n).toLowerCase().includes(q)) out.push(btn('go:' + n, icon(n) + label(n), 'task'));
      if (q && !special[n] && !readOnly.includes(n) && !['Dashboard', 'Reports'].includes(n))
        for (let r of rows(n)
          .filter((r) => r.raw.join(' ').toLowerCase().includes(q))
          .slice(0, 3))
          out.push(btn('edit:' + n + ':' + r.i, icon(n) + esc(r.raw.slice(0, 2).join(' · ')), 'task'));
    }
    $('#results').innerHTML = out.join('') || '<p>No matches</p>';
  };
  box.oninput();
}
function download() {
  const dash = ['Dashboard', 'Reports'].includes(page),
    n = dash ? 'Orders' : page;
  const a = dash ? rows(n).filter((r) => period(0).includes(db.orders[r.i])) : selected(n);
  let csv = (
    page === 'Reports'
      ? [reportHead, ...reports()]
      : [(headers[n] || 'Name|Details|Status').split('|'), ...a.map((r) => r.raw)]
  )
    .map((line) =>
      line
        .map(
          (x) =>
            '"' +
            String(x)
              .replace(/^([=+@-])/, "'$1")
              .replaceAll('"', '""') +
            '"',
        )
        .join(','),
    )
    .join('\r\n');
  let link = document.createElement('a');
  link.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv' }));
  link.download = 'GENZPC-' + (page === 'Reports' ? page : n) + '.csv';
  link.click();
  setTimeout(() => URL.revokeObjectURL(link.href), 2000);
}
document.addEventListener('click', (e) => {
  let el = e.target.closest('[data-act]');
  if (!el) return;
  let [a, n, f] = el.dataset.act.split(':');
  if (a === 'go') go(n, f);
  if (a === 'edit') edit(n, +f);
  if (a === 'menu') document.body.classList.toggle('menu');
  if (a === 'close') modal.close();
  if (a === 'search') search();
  if (a === 'alerts') openDialog('Needs attention', tasks());
  if (a === 'next' || a === 'prev') {
    offset += a === 'next' ? 12 : -12;
    listView();
  }
  if (a === 'export') {
    download();
    logExport(page + ' CSV · ' + (filter || 'All') + ' ' + query);
  }
  if (a === 'tool') tools[n](f);
});
document.addEventListener('keydown', (e) => {
  if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
    e.preventDefault();
    search();
  }
});




