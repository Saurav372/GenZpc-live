const activeRules = () =>
  db.records.Compatibility.filter((r) => r[2] === 'Active').map((r) => ({ ...addon(r), name: r[0] }));
function upgradeBuilder() {
  if (db.builderVersion) return;
  for (const p of db.products) {
    const data = PC.specs(p);
    if (p.verified !== 'Verified' && !p.checks?.length && !p.source) {
      const extra = PC.sample(p);
      if (Object.keys(extra).length) {
        p.specs = JSON.stringify({ ...extra, ...data });
        p.illustrative = true;
      }
    }
  }
  for (const rule of PC.defaults)
    if (!db.records.Compatibility.some((r) => r[0] === rule.name))
      db.records.Compatibility.push([
        rule.name,
        rule.attr + ' ' + rule.op + ' ' + rule.other,
        'Active',
        null,
        null,
        null,
        null,
        rule,
      ]);
  db.builderVersion = 1;
}
function schemaFor(cat, values = {}) {
  const result = { ...PC.schema[cat] };
  for (const a of db.records.Attributes.filter((r) => r[2] === 'Active' && addon(r).category === cat)) {
    const choices = addon(a)
      .choices?.split(',')
      .map((s) => s.trim())
      .filter(Boolean);
    result[a[0]] = a[1].startsWith('Number')
      ? 1
      : a[1] === 'Boolean'
        ? ['Yes', 'No']
        : choices?.length
          ? choices
          : 'text';
  }
  for (const key in values)
    if (!Object.hasOwn(result, key)) result[key] = typeof values[key] === 'number' ? 1 : 'text';
  return result;
}
function mountSpecs(p) {
  const category = $('dialog [name=category]'),
    host = $('#specGrid');
  function draw() {
    const cat = category?.value || p.category,
      values = cat === p.category ? PC.specs(p) : {};
    const schema = schemaFor(cat, values);
    host.innerHTML =
      '<div class="row"><b>' +
      esc(cat) +
      '</b><small>Specifications</small></div>' +
      (p.illustrative
        ? note('Sample dimensions and wattages. Check against manufacturer data before verification.')
        : '') +
      '<div class="specGrid">' +
      Object.entries(schema)
        .map(([key, type], i) => {
          const value = values[key] ?? '',
            id = 'attr' + i;
          let control = '';
          if (Array.isArray(type) && Array.isArray(type[0])) {
            const chosen = Array.isArray(value)
              ? value
              : String(value)
                  .split(',')
                  .map((s) => s.trim())
                  .filter(Boolean);
            control =
              '<fieldset><legend>' +
              esc(key) +
              '</legend>' +
              [...new Set([...type[0], ...chosen])]
                .map(
                  (x) =>
                    '<label class="check"><input name="' +
                    id +
                    '" type="checkbox" value="' +
                    esc(x) +
                    '" ' +
                    (chosen.includes(x) ? 'checked' : '') +
                    '>' +
                    esc(x) +
                    '</label>',
                )
                .join('') +
              '</fieldset>';
          } else if (Array.isArray(type)) {
            control = choose(
              esc(key),
              id,
              [...new Set(['', ...type, ...(value !== '' ? [String(value)] : [])])],
              String(value),
            );
          } else
            control = maybe(esc(key), id, value, type === 1 ? 'number' : 'text').replace(
              'step="1"',
              'step="any"',
            );
          return '<div data-spec="' + esc(key) + '">' + control + '</div>';
        })
        .join('') +
      '</div>';
    const cooler = $('#specGrid [data-spec="Type"] select');
    if (cat === 'Cooling' && cooler) {
      const sync = () => {
        for (const el of host.querySelectorAll('[data-spec]'))
          el.hidden =
            (el.dataset.spec === 'Radiator (mm)' && cooler.value === 'Air') ||
            (['RAM clearance (mm)', 'Height (mm)'].includes(el.dataset.spec) && cooler.value === 'Liquid');
      };
      cooler.onchange = sync;
      sync();
    }
  }
  if (category) category.addEventListener('change', draw);
  draw();
}
function readSpecs(v) {
  const values = Object.create(null);
  for (const el of document.querySelectorAll('#specGrid [data-spec]')) {
    const input = el.querySelector('input,select');
    delete v[input.name];
    if (el.hidden) continue;
    const val =
      input.type === 'checkbox'
        ? [...el.querySelectorAll(':checked')].map((x) => x.value)
        : input.type === 'number' && input.value !== ''
          ? Number(input.value)
          : input.value.trim();
    if (String(val) !== '') values[el.dataset.spec] = val;
  }
  v.specs = JSON.stringify(values);
  return values;
}
function specHistory(data) {
  try {
    return Object.entries(JSON.parse(data))
      .map(([k, v]) => k + ' · ' + v)
      .join(' / ');
  } catch {
    return 'No details';
  }
}
function sameSpecs(a, b) {
  const x = PC.specs(a),
    y = PC.specs(b);
  return (
    Object.keys(x).length === Object.keys(y).length &&
    Object.entries(x).every(([k, v]) => String(v) === String(y[k]))
  );
}
function rulePickers(x) {
  const type = $('dialog [name=type]');
  function syncFilter() {
    type.parentElement.hidden = !['left', 'right'].some(
      (n) => $('dialog [name=' + n + ']').value === 'Cooling',
    );
    if (type.parentElement.hidden) type.value = '';
  }
  syncFilter();

  for (const [cat, key] of [
    ['left', 'attr'],
    ['right', 'other'],
  ]) {
    const category = $('dialog [name=' + cat + ']'),
      select = $('dialog [name=' + key + ']');
    const draw = () => {
      syncFilter();
      const keys = Object.keys(
        schemaFor(
          category.value,
          Object.assign({}, ...db.products.filter((p) => p.category === category.value).map(PC.specs)),
        ),
      );
      select.innerHTML = options(keys, x[key]);
      select.required = true;
    };
    category.addEventListener('change', draw);
    draw();
  }
}
function checkBuild(lines) {
  const prods = lines.map((l) => ({ ...bySKU(l.sku), qty: l.qty })),
    r = PC.evaluate(prods, activeRules(), true);
  for (const p of prods) {
    if (!p.sku || p.status !== 'Published') {
      r.critical.push('Unavailable component');
      continue;
    }
    for (const a of db.records.Attributes)
      if (
        a[2] === 'Active' &&
        addon(a).category === p.category &&
        addon(a).required === 'Yes' &&
        PC.specs(p)[a[0]] == null
      )
        r.review.push(p.name + ' · missing ' + a[0]);
  }
  return r;
}
function checkPanel(r) {
  return (
    '<div class="pcResult"><b>' +
    esc(PC.summary(r)) +
    '</b>' +
    note('Power is an estimate. The PSU target includes 25% headroom.') +
    [
      [r.critical, 'Blocked'],
      [r.warnings, 'Warning'],
      [r.review, 'Manual review'],
      [r.info, 'Information'],
      [r.passed, 'Passed'],
    ]
      .map(([a, t]) =>
        a.length ? fold(t + ' · ' + a.length, a.map(note).join(''), t === 'Blocked' || t === 'Warning') : '',
      )
      .join('') +
    '</div>'
  );
}
function ackBox(name, text) {
  return '<label class="check"><input type="checkbox" name="' + name + '">' + esc(text) + '</label>';
}
function mountQuote(x) {
  const area = $('#quoteChecks');
  if (!area) return;
  function refresh(initial) {
    const lines = db.products.flatMap((p, i) => {
      const qty = +$('dialog [name=part' + i + ']').value;
      return qty > 0 ? [{ sku: p.sku, qty }] : [];
    });
    if (!lines.length) {
      area.innerHTML = note('Choose components to check fit and power.');
      return;
    }
    const r = checkBuild(lines);
    area.innerHTML =
      checkPanel(r) + (r.warnings.length ? ackBox('ack', 'Customer has acknowledged these warnings') : '');
    if (initial && r.warnings.length && x.ack === JSON.stringify(r.warnings))
      $('dialog [name=ack]').checked = true;
  }
  refresh(true);
  for (const el of document.querySelectorAll('dialog input[name^=part]')) el.oninput = () => refresh(false);
}
function reviewChecklist(o) {
  const r = checkBuild(o.lines);
  return (
    checkPanel(r) +
    (r.review.length
      ? fold(
          'Technician verification',
          r.review.map((t, i) => ackBox('verified' + i, 'Checked · ' + t)).join('') +
            maybe('Technical findings and source', 'findings', '', 'textarea'),
          true,
        )
      : '') +
    (r.warnings.length
      ? ackBox('confirmWarnings', 'Confirm customer acknowledgement of current warnings')
      : '')
  );
}
function publishBuilder() {
  const products = db.products.map((p) => ({
    sku: p.sku,
    name: p.name,
    category: p.category,
    specs: PC.specs(p),
    verified: p.verified,
    specEdited: !!p.specEdited,
    available: p.status === 'Published' && freeStock(p) > 0,
    published: p.status === 'Published',
    description: p.description || "", regular: p.regular * 100, option: p.option || '',
    price: p.price * 100,
    brand: p.brand,
    image: p.image?.startsWith('assets/part-') ? p.image.slice(6) : '/part-case.svg',
  }));
  const payload = JSON.stringify({ products, rules: activeRules() });
  if (localStorage.getItem('pc-public') !== payload) localStorage.setItem('pc-public', payload);
}
function incomingQuotes() {
  if (modal.open || expired) return;
  for (const keyName of Object.keys(localStorage).filter((k) => k.startsWith('pc-request-'))) {
    let request = JSON.parse(localStorage.getItem(keyName));
    if (!request) continue;
    const parts = request.skus.map(bySKU);
    if (parts.some((p) => !p)) continue;
    const lines = parts.map((p) => snapshot(p)).sort((a, b) => a.sku.localeCompare(b.sku)),
      r = checkBuild(lines);
    const id = keyName.slice(11);
    if (!db.records.Quotes.some((x) => addon(x).id === id)) {
      db.records.Quotes.unshift([
        'Storefront guest',
        'Review V2 · ' + parts[0].name + ' / ' + parts[4].name,
        'Pending verification',
        lines.reduce((s, l) => s + l.price, 0),
        null,
        null,
        request.at,
        {
          id,
          method: 'Delivery',
          lines,
          ack: request.ack === JSON.stringify(r.warnings) ? request.ack : '',
          history: ['Requested from local storefront · ' + stamp(request.at)],
        },
      ]);
      audit('New storefront quote · ' + id);
      if (!persist()) return;
      if (page === 'Quotes' || page === 'Dashboard') render();
      toast('New PC quotation · ' + id);
    }
    localStorage.removeItem(keyName);
  }
}
window.addEventListener('storage', (e) => {
  if (e.key?.startsWith('pc-request-')) incomingQuotes();
});
modal.addEventListener('close', incomingQuotes);

tools.buildTest = () => {
  openDialog(
    'Test a complete PC',
    '<div class="specGrid">' +
      PC.cats
        .map((c, i) =>
          choose(
            c,
            'pc' + i,
            db.products
              .filter((p) => p.category === c && p.status === 'Published')
              .map((p) => p.sku + ' · ' + p.name),
          ),
        )
        .join('') +
      '</div><div id="pcReport"></div>',
  );
  function draw() {
    const lines = PC.cats.flatMap((c, i) => {
      const sku = skuOf($('dialog [name=pc' + i + ']').value);
      return sku ? [{ sku, qty: 1 }] : [];
    });
    $('#pcReport').innerHTML = checkPanel(checkBuild(lines));
  }
  for (const select of modal.querySelectorAll('select')) select.onchange = draw;
  draw();
};

