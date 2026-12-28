// Files are created locally. No exports, original uploads or credentials are sent to a service.
const scripts = {};
function library(name) {
  return (scripts[name] ??= new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = 'assets/' + name + '.min.js';
    script.onload = resolve;
    script.onerror = reject;
    document.head.append(script);
  }));
}
function deliver(name, body, type = 'text/plain') {
  const url = URL.createObjectURL(new Blob([body], { type })),
    link = document.createElement('a');
  link.href = url;
  link.download = name;
  link.click();
  setTimeout(() => URL.revokeObjectURL(url), 30000);
}
function logExport(name) {
  db.exports.unshift([stamp(), 'Saurav', name, 'Generated']);
  audit('Export · ' + name);
  persist();
}
function printSheet(title, body) {
  const box = document.createElement('section');
  box.id = 'paper';
  box.innerHTML = '<h1>GENZPC</h1><h2>' + esc(title) + '</h2>' + body + note('Demo · ' + stamp());
  document.body.append(box);
  const dialogWasOpen = modal.open;
  if (dialogWasOpen) modal.close();
  window.print();
  box.remove();
  if (dialogWasOpen) modal.showModal();
  logExport(title + ' · print preview');
}
tools.print = () =>
  printSheet(
    'Sales report · ' + (reportRange ? reportRange.join(' – ') : range + ' days'),
    miniTable(reportHead, reports()),
  );
tools.robots = () => deliver('robots.txt', $('textarea[name=robots]').value);
tools.sitemap = () =>
  deliver(
    'sitemap.xml',
    '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' +
      db.records.SEO.filter((r) => r[2] === 'Index')
        .map((r) => '<url><loc>https://genzpc.com/' + esc(r[1].replace(/^\/+/, '')) + '</loc></url>')
        .join('') +
      '</urlset>',
    'application/xml',
  );
views.ExportLog = () => db.exports;
headers.ExportLog = 'Generated|Staff|File|Status';
async function workbook(name, sheets) {
  await library('exceljs');
  let book = new ExcelJS.Workbook();
  for (const [sheet, data] of Object.entries(sheets)) {
    const tab = book.addWorksheet(sheet, { views: [{ state: 'frozen', ySplit: 1 }] });
    tab.addRows(data);
    tab.columns.forEach((col, i) => {
      col.width = Math.min(55, Math.max(16, ...data.map((row) => String(row[i] ?? '').length + 3)));
    });
    tab.getRow(1).eachCell((c) => {
      c.fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FFFFDE00' } };
      c.font = { bold: true };
    });
    tab.autoFilter = { from: { row: 1, column: 1 }, to: { row: 1, column: data[0].length } };
  }
  deliver(
    name,
    await book.xlsx.writeBuffer(),
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
  );
  logExport(name);
}
function accounting(list) {
  let orders = [
      [
        'Order Number',
        'Order date',
        'Customer',
        'Status',
        'Method',
        'Order total',
        'Freight',
        'Net received',
        'Due',
        'Tally invoice',
        'Invoice date',
        'PayU fee',
      ],
    ],
    items = [['Order Number', 'SKU', 'Item', 'Qty', 'HSN', 'GST %', 'Gross', 'Taxable', 'GST', 'Supply']],
    payments = [['Order Number', 'Date', 'Event', 'Reference', 'Amount']],
    totals = {};
  for (let o of list) {
    orders.push([
      o.id,
      iso(o.created),
      o.customer,
      o.status,
      o.method,
      o.total,
      o.freight || 0,
      paid(o),
      due(o),
      o.tally || '',
      o.invoiceDate || '',
      o.gateway ? +o.gateway : '',
    ]);
    const base = o.lines.reduce((s, l) => s + l.qty * l.price, 0),
      subtotal = o.total - (o.freight || 0);
    let left = subtotal;
    o.lines.forEach((l, j) => {
      const gross = l.net ?? (j === o.lines.length - 1 ? left : money2((subtotal * l.price * l.qty) / base)),
        tax = l.gst == null ? null : money2((gross * l.gst) / (100 + l.gst)),
        net = tax === null ? null : money2(gross - tax);
      left = money2(left - gross);
      const supply = o.supply || 'Unconfirmed';
      items.push([o.id, l.sku, l.name, l.qty, l.hsn || '', l.gst ?? '', gross, net, tax, supply]);
      if (o.status !== 'Cancelled' && tax !== null) {
        let group = (totals[l.gst + supply] ??= [l.gst, supply, 0, 0]);
        group[2] = money2(group[2] + net);
        group[3] = money2(group[3] + tax);
      }
    });
    for (const e of o.events)
      payments.push([o.id, iso(e.at), e.amount < 0 ? 'Refund' : 'Payment', e.ref, e.amount]);
  }
  return {
    Orders: orders,
    'Order Items': items,
    'GST Summary': [['GST %', 'Supply', 'Taxable', 'GST'], ...Object.values(totals)],
    Payments: payments,
  };
}
special.Accounting = () =>
  card(
    'Order reconciliation',
    note(
      'Filter by order date in India. Maximum three months. The GST summary is for cross-checking with Tally. Missing HSN and unconfirmed supply details require review.',
    ) +
      '<form id="accounts">' +
      field('From', 'from', iso().slice(0, 8) + '01', 'date') +
      field('Through', 'to', iso(), 'date') +
      '<p role="alert"></p><button class="yellow">Download Excel workbook</button></form>' +
      note('Orders · Order Items · GST Summary · Payments'),
  );
