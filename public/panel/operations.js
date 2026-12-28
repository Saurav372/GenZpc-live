// Snapshot order lines once. Later catalogue edits do not rewrite the order.
const due = (o) => (o.status === 'Cancelled' ? 0 : money2(o.total - paid(o)));
const held = (o) => o.hold && (!o.until || o.until > Date.now());
function reserved(p) {
  return db.orders.reduce(
    (n, o) => n + (held(o) ? o.lines.filter((l) => l.sku === p.sku).reduce((s, l) => s + l.qty, 0) : 0),
    0,
  );
}
const freeStock = (p) => Math.max(0, p.stock - reserved(p));
function movement(p, value, reason) {
  db.movements.unshift([stamp(), p.sku, p.stock, value, value - p.stock, reason, 'Saurav']);
  p.stock = value;
}
function allocate(o) {
  if (held(o)) return true;
  const quantities = {};
  for (const l of o.lines) quantities[l.sku] = (quantities[l.sku] || 0) + l.qty;
  if (Object.entries(quantities).some(([sku, q]) => !bySKU(sku) || freeStock(bySKU(sku)) < q)) return false;
  o.hold = true;
  delete o.until;
  return true;
}
function prioritize() {
  for (const o of db.orders.slice().reverse())
    if (o.status === 'Awaiting stock' && paid(o) > 0 && allocate(o)) {
      o.status = o.promotionHold ? 'Payment review' : 'Processing';
      o.log.push(stamp() + ' · Priority allocation');
      audit(o.id + ' · Stock secured');
    }
  for (const r of db.records.Restock)
    if (r[2] === 'Waiting' && bySKU(r[0]) && freeStock(bySKU(r[0])) > 0) {
      r[2] = 'Queued';
      mail('Back in stock', r[1]);
    }
}
function consume(o) {
  if (!allocate(o)) return false;
  for (const l of o.lines) {
    const p = bySKU(l.sku);
    movement(p, p.stock - l.qty, o.id + ' · Fulfilled');
  }
  o.hold = false;
  return true;
}
function changeOrder(o, msg) {
  o.log.unshift(stamp() + ' · ' + msg);
  save(o.id + ' · ' + msg);
}
function orderEvent(o, amount, ref) {
  o.events.push({ amount, ref, at: Date.now() });
  o.received = money2(paid(o) + amount);
  o.payment = o.received >= o.total ? 'Paid' : 'Advance paid';
}
headers.Movements = 'Date|SKU|Before|After|Change|Reason|Staff';
headers.Reservations = 'Order|Customer|Items|Expires|Status';
headers.Waiting = 'Order|Customer|Required stock|Paid|Status';
headers.Cancellations = 'Order|Customer|Requests|Approved refund|Status';
headers.Builds = 'Order|Customer|Quote|Balance|Status';
headers.Tally = 'Order|Customer|Invoice number|Invoice date|Status';
views.Movements = () => db.movements;
views.Reservations = () =>
  db.orders
    .filter(held)
    .map((o) => [
      o.id,
      o.customer,
      o.lines.map((l) => l.qty + ' × ' + l.sku).join(', '),
      o.until ? stamp(o.until) : 'Until fulfilment',
      'Reserved',
    ]);
