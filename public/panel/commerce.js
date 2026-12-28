function productIssues(p) {
  const missing = ['name', 'brand', 'manufacturer', 'category', 'description', 'image'].filter(
    (k) => !String(p[k] || '').trim(),
  );
  if (!(p.regular > 0 && p.price > 0 && p.price <= p.regular)) missing.push('regular / selling price');
  if (p.stock == null || p.stock < 0) missing.push('stock');
  if (p.gst == null || p.gst < 0 || p.gst > 100) missing.push('GST');
  try {
    const x = JSON.parse(p.specs);
    if (!x || typeof x !== 'object' || Array.isArray(x)) throw Error();
  } catch {
    missing.push('JSON specifications');
  }
  return missing;
}
tools.revision = () =>
  editor(
    'New hardware revision',
    choose('Copy from', 'p', listProducts()) + field('New revision', 'rev'),
    (v) => {
      let p = bySKU(skuOf(v.p));
      if (db.products.some((x) => x.group === p.group && x.revision === v.rev))
        return 'Choose a unique revision in this group.';
      db.products.unshift({
        ...p,
        sku: 'GZ-' + shortId(),
        revision: v.rev,
        stock: 0,
        verified: 'Unverified',
        status: 'Draft',
      });
      save('Created draft with independent SKU');
    },
  );
editors.Products = (i) => {
  const p = db.products[i] || {},
    add = i < 0;
  editor(
    p.sku || 'New product',
    field('Product', 'name', p.name) +
      choose(
        'Primary category',
        'category',
        db.records.Categories.filter((r) => r[2] === 'Active' || r[0] === p.category).map((r) => r[0]),
        p.category,
      ) +
      field('Brand', 'brand', p.brand) +
      field('Manufacturer', 'manufacturer', p.manufacturer) +
      field('Short description', 'description', p.description, 'textarea') +
      fold(
        'Variants & identity',
        maybe('Manufacturer SKU', 'mpn', p.mpn) +
          maybe('Model', 'model', p.model) +
          maybe('Product group ID', 'group', p.group) +
          maybe('Revision', 'revision', p.revision || '1') +
          maybe('Variant', 'option', p.option) +
          maybe('Additional categories', 'additional', p.additional) +
          maybe('Search aliases', 'aliases', p.aliases),
      ) +
      fold(
        'GST-inclusive pricing',
        field('Regular selling price (₹)', 'regular', p.regular, 'number') +
          maybe('Sale price (₹)', 'price', p.price === p.regular ? '' : p.price, 'number') +
          maybe('MRP (₹)', 'mrp', p.mrp, 'number') +
          field('GST (%)', 'gst', p.gst ?? 18, 'number') +
          maybe('HSN', 'hsn', p.hsn) +
          maybe('Purchase limit', 'cap', p.cap, 'number'),
        true,
      ) +
      (add
        ? field('Physical stock', 'stock', 0, 'number')
        : note('Stock adjustments are recorded in Inventory.')) +
      fold(
        'Images, source & warranty',
        choose(
          'Primary image',
          'image',
          [
            'None',
            ...new Set(catalog.map((c) => 'assets' + c.image)),
            ...(p.image?.startsWith('data:') ? ['Uploaded image'] : []),
          ],
          p.image?.startsWith('data:') ? 'Uploaded image' : p.image,
        ) +
          maybe('Alt text', 'alt', p.alt) +
          maybe('Specification source', 'source', p.source) +
          maybe('Warranty details', 'warranty', p.warranty),
      ) +
      fold('Technical specifications', '<div id="specGrid"></div>') +
      fold(
        'Shipping',
        choose(
          'Package class',
          'shipping',
          ['Unspecified', 'STANDARD', 'BULKY_PART', 'FULL_PC'],
          p.shipping,
        ) +
          ['Weight in grams', 'Length (cm)', 'Breadth (cm)', 'Height (cm)']
            .map((x, j) => maybe(x, 'dim' + j, p['dim' + j], 'number'))
            .join(''),
      ) +
      choose('Visibility', 'status', ['Draft', 'Published', 'Archived'], p.status),
    (v) => {
      readSpecs(v);
      const sku = p.sku || 'GZ-' + shortId(),
        next = {
          ...p,
          ...v,
          sku,
          group: v.group || sku,
          price: +(v.price || v.regular),
          regular: +v.regular,
          gst: +v.gst,
          stock: add ? +v.stock : p.stock,
          threshold: p.threshold ?? '',
          image: v.image === 'Uploaded image' ? p.image : v.image === 'None' ? '' : v.image,
        };
      const missing = productIssues(next);
      if (missing.length && (next.status === 'Published' || missing.includes('JSON specifications')))
        return 'Check ' + missing.join(', ') + '.';
      if (add) next.verified = 'Unverified';
      if (!add && p.verified === 'Verified' && !sameSpecs(p, next)) {
        next.lastVerified ??= p.specs;
        next.specEdited = true;
      }
      if (add) db.products.unshift(next);
      else db.products[i] = next;
      save(sku + ' · ' + v.status);
    },
  );
  mountSpecs(p);
};
headers.Verification = 'Variant|SKU|Revision|Source|Status';
views.Verification = () =>
  db.products.map((p) => [
    p.name,
    p.sku,
    p.revision,
    p.source || 'Unknown',
    p.specEdited ? 'Edited after verification' : p.verified,
  ]);