function accountForm() {
  $('#accounts').onsubmit = async (e) => {
    e.preventDefault();
    let { from, to } = Object.fromEntries(new FormData(e.target));
    const max = new Date(from + 'T00:00:00Z'),
      original = max.getUTCDate();
    max.setUTCMonth(max.getUTCMonth() + 3);
    if (max.getUTCDate() !== original) max.setUTCDate(1);
    if (from > to || to >= max.toISOString().slice(0, 10)) {
      e.target.querySelector('p').textContent = 'Choose an ordered period of up to three months.';
      return;
    }
    const list = db.orders.filter((o) => iso(o.created) >= from && iso(o.created) <= to);
    await workbook('GENZPC_Orders_' + from + '_to_' + to + '.xlsx', accounting(list));
  };
}
const jobs = new Map();
special.Exports = () =>
  card(
    'Business data',
    note('Download sample commercial records only. Staff, permissions and activity logs are excluded.') +
      job('business', 'Download business workbook'),
  ) +
  card(
    'Complete system export · simulation',
    note(
      'Super Admin · Two attempts per 24 hours. This preview models the queue and 15-minute download window using a local demo archive. Production MFA, signed links and secure storage require the server.',
    ) +
      job('system', 'Prepare demo archive', 'yellow') +
      db.jobs
        .map(
          (j, i) =>
            '<div class="row job">' +
            esc(stamp(j.at)) +
            ' ' +
            badge(j.state) +
            (j.state === 'Ready'
              ? job('collect:' + i, 'Download ZIP')
              : j.state === 'Failed'
                ? job('system', 'Retry')
                : '') +
            '</div>',
        )
        .join(''),
  );
