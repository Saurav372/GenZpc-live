@php
    $builderCategories = array_slice(App\Shop::CATEGORIES, 0, 8);
    $liveRules = App\Shop::rules();
    $defaultRules = json_decode(file_get_contents(resource_path('rules.json')), true);
    $oldRulesRaw = old('rules');
    $initialRules = $oldRulesRaw ? (json_decode($oldRulesRaw, true) ?: $liveRules) : $liveRules;

    $builderParts = [];
    $partsByCategory = array_fill_keys($builderCategories, []);
    foreach ($variants->where('published', true) as $v) {
        if (! in_array($v->category, $builderCategories, true)) {
            continue;
        }
        $meta = json_decode($v->data ?? '{}', true) ?: [];
        $specs = [];
        foreach ($meta['specs'] ?? [] as $k => $val) {
            $specs[str_replace('\\/', '/', (string) $k)] = $val;
        }
        $hidden = ! empty($meta['hiddenFromBuilder'])
            || ($specs['Form factor'] ?? '') === 'External'
            || str_contains((string) ($specs['Type'] ?? ''), 'SO-DIMM')
            || in_array($specs['Socket'] ?? '', ['LGA1150', 'LGA1151'], true);
        if ($hidden) {
            continue;
        }
        $part = [
            'id' => (int) $v->id,
            'sku' => $v->sku,
            'name' => $v->name,
            'brand' => $v->brand,
            'category' => $v->category,
            'price' => (int) $v->price,
            'stock' => max(0, (int) $v->stock - (int) $v->reserved),
            'verified' => $v->spec_verified_at ? 'Verified' : 'Unverified',
            'option' => $meta['option'] ?? '',
            'image' => $meta['image'] ?? '',
            'specs' => $specs,
        ];
        $builderParts[] = $part;
        $partsByCategory[$v->category][] = $part;
    }
    foreach ($builderCategories as $cat) {
        usort($partsByCategory[$cat], fn (array $a, array $b): int => $a['price'] <=> $b['price']);
    }

    // Pick a sensible compatible default 8-part build when old('ids') is empty
    $oldIds = array_values(array_filter(array_map('intval', (array) old('ids', []))));
    $selectedByCat = [];
    if (count($oldIds) === 8) {
        $byId = collect($builderParts)->keyBy('id');
        foreach ($oldIds as $id) {
            if ($found = $byId->get($id)) {
                $selectedByCat[$found['category']] = $found['id'];
            }
        }
    }
    if (count($selectedByCat) !== 8) {
        $pickFirst = fn (string $cat, callable $pred) => collect($partsByCategory[$cat])->first(fn ($p) => $p['stock'] > 0 && $pred($p))
            ?? collect($partsByCategory[$cat])->first($pred)
            ?? ($partsByCategory[$cat][0] ?? null);

        $cpu = $pickFirst('Processors', fn ($p) => ($p['specs']['Socket'] ?? '') === 'AM5')
            ?? $pickFirst('Processors', fn () => true);
        $cpuSock = $cpu['specs']['Socket'] ?? 'AM5';
        $mb = $pickFirst('Motherboards', fn ($p) => ($p['specs']['Socket'] ?? '') === $cpuSock && ($p['specs']['Memory type'] ?? '') === 'DDR5')
            ?? $pickFirst('Motherboards', fn ($p) => ($p['specs']['Socket'] ?? '') === $cpuSock)
            ?? ($partsByCategory['Motherboards'][0] ?? null);
        $memType = $mb['specs']['Memory type'] ?? 'DDR5';
        $mbForm = $mb['specs']['Form factor'] ?? 'ATX';
        $cpuPlugs = (int) ($mb['specs']['CPU power plugs'] ?? 1);
        $mem = $pickFirst('Memory', fn ($p) => ($p['specs']['Type'] ?? '') === $memType && (int) ($p['specs']['Modules'] ?? 1) <= (int) ($mb['specs']['RAM slots'] ?? 4));
        $ssd = $pickFirst('Storage', fn ($p) => str_contains((string) ($p['specs']['Form factor'] ?? ''), 'M.2 2280'));
        $gpu = $pickFirst('Graphics cards', fn ($p) => ($p['specs']['Power connector'] ?? '8-pin') === '8-pin' && (int) ($p['specs']['Length (mm)'] ?? 250) <= 320);
        $cool = $pickFirst('Cooling', fn ($p) => ($p['specs']['Type'] ?? '') === 'Air' && str_contains(strtolower((string) ($p['specs']['Supported sockets'] ?? '')), strtolower($cpuSock)));
        $psu = $pickFirst('Power supplies', fn ($p) => (int) ($p['specs']['Output (W)'] ?? 0) >= 650 && (int) ($p['specs']['CPU power plugs'] ?? 2) >= $cpuPlugs && ($p['specs']['Form factor'] ?? 'ATX') === 'ATX');
        $case = $pickFirst('Cases', fn ($p) => str_contains((string) ($p['specs']['Board formats'] ?? 'ATX'), $mbForm) && (int) ($p['specs']['GPU clearance (mm)'] ?? 350) >= (int) ($gpu['specs']['Length (mm)'] ?? 250) && (int) ($p['specs']['Cooler clearance (mm)'] ?? 165) >= (int) ($cool['specs']['Height (mm)'] ?? 158));

        foreach (['Graphics cards' => $gpu, 'Processors' => $cpu, 'Motherboards' => $mb, 'Memory' => $mem, 'Storage' => $ssd, 'Cooling' => $cool, 'Power supplies' => $psu, 'Cases' => $case] as $cat => $chosen) {
            if ($chosen) {
                $selectedByCat[$cat] = $chosen['id'];
            }
        }
    }

    $isTestedSession = session()->has('tested_rules');
    $ruleRevisions = DB::table('rule_history')->latest('id')->limit(30)->get();
@endphp