editors.Verification = (i) => {
  const p = db.products[i],
    fields = db.records.Attributes.filter((r) => addon(r).category === p.category && r[2] === 'Active');
  editor(
    'Specification review',
    product(p) +
      (p.specEdited
        ? fold('Previous verified specifications', note(specHistory(p.lastVerified)), true)
        : '') +
      '<div id="specGrid"></div>' +
      field('Specification source', 'source', p.source) +
      choose(
        'Review',
        'status',
        ['Unverified', 'Verified', 'Review required', 'Needs update', 'Rejected'],
        p.verified,
      ) +
      field('Verification or override reason', 'reason') +
      fold(
        'Verification history',
        (p.checks || [])
          .map((x) => note([x.at, x.status, x.source, x.reason, specHistory(x.values)].join(' · ')))
          .join(''),
      ),
    (v) => {
      const x = readSpecs(v);
      if (v.status === 'Verified' && fields.some((a) => addon(a).required === 'Yes' && x[a[0]] == null))
        return 'Complete all required template attributes.';
      if (v.status === 'Verified' && (!v.reason.trim() || !v.source.trim()))
        return 'Enter the source and review notes.';
      p.checks ??= [];
      p.checks.unshift({
        at: stamp(),
        source: v.source,
        reason: v.reason,
        values: v.specs,
        status: v.status,
      });
      if (v.status === 'Verified') {
        p.illustrative = false;
        p.lastVerified = v.specs;
        p.specEdited = false;
      }
      Object.assign(p, { specs: v.specs, source: v.source, verified: v.status });
      save(p.sku + ' · ' + v.status + ' · ' + v.reason);
    },
  );
  mountSpecs(p);
};
function ruleResult(x, a, b) {
  return PC.compare(x, a, b);
}
editors.Compatibility = (i) => {
  let r = db.records.Compatibility[i] || [],
    x = addon(r),
    cats = db.records.Categories.map((r) => r[0]);
  const html =
    field('Rule name', 'name', r[0]) +
    choose('First category', 'left', cats, x.left) +
    choose('Attribute', 'attr', []) +
    choose('Required condition', 'op', ['=', '>=', '<=', 'contains'], x.op) +
    choose('Second category', 'right', cats, x.right) +
    choose('Comparison attribute', 'other', []) +
    choose(
      'If condition fails',
      'severity',
      ['Critical', 'Warning', 'Information', 'Needs manual review'],
      x.severity,
    ) +
    choose('Applies to cooler type', 'type', ['', 'Air', 'Liquid'], x.type) +
    choose('Status', 'state', ['Draft', 'Active', 'Disabled'], r[2]) +
    job('tryRule', 'Test on matching variants') +
    '<div id="testResult"></div>';
  let tested = '';
  editor('Builder rule', html, (v) => {
    if (v.state === 'Active' && tested !== JSON.stringify(v)) return 'Test these settings before publishing.';
    put('Compatibility', i, [
      v.name,
      v.attr + ' ' + v.op + ' ' + v.other,
      v.state,
      null,
      null,
      null,
      null,
      v,
    ]);
  });
  rulePickers(x);
  tools.tryRule = () => {
    const v = Object.fromEntries(new FormData($('dialog form'))),
      a = db.products.find((p) => p.category === v.left),
      b = db.products.find((p) => p.category === v.right);
    tested = a && b ? JSON.stringify(v) : '';
    $('#testResult').innerHTML = note(
      tested
        ? a.name + ' + ' + b.name + ' · ' + ruleResult(v, a, b)
        : 'Add a product to each category first.',
    );
  };
};
headers.Compatibility = 'Check|Components|On mismatch|Status';
views.Compatibility = () =>
  db.records.Compatibility.map((r) => [
    r[0],
    addon(r).left + ' / ' + addon(r).right,
    addon(r).severity,
    r[2],
  ]);