const orderViews = {
  Waiting: (o) => o.status === 'Awaiting stock' || o.previous === 'Awaiting stock',
  Cancellations: (o) => o.requests.length || o.status === 'Cancelled',
  Builds: (o) => o.quote,
  Tally: () => true,
};
for (const [n, fn] of Object.entries(orderViews)) {
  views[n] = () =>
    db.orders.filter(fn).map((o) => [
      o.id,
      o.customer,
      ...{
        Waiting: [o.lines.map((l) => l.sku + ' × ' + l.qty).join(', '), money(paid(o)), o.status],
        Cancellations: [o.requests.length, money(o.refund || 0), o.refundState || o.status],
        Builds: [o.quote, money(due(o)), o.status],
        Tally: [o.tally || '—', o.invoiceDate || '—', o.tally ? 'Recorded' : 'Pending'],
      }[n],
    ]);
  editors[n] = (i) => orderEdit(db.orders.indexOf(db.orders.filter(fn)[i]));
}
editors.Inventory = (i) => {
  const p = db.products[i],
    a = freeStock(p);
  editor(
    'Adjust stock',
    product(p) +
      note(
        reserved(p) +
          ' reserved · ' +
          a +
          ' available · Storefront display ' +
          (a > db.config.display ? 'In stock' : a ? 'Only ' + a + ' left' : 'Out of stock'),
      ) +
      field('Physical stock', 'stock', p.stock, 'number') +
      maybe('Alert threshold · blank uses default', 'threshold', p.threshold, 'number') +
      field('Adjustment reason', 'reason') +
      fold(
        'Movement history',
        miniTable(
          ['Time', 'Change', 'Reason'],
          db.movements.filter((r) => r[1] === p.sku).map((r) => [r[0], r[4], r[5]]),
        ),
      ),
    (v) => {
      if (!v.reason.trim() || +v.stock < reserved(p))
        return 'Provide a reason and preserve existing reservations.';
      movement(p, +v.stock, v.reason);
      p.threshold = v.threshold === '' ? '' : +v.threshold;
      prioritize();
      save(p.sku + ' · ' + v.reason);
    },
  );
};
function snapshot(p, qty = 1) {
  return { sku: p.sku, qty, name: p.name, price: p.price, gst: p.gst, hsn: p.hsn || '', specs: p.specs };
}
function makeOrder(customer, lines, total, method, quote, received, ref) {
  const first = lines[0],
    o = {
      id: 'GZ-' + shortId(),
      customer,
      lines,
      product: quote ? 'Custom PC · ' + quote : first.name,
      image: bySKU(first.sku).image,
      total,
      created: Date.now(),
      method,
      quote,
      received,
      payment: received === total ? 'Paid' : received ? 'Advance paid' : 'Pending',
      status: quote ? 'Technical review' : 'Processing',
      log: [],
      events: received ? [{ at: Date.now(), amount: received, ref }] : [],
      requests: [],
      tracking: '',
      tally: '',
    };
  db.orders.unshift(o);
  return o;
}
function pendingUse(o) {
  return !o.restored && (o.payment !== 'Pending' || held(o));
}
function checkoutDraft(v) {
  const standalone = bySKU(skuOf(v.product)),
    q = +v.qty,
    lines = [],
    buyer = v.buyer;
  let subtotal = 0,
    promoSaving = 0,
    matches = [];
  if (q) {
    if (standalone.status !== 'Published') return { error: 'Choose a published product.' };
    subtotal = standalone.price * q;
    matches = evaluateOffers(standalone, buyer, subtotal, v.code);
    promoSaving = money2(
      Math.min(
        subtotal,
        matches.reduce((s, x) => s + x.value, 0),
      ),
    );
    const item = snapshot(standalone, q);
    item.net = money2(subtotal - promoSaving);
    lines.push(item);
  }
  let bundleCost = 0;
  if (v.bundle !== 'None') {
    const r = db.records.Bundles.find((b) => b[7].id === skuOf(v.bundle)),
      state = bundleInfo(r),
      units = +v.units;
    if (!units || state[5] !== 'Active' || units > state[4] || (+r[7].limit && units > +r[7].limit))
      return { error: 'Check bundle pricing, stock and purchase limits.' };
    const base = r[4].reduce((s, [sku, n]) => s + bySKU(sku).price * n, 0);
    bundleCost = money2(
      units *
        (r[1] === 'Fixed price'
          ? r[3]
          : r[1] === 'Percentage discount'
            ? base * (1 - r[3] / 100)
            : base - r[3]),
    );
    let balance = bundleCost;
    r[4].forEach(([sku, n], j) => {
      const item = snapshot(bySKU(sku), n * units);
      item.bundle = r[7].id;
      item.net = j === r[4].length - 1 ? balance : money2((bundleCost * item.price * n) / base);
      balance = money2(balance - item.net);
      lines.push(item);
    });
  }
  if (!lines.length) return { error: 'Enter a quantity or select a bundle.' };
  const related = db.orders.find((o) => o.id === v.related && o.customer === buyer);
  if (v.related && !related) return { error: 'Use a linked order from the same customer.' };
  for (const l of lines) {
    const p = bySKU(l.sku),
      count = (a) => a.filter((x) => x.sku === p.sku).reduce((n, x) => n + x.qty, 0),
      demand = count(lines);
    if (demand > freeStock(p) || demand + count(related?.lines || []) > +(p.cap || db.config.limit))
      return { error: 'Combined stock or purchase limit exceeded for ' + p.sku };
  }
  const shipping = v.method === 'Pickup' ? 0 : +v.shipping;
  if (v.method === 'Delivery' && v.shipping === '')
    return { error: 'Confirm the delivery charge before reserving.' };
  const total = money2(subtotal + bundleCost + shipping - promoSaving);
  if (total <= 0) return { error: 'Check the order and promotion amounts.' };
  return {
    lines,
    total,
    shipping,
    promoSaving,
    matches,
    summary:
      'Standalone ' +
      money(subtotal) +
      ' · Bundle ' +
      money(bundleCost) +
      ' · Savings ' +
      money(promoSaving) +
      ' · Freight ' +
      money(shipping) +
      ' · Total ' +
      money(total) +
      ' · Due now ' +
      money(v.method === 'Pickup' ? total / 10 : total),
  };
}
tools.orderDemo = () => {
  let approved = '';
  editor(
    'New sample order',
    note(
      'Preview the payment before reserving stock. Choose zero standalone units for a bundle-only purchase.',
    ) +
      choose('Customer', 'buyer', people) +
      choose('Variant', 'product', listProducts()) +
      field('Standalone quantity', 'qty', 1, 'number') +
      fold(
        'Bundle and promotions',
        choose('Bundle', 'bundle', ['None', ...db.records.Bundles.map((r) => r[7].id + ' · ' + r[0])]) +
          field('Bundles', 'units', 1, 'number') +
          maybe('Coupon', 'code'),
      ) +
      choose('Fulfilment', 'method', ['Delivery', 'Pickup']) +
      maybe('Related order', 'related') +
      maybe('Confirmed delivery cost (₹)', 'shipping', '', 'number') +
      '<div id="breakdown"></div>',
    (v) => {
      const draft = checkoutDraft(v);
      if (draft.error) return draft.error;
      const token = JSON.stringify([v, draft]);
      if (token !== approved) {
        approved = token;
        $('#breakdown').innerHTML =
          note(draft.summary) +
          note(
            draft.matches.map((x) => x.name + ' − ' + money(x.value)).join(', ') ||
              'No eligible promotion applied.',
          );
        $('dialog form button.yellow').textContent = 'Confirm and reserve';
        return;
      }
      const o = makeOrder(v.buyer, draft.lines, draft.total, v.method);
      o.related = v.related;
      o.freight = draft.shipping;
      o.promos = draft.matches;
      o.promo = draft.matches.map((x) => x.name).join(', ');
      o.saving = draft.promoSaving;
      o.received = 0;
      o.status = 'Awaiting payment';
      o.hold = true;
      o.until = Date.now() + db.config.reserve * 60000;
      changeOrder(o, 'Payment hold created');
    },
    'Review payment',
  );
};
const finished = ['Shipped', 'Delivered', 'Picked up', 'Cancelled'];
for (let n of ['Orders', 'Payments', 'Shipping']) editors[n] = orderEdit;
function orderEdit(i) {
  const o = db.orders[i],
    s = o.status,
    pick = o.method === 'Pickup',
    actions = ['Save details'];
  if (s === 'Awaiting payment') actions.push('Simulate verified payment');
  if (s === 'Technical review') actions.push('Sign off configuration', 'Propose revision');
  if (s === 'Revision pending') actions.push('Customer accepts revision', 'Revision rejected · full refund');
  if (s === 'Processing') actions.push(pick ? 'Ready for pickup' : 'Ready for dispatch');
  if (s === 'Ready for dispatch') actions.push('Record physical collection');
  if (s === 'Shipped') actions.push('Delivered');
  if (s === 'Ready for pickup') actions.push(due(o) > 0 ? 'Record in-store payment' : 'Picked up');
  if (s === 'Awaiting stock') actions.push('Customer will wait', 'Declined wait · full refund');
  if (
    !pick &&
    due(o) > 0 &&
    o.payment === 'Advance paid' &&
    !finished.includes(s) &&
    s !== 'Cancellation hold'
  )
    actions.push('Verify balance');
  if (!finished.includes(s) && s !== 'Cancellation hold' && o.requests.length < 2)
    actions.push('Request cancellation');
  if (s === 'Cancellation hold') actions.push('Reject cancellation', 'Approve cancellation');
  if (o.refundState === 'Pending') actions.push('Confirm full offline refund');
  const related = db.orders
    .map((a, j) =>
      a.related === o.id || o.related === a.id ? btn('edit:Orders:' + j, 'Linked order ' + a.id) : '',
    )
    .join('');
  const intro =
    product(o) +
    note(o.method + ' · ' + money(o.total) + ' · ' + o.payment + ' · ' + money(due(o)) + ' due') +
    badge(s) +
    ' ' +
    (o.refundState ? badge('Refund ' + o.refundState) + ' ' + money(o.refund) : '') +
    related;
  let fields =
    choose('Order action', 'action', actions) +
    maybe('Internal note or decision reason', 'note', '', 'textarea');
  if (s === 'Cancellation hold')
    fields +=
      note(
        'Held at ' +
          o.previous +
          '. Reject to restore the prior status. Deductions require a documented basis.',
      ) +
      field('Verified non-refundable fee (₹)', 'fee', 0, 'number') +
      field('Proposed deduction (₹)', 'deduct', 0, 'number');
  if (o.refundState === 'Pending')
    fields += note('Confirm only after ' + money(o.refund) + ' has been returned offline.');
  if (o.quote && s === 'Processing')
    fields += fold(
      'Build quality checks',
      choose('Stability and stress test', 'stress', ['Pending', 'Passed', 'Failed'], o.stress) +
        maybe('Build passport reference', 'passport', o.passport),
    );
  if (s === 'Technical review')
    fields +=
      reviewChecklist(o) +
      note(
        'Confirm component compatibility and uncertain specifications manually before allocation. ' +
          o.lines.map((l) => l.name + ' · ' + bySKU(l.sku).verified).join(', '),
      ) +
      maybe('Proposed replacement and price details', 'revision');
  if (s === 'Revision pending') fields += note(o.revision);
  if (s === 'Awaiting payment')
    fields += fold(
      'Payment method',
      choose('Payment option', 'payType', ['UPI', 'Card', 'Net banking', 'Wallet', 'EMI', 'BNPL']) +
        maybe('Disclosed financing cost (₹)', 'finance', 0, 'number') +
        choose('Customer accepted financing terms', 'accepted', ['No', 'Yes']),
    );
  if (o.promo) fields += note('Promotion ' + o.promo + ' · ' + money(o.saving || 0) + ' saved');
  if (s === 'Awaiting payment')
    fields += note('Hold expires ' + stamp(o.until) + ' · Collect ' + money(pick ? o.total / 10 : o.total));
  if (s === 'Ready for dispatch' || s === 'Processing')
    fields += choose('Procurement or assembly started', 'work', ['No', 'Yes'], o.work ? 'Yes' : 'No');
  if (!pick)
    fields += fold(
      'Courier & packages',
      maybe('Courier', 'courier', o.courier) +
        maybe('Tracking / AWB', 'tracking', o.tracking) +
        maybe('Package count', 'packages', o.packages || 1, 'number') +
        maybe('Delivery address', 'address', o.address, 'textarea') +
        maybe('Delivery estimate', 'eta', o.eta, 'date') +
        note('Booking and labels do not count as dispatch. All packages leave together.'),
      s === 'Ready for dispatch',
    );
  fields += fold(
    'Order items & optional serials',
    miniTable(
      ['SKU', 'Qty', 'Unit price'],
      o.lines.map((l) => [l.sku, l.qty, money(l.price)]),
    ) +
      maybe('Serial numbers · one per line', 'serials', o.serials, 'textarea') +
      maybe('Staff assignment', 'owner', o.owner, ['Unassigned', ...staff()]),
  );
  fields += fold(
    'Payments & Tally',
    miniTable(
      ['Date', 'Reference', 'Amount'],
      o.events.map((e) => [stamp(e.at), e.ref, money(e.amount)]),
    ) +
      maybe('Tally invoice number', 'tally', o.tally) +
      maybe('Invoice date', 'invoiceDate', o.invoiceDate, 'date') +
      maybe('Actual PayU fee (₹)', 'gateway', o.gateway, 'number').replace('step="1"', 'step="0.01"') +
      choose('Supply', 'supply', ['Unconfirmed', 'Intra-state', 'Inter-state'], o.supply) +
      note('Issue official invoices in Tally. Record only verified settlement figures.'),
    ['Tally', 'Payments'].includes(page),
  );
  fields +=
    fold(
      'History & cancellation requests',
      o.log.map(note).join('') + note(o.requests.length + ' of 2 requests used.'),
    ) +
    job('slip:' + i, 'Packing slip') +
    ' ' +
    (!pick ? job('shippingLabel:' + i, 'Shipping label') : '');
  editor(o.id + ' · ' + o.customer, intro + fields, (v) => {
    const a = v.action,
      why = v.note.trim();
    if (!!v.tally !== !!v.invoiceDate) return 'Enter the Tally invoice number and date together.';
    if (
      [
        'Request cancellation',
        'Reject cancellation',
        'Approve cancellation',
        'Sign off configuration',
        'Confirm full offline refund',
      ].includes(a) &&
      !why
    )
      return 'Enter a reason or verification note.';
    if (s === 'Awaiting payment' && a === 'Simulate verified payment') {
      if (+v.finance && !['EMI', 'BNPL'].includes(v.payType))
        return 'Standard methods cannot add customer charges.';
      if (['EMI', 'BNPL'].includes(v.payType) && v.accepted !== 'Yes')
        return 'Confirm customer acceptance of financing terms.';
      o.payType = v.payType;
      o.financingCost = +v.finance;
      const late = !held(o) && o.promos?.length;
      if (late) {
        const line = o.lines[0],
          p = bySKU(line.sku);
        const eligible = evaluateOffers(p, o.customer, line.price * line.qty, o.promo);
        if (JSON.stringify(eligible) !== JSON.stringify(o.promos)) {
          o.promotionHold = true;
          db.records.Exceptions.unshift([o.id, 'Late payment · verify promotion eligibility', 'Review']);
        }
      }
      const amount = pick ? money2(o.total / 10) : o.total;
      orderEvent(o, amount, 'DEMO-' + shortId());
      deleteExpired(o);
      o.status = allocate(o) ? (o.promotionHold ? 'Payment review' : 'Processing') : 'Awaiting stock';
      delete o.until;
    }
    if (a === 'Propose revision') {
      if (!v.revision) return 'Enter the proposed changes.';
      o.revision = v.revision;
      o.status = 'Revision pending';
    }
    if (a === 'Customer accepts revision') {
      o.product += ' · revised';
      o.status = 'Technical review';
    }
    if (a === 'Sign off configuration') {
      const check = checkBuild(o.lines);
      if (check.critical.length) return check.critical.join(' · ');
      if (check.review.length && (check.review.some((_, i) => !v['verified' + i]) || !v.findings.trim()))
        return 'Verify every open review and record technical findings.';
      if (check.warnings.length && !v.confirmWarnings)
        return 'Confirm customer acknowledgement of current warnings.';
      o.reviewRecord = {
        checked: check.review,
        warnings: check.warnings,
        findings: v.findings,
        by: 'Saurav',
        at: stamp(),
      };
      o.technical = stamp() + ' · ' + why;
      o.status = allocate(o) ? 'Processing' : 'Awaiting stock';
    }
    if (a === 'Verify balance' || a === 'Record in-store payment')
      orderEvent(o, due(o), a === 'Verify balance' ? 'DEMO-' + shortId() : 'Pickup');
    if (a === 'Ready for pickup' || a === 'Ready for dispatch') {
      if (o.quote && (v.stress !== 'Passed' || !v.passport.trim()))
        return 'Complete the stability test and record the build passport.';
      if (!allocate(o)) return 'Secure all stock before packing.';
      o.status = a;
    }
    if (a === 'Record physical collection' || a === 'Picked up') {
      if (due(o) > 0 || (!pick && !v.tracking.trim()))
        return 'Clear the balance and enter courier tracking for delivery.';
      if (!consume(o)) return 'Secure all stock before fulfilment.';
      o.status = pick ? 'Picked up' : 'Shipped';
      o.handover = Date.now();
    }
    if (a === 'Delivered') {
      o.status = a;
      o.handover = Date.now();
    }
    if (a === 'Request cancellation') {
      o.previous = s;
      o.status = 'Cancellation hold';
      o.requests.push({ at: stamp(), why });
    }
    if (a === 'Reject cancellation') {
      o.status = o.previous;
      o.requests.at(-1).decision = 'Rejected';
      delete o.previous;
    }
    if (
      ['Approve cancellation', 'Revision rejected · full refund', 'Declined wait · full refund'].includes(a)
    ) {
      let deduction = 0;
      if (a === 'Approve cancellation') {
        deduction = +v.deduct;
        const cap = o.previous === 'Awaiting stock' ? 0 : o.work ? paid(o) * 0.3 : Math.min(paid(o), +v.fee);
        if (deduction > cap) return 'Maximum permitted deduction is ' + money(cap);
        o.requests.at(-1).decision = 'Approved';
        o.deduction = deduction;
      }
      o.status = 'Cancelled';
      o.hold = false;
      delete o.previous;
      o.refund = money2(paid(o) - deduction);
      o.refundState = o.refund ? 'Pending' : 'None due';
      prioritize();
    }
    if (a === 'Confirm full offline refund') {
      orderEvent(o, -o.refund, 'OFFLINE-' + shortId());
      o.refundState = 'Refunded';
      o.payment = 'Refunded';
      if (o.promo && !o.restored) {
        o.restored = true;
        audit(o.id + ' · Promotion allowance restored once');
      }
    }
    if (v.work === 'Yes' && s !== 'Cancellation hold') o.work = true;
    for (let k of [
      'courier',
      'tracking',
      'packages',
      'address',
      'eta',
      'serials',
      'stress',
      'passport',
      'owner',
      'tally',
      'invoiceDate',
      'gateway',
      'supply',
    ])
      if (k in v) o[k] = v[k];
    if (o.status !== s) mail(o.id + ' · ' + o.status, o.customer);
    changeOrder(o, [a, why, v.revision].filter(Boolean).join(' · '));
  });
}
function deleteExpired(o) {
  if (o.until && Date.now() >= o.until) o.hold = false;
}
function printOrder(i, title) {
  const o = db.orders[i];
  printSheet(
    title + ' · ' + o.id,
    note(o.customer + ' · ' + (o.address || o.method)) +
      note([o.courier, o.tracking, o.packages && o.packages + ' packages'].filter(Boolean).join(' · ')) +
      miniTable(
        ['SKU', 'Item', 'Qty'],
        o.lines.map((l) => [l.sku, l.name, l.qty]),
      ),
  );
}
tools.slip = (i) => printOrder(i, 'Packing slip');
tools.shippingLabel = (i) => printOrder(i, 'Shipping label');
editors.Support = (i) => {
  const r = db.records.Support[i] || [],
    x = addon(r),
    newTicket = i < 0;
  const states = {
    Open: ['Open', 'In progress'],
    'In progress': ['In progress', 'Waiting for customer', 'Waiting for vendor', 'Resolved'],
    'Waiting for customer': ['Waiting for customer', 'In progress'],
    'Waiting for vendor': ['Waiting for vendor', 'In progress'],
    Resolved: ['Resolved', 'Closed', 'In progress'],
    Closed: ['Closed', 'In progress'],
  };
  const o = db.orders.find((o) => o.id === x.order) || db.orders.find((o) => o.customer === r[0]);
  const list = db.orders.map((o) => o.id + ' · ' + o.customer + ' · ' + o.product);
  editor(
    x.id || 'Tech support',
    choose('Order and customer', 'order', list, list[db.orders.indexOf(o)]) +
      choose(
        'Issue',
        'category',
        ['General support', 'DOA', 'Hardware defect', 'Transit damage', 'Missing item', 'Warranty'],
        x.category,
      ) +
      field('Complaint', 'issue', r[1], 'textarea') +
      choose('Priority', 'priority', ['Normal', 'Urgent'], x.priority) +
      (newTicket
        ? note('New tickets start unassigned.')
        : choose('Staff', 'owner', ['Unassigned', ...staff()], r[4])) +
      choose('Status', 'state', newTicket ? ['Open'] : states[r[2]], r[2]) +
      maybe('Internal note / reopening reason', 'note', '', 'textarea') +
      maybe('Resolution and communication', 'resolution', x.resolution, 'textarea') +
      note(
        'Keep evidence and returns offline. DOA and hardware defects have a seven-calendar-day reporting window from delivery or handover. No automatic 48-hour rejection for transit damage.',
      ) +
      fold('Ticket history', (r[5] || []).map(note).join('')),
    (v) => {
      if (v.state === 'Resolved' && !v.resolution.trim())
        return 'Record resolution and customer communication.';
      if (r[2] === 'Closed' && v.state !== 'Closed' && !v.note.trim())
        return 'Record the reason for reopening.';
      if (/https?:\/\//i.test(v.issue + v.note + v.resolution))
        return 'Keep external evidence links outside the ticket.';
      const order = db.orders.find((o) => o.id === skuOf(v.order));
      r[0] = order.customer;
      r[1] = v.issue;
      r[2] = v.state;
      r[4] = v.owner || 'Unassigned';
      r[5] ??= [];
      r[5].unshift(
        [stamp(), 'Saurav', r[4], v.priority, v.state, v.note, v.resolution].filter(Boolean).join(' · '),
      );
      r[7] = { ...v, order: order.id, id: x.id || 'T-' + shortId() };
      put('Support', i, r);
    },
  );
};
editors.Recovery = (i) => {
  let r = db.records.Recovery[i] || [],
    states = {
      Pending: ['Pending', 'Ownership verified', 'Rejected'],
      'Ownership verified': ['Ownership verified', 'Approved', 'Rejected'],
      Approved: ['Approved', 'Replacement verified'],
      Rejected: ['Rejected'],
      'Replacement verified': ['Replacement verified'],
    };
  editor(
    'Account recovery',
    note('Local simulation. Never request passwords, OTPs or recovery codes from customers.') +
      field('Request reference', 'ref', r[0] || 'RC-' + shortId()) +
      choose(
        'Ownership check',
        'method',
        ['Pending ownership check', 'Verified backup email', 'Unused code verified by system'],
        r[1],
      ) +
      choose('Stage', 'state', i < 0 ? ['Pending'] : states[r[2]], r[2]) +
      field('Review note', 'note'),
    (v) => {
      if (!['Pending', 'Rejected'].includes(v.state) && v.method === 'Pending ownership check')
        return 'Require an enrolled ownership method.';
      if (v.state === 'Replacement verified') audit(v.ref + ' · Simulated previous session invalidation');
      mail('Recovery notice', 'Existing verified channels');
      audit(v.ref + ' · ' + v.note);
      put('Recovery', i, [v.ref, v.method, v.state]);
    },
  );
};