<div class="rules-workspace">
<article class="card">
    <div class="card-head rules-head">
        <div>
            <h2>Compatibility rules</h2>
            <p class="hint" id="rules-summary">Visual rules evaluated across all 8 PC builder categories. Edit rules below, test against a sample build, then publish.</p>
        </div>
        <div class="rules-head-actions">
            <button type="button" class="small ghost" id="btn-reset-defaults">Reset defaults</button>
            <span class="count" id="rules-count">{{ count($initialRules) }}</span>
        </div>
    </div>
    <div class="tools rules-tools">
        @include('admin-icon', ['name' => 'search'])
        <input id="rules-search" type="search" placeholder="Search rules by check name, category or attribute" aria-label="Search compatibility rules">
        <select id="rules-severity-filter" aria-label="Filter by severity">
            <option value="">All severities</option>
            <option value="Critical">Critical (blocks build)</option>
            <option value="Warning">Warning (acknowledgement)</option>
            <option value="Information">Information</option>
        </select>
    </div>
    <div class="scroll rules-scroll">
        <table class="records rules-table">
            <thead>
                <tr>
                    <th>Check</th>
                    <th>Rule condition</th>
                    <th>On mismatch</th>
                    <th>Test rig result</th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="rules-tbody"></tbody>
        </table>
        <p class="empty" id="rules-empty" hidden>No matching compatibility rules.</p>
    </div>
</article>