tools.ruleTest = () => {
  editor(
    'Test products',
    choose('First variant', 'a', listProducts()) +
      choose('Second variant', 'b', listProducts(), listProducts()[1]) +
      job('buildTest', 'Test a complete PC') +
      '<div id="outcome"></div>',
    (v) => {
      const a = bySKU(skuOf(v.a)),
        b = bySKU(skuOf(v.b));
      const result = PC.evaluate([a, b], activeRules());
      $('#outcome').innerHTML =
        (result.passed.length || result.critical.length || result.warnings.length
          ? ''
          : note('No direct check passed. Review the details below.')) + checkPanel(result);
    },
    'Test',
  );
};
const expiry = (t) => (indiaDay(t) + 1) * day - 19800000;
function quoteState(r) {
  return r[2] !== 'Booked' && Date.now() >= expiry(r[6]) ? 'Expired' : r[2];
}
views.Quotes = () => db.records.Quotes.map((r) => [r[0], r[1], money(r[3]), quoteState(r)]);
function componentFields(lines = []) {
  return fold(
    'Components & peripherals',
    db.products
      .map((p, i) =>
        maybe(
          esc(p.sku + ' · ' + p.name + ' · ' + money(p.price)),
          'part' + i,
          lines.find((l) => l.sku === p.sku)?.qty || '',
          'number',
        ),
      )
      .join(''),
  );
}
editors.Quotes = (i) => {
  const r = db.records.Quotes[i] || [],
    x = addon(r),
    at = r[6] || Date.now(),
    state = quoteState(r),
    id = x.id || 'Q-' + shortId();
  const lines = x.lines || [],
    intro = note(
      'Generated ' +
        stamp(at) +
        ' · Price expires ' +
        stamp(expiry(at)) +
        ' · Link expires ' +
        stamp(at + day),
    );
  if (state === 'Booked')
    return openDialog(
      id,
      intro +
        note(r[1] + ' · ' + money(r[3]) + ' · Price locked') +
        linkTo('Builds') +
        job('quotePrint:' + i, 'Print / PDF'),
    );
  const stages = { 'Pending verification': 'Verified', Verified: 'Approved', Approved: 'Booked' };
  editor(
    id,
    intro +
      field('Customer', 'buyer', r[0]) +
      field('Configuration', 'detail', r[1], 'textarea') +
      field('Agreed price (₹, GST included)', 'amount', r[3], 'number') +
      componentFields(lines) +
      '<div id="quoteChecks"></div>' +
      choose('Method', 'method', ['Delivery', 'Pickup'], x.method) +
      maybe('Related order ID', 'related', x.related) +
      (i >= 0
        ? note('Advance ' + money(r[3] / 10) + ' · Balance ' + money(r[3] * 0.9)) +
          job('quotePrint:' + i, 'Print / PDF') +
          ' ' +
          job('shareQuote:' + i, 'Local share link') +
          fold('Revisions', (x.history || []).map(note).join(''))
        : '') +
      choose(
        'Sales stage',
        'state',
        i < 0
          ? ['Pending verification']
          : state === 'Expired'
            ? ['Issue fresh quote']
            : [state, stages[state]],
        state,
      ) +
      (state === 'Approved' ? maybe('Simulated advance verification reference', 'ref') : '') +
      note(
        'Revisions require fresh sales verification and customer approval. Approval and payment are simulated here.',
      ),
    (v) => {
      if (!+v.amount) return 'Enter a positive price.';
      const parts = db.products.flatMap((p, j) => (+v['part' + j] > 0 ? [snapshot(p, +v['part' + j])] : []));
      parts.sort((a, b) => a.sku.localeCompare(b.sku));
      if (parts.some((l) => l.qty > +(bySKU(l.sku).cap || db.config.limit)))
        return 'Check component purchase limits.';
      if (v.related && !db.orders.some((o) => o.id === v.related && o.customer === v.buyer))
        return 'Choose a linked order for this customer.';
      const revised =
        i >= 0 &&
        (v.buyer !== r[0] ||
          v.detail !== r[1] ||
          +v.amount !== r[3] ||
          v.method !== (x.method || 'Delivery') ||
          JSON.stringify(parts) !== JSON.stringify(lines) ||
          state === 'Expired');
      let next = revised ? 'Pending verification' : v.state,
        history = x.history || [];
      if (next === 'Booked' && !v.ref.trim()) return 'Record the verified advance reference.';
      if (['Verified', 'Approved', 'Booked'].includes(next)) {
        if (Date.now() >= expiry(at)) return 'Reopen to issue a fresh quote.';
        if (
          !parts.length ||
          parts.some((l) => bySKU(l.sku).status !== 'Published' || freeStock(bySKU(l.sku)) < l.qty)
        )
          return 'Choose available, published components before verification.';
        const check = checkBuild(parts);
        if (check.critical.length) return check.critical.join(' · ');
        if (next !== 'Verified' && check.warnings.length && !v.ack)
          return 'Record customer acknowledgement before approval.';
      }
      if (revised)
        history.unshift(
          stamp() +
            ' · Previous ' +
            r[1] +
            ' · ' +
            money(r[3]) +
            ' · ' +
            lines.map((l) => l.sku + ' × ' + l.qty).join(', '),
        );
      history.unshift(stamp() + ' · ' + next);
      let detail = {
        ack: v.ack ? JSON.stringify(checkBuild(parts).warnings) : '',
        id,
        history,
        lines: parts,
        method: v.method,
        related: v.related,
      };
      if (next === 'Booked') {
        let o = makeOrder(v.buyer, parts, +v.amount, v.method, id, money2(+v.amount / 10), v.ref);
        o.related = v.related;
        o.freightClass = 'FULL_PC';
        detail.order = o.id;
        mail('Order confirmation', o.customer);
      }
      put('Quotes', i, [v.buyer, v.detail, next, +v.amount, null, null, revised ? Date.now() : at, detail]);
    },
  );
  mountQuote(x);
};
tools.quotePrint = (i) => {
  const r = db.records.Quotes[i],
    x = addon(r);
  printSheet(
    'Quotation ' + x.id,
    note(r[0] + ' · ' + r[1]) +
      miniTable(
        ['Component', 'Qty', 'Unit price'],
        (x.lines || []).map((l) => [l.name, l.qty, money(l.price)]),
      ) +
      note('GST included · ' + money(r[3]) + ' · Advance ' + money(r[3] / 10)) +
      note('Generated ' + stamp(r[6])) +
      note('Price expires ' + stamp(expiry(r[6]))) +
      note('Link expires ' + stamp(r[6] + day)) +
      note('Commercial quotation only. Official invoices are issued in Tally.'),
  );
};
views.Redemptions = () =>
  db.orders.filter((o) => o.promo).map((o) => [o.promo, o.id, o.customer, o.restored ? 'Restored' : 'Used']);