function business() {
  let sheets = accounting(db.orders);
  for (const n of [
    'Products',
    'Inventory',
    'Customers',
    'Promotions',
    'Support',
    'Shipping',
    'Quotes',
    'Enquiries',
    'Content',
  ])
    sheets[n] = [(headers[n] || 'Name|Details|Status').split('|'), ...rows(n).map((r) => r.raw)];
  return sheets;
}
tools.business = () => workbook('GENZPC_Business_' + iso() + '.xlsx', business());
tools.system = async () => {
  if (db.jobs.filter((j) => Date.now() - j.at < day).length >= 2)
    return toast('Two export attempts used in the last 24 hours.');
  let j = { at: Date.now(), id: shortId(), state: 'Preparing' };
  db.jobs.unshift(j);
  save('Demo archive queued');
  try {
    await library('jszip');
    let archive = new JSZip();
    archive.file('business.json', JSON.stringify(business()));
    archive.file('staff.json', JSON.stringify(db.records.Users.map((r) => r.slice(0, 3))));
    archive.file('activity.json', JSON.stringify(db.activity));
    archive.file('exports.json', JSON.stringify(db.exports));
    archive.file('roles.json', JSON.stringify(views.Permissions()));
    jobs.set(j.id, await archive.generateAsync({ type: 'blob' }));
    j.state = 'Ready';
    j.expires = Date.now() + 900000;
  } catch {
    j.state = 'Failed';
    mail('Export failed', 'Super Admin');
  }
  persist();
  if (page === 'Exports') render();
};
tools.collect = (i) => {
  let j = db.jobs[i];
  if (Date.now() >= j.expires || !jobs.has(j.id)) j.state = 'Expired';
  else {
    deliver('GENZPC_demo_' + j.id + '.zip', jobs.get(j.id), 'application/zip');
    j.state = 'Download started';
    logExport('Demo archive ' + j.id);
  }
  jobs.delete(j.id);
  save('Archive · ' + j.state);
};
const cols = [
  'sku',
  'manufacturer',
  'mpn',
  'name',
  'regular',
  'price',
  'stock',
  'brand',
  'category',
  'description',
  'specs',
  'gst',
  'hsn',
];
const numeric = ['regular', 'price', 'stock', 'gst'];
special.Imports = () =>
  card(
    'Catalogue workbook',
    note(
      'Match GENZPC SKU first, then manufacturer and exact part number. Blank cells leave existing values unchanged. New products start as drafts.',
    ) +
      job('template', 'Download template') +
      ' ' +
      job('productsFile', 'Current catalogue') +
      '<form id="upload"><label>Excel workbook<input type="file" accept=".xlsx" required></label>' +
      fold(
        'Select fields to update',
        cols
          .slice(1)
          .map(
            (k) =>
              '<label class="check"><input type="checkbox" name="' +
              k +
              '" ' +
              (!numeric.includes(k) ? 'checked' : '') +
              '>' +
              esc(k) +
              '</label>',
          )
          .join(''),
        true,
      ) +
      '<button class="yellow">Review changes</button></form><div id="preview"></div>',
  ) +
  card(
    'Import history',
    db.imports
      .map((jobInfo, i) =>
        fold(
          stamp(jobInfo.at) + ' · ' + jobInfo.id + ' · ' + jobInfo.state,
          miniTable(
            ['SKU', 'Field', 'Before', 'After'],
            jobInfo.changes.flatMap((c) => c.fields.map((k) => [c.after.sku, k, c.before?.[k], c.after[k]])),
          ) + (jobInfo.state === 'Applied' ? job('undo:' + i, 'Roll back') : ''),
        ),
      )
      .join('') || note('No workbooks applied.'),
  );
tools.template = () => workbook('GENZPC_template.xlsx', { Catalogue: [cols] });
tools.productsFile = () =>
  workbook('GENZPC_catalogue.xlsx', {
    Catalogue: [cols, ...db.products.map((p) => cols.map((k) => p[k] ?? ''))],
  });