<article class="card">
    <form method="post" action="/admin/rules" id="rules-publish-form" class="rules-publish-form">
        @csrf
        <textarea name="rules" id="rules-json-input" hidden>{{ json_encode($initialRules, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</textarea>

        <div class="card-head rules-head">
            <div>
                <h2>Test PC configuration &amp; publish</h2>
                <p class="hint">Verify your draft rules against a complete 8-component PC before publishing live to the storefront.</p>
            </div>
            <div class="rules-presets">
                <button type="button" class="small ghost" data-preset="AM5">Auto-fill AMD AM5 build</button>
                <button type="button" class="small ghost" data-preset="Intel">Auto-fill Intel build</button>
            </div>
        </div>

        <div class="rig-grid" id="rig-slots">
            @foreach($builderCategories as $index => $category)
                @php($chosenId = $selectedByCat[$category] ?? ($partsByCategory[$category][0]['id'] ?? ''))
                <div class="rig-slot" data-slot-cat="{{ $category }}">
                    <input type="hidden" name="ids[]" value="{{ $chosenId }}" data-slot-input="{{ $category }}">
                    <div class="rig-slot-top">
                        <span class="rig-step">0{{ $index + 1 }} · {{ $category }}</span>
                        <button type="button" class="small ghost" data-pick-cat="{{ $category }}">Change</button>
                    </div>
                    <div class="rig-slot-body" data-pick-cat="{{ $category }}" role="button" tabindex="0" aria-label="Change {{ $category }}">
                        <div class="rig-thumb"><img src="" alt="" hidden></div>
                        <div class="rig-meta">
                            <b class="rig-name">Select component</b>
                            <small class="rig-sub"></small>
                            <small class="rig-specs"></small>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="rig-report" id="rig-report" aria-live="polite"></div>

        <div class="rules-publish-bar">
            <div class="publish-state" id="publish-state" data-server-tested="{{ $isTestedSession ? '1' : '0' }}">
                @if($isTestedSession)
                    <span class="badge green">Tested on server</span>
                    <span>Draft verified. Click <b>Publish tested draft</b> to make these rules live.</span>
                @else
                    <span class="badge blue">Step 1 of 2</span>
                    <span>Click <b>Test draft</b> first to validate this exact ruleset and 8-part build on the server.</span>
                @endif
            </div>
            <div class="publish-buttons">
                <button type="submit" name="action" value="test" class="yellow" id="btn-test-draft">1. Test draft</button>
                <button type="submit" name="action" value="publish" class="ghost-submit" id="btn-publish-draft">2. Publish tested draft</button>
            </div>
        </div>
    </form>
</article>

<article class="card">
    <div class="card-head">
        <div>
            <h2>Published versions</h2>
            <p class="hint">Every published ruleset is archived. You can inspect or restore any earlier version into your draft.</p>
        </div>
        <span class="count">{{ $ruleRevisions->count() }}</span>
    </div>
    <div class="scroll">
        <table class="records">
            <thead>
                <tr>
                    <th>Version</th>
                    <th>Rules</th>
                    <th>Published (UTC)</th>
                    <th>Staff</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($ruleRevisions as $revision)
                    @php($revRules = json_decode($revision->rules, true) ?: [])
                    <tr>
                        <td data-heading="Version">#{{ $revision->id }} @if($loop->first)<span class="badge green">Live</span>@endif</td>
                        <td data-heading="Rules">{{ count($revRules) }} checks</td>
                        <td data-heading="Published (UTC)">{{ $revision->created_at }}</td>
                        <td data-heading="Staff">#{{ $revision->user_id }}</td>
                        <td>
                            <div class="row-actions">
                                <button type="button" class="small ghost" data-view-revision="{{ json_encode(['id' => $revision->id, 'at' => $revision->created_at, 'rules' => $revRules]) }}">@include('admin-icon', ['name' => 'eye', 'size' => 14]) View</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">No published versions yet. Default factory rules are active.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</article>
</div>

{{-- Right Drawer: Add / Edit a single compatibility rule --}}
<x-sheet id="rule-drawer" title="Add compatibility rule" subtitle="Compare specifications between two PC builder component categories.">
    <form id="rule-editor-form" class="rule-editor-inner">
        <input type="hidden" name="edit_index" value="-1">
        <section class="sheet-section">
            <h3>Rule identity</h3>
            <label>Check name
                <input name="rule_name" required maxlength="100" placeholder="e.g. CPU socket, GPU length, Radiator fit" autocomplete="off">
            </label>
        </section>

        <section class="sheet-section">
            <h3>First component</h3>
            <div class="fields">
                <label>Category
                    <select name="rule_left" required>
                        @foreach($builderCategories as $cat)<option value="{{ $cat }}">{{ $cat }}</option>@endforeach
                    </select>
                </label>
                <label>Specification
                    <select name="rule_attr" required></select>
                </label>
            </div>
        </section>

        <section class="sheet-section">
            <h3>Condition &amp; target</h3>
            <label>Required relationship
                <select name="rule_op" required>
                    <option value="=">Equals (=) · both values must match</option>
                    <option value="<=">At most (&lt;=) · first value must be ≤ second value</option>
                    <option value=">=">At least (&gt;=) · first value must be ≥ second value</option>
                    <option value="contains">List includes (contains) · first list includes second value</option>
                </select>
            </label>
            <div class="fields">
                <label>Second category
                    <select name="rule_right" required>
                        @foreach($builderCategories as $cat)<option value="{{ $cat }}">{{ $cat }}</option>@endforeach
                    </select>
                </label>
                <label>Comparison specification
                    <select name="rule_other" required></select>
                </label>
            </div>
        </section>

        <section class="sheet-section">
            <h3>When condition fails</h3>
            <div class="segment-radios">
                <label><input type="radio" name="rule_severity" value="Critical" checked> Critical (blocks build)</label>
                <label><input type="radio" name="rule_severity" value="Warning"> Warning</label>
                <label><input type="radio" name="rule_severity" value="Information"> Information</label>
            </div>
            <label id="rule-cooler-wrap" hidden>Cooler type filter
                <select name="rule_type">
                    <option value="">All coolers (Air &amp; Liquid)</option>
                    <option value="Air">Air coolers only</option>
                    <option value="Liquid">Liquid coolers only</option>
                </select>
            </label>
            <div class="rule-formula-preview" id="rule-formula-preview"></div>
            <p class="notice error" id="rule-editor-error" hidden></p>
        </section>
    </form>
    <x-slot:footer>
        <button type="button" class="ghost" data-close>Cancel</button>
        <button type="submit" form="rule-editor-form" class="yellow">Save rule to draft</button>
    </x-slot:footer>
</x-sheet>

{{-- Modal: Searchable Component Picker for the 8 Test Rig Slots --}}
<x-sheet id="rig-picker-modal" kind="modal" title="Choose component" subtitle="Search by product name, SKU, brand or specification.">
    <div class="picker-controls">
        <div class="picker-search">
            @include('admin-icon', ['name' => 'search'])
            <input type="search" id="rig-picker-search" placeholder="Search by name, SKU, brand or spec (e.g. AM5, DDR5, 850W, 360)..." aria-label="Search components">
        </div>
        <label class="check picker-compat-toggle">
            <input type="checkbox" id="rig-picker-only-compat"> Only compatible with current build
        </label>
    </div>
    <ul class="rig-picker-list" id="rig-picker-list"></ul>
    <p class="empty" id="rig-picker-empty" hidden>No matching components in this category.</p>
</x-sheet>

{{-- Modal: Advanced Raw JSON Editor --}}
<x-sheet id="raw-rules-modal" kind="modal" title="Advanced JSON ruleset" subtitle="Inspect, copy or paste a complete compatibility rules JSON array.">
    <p class="hint" style="margin:0 0 10px">Each rule requires <code>name</code>, <code>left</code>, <code>attr</code>, <code>op</code> (<code>=</code>, <code>&lt;=</code>, <code>&gt;=</code>, <code>contains</code>), <code>right</code>, <code>other</code>, <code>severity</code> (<code>Critical</code>, <code>Warning</code>, <code>Information</code>), and optional <code>type</code> (<code>Air</code> or <code>Liquid</code>).</p>
    <textarea id="raw-rules-textarea" rows="22" spellcheck="false" aria-label="Compatibility rules JSON"></textarea>
    <p class="notice error" id="raw-rules-error" hidden style="margin-top:10px"></p>
    <x-slot:footer>
        <button type="button" class="ghost" data-close>Cancel</button>
        <button type="button" class="yellow" id="btn-apply-raw-rules">Apply JSON to draft</button>
    </x-slot:footer>
</x-sheet>

{{-- Modal: Historical Published Version Viewer --}}
<x-sheet id="rules-modal" kind="modal" title="Rules version" subtitle=" ">
    <div class="scroll" style="max-height:52vh">
        <table class="records rules-table">
            <thead><tr><th>Check</th><th>Condition</th><th>On mismatch</th></tr></thead>
            <tbody id="revision-rules-tbody"></tbody>
        </table>
    </div>
    <details style="margin-top:14px">
        <summary style="cursor:pointer;font-weight:600;font-size:13px">Raw JSON snapshot</summary>
        <textarea id="revision-raw-json" rows="12" readonly spellcheck="false" aria-label="Rules snapshot" style="margin-top:8px"></textarea>
    </details>
    <x-slot:footer>
        <button type="button" class="ghost" data-close>Close</button>
        <button type="button" class="yellow" id="btn-restore-revision">Load into draft</button>
    </x-slot:footer>
</x-sheet>

<script src="/home/compat.js"></script>
<script>
(() => {
    const CATEGORIES = @json($builderCategories);
    const PARTS = @json($builderParts);
    const DEFAULT_RULES = @json($defaultRules);
    let draftRules = @json(array_values($initialRules));
    let serverTested = document.getElementById('publish-state')?.dataset.serverTested === '1';

    // Hydrate illustrative DEMO-* specs when running against the 19-item demo seed
    for (const part of PARTS) {
        part.specs = { ...PC.sample(part), ...PC.specs(part) };
    }
    const partsById = new Map(PARTS.map(p => [Number(p.id), p]));
    const partsByCat = Object.fromEntries(CATEGORIES.map(c => [c, PARTS.filter(p => p.category === c).sort((a, b) => a.price - b.price)]));

    // Build known attribute list per category from PC.schema + actual catalogue specs + default rules
    const attrsByCat = {};
    for (const cat of CATEGORIES) {
        const set = new Set(Object.keys(PC.schema[cat] || {}));
        for (const p of partsByCat[cat] || []) {
            for (const k of Object.keys(p.specs || {})) set.add(k);
        }
        for (const r of [...DEFAULT_RULES, ...draftRules]) {
            if (r.left === cat && r.attr) set.add(r.attr);
            if (r.right === cat && r.other) set.add(r.other);
        }
        attrsByCat[cat] = [...set];
    }

    const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const inr = paise => '₹' + Math.round((Number(paise) || 0) / 100).toLocaleString('en-IN');
    const opExplain = op => ({
        '=': 'Values must match',
        '<=': 'First value ≤ second value',
        '>=': 'First value ≥ second value',
        'contains': 'First list includes second value',
    }[op] || op);
    const sevTone = sev => sev === 'Critical' ? 'red' : (sev === 'Warning' ? 'orange' : 'blue');

    function getSelectedPartsMap() {
        const map = {};
        document.querySelectorAll('[data-slot-input]').forEach(input => {
            const part = partsById.get(Number(input.value));
            if (part) map[input.dataset.slotInput] = part;
        });
        return map;
    }

    function getSelectedPartsList() {
        return Object.values(getSelectedPartsMap());
    }

    function keySpecSummary(p) {
        const s = p.specs || {};
        switch (p.category) {
            case 'Processors': return [s['Socket'], s['Cores'] ? s['Cores'] + 'C' : '', s['Power (W)'] ? s['Power (W)'] + 'W' : ''].filter(Boolean).join(' · ');
            case 'Motherboards': return [s['Socket'], s['Form factor'], s['Memory type'], s['Max speed (MT/s)'] ? s['Max speed (MT/s)'] + ' MT/s' : ''].filter(Boolean).join(' · ');
            case 'Memory': return [s['Type'], s['Capacity (GB)'] ? s['Capacity (GB)'] + ' GB' : '', s['Modules'] ? s['Modules'] + 'x' : '', s['Speed (MT/s)'] ? s['Speed (MT/s)'] + ' MT/s' : ''].filter(Boolean).join(' · ');
            case 'Storage': return [s['Form factor'], s['Interface'], s['Capacity (GB)'] ? (s['Capacity (GB)'] >= 1000 && s['Capacity (GB)'] % 1000 === 0 ? (s['Capacity (GB)'] / 1000) + ' TB' : s['Capacity (GB)'] + ' GB') : ''].filter(Boolean).join(' · ');
            case 'Graphics cards': return [s['Length (mm)'] ? s['Length (mm)'] + 'mm' : '', s['Power connector'], s['Power (W)'] ? s['Power (W)'] + 'W' : '', s['Recommended PSU (W)'] ? 'Rec ' + s['Recommended PSU (W)'] + 'W' : ''].filter(Boolean).join(' · ');
            case 'Cooling': return [s['Type'], s['Type'] === 'Liquid' ? (s['Radiator (mm)'] ? s['Radiator (mm)'] + 'mm rad' : '') : (s['Height (mm)'] ? s['Height (mm)'] + 'mm tall' : ''), s['Cooling capacity (W)'] ? s['Cooling capacity (W)'] + 'W' : ''].filter(Boolean).join(' · ');
            case 'Power supplies': return [s['Output (W)'] ? s['Output (W)'] + 'W' : '', s['Form factor'], s['GPU connectors']?.includes('12V-2x6') ? 'ATX 3.x 12V-2x6' : '8-pin PCIe'].filter(Boolean).join(' · ');
            case 'Cases': return [s['Form factor'], s['GPU clearance (mm)'] ? 'GPU ≤' + s['GPU clearance (mm)'] + 'mm' : '', s['Cooler clearance (mm)'] ? 'Cooler ≤' + s['Cooler clearance (mm)'] + 'mm' : ''].filter(Boolean).join(' · ');
            default: return p.option || '';
        }
    }

    function markDirty() {
        serverTested = false;
        const box = document.getElementById('publish-state');
        if (box) {
            box.innerHTML = '<span class="badge orange">Untested changes</span><span>Click <b>1. Test draft</b> to verify your updated rules or sample build before publishing.</span>';
        }
    }

    function syncRulesInput() {
        const clean = draftRules.map(r => {
            const obj = {
                name: r.name,
                left: r.left,
                attr: r.attr,
                op: r.op,
                right: r.right,
                other: r.other,
                severity: r.severity,
            };
            if (r.type === 'Air' || r.type === 'Liquid') obj.type = r.type;
            return obj;
        });
        document.getElementById('rules-json-input').value = JSON.stringify(clean, null, 2);
    }

    function evaluateSingleRuleOnRig(rule, selectedMap) {
        const leftPart = selectedMap[rule.left];
        const rightPart = selectedMap[rule.right];
        if (!leftPart || !rightPart) {
            return { badge: 'orange', label: 'Missing part', detail: '' };
        }
        const coolPart = selectedMap['Cooling'];
        if (rule.type && coolPart && coolPart.specs?.Type && coolPart.specs.Type !== rule.type) {
            return { badge: 'muted', label: rule.type + ' only', detail: 'Skipped (' + coolPart.specs.Type + ' cooler selected)' };
        }
        if (rule.name === 'GPU connector' && String(rightPart.specs?.[rule.other] || '').toLowerCase() === 'slot only') {
            return { badge: 'green', label: 'Passed', detail: 'Slot-powered GPU' };
        }
        const lv = leftPart.specs?.[rule.attr];
        const rv = rightPart.specs?.[rule.other];
        const outcome = PC.compare(rule, leftPart, rightPart);
        const pairText = [lv ?? '—', rv ?? '—'].map(v => Array.isArray(v) ? v.join(', ') : String(v)).join(' ' + rule.op + ' ');
        if (outcome === 'Compatible') {
            return { badge: 'green', label: 'Passed', detail: pairText };
        }
        if (outcome === 'Needs manual review') {
            return { badge: 'blue', label: 'Manual review', detail: pairText };
        }
        return { badge: sevTone(outcome), label: outcome === 'Critical' ? 'Blocked' : outcome, detail: pairText };
    }

    function renderRulesTable() {
        const tbody = document.getElementById('rules-tbody');
        const term = document.getElementById('rules-search').value.trim().toLowerCase();
        const sevFilter = document.getElementById('rules-severity-filter').value;
        const selectedMap = getSelectedPartsMap();

        const critCount = draftRules.filter(r => r.severity === 'Critical').length;
        const warnCount = draftRules.filter(r => r.severity === 'Warning').length;
        const infoCount = draftRules.filter(r => r.severity === 'Information').length;
        document.getElementById('rules-count').textContent = String(draftRules.length);
        document.getElementById('rules-summary').textContent =
            `${draftRules.length} active checks in draft · ${critCount} critical · ${warnCount} warning` + (infoCount ? ` · ${infoCount} info` : '');

        let visible = 0;
        tbody.innerHTML = draftRules.map((rule, idx) => {
            const hay = `${rule.name} ${rule.left} ${rule.attr} ${rule.op} ${rule.right} ${rule.other} ${rule.severity} ${rule.type || ''}`;
            const matchesTerm = !term || (window.GenZSearch ? window.GenZSearch.matchText(hay, term) : hay.toLowerCase().includes(term));
            const hidden = !matchesTerm || (sevFilter && rule.severity !== sevFilter);
            if (!hidden) visible++;
            const check = evaluateSingleRuleOnRig(rule, selectedMap);
            return `<tr ${hidden ? 'hidden' : ''}>
                <td data-heading="Check">
                    <div class="rule-title">
                        <b>${esc(rule.name)}</b>
                        ${rule.type ? `<span class="rule-scope">${esc(rule.type)} cooler</span>` : ''}
                    </div>
                </td>
                <td data-heading="Rule condition">
                    <div class="rule-condition">
                        <span class="rule-chip"><b>${esc(rule.left)}</b> · ${esc(rule.attr)}</span>
                        <code class="rule-op">${esc(rule.op)}</code>
                        <span class="rule-chip"><b>${esc(rule.right)}</b> · ${esc(rule.other)}</span>
                    </div>
                    <small class="rule-explain">${esc(opExplain(rule.op))}</small>
                </td>
                <td data-heading="On mismatch"><span class="badge ${sevTone(rule.severity)}">${esc(rule.severity)}</span></td>
                <td data-heading="Test rig result">
                    <div class="rule-live">
                        <span class="badge ${check.badge}">${esc(check.label)}</span>
                        ${check.detail ? `<small title="${esc(check.detail)}">${esc(check.detail)}</small>` : ''}
                    </div>
                </td>
                <td>
                    <div class="row-actions">
                        <button type="button" class="small ghost" data-edit-rule="${idx}">Edit</button>
                        <button type="button" class="small ghost rule-del" data-delete-rule="${idx}" aria-label="Remove ${esc(rule.name)}">Remove</button>
                    </div>
                </td>
            </tr>`;
        }).join('');

        document.getElementById('rules-empty').hidden = visible > 0;
    }

    function renderRigSlotsAndReport() {
        const selectedMap = getSelectedPartsMap();
        document.querySelectorAll('.rig-slot').forEach(slot => {
            const cat = slot.dataset.slotCat;
            const p = selectedMap[cat];
            const img = slot.querySelector('.rig-thumb img');
            const nameEl = slot.querySelector('.rig-name');
            const subEl = slot.querySelector('.rig-sub');
            const specsEl = slot.querySelector('.rig-specs');
            if (!p) {
                img.hidden = true;
                nameEl.textContent = 'No component selected';
                subEl.textContent = 'Click to choose';
                specsEl.textContent = '';
                return;
            }
            if (p.image) {
                img.src = p.image;
                img.alt = p.name;
                img.hidden = false;
            } else {
                img.hidden = true;
            }
            nameEl.textContent = p.name;
            subEl.textContent = `${p.sku} · ${inr(p.price)} · ${p.stock > 0 ? p.stock + ' in stock' : 'Out of stock'}`;
            specsEl.textContent = keySpecSummary(p);
        });

        const list = getSelectedPartsList();
        const report = PC.evaluate(list, draftRules, true);
        const totalInr = inr(list.reduce((sum, p) => sum + (p.price || 0), 0));
        const statusTone = report.critical.length ? 'red' : (report.warnings.length ? 'orange' : 'green');
        const statusText = report.critical.length
            ? `Blocked · ${report.critical.length} critical conflict${report.critical.length === 1 ? '' : 's'}`
            : (report.warnings.length ? `Compatible with ${report.warnings.length} warning${report.warnings.length === 1 ? '' : 's'}` : 'Compatible · All critical checks passed');

        const groupHtml = (items, label, cls) => items.length
            ? `<div class="rig-findings ${cls}"><b>${esc(label)} (${items.length})</b><ul>${items.map(x => `<li>${esc(x)}</li>`).join('')}</ul></div>`
            : '';

        document.getElementById('rig-report').innerHTML = `
            <div class="rig-report-head">
                <div>
                    <span class="badge ${statusTone}">${esc(statusText)}</span>
                    <b class="rig-power">${esc(PC.summary(report))}</b>
                </div>
                <span class="rig-total">Sample total <b>${esc(totalInr)}</b></span>
            </div>
            ${groupHtml(report.critical, 'Critical conflicts — blocks quote & order', 'is-crit')}
            ${groupHtml(report.warnings, 'Warnings — requires customer acknowledgement', 'is-warn')}
            ${report.passed.length ? `<div class="rig-passed"><b>${report.passed.length} checks passed:</b> ${esc(report.passed.join(' · '))}</div>` : ''}
        `;
    }

    function refreshAll() {
        syncRulesInput();
        renderRigSlotsAndReport();
        renderRulesTable();
    }

    // Preset auto-fill for AMD AM5 or Intel builds
    function applyPreset(platform) {
        const pick = (cat, fn) => (partsByCat[cat] || []).find(p => p.stock > 0 && fn(p)) || (partsByCat[cat] || []).find(fn) || (partsByCat[cat] || [])[0];
        const wantSockets = platform === 'AM5' ? ['AM5', 'AM4'] : ['LGA1851', 'LGA1700', 'LGA1200'];
        let cpu = null;
        for (const s of wantSockets) {
            cpu = (partsByCat['Processors'] || []).find(p => p.stock > 0 && p.specs?.Socket === s) || (partsByCat['Processors'] || []).find(p => p.specs?.Socket === s);
            if (cpu) break;
        }
        cpu = cpu || (partsByCat['Processors'] || [])[0];
        const sock = cpu?.specs?.Socket || 'AM5';
        const mb = pick('Motherboards', p => p.specs?.Socket === sock && p.specs?.['Memory type'] === 'DDR5')
            || pick('Motherboards', p => p.specs?.Socket === sock);
        const memType = mb?.specs?.['Memory type'] || 'DDR5';
        const mbForm = mb?.specs?.['Form factor'] || 'ATX';
        const maxSpd = Number(mb?.specs?.['Max speed (MT/s)']) || 99999;
        const cpuPlugs = Number(mb?.specs?.['CPU power plugs']) || 1;
        const mem = pick('Memory', p => p.specs?.Type === memType && (Number(p.specs?.['Speed (MT/s)']) || 0) <= maxSpd && (Number(p.specs?.Modules) || 1) <= (Number(mb?.specs?.['RAM slots']) || 4))
            || pick('Memory', p => p.specs?.Type === memType);
        const ssd = pick('Storage', p => String(p.specs?.['Form factor'] || '').includes('M.2 2280'));
        const gpu = pick('Graphics cards', p => (Number(p.specs?.['Recommended PSU (W)']) || 550) <= 750 && (Number(p.specs?.['Length (mm)']) || 250) <= 320);
        const need12v = gpu?.specs?.['Power connector'] === '12V-2x6' || gpu?.specs?.['Power connector'] === '12VHPWR';
        const minWatts = Math.max(650, Number(gpu?.specs?.['Recommended PSU (W)']) || 650);
        const psu = pick('Power supplies', p =>
            (Number(p.specs?.['Output (W)']) || 0) >= minWatts
            && (Number(p.specs?.['CPU power plugs']) || 1) >= cpuPlugs
            && p.specs?.['Form factor'] === 'ATX'
            && (!need12v || String(p.specs?.['GPU connectors'] || '').toLowerCase().includes('12v'))
        );
        const targetW = Number(cpu?.specs?.['Cooling target (W)']) || 65;
        const cool = pick('Cooling', p =>
            p.specs?.Type === 'Air'
            && String(p.specs?.['Supported sockets'] || '').toLowerCase().includes(sock.toLowerCase())
            && (Number(p.specs?.['Cooling capacity (W)']) || 200) >= targetW
        ) || pick('Cooling', p => String(p.specs?.['Supported sockets'] || '').toLowerCase().includes(sock.toLowerCase()));
        const gpuLen = Number(gpu?.specs?.['Length (mm)']) || 250;
        const coolH = Number(cool?.specs?.['Height (mm)']) || 158;
        const box = pick('Cases', p =>
            String(p.specs?.['Board formats'] || '').split(/[,;|]/).map(s => s.trim()).includes(mbForm)
            && (Number(p.specs?.['GPU clearance (mm)']) || 350) >= gpuLen
            && (cool?.specs?.Type === 'Liquid'
                ? String(p.specs?.['Radiators (mm)'] || '').includes(String(cool?.specs?.['Radiator (mm)'] || '240'))
                : (Number(p.specs?.['Cooler clearance (mm)']) || 165) >= coolH)
            && (Number(p.specs?.['PSU clearance (mm)']) || 180) >= (Number(psu?.specs?.['Length (mm)']) || 150)
        );

        const picks = {
            'Processors': cpu,
            'Motherboards': mb,
            'Memory': mem,
            'Storage': ssd,
            'Graphics cards': gpu,
            'Cooling': cool,
            'Power supplies': psu,
            'Cases': box,
        };
        for (const [cat, item] of Object.entries(picks)) {
            const input = document.querySelector(`[data-slot-input="${cat}"]`);
            if (input && item) input.value = String(item.id);
        }
        markDirty();
        refreshAll();
    }

    // Rule Drawer logic
    const ruleDrawer = document.getElementById('rule-drawer');
    const ruleForm = document.getElementById('rule-editor-form');

    function populateAttrSelect(selectEl, category, selectedValue = '') {
        const list = [...new Set([...(attrsByCat[category] || []), ...(selectedValue ? [selectedValue] : [])])];
        selectEl.innerHTML = list.map(a => `<option value="${esc(a)}" ${a === selectedValue ? 'selected' : ''}>${esc(a)}</option>`).join('');
    }

    function updateDrawerCoolerVisibilityAndPreview() {
        const leftCat = ruleForm.elements.rule_left.value;
        const rightCat = ruleForm.elements.rule_right.value;
        const coolerWrap = document.getElementById('rule-cooler-wrap');
        const involvesCooling = leftCat === 'Cooling' || rightCat === 'Cooling';
        coolerWrap.hidden = !involvesCooling;
        if (!involvesCooling) ruleForm.elements.rule_type.value = '';

        const t = ruleForm.elements.rule_type.value;
        document.getElementById('rule-formula-preview').innerHTML =
            `<small>Rule preview</small><div><b>${esc(leftCat)}</b> · ${esc(ruleForm.elements.rule_attr.value)} <code>${esc(ruleForm.elements.rule_op.value)}</code> <b>${esc(rightCat)}</b> · ${esc(ruleForm.elements.rule_other.value)}${t ? ` <span class="rule-scope">${esc(t)} cooler</span>` : ''}</div>`;
    }

    function openRuleDrawer(index = -1) {
        const isEdit = index >= 0 && draftRules[index];
        const rule = isEdit ? draftRules[index] : {
            name: '',
            left: 'Processors',
            attr: 'Socket',
            op: '=',
            right: 'Motherboards',
            other: 'Socket',
            severity: 'Critical',
            type: '',
        };
        ruleDrawer.querySelector('.sheet-head h2').textContent = isEdit ? `Edit rule · ${rule.name}` : 'Add compatibility rule';
        ruleForm.elements.edit_index.value = String(index);
        ruleForm.elements.rule_name.value = rule.name;
        ruleForm.elements.rule_left.value = rule.left;
        populateAttrSelect(ruleForm.elements.rule_attr, rule.left, rule.attr);
        ruleForm.elements.rule_op.value = rule.op;
        ruleForm.elements.rule_right.value = rule.right;
        populateAttrSelect(ruleForm.elements.rule_other, rule.right, rule.other);
        ruleForm.querySelectorAll('[name="rule_severity"]').forEach(r => { r.checked = r.value === rule.severity; });
        ruleForm.elements.rule_type.value = rule.type || '';
        document.getElementById('rule-editor-error').hidden = true;
        updateDrawerCoolerVisibilityAndPreview();
        if (!ruleDrawer.open) ruleDrawer.showModal();
        ruleForm.elements.rule_name.focus();
    }

    ruleForm.elements.rule_left.addEventListener('change', () => {
        populateAttrSelect(ruleForm.elements.rule_attr, ruleForm.elements.rule_left.value);
        updateDrawerCoolerVisibilityAndPreview();
    });
    ruleForm.elements.rule_right.addEventListener('change', () => {
        populateAttrSelect(ruleForm.elements.rule_other, ruleForm.elements.rule_right.value);
        updateDrawerCoolerVisibilityAndPreview();
    });
    ['rule_attr', 'rule_op', 'rule_other', 'rule_type'].forEach(name => {
        ruleForm.elements[name].addEventListener('change', updateDrawerCoolerVisibilityAndPreview);
    });

    ruleForm.addEventListener('submit', e => {
        e.preventDefault();
        const errEl = document.getElementById('rule-editor-error');
        const idx = Number(ruleForm.elements.edit_index.value);
        const name = ruleForm.elements.rule_name.value.trim();
        if (!name) {
            errEl.textContent = 'Enter a unique check name.';
            errEl.hidden = false;
            return;
        }
        const dup = draftRules.some((r, i) => i !== idx && r.name.toLowerCase() === name.toLowerCase());
        if (dup) {
            errEl.textContent = 'Another rule already uses this name. Choose a distinct check name.';
            errEl.hidden = false;
            return;
        }
        const severity = ruleForm.querySelector('[name="rule_severity"]:checked')?.value || 'Critical';
        const next = {
            name,
            left: ruleForm.elements.rule_left.value,
            attr: ruleForm.elements.rule_attr.value,
            op: ruleForm.elements.rule_op.value,
            right: ruleForm.elements.rule_right.value,
            other: ruleForm.elements.rule_other.value,
            severity,
        };
        const ctype = ruleForm.elements.rule_type.value;
        if ((next.left === 'Cooling' || next.right === 'Cooling') && (ctype === 'Air' || ctype === 'Liquid')) {
            next.type = ctype;
        }
        if (idx >= 0 && draftRules[idx]) draftRules[idx] = next;
        else draftRules.push(next);

        ruleDrawer.close();
        markDirty();
        refreshAll();
    });

    // Component Picker Modal logic
    const pickerModal = document.getElementById('rig-picker-modal');
    const pickerSearch = document.getElementById('rig-picker-search');
    const pickerOnlyCompat = document.getElementById('rig-picker-only-compat');
    const pickerList = document.getElementById('rig-picker-list');
    let activePickerCat = 'Processors';

    function renderPickerItems() {
        const baseList = partsByCat[activePickerCat] || [];
        const term = pickerSearch.value.trim();
        const list = term && window.GenZSearch ? window.GenZSearch.search(baseList, term) : baseList;
        const onlyCompat = pickerOnlyCompat.checked;
        const selectedMap = getSelectedPartsMap();
        const currentId = selectedMap[activePickerCat]?.id;
        const others = Object.entries(selectedMap).filter(([c]) => c !== activePickerCat).map(([, p]) => p);
        const baseEval = PC.evaluate(others, draftRules, false);
        const baselineIssues = new Set([...baseEval.critical, ...baseEval.warnings]);

        const matches = [];
        for (const p of list) {
            if (term && !window.GenZSearch) {
                const specBlob = Object.values(p.specs || {}).join(' ');
                const hay = `${p.name} ${p.sku} ${p.brand} ${p.option} ${specBlob}`.toLowerCase();
                if (!hay.includes(term.toLowerCase())) continue;
            }

            const trial = PC.evaluate([...others, p], draftRules, false);
            const newCrit = trial.critical.filter(x => !baselineIssues.has(x));
            const newWarn = trial.warnings.filter(x => !baselineIssues.has(x));
            if (onlyCompat && newCrit.length) continue;
            matches.push({ p, newCrit, newWarn, chosen: p.id === currentId });
        }

        const shown = matches.slice(0, 80);
        pickerList.innerHTML = shown.map(({ p, newCrit, newWarn, chosen }) => {
            const nm = term && window.GenZSearch ? window.GenZSearch.highlight(esc(p.name), term) : esc(p.name);
            const sub = `${p.brand} · ${p.sku} · ${keySpecSummary(p)}`;
            const subHtml = term && window.GenZSearch ? window.GenZSearch.highlight(esc(sub), term) : esc(sub);
            return `
            <li class="${chosen ? 'is-chosen' : ''}">
                <div class="draft-thumb">${p.image ? `<img src="${esc(p.image)}" loading="lazy" alt="">` : ''}</div>
                <div class="picker-info">
                    <b>${nm}</b>
                    <small>${subHtml}</small>
                    ${newCrit.length ? `<small class="picker-conflict bad">Conflict: ${esc(newCrit.join(' · '))}</small>` : (newWarn.length ? `<small class="picker-conflict warn">Warning: ${esc(newWarn.join(' · '))}</small>` : '<small class="picker-conflict ok">Compatible with selected parts</small>')}
                </div>
                <div class="draft-price">
                    <span>${esc(inr(p.price))}</span>
                    <small class="${p.stock > 0 ? '' : 'bad'}">${p.stock > 0 ? p.stock + ' available' : 'Out of stock'}</small>
                </div>
                <button type="button" class="small ${chosen ? 'ghost' : 'yellow'}" data-choose-part="${p.id}">${chosen ? 'Selected' : 'Select'}</button>
            </li>
        `;}).join('') + (matches.length > 80 ? `<li class="more">Showing 80 of ${matches.length} matches — refine your search above to narrow down.</li>` : '');

        document.getElementById('rig-picker-empty').hidden = matches.length > 0;
    }

    function openPartPicker(category) {
        activePickerCat = category;
        const count = (partsByCat[category] || []).length;
        pickerModal.querySelector('.sheet-head h2').textContent = `Select ${category}`;
        pickerModal.querySelector('[data-text="subtitle"]').textContent = `${count} builder-eligible components · sorted by price low to high`;
        pickerSearch.value = '';
        renderPickerItems();
        if (!pickerModal.open) pickerModal.showModal();
        pickerSearch.focus();
    }

    pickerSearch.addEventListener('input', renderPickerItems);
    pickerOnlyCompat.addEventListener('change', renderPickerItems);

    // Advanced Raw JSON Modal
    const rawModal = document.getElementById('raw-rules-modal');
    const rawTextarea = document.getElementById('raw-rules-textarea');
    const rawError = document.getElementById('raw-rules-error');

    function openRawJsonModal() {
        syncRulesInput();
        rawTextarea.value = document.getElementById('rules-json-input').value;
        rawError.hidden = true;
        if (!rawModal.open) rawModal.showModal();
        rawTextarea.focus();
    }

    document.getElementById('btn-apply-raw-rules').addEventListener('click', () => {
        try {
            const parsed = JSON.parse(rawTextarea.value);
            if (!Array.isArray(parsed) || !parsed.length) throw new Error('Provide a non-empty JSON array of rule objects.');
            const names = new Set();
            for (const r of parsed) {
                if (!r || typeof r !== 'object' || !r.name || !r.left || !r.attr || !r.op || !r.right || !r.other || !r.severity) {
                    throw new Error('Each rule must include name, left, attr, op, right, other and severity.');
                }
                if (!['=', '<=', '>=', 'contains'].includes(r.op)) throw new Error(`Invalid operator "${r.op}" in "${r.name}".`);
                if (!['Critical', 'Warning', 'Information'].includes(r.severity)) throw new Error(`Invalid severity "${r.severity}" in "${r.name}".`);
                const low = String(r.name).toLowerCase();
                if (names.has(low)) throw new Error(`Duplicate rule name "${r.name}".`);
                names.add(low);
            }
            draftRules = parsed;
            for (const r of draftRules) {
                if (attrsByCat[r.left] && !attrsByCat[r.left].includes(r.attr)) attrsByCat[r.left].push(r.attr);
                if (attrsByCat[r.right] && !attrsByCat[r.right].includes(r.other)) attrsByCat[r.right].push(r.other);
            }
            rawModal.close();
            markDirty();
            refreshAll();
        } catch (err) {
            rawError.textContent = err.message || 'Invalid JSON syntax.';
            rawError.hidden = false;
        }
    });

    // Historical Revision Viewer & Restore
    const revModal = document.getElementById('rules-modal');
    let viewedRevisionRules = null;

    function openRevisionModal(payload) {
        viewedRevisionRules = payload.rules || [];
        revModal.querySelector('.sheet-head h2').textContent = `Rules version #${payload.id}`;
        revModal.querySelector('[data-text="subtitle"]').textContent = `Published ${payload.at} UTC · ${viewedRevisionRules.length} rules`;
        document.getElementById('revision-raw-json').value = JSON.stringify(viewedRevisionRules, null, 2);
        document.getElementById('revision-rules-tbody').innerHTML = viewedRevisionRules.map(r => `
            <tr>
                <td data-heading="Check"><b>${esc(r.name)}</b> ${r.type ? `<span class="rule-scope">${esc(r.type)}</span>` : ''}</td>
                <td data-heading="Condition"><span class="rule-chip"><b>${esc(r.left)}</b> · ${esc(r.attr)}</span> <code class="rule-op">${esc(r.op)}</code> <span class="rule-chip"><b>${esc(r.right)}</b> · ${esc(r.other)}</span></td>
                <td data-heading="On mismatch"><span class="badge ${sevTone(r.severity)}">${esc(r.severity)}</span></td>
            </tr>
        `).join('');
        if (!revModal.open) revModal.showModal();
    }

    document.getElementById('btn-restore-revision').addEventListener('click', () => {
        if (Array.isArray(viewedRevisionRules) && viewedRevisionRules.length) {
            draftRules = structuredClone(viewedRevisionRules);
            revModal.close();
            markDirty();
            refreshAll();
        }
    });

    // Delegated UI events
    document.getElementById('btn-add-rule')?.addEventListener('click', () => openRuleDrawer(-1));
    document.getElementById('btn-open-raw-rules')?.addEventListener('click', openRawJsonModal);
    document.getElementById('btn-reset-defaults').addEventListener('click', () => {
        draftRules = structuredClone(DEFAULT_RULES);
        markDirty();
        refreshAll();
    });
    document.getElementById('rules-search').addEventListener('input', renderRulesTable);
    document.getElementById('rules-severity-filter').addEventListener('change', renderRulesTable);

    document.addEventListener('click', e => {
        const editBtn = e.target.closest('[data-edit-rule]');
        if (editBtn) { openRuleDrawer(Number(editBtn.dataset.editRule)); return; }

        const delBtn = e.target.closest('[data-delete-rule]');
        if (delBtn) {
            const idx = Number(delBtn.dataset.deleteRule);
            if (draftRules.length <= 1) return;
            draftRules.splice(idx, 1);
            markDirty();
            refreshAll();
            return;
        }

        const pickTrigger = e.target.closest('[data-pick-cat]');
        if (pickTrigger) { openPartPicker(pickTrigger.dataset.pickCat); return; }

        const chooseBtn = e.target.closest('[data-choose-part]');
        if (chooseBtn) {
            const input = document.querySelector(`[data-slot-input="${activePickerCat}"]`);
            if (input) input.value = chooseBtn.dataset.choosePart;
            pickerModal.close();
            markDirty();
            refreshAll();
            return;
        }

        const presetBtn = e.target.closest('[data-preset]');
        if (presetBtn) { applyPreset(presetBtn.dataset.preset); return; }

        const revBtn = e.target.closest('[data-view-revision]');
        if (revBtn) { openRevisionModal(JSON.parse(revBtn.dataset.viewRevision)); }
    });

    document.querySelectorAll('.rig-slot-body[data-pick-cat]').forEach(el => {
        el.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                openPartPicker(el.dataset.pickCat);
            }
        });
    });

    refreshAll();
})();
</script>