headers.Redemptions = 'Promotion|Order|Customer|Status';
function campaign(r) {
  let x = addon(r),
    now = Date.now();
  return r[2] !== 'Active'
    ? r[2]
    : x.start && now < Date.parse(x.start + '+05:30')
      ? 'Scheduled'
      : x.end && now >= Date.parse(x.end + '+05:30')
        ? 'Expired'
        : 'Active';
}
views.Promotions = () => db.records.Promotions.map((r) => [r[0], r[1], campaign(r)]);
editors.Promotions = (i) => {
  const r = db.records.Promotions[i] || [],
    x = addon(r);
  editor(
    'Promotion',
    field('Code or campaign name', 'code', r[0]) +
      field('Description', 'desc', r[1]) +
      choose('Type', 'kind', ['Coupon', 'Automatic'], x.kind) +
      choose('Saving', 'method', ['Percentage', 'Flat amount'], x.method) +
      field('Discount', 'amount', x.amount, 'number') +
      fold(
        'Eligibility & limits',
        extraFields(
          [
            ['min', 'Minimum spend', 'number'],
            ['max', 'Maximum saving', 'number'],
            ['limit', 'Total uses', 'number'],
            ['per', 'Uses per customer', 'number'],
            ['eligibility', 'Audience', ['Everyone', 'Selected customers', 'Customer group', 'First order']],
            ['audience', 'Names or group, comma separated'],
            ['include', 'Eligible SKUs'],
            ['exclude', 'Excluded SKUs'],
            ['sale', 'Allow sale products', ['Yes', 'No']],
            ['priority', 'Priority', 'number'],
          ],
          x,
        ),
      ) +
      fold(
        'Schedule · India time',
        maybe('From', 'start', x.start, 'datetime-local') + maybe('Until', 'end', x.end, 'datetime-local'),
      ) +
      choose('Status', 'state', status.Promotions, r[2]),
    (v) => {
      if (
        !+v.amount ||
        (v.method === 'Percentage' && v.amount > 100) ||
        (v.start && v.end && v.end <= v.start)
      )
        return 'Check the discount and schedule.';
      if (db.records.Promotions.some((a, j) => a[0] === v.code && j !== i))
        return 'Use a unique campaign name.';
      if (
        v.eligibility === 'Selected customers' &&
        v.audience.split(',').some((a) => !people.includes(a.trim()))
      )
        return 'Use existing customer names.';
      put('Promotions', i, [v.code, v.desc, v.state, null, null, null, null, { ...v, uses: x.uses || 0 }]);
    },
  );
};
function evaluateOffers(p, buyer, amount, code) {
  const split = (s) => (s || '').split(',').map((x) => x.trim());
  const matches = db.records.Promotions.flatMap((r) => {
    const x = addon(r),
      eligible = split(x.audience);
    if (
      campaign(r) !== 'Active' ||
      (x.kind !== 'Automatic' && code !== r[0]) ||
      amount < +x.min ||
      split(x.exclude).includes(p.sku) ||
      (x.include && !split(x.include).includes(p.sku)) ||
      (x.sale === 'No' && p.price < p.regular)
    )
      return [];
    const prior = db.orders.filter((o) => o.customer === buyer && pendingUse(o));
    const used = (o) =>
      pendingUse(o) && (o.promos ? o.promos.some((m) => m.name === r[0]) : o.promo === r[0]);
    if (
      (x.eligibility === 'First order' && prior.some((o) => o.status !== 'Cancelled' && paid(o) > 0)) ||
      (x.eligibility === 'Selected customers' && !eligible.includes(buyer)) ||
      (x.eligibility === 'Customer group' &&
        !db.records.Groups.some(
          (g) => g[2] === 'Active' && eligible.includes(g[0]) && split(g[1]).includes(buyer),
        ))
    )
      return [];
    if (
      (+x.limit && db.orders.filter(used).length >= +x.limit) ||
      (+x.per && prior.filter(used).length >= +x.per)
    )
      return [];
    return [
      {
        name: r[0],
        value: money2(
          Math.min(
            amount,
            +x.max || Infinity,
            x.method === 'Percentage' ? (amount * x.amount) / 100 : +x.amount,
          ),
        ),
        priority: +x.priority || 0,
      },
    ];
  }).sort((a, b) => b.value - a.value || b.priority - a.priority);
  return db.config.stack === 'Yes' ? matches : matches.slice(0, 1);
}
tools.testPromo = () =>
  editor(
    'Test offer',
    choose('Customer', 'buyer', people) +
      choose('Standalone product', 'p', listProducts()) +
      field('Units', 'qty', 1, 'number') +
      maybe('Coupon', 'code') +
      note('Sale price applies first. Bundles do not count toward minimum spend.') +
      '<div id="offer"></div>',
    (v) => {
      const p = bySKU(skuOf(v.p)),
        amt = p.price * v.qty,
        matches = evaluateOffers(p, v.buyer, amt, v.code);
      $('#offer').innerHTML = note(
        'Subtotal ' +
          money(amt) +
          ' · ' +
          (matches.map((x) => x.name + ' saves ' + money(x.value)).join(', ') || 'No eligible offer') +
          ' · Final ' +
          money(Math.max(0, amt - matches.reduce((a, x) => a + x.value, 0))),
      );
    },
    'Calculate',
  );
