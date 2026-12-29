// Shared by the two local previews. Demo dimensions and power budgets are illustrative.
const PC = (() => {
  const sockets = ['AM4', 'AM5', 'LGA1150', 'LGA1151', 'LGA1200', 'LGA1700', 'LGA1851', 'sTR5'],
    ram = ['DDR3', 'DDR4', 'DDR5'],
    boards = ['Mini-ITX', 'Micro-ATX', 'ATX', 'E-ATX'],
    sizes = ['120', '140', '240', '280', '360', '420'],
    drives = ['M.2 2230', 'M.2 2242', 'M.2 2280', 'M.2 22110', '2.5 SATA', '3.5 SATA'],
    psu = ['ATX', 'SFX', 'SFX-L'],
    plugs = ['Slot only', '8-pin', '12VHPWR', '12V-2x6'];
  const power = 'Power (W)',
    out = 'Output (W)',
    socket = 'Socket',
    form = 'Form factor',
    memory = 'Memory type';
  const schema = {
    Processors: {
      Socket: sockets,
      Cores: 1,
      Threads: 1,
      [power]: 1,
      'Cooling target (W)': 1,
      'Integrated graphics': ['Yes', 'No'],
    },
    Motherboards: {
      Socket: sockets,
      [form]: boards,
      [memory]: ram,
      'RAM slots': 1,
      'Max RAM (GB)': 1,
      'Max speed (MT/s)': 1,
      'Drive formats': [drives],
      'M.2 slots': 1,
      'SATA ports': 1,
      'PCIe x16 slots': 1,
      'CPU power plugs': 1,
      [power]: 1,
    },
    Memory: { Type: ram, 'Capacity (GB)': 1, Modules: 1, 'Speed (MT/s)': 1, 'Height (mm)': 1, [power]: 1 },
    Storage: {
      [form]: drives,
      Interface: ['PCIe 3.0', 'PCIe 4.0', 'PCIe 5.0', 'SATA'],
      'Capacity (GB)': 1,
      [power]: 1,
    },
    'Graphics cards': {
      'Memory (GB)': 1,
      [memory]: ['GDDR5', 'GDDR6', 'GDDR6X', 'GDDR7'],
      Interface: ['PCIe 3.0', 'PCIe 4.0', 'PCIe 5.0'],
      'Length (mm)': 1,
      'Slot width': 1,
      'Power connector': plugs,
      '8-pin plugs': 1,
      'Recommended PSU (W)': 1,
      [power]: 1,
    },
    Cooling: {
      Type: ['Air', 'Liquid'],
      'Supported sockets': [sockets],
      'Cooling capacity (W)': 1,
      'Height (mm)': 1,
      'RAM clearance (mm)': 1,
      'Radiator (mm)': sizes,
      'Fan size (mm)': 1,
      Colour: 'text',
      [power]: 1,
    },
    'Power supplies': {
      [out]: 1,
      Rating: ['Bronze', 'Silver', 'Gold', 'Platinum', 'Titanium'],
      [form]: psu,
      'Length (mm)': 1,
      'GPU connectors': [plugs],
      '8-pin plugs': 1,
      'CPU power plugs': 1,
    },
    Cases: {
      [form]: boards,
      Colour: 'text',
      'Board formats': [boards],
      'PSU formats': [psu],
      'GPU clearance (mm)': 1,
      'GPU slots': 1,
      'PSU clearance (mm)': 1,
      'Cooler clearance (mm)': 1,
      'Radiators (mm)': [sizes],
      [power]: 1,
    },
  };
  const cats = Object.keys(schema),
    [cpu, mb, mem, ssd, gpu, cool, supply, box] = cats;
  const defaults = [
    ['CPU socket', cpu, socket, '=', mb, socket],
    ['Memory generation', mem, 'Type', '=', mb, memory],
    ['Memory speed', mem, 'Speed (MT/s)', '<=', mb, 'Max speed (MT/s)', 'Warning'],
    ['Board fit', box, 'Board formats', 'contains', mb, form],
    ['GPU length', gpu, 'Length (mm)', '<=', box, 'GPU clearance (mm)'],
    ['GPU width', gpu, 'Slot width', '<=', box, 'GPU slots'],
    ['Cooler mounting', cool, 'Supported sockets', 'contains', cpu, socket],
    ['Cooling capacity', cool, 'Cooling capacity (W)', '>=', cpu, 'Cooling target (W)', 'Warning'],
    ['Air cooler fit', cool, 'Height (mm)', '<=', box, 'Cooler clearance (mm)', 'Critical', 'Air'],
    ['RAM clearance', mem, 'Height (mm)', '<=', cool, 'RAM clearance (mm)', 'Warning', 'Air'],
    ['Radiator fit', box, 'Radiators (mm)', 'contains', cool, 'Radiator (mm)', 'Critical', 'Liquid'],
    ['Drive fit', mb, 'Drive formats', 'contains', ssd, form],
    ['PSU format', box, 'PSU formats', 'contains', supply, form],
    ['PSU length', supply, 'Length (mm)', '<=', box, 'PSU clearance (mm)'],
    ['GPU power recommendation', supply, out, '>=', gpu, 'Recommended PSU (W)', 'Warning'],
    ['GPU connector', supply, 'GPU connectors', 'contains', gpu, 'Power connector'],
    ['CPU power plugs', supply, 'CPU power plugs', '>=', mb, 'CPU power plugs'],
  ].map(([name, left, attr, op, right, other, severity = 'Critical', type]) => ({
    name,
    left,
    attr,
    op,
    right,
    other,
    severity,
    type,
  }));
  function sample(p) {
    const id = Number(p.sku.split('-')[1]) - 1000;
    if (!/^DEMO-10\d\d$/.test(p.sku) || id < 1 || id > 19) return {};
    const watts = [250, 120, 45, 10, 8, 6, 145, 181, 160, 10, 7, 50, 8, 6, 50, 0, 0, 18, 18][id - 1];
    return {
      ...(watts ? { [power]: watts } : {}),
      ...{
        [cpu]: { 'Cooling target (W)': watts },
        [mb]: {
          'RAM slots': 4,
          'Max RAM (GB)': 128,
          'Max speed (MT/s)': id === 3 ? 6000 : 6600,
          'Drive formats': ['M.2 2280', '2.5 SATA', '3.5 SATA'],
          'M.2 slots': 3,
          'SATA ports': 4,
          'PCIe x16 slots': 1,
          'CPU power plugs': 2,
        },
        [mem]: { Modules: 2, 'Height (mm)': 40 },
        [gpu]: {
          'Length (mm)': id === 1 ? 310 : 245,
          'Slot width': 3,
          'Power connector': id === 1 ? '12V-2x6' : '8-pin',
          '8-pin plugs': id === 1 ? 0 : 1,
          'Recommended PSU (W)': id === 1 ? 650 : 550,
        },
        [cool]: {
          'Supported sockets': ['AM4', 'AM5', 'LGA1700'],
          'Cooling capacity (W)': 200,
          'Height (mm)': 162,
          'RAM clearance (mm)': 43,
        },
        [supply]: {
          [form]: 'ATX',
          'Length (mm)': 150,
          'GPU connectors': ['8-pin', '12V-2x6'],
          '8-pin plugs': 3,
          'CPU power plugs': 2,
        },
        [box]: {
          'Board formats': ['ATX', 'Micro-ATX', 'Mini-ITX'],
          'PSU formats': ['ATX'],
          'GPU clearance (mm)': 350,
          'GPU slots': 7,
          'PSU clearance (mm)': 180,
          'Cooler clearance (mm)': 170,
          'Radiators (mm)': ['240', '360'],
        },
      }[p.category],
    };
  }
  const missing = (v) => v == null || !String(v).trim() || /^(unknown|not provided|n\/a)$/i.test(v);
  function specs(p) {
    const v = typeof p.specs === 'string' ? JSON.parse(p.specs) : p.specs;
    return Object.fromEntries(Object.entries(v || {}).map(([k, x]) => [k.replaceAll('\\/', '/'), x]));
  }
  const norm = (x) => {
    const s = String(x).trim().toLowerCase();
    return s === '12vhpwr' ? '12v-2x6' : s;
  };
  function compare(rule, a, b) {
    const l = specs(a)[rule.attr],
      r = specs(b)[rule.other];
    if (
      missing(l) ||
      missing(r) ||
      (['>=', '<='].includes(rule.op) && (!Number.isFinite(+l) || !Number.isFinite(+r)))
    )
      return 'Needs manual review';
    const ok = {
      '=': norm(l) === norm(r),
      '>=': +l >= +r,
      '<=': +l <= +r,
      contains: (Array.isArray(l) ? l : String(l).split(/[,;|]/)).map(norm).includes(norm(r)),
    }[rule.op];
    return ok ? 'Compatible' : rule.severity;
  }
  function evaluate(input, rules = defaults, complete = false) {
    const parts = input.filter(Boolean).map((p) => ({ ...p, qty: +p.qty || 1, s: specs(p) })),
      of = (c) => parts.filter((p) => p.category === c);
    const critical = [],
      warnings = [],
      review = [],
      info = [],
      passed = [],
      issues = { Critical: critical, Warning: warnings, Information: info, 'Needs manual review': review };
    const add = (arr, t) => {
      if (!arr.includes(t)) arr.push(t);
    };
    for (const c of cats) {
      if (!of(c).length && complete) add(critical, 'Missing ' + c);
      if ([cpu, mb, box, supply, cool].includes(c) && of(c).reduce((a, p) => a + p.qty, 0) > 1)
        add(critical, 'Choose only one ' + c + ' item');
    }
    for (const r of rules)
      for (const a of of(r.left))
        for (const b of of(r.right)) {
          if (a === b || (r.type && (a.category === cool ? a : b).s.Type !== r.type)) continue;
          if (r.name === 'GPU connector' && b.s['Power connector'] === 'Slot only') continue;
          const result = compare(r, a, b);
          if (result === 'Compatible') add(passed, r.name);
          else
            add(
              issues[result] || review,
              r.name +
                ' · ' +
                [a.s[r.attr], b.s[r.other]].map((v) => (missing(v) ? 'unknown' : String(v))).join(' / '),
            );
        }
    function limit(parts, key, host, k, name) {
      if (!parts.length || !host) return;
      if (missing(host.s[k]) || (key && parts.some((p) => missing(p.s[key]))))
        return add(review, name + ' · missing specification');
      const required = parts.reduce((n, p) => n + (key ? Number(p.s[key]) : 1) * p.qty, 0);
      if (!Number.isFinite(required) || !Number.isFinite(+host.s[k])) add(review, name + ' · check values');
      else if (required > +host.s[k])
        add(critical, name + ' · ' + required + ' required, ' + host.s[k] + ' available');
      else add(passed, name);
    }
    const board = of(mb)[0],
      ps = of(supply)[0];
    limit(of(mem), 'Modules', board, 'RAM slots', 'RAM slots');
    limit(of(mem), 'Capacity (GB)', board, 'Max RAM (GB)', 'RAM capacity');
    limit(of(gpu), null, board, 'PCIe x16 slots', 'PCIe slots');
    limit(
      of(gpu).filter((p) => p.s['Power connector'] === '8-pin'),
      '8-pin plugs',
      ps,
      '8-pin plugs',
      'GPU power plugs',
    );
    for (const [prefix, k] of [
      ['M.2', 'M.2 slots'],
      ['SATA', 'SATA ports'],
    ])
      limit(
        of(ssd).filter((p) => String(p.s[form]).includes(prefix)),
        null,
        board,
        k,
        k,
      );
    let watts = 0,
      unknown = false;
    for (const p of parts) {
      if (p.category !== supply && cats.includes(p.category)) {
        if (!(Number(p.s[power]) > 0)) {
          unknown = true;
          add(review, p.name + ' · power unknown');
        } else watts += +p.s[power] * p.qty;
      }
      if (p.category === cool && !['Air', 'Liquid'].includes(p.s.Type)) add(review, 'Confirm cooler type');
      if (p.verified !== 'Verified' || p.specEdited)
        add(review, p.name + ' · ' + (p.specEdited ? 'specifications changed' : p.verified || 'unverified'));
    }
    const output = +ps?.s[out] || 0,
      target = Math.ceil(watts * 1.25);
    if (ps && !output) add(review, 'Confirm PSU output');
    if (output && output < watts) add(critical, 'Power demand exceeds PSU output');
    else if (output && output < target) add(warnings, 'Limited PSU headroom · target ' + target + ' W');
    return { watts, unknown, target, output, critical, warnings, review, info, passed };
  }
  function summary(r) {
    return (
      'Estimated load ' +
      r.watts +
      ' W' +
      (r.unknown ? ' + unknowns' : '') +
      ' · PSU ' +
      (r.output ? r.output + ' W' : '—') +
      ' · 25% margin ' +
      r.target +
      ' W'
    );
  }
  return { cats, schema, defaults, sample, specs, compare, evaluate, summary };
})();