async function checkArchive(file) {
  if (!file || file.size > 5000000) throw Error('Choose a local file under 5 MB.');
  await library('jszip');
  let zip = await JSZip.loadAsync(file);
  const files = Object.values(zip.files);
  if (files.length > 500 || files.reduce((s, item) => s + (item._data?.uncompressedSize || 0), 0) > 20000000)
    throw Error('Reduce the archive size or number of entries.');
  return zip;
}
function withoutMedia(p) {
  let a = { ...p };
  delete a.image;
  return a;
}
function importPreview(data, keys) {
  const seen = new Set(),
    changes = [],
    errors = [],
    preview = [];
  data.forEach((v, i) => {
    let found = db.products.filter((p) =>
        v.sku
          ? p.sku === v.sku
          : v.mpn && v.manufacturer && p.mpn === v.mpn && p.manufacturer === v.manufacturer,
      ),
      p = found[0];
    const id = p?.sku || v.sku || (v.mpn ? v.manufacturer + ' / ' + v.mpn : 'row ' + (i + 2));
    let error =
      found.length > 1
        ? 'Ambiguous manufacturer SKU'
        : seen.has(id)
          ? 'Duplicate SKU'
          : v.sku && !p
            ? 'Unknown SKU. Leave blank for new rows.'
            : '';
    seen.add(id);
    const next = p
      ? { ...p }
      : {
          sku: 'GZ-' + shortId(),
          stock: 0,
          status: 'Draft',
          specs: '{}',
          verified: 'Unverified',
          threshold: '',
          revision: '1',
        };
    for (let k of cols.slice(1)) {
      if (!v[k] || (p && !keys.includes(k))) continue;
      if (
        numeric.includes(k) &&
        (!Number.isFinite(+v[k]) || +v[k] < 0 || (k === 'stock' && !Number.isInteger(+v[k])))
      )
        error = 'Invalid ' + k;
      next[k] = numeric.includes(k) ? +v[k] : v[k];
    }
    if (!p) {
      next.group = next.sku;
      next.price ??= next.regular;
    }
    if (
      !next.name?.trim() ||
      !(next.regular > 0 && next.price > 0 && next.price <= next.regular) ||
      next.gst > 100
    )
      error = 'Check name, prices or GST';
    if (p && next.stock < reserved(p)) error = 'Quantity below reserved stock';
    if (productIssues(next).includes('JSON specifications')) error = 'Invalid specifications';
    if (p?.verified === 'Verified' && next.specs !== p.specs)
      error = 'Verified specs require explicit manual review';
    if (next.status === 'Published' && productIssues(next).length) error = 'Missing publication fields';

    const fields = Object.keys(next).filter((k) => k !== 'image' && p?.[k] !== next[k]);
    if (error) errors.push([i + 2, id, error, ...cols.map((k) => v[k])]);
    else if (fields.length)
      changes.push({ before: p ? withoutMedia(p) : null, after: withoutMedia(next), fields });
    preview.push([
      id,
      error ? 'Rejected' : !p ? 'New' : fields.length ? 'Updated' : 'Unchanged',
      error || fields.map((k) => k + ' ' + (p?.[k] ?? '—') + ' → ' + next[k]).join(', '),
    ]);
  });
  return { preview, changes, errors };
}
function uploadForm() {
  $('#upload').onsubmit = async (e) => {
    e.preventDefault();
    let box = $('#preview'),
      file = $('#upload input').files[0],
      keys = Object.keys(Object.fromEntries(new FormData(e.target)));
    box.textContent = 'Reading workbook…';
    try {
      await checkArchive(file);
      await library('exceljs');
      let wb = new ExcelJS.Workbook();
      await wb.xlsx.load(await file.arrayBuffer());
      let sheet = wb.worksheets[0],
        data = [];
      if (
        !sheet ||
        sheet.rowCount > 1001 ||
        sheet.columnCount > cols.length ||
        cols.some((k, j) => sheet.getCell(1, j + 1).value !== k)
      )
        throw Error('Use the template columns with up to 1,000 rows.');
      sheet.eachRow((r, i) => {
        if (i > 1)
          data.push(
            Object.fromEntries(
              cols.map((k, j) => {
                let val = r.getCell(j + 1).value;
                if (val && typeof val === 'object') throw Error('Use plain values only.');
                return [k, String(val ?? '')];
              }),
            ),
          );
      });
      const { preview, changes, errors } = importPreview(data, keys);
      box.innerHTML =
        miniTable(['Identifier', 'Result', 'Changes'], preview) +
        (errors.length ? job('rejected', 'Download rejected rows') : '') +
        (changes.length
          ? job('apply', 'Confirm ' + changes.length + ' changes', 'yellow')
          : note('Nothing to apply.'));
      tools.rejected = () =>
        workbook('Rejected.xlsx', { Rejected: [['Row', 'Identity', 'Reason', ...cols], ...errors] });
      tools.apply = () => {
        if (!box.isConnected || localStorage.getItem(key) !== JSON.stringify(db))
          return toast('Data changed. Reload and preview again.');
        const id = 'IMP-' + shortId();
        for (let c of changes) {
          const p = bySKU(c.after.sku);
          if (!p) db.products.unshift(c.after);
          else {
            if (c.fields.includes('stock')) movement(p, c.after.stock, id);
            Object.assign(p, c.after);
          }
        }
        db.imports.unshift({ id, at: Date.now(), changes, keys, state: 'Applied' });
        prioritize();
        save(id + ' · ' + changes.length + ' rows applied');
      };
    } catch (err) {
      box.textContent = err.message;
    }
  };
}
tools.undo = (i) => {
  const j = db.imports[i];
  if (
    j.state !== 'Applied' ||
    j.changes.some((c) => {
      const current = bySKU(c.after.sku);
      return (
        !current ||
        JSON.stringify(withoutMedia(current)) !== JSON.stringify(c.after) ||
        (!c.before && (current.image || db.orders.some((o) => o.lines.some((l) => l.sku === current.sku)))) ||
        (c.before && c.before.stock < reserved(current))
      );
    })
  )
    return toast('Rollback blocked by subsequent changes or reservations.');
  for (const c of j.changes) {
    let p = bySKU(c.after.sku);
    if (c.before) {
      if (c.fields.includes('stock')) movement(p, c.before.stock, j.id + ' rollback');
      Object.assign(p, c.before);
    } else db.products.splice(db.products.indexOf(p), 1);
  }
  j.state = 'Rolled back';
  prioritize();
  save(j.id + ' rolled back');
};
special.Media = () =>
  card(
    'Primary images',
    note(
      'Choose a product for one photo, or upload a ZIP named by GENZPC SKU. This demo saves resized WebP previews in your browser.',
    ) +
      '<form id="media">' +
      choose('Product', 'p', listProducts()) +
      '<label>PNG, JPEG, WebP or ZIP<input type="file" accept=".png,.jpg,.jpeg,.webp,.zip" required></label><button>Preview images</button></form><div id="images"></div>',
  );