special.Freight = () =>
  card(
    'Package estimate',
    note(
      'Local rate preview. Enter one row per physical package. Live PIN checks and courier booking require Shiprocket.',
    ) +
      '<form id="freight">' +
      field('Delivery PIN', 'pin', '110001') +
      choose('Method', 'method', ['Delivery', 'Pickup']) +
      '<div id="packages"></div>' +
      job('package', 'Add package') +
      ' <button class="yellow">Calculate</button><div id="estimate"></div></form>',
  );
tools.package = () => {
  const box = $('#packages'),
    k = box.children.length;
  box.insertAdjacentHTML(
    'beforeend',
    '<fieldset><legend>Package ' +
      (k + 1) +
      '</legend>' +
      choose('Class', 'class' + k, ['STANDARD', 'BULKY_PART', 'FULL_PC']) +
      ['Value (₹)', 'Weight (kg)', 'Length (cm)', 'Breadth (cm)', 'Height (cm)']
        .map((t, j) =>
          maybe(t, 'p' + k + 'd' + j, [10000, 1, 25, 20, 10][j], 'number').replace('step="1"', 'step="any"'),
        )
        .join('') +
      '</fieldset>',
  );
};
function freight() {
  tools.package();
  $('#freight').onsubmit = (e) => {
    e.preventDefault();
    const v = Object.fromEntries(new FormData(e.target)),
      out = $('#estimate'),
      zone = db.records.Zones.find((r) =>
        r[1].split(',').some((z) => z.trim() && v.pin.startsWith(z.trim())),
      );
    if (v.method === 'Pickup') {
      out.innerHTML = note('Pickup · ₹0 freight · 10% advance, 90% at collection.');
      return;
    }
    if (!/^\d{6}$/.test(v.pin) || !zone || zone[2] !== 'Serviceable') {
      out.innerHTML = note('Payment blocked. PIN is unavailable or needs a serviceability check.');
      return;
    }
    let total = 0,
      lines = [];
    for (let k = 0; k < $('#packages').children.length; k++) {
      let [value, kg, l, b, h] = Array.from({ length: 5 }, (_, j) => +v['p' + k + 'd' + j]),
        weight = Math.max(kg, (l * b * h) / db.config.divisor);
      let rule = db.records.Rates.filter(
        (r) => r[0] === v['class' + k] && r[1] === zone[0] && r[2] === 'Active' && addon(r).max >= weight,
      ).sort((a, b) => addon(b).priority - addon(a).priority)[0];
      if (!rule || !value || !kg || !l || !b || !h) {
        out.innerHTML = note('Staff must confirm missing rates or measurements before payment.');
        return;
      }
      let x = addon(rule),
        price =
          x.free === 'Yes' && value >= +x.min
            ? 0
            : money2(
                (+x.base + Math.ceil(weight) * x.kg + (+x.handling || 0) + (+x.insurance || 0)) *
                  (1 + (+x.tax || 0) / 100),
              );
      total += price;
      lines.push([k + 1, rule[0], money2(weight), money(price)]);
    }
    out.innerHTML =
      miniTable(['Package', 'Class', 'Chargeable kg', 'Price'], lines) +
      note(
        'Total ' +
          money(total) +
          ' · ' +
          zone[0] +
          ' · ' +
          (addon(zone).days ? addon(zone).days + ' business days' : 'Confirm delivery estimate manually'),
      );
  };
}