function mediaForm() {
  $('#media').onsubmit = async (e) => {
    e.preventDefault();
    let file = $('#media input').files[0],
      out = $('#images'),
      pics = [];
    out.textContent = 'Preparing…';
    try {
      if (file.size > 5000000) throw Error('Choose a file smaller than 5 MB.');
      let zip = file.name.toLowerCase().endsWith('.zip') ? await checkArchive(file) : null;
      for (let item of zip ? Object.values(zip.files) : [file]) {
        if (item.dir || !/^.+\.(png|webp|jpe?g)$/i.test(item.name)) continue;
        let p = bySKU(
          zip
            ? item.name
                .split('/')
                .pop()
                .replace(/\.[^.]+$/, '')
            : skuOf($('#media select').value),
        );
        if (!p) continue;
        let bitmap = await createImageBitmap(zip ? await item.async('blob') : file),
          c = document.createElement('canvas'),
          ratio = Math.min(1, 540 / Math.max(bitmap.width, bitmap.height));
        c.width = Math.round(bitmap.width * ratio);
        c.height = Math.round(bitmap.height * ratio);
        c.getContext('2d').drawImage(bitmap, 0, 0, c.width, c.height);
        bitmap.close();
        pics.push({ ...p, image: c.toDataURL('image/webp', 0.8) });
      }
      out.innerHTML = pics.length
        ? pics.map(product).join('') + job('saveImages', 'Apply images', 'yellow')
        : note('No matching image files.');
      tools.saveImages = () => {
        for (let p of pics) bySKU(p.sku).image = p.image;
        save(pics.length + ' image previews saved');
      };
    } catch {
      out.textContent = 'Unable to read these images. Check file type and size.';
    }
  };
}

let reportRange;
function reportOrders() {
  return reportRange
    ? db.orders.filter((o) => iso(o.created) >= reportRange[0] && iso(o.created) <= reportRange[1])
    : period(0);
}
tools.period = () => {
  editor(
    'Report dates',
    choose(
      'Period',
      'period',
      ['Today', 'Last 7 days', 'This month', 'Last 30 days', 'Custom'],
      reportRange ? 'Custom' : 'Last ' + range + ' days',
    ) +
      field('Custom start', 'from', reportRange?.[0] || iso().slice(0, 8) + '01', 'date') +
      field('Custom end', 'to', reportRange?.[1] || iso(), 'date'),
    (v) => {
      if (v.period === 'Custom' && v.from > v.to) return 'Choose an end date after the start.';
      reportRange =
        v.period === 'Custom'
          ? [v.from, v.to]
          : [
              v.period === 'Today'
                ? iso()
                : v.period === 'This month'
                  ? iso().slice(0, 8) + '01'
                  : iso(Date.now() - (v.period === 'Last 7 days' ? 6 : 29) * day),
              iso(),
            ];
      modal.close();
      render();
    },
    'Apply dates',
  );
};
tools.reportBook = () => workbook('GENZPC_Sales.xlsx', { Sales: [reportHead, ...reports()] });