editors.Bundles = bundleEditor;
editors.Customers = (i) => {
  const name = customerNames()[i],
    groups = db.records.Groups.filter((r) =>
      r[1]
        .split(',')
        .map((x) => x.trim())
        .includes(name),
    );
  openDialog(
    name,
    note(
      (people.includes(name) ? 'Email and mobile verified' : 'Contact verification pending') +
        ' · ' +
        (groups.map((x) => x[0]).join(', ') || 'No group'),
    ) +
      fold(
        'Account & marketing',
        note('Contact changes require independent verification. Consent is separate from checkout.') +
          linkTo('Groups') +
          linkTo('Recovery') +
          linkTo('Subscribers'),
      ) +
      '<h3>Order history</h3>' +
      db.orders
        .map((o, j) =>
          o.customer === name
            ? btn(
                'edit:Orders:' + j,
                o.id + ' · ' + date(o.created) + '<b>' + money(o.total) + '</b>',
                'task',
              )
            : '',
        )
        .join(''),
  );
};
tools.shareQuote = (i) => {
  const r = db.records.Quotes[i],
    x = addon(r);
  if (Date.now() >= r[6] + day) return toast('This link has expired. Issue a new quote.');
  const url = new URL('/panel/quote.html', location.href);
  url.hash = x.id + '-' + r[6];
  openDialog(
    'Local quote preview',
    note(
      'This link reads the saved quotation in this browser profile only. The price expires at ' +
        stamp(expiry(r[6])) +
        '. The link expires at ' +
        stamp(r[6] + day) +
        '.',
    ) +
      '<input readonly aria-label="Quote URL" value="' +
      esc(url.href) +
      '"><p><a target="_blank" rel="noopener" href="' +
      esc(url.href) +
      '">Open preview ↗</a></p>' +
      job('copyQuote', 'Copy link', 'yellow'),
  );
};
tools.copyQuote = async () => {
  let el = $('dialog input');
  el.select();
  try {
    await navigator.clipboard.writeText(el.value);
    $('dialog button.yellow').textContent = 'Copied';
  } catch {
    el.focus();
    el.select();
  }
};

