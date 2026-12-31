(() => {
    const cats = [
            'Processors',
            'Motherboards',
            'Memory',
            'Storage',
            'Graphics cards',
            'Cooling',
            'Power supplies',
            'Cases',
        ],
        labels = ['CPU', 'Board', 'RAM', 'SSD', 'GPU', 'Cooler', 'PSU', 'Case'];
    const uuid = () => crypto.randomUUID(),
        action = (name, label, id = '', extra = '') =>
            '<button type="button" data-do="' +
            name +
            '" data-id="' +
            esc(id) +
            '" ' +
            extra +
            '>' +
            label +
            '</button>',
        yellow = 'class="accent"';
    let state = { cart: [], wish: [], rigs: [], records: [], version: 0 },
        saved = [],
        parts = cats.map(() => null),
        slot = 0,
        lastPaintedSlot = 0,
        builderQuery = '',
        view = 'cart',
        scene,
        prior = null,
        busy = false,
        ready = demo;
    const go = (route) => document.dispatchEvent(new CustomEvent('shop-route', { detail: route }));
    const total = (list) => list.reduce((v, p) => v + (p?.price || 0), 0),
        ids = () => parts.filter(Boolean).map((p) => p.id);
    const thumb = (p) => '<img loading="lazy" src="' + esc(p.image) + '" alt="' + esc(p.name) + '">';
    const info = (p, highlightQuery = '') =>
        '<div class="info"><b>' +
        (highlightQuery && window.GenZSearch ? window.GenZSearch.highlight(esc(p.name), highlightQuery) : esc(p.name)) +
        '</b><small>' +
        esc(p.brand) +
        ' · ' +
        (highlightQuery && window.GenZSearch ? window.GenZSearch.highlight(esc(p.option), highlightQuery) : esc(p.option)) +
        '</small><small>' +
        esc(p.label) +
        '</small></div>';
    async function api(path, body) {
        const response = await fetch('/' + path, {
            method: body ? 'POST' : 'GET',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': $('meta[name=csrf-token]').content,
            },
            body: body ? JSON.stringify(body) : undefined,
        });
        if (!response.ok)
            throw Error(
                {
                    401: 'Sign in to continue.',
                    404: 'This link is unavailable or expired.',
                    409: 'Stock, price or status changed. Review your selection.',
                    422: 'Check the selected parts and compatibility.',
                }[response.status] || 'Unable to save. Try again.',
            );
        return response.json();
    }
    function local(mode, record) {
        return new Promise((resolve, reject) => {
            const req = indexedDB.open('genzpc-builds', 1);
            req.onupgradeneeded = () => req.result.createObjectStore('builds', { keyPath: 'reference' });
            req.onerror = () => reject(Error('Device storage unavailable.'));
            req.onsuccess = () => {
                const db = req.result,
                    tx = db.transaction('builds', 'readwrite'),
                    store = tx.objectStore('builds');
                if (mode === 'save') store.put(record);
                if (mode === 'delete') store.delete(record);
                const all = store.getAll();
                tx.oncomplete = () => {
                    saved = all.result;
                    db.close();
                    resolve();
                };
                tx.onabort = () => reject(Error('Could not access saved builds.'));
            };
        });
    }
    let acknowledged='';
    const warningKey=(r)=>JSON.stringify([ids(),r.warnings]);
    function validate(list){
        return [...builderLink.check(list).critical,...list.filter(p=>p&&!p.purchasable).map(p=>p.name+' is unavailable')];
    }
    document.addEventListener('builder-rules',()=>{acknowledged='';paint()});
    function nav() {
        const cartCount = state.cart.reduce((a, x) => a + x.qty, 0) + state.rigs.length + (state.bundles||[]).reduce((a,b)=>a+b.qty,0);
        const wishCount = state.wish.length;
        const bagActive = $('#view-bag')?.classList.contains('active');
        const accountLabel = state.account ? 'Account' : 'Sign in';

        document.querySelectorAll('.top-nav [data-do], #mobileDrawer [data-do]').forEach((el) => {
            const k = el.dataset.do;
            const inDrawer = el.closest('#mobileDrawer') !== null;
            const arrow = inDrawer ? ' <span>&#8599;</span>' : '';
            const labelSpan = el.querySelector('.nav-util-label');
            if (k === 'cart') {
                if (labelSpan) labelSpan.textContent = 'CART (' + cartCount + ')';
                else el.innerHTML = 'CART (' + cartCount + ')' + arrow;
                const badge = el.querySelector('.nav-cart-badge');
                if (badge) {
                    badge.textContent = String(cartCount);
                    badge.hidden = cartCount < 1;
                }
            }
            if (k === 'wish') el.innerHTML = (inDrawer ? 'WISHLIST · ' : 'WISHLIST (') + wishCount + (inDrawer ? '' : ')') + arrow;
            if (k === 'saved') el.innerHTML = (inDrawer ? 'SAVED BUILDS' : 'SAVED') + arrow;
            if (k === 'account') {
                if (labelSpan) labelSpan.textContent = accountLabel.toUpperCase();
                else el.innerHTML = accountLabel.toUpperCase() + arrow;
            }
            el.classList.toggle('active', Boolean(bagActive && view === k));
        });

        document
            .querySelectorAll('.shopNav')
            .forEach(
                (el) =>
                    (el.innerHTML =
                        action('cart', 'Cart · ' + cartCount, '', view === 'cart' ? yellow : '') +
                        action('wish', 'Wishlist · ' + wishCount, '', view === 'wish' ? yellow : '') +
                        action('saved', 'Saved', '', view === 'saved' ? yellow : '') +
                        action('builder', 'Builder') +
                        action('catalog', 'Catalog')),
            );
        buys();
    }
    function buys() {
        document.querySelectorAll('.buy').forEach((el) => {
            const p = find(el.dataset.buy);
            if (!p) return;
            const wished = state.wish.includes(p.id);
            el.innerHTML =
                action(
                    'add',
                    p.purchasable ? 'Add to cart' : 'Sold out',
                    p.id,
                    p.purchasable ? '' : 'disabled',
                ) +
                action(
                    'heart',
                    wished ? '♥' : '♡',
                    p.id,
                    'aria-label="Toggle wishlist" aria-pressed="' + wished + '"',
                );
        });
    }
    new MutationObserver(buysIfNeeded).observe($('#cards'), { childList: true });
    new MutationObserver(buysIfNeeded).observe($('#content'), { childList: true });
    function buysIfNeeded() {
        buys();
    }
    // Load the isolated renderer only when the builder is visible.
    const studioURL = new URL('studio/index.js', (document.currentScript || document.querySelector('script[src*="/home/build.js"]')).src);
    let studioLoader;
    function loadStudio() {
        return studioLoader ??= new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = studioURL;
            script.onload = () => resolve(window.GenZPCStudio);
            script.onerror = reject;
            document.head.append(script);
        }).catch(error => { studioLoader = null; throw error; });
    }

    async function inspectBuild(event) {
        const button = event.currentTarget;
        try {
            const studio = await loadStudio();
            if (button.isConnected) studio.open(parts);
        } catch {
            button.textContent = 'Retry 3D preview';
        }
    }

    function paint() {
        if (!$('#view-builder').classList.contains('active')) return;
        if (!scene) {
            const host = $('#machine');
            const fallback = () => {
                scene = () => {
                    host.innerHTML = '<p>3D unavailable. You can continue selecting parts.</p>' +
                        parts.filter(Boolean).map(p => thumb(p)).join('');
                };
                scene();
            };
            host.textContent = 'Loading 3D…';
            const loading = scene = () => {};
            loadStudio().then(studio => {
                if (scene !== loading) return;
                scene = studio.mount(host, fallback);
                scene(parts);
            }).catch(() => { if (scene === loading) fallback(); });
        }
        scene(parts);
        $('#installed').textContent = ids().length + ' / 8 SELECTED';
        $('#total').textContent = money(total(parts));
        $('#slots').innerHTML = labels
            .map((name, i) =>
                action(
                    'slot',
                    '<small>0' + (i + 1) + (parts[i] ? ' ✓' : '') + '</small>' + name,
                    i,
                    'aria-current="' + (i === slot) + '" class="' + (parts[i] ? 'done' : '') + '"',
                ),
            )
            .join('');
        if (lastPaintedSlot !== slot) {
            builderQuery = '';
            const searchBox = $('#builderSearch');
            if (searchBox) searchBox.value = '';
        }
        const prevScroll = lastPaintedSlot === slot ? ($('#choices .choiceList')?.scrollTop || 0) : 0;
        lastPaintedSlot = slot;
        const pool = items.filter((p) => p.category === cats[slot] && !p.hiddenFromBuilder).sort((a, b) => a.price - b.price);
        const q = builderQuery.trim();
        const list = q && window.GenZSearch ? window.GenZSearch.search(pool, q) : pool;

        const titleEl = $('#choiceTitle');
        if (titleEl) titleEl.textContent = cats[slot];
        const searchInput = $('#builderSearch');
        if (searchInput) searchInput.placeholder = 'Search ' + cats[slot].toLowerCase() + '…';
        const clearBtn = $('#builderSearchClear');
        if (clearBtn) clearBtn.hidden = !q;
        const countEl = $('#choiceCount');
        if (countEl) {
            countEl.hidden = !q;
            countEl.textContent = list.length + ' / ' + pool.length;
        }

        const existing=validate(parts).concat(builderLink.check(parts).warnings);
        $('#choices').innerHTML =
            '<div class="choiceList" role="region" aria-label="' +
            esc(cats[slot]) +
            ' options">' +
            list
                .map((p) => {
                    const chosen = parts[slot]?.id === p.id,
                        trial = parts.slice();
                    trial[slot] = p;
                    const test=builderLink.check(trial);
                    const msg=[...test.critical,...test.warnings].filter(t=>!existing.includes(t)).join(' · ');
                    return (
                        '<div class="choice">' +
                        action('details', thumb(p), p.id, 'class="thumb" aria-label="View details"') +
                        info(p, q) +
                        '<div class="price">' +
                        money(p.price) +
                        '</div>' +
                        action(
                            'select',
                            chosen ? 'Remove' : 'Install',
                            p.id,
                            chosen ? '' : p.purchasable ? yellow : 'disabled',
                        ) +
                        action(
                            'pin',
                            selectedItems.includes(p.id) ? '✓' : '⇄',
                            p.id,
                            'aria-label="Compare"',
                        ) +
                        (msg ? '<small class="warn">' + esc(msg) + '</small>' : '') +
                        '</div>'
                    );
                })
                .join('') +
            (!list.length
                ? (q
                    ? '<div class="choiceEmpty"><p>No matching ' + esc(cats[slot].toLowerCase()) + ' for “' + esc(q) + '”.</p>' + action('clearBuilderSearch', 'Clear search') + '</div>'
                    : '<p>No published options in this category.</p>')
                : '') +
            '</div>';
        const choiceListEl = $('#choices .choiceList');
        if (choiceListEl && prevScroll) choiceListEl.scrollTop = prevScroll;
        const errors=validate(parts),missing=parts.indexOf(null),result=builderLink.check(parts);
        const blocked=errors.length||result.warnings.length&&acknowledged!==warningKey(result);
        $('#checks').innerHTML=(missing>=0?'Next up · '+cats[missing]:'')+
            '<div class="powerLine">'+esc(PC.summary(result))+'</div>'+
            '<small>Illustrative power and fit data · '+(builderLink.connected()?'Local admin linked':'Standalone preview')+'</small>'+
            errors.map(t=>'<div class="warn">'+esc(t)+'</div>').join('')+
            result.warnings.map(t=>'<div class="pcWarning">Warning · '+esc(t)+'</div>').join('')+
            result.info.map(t=>'<div>'+esc(t)+'</div>').join('')+
            (result.warnings.length?'<label class="pcAck"><input type="checkbox" id="pcAck" '+(acknowledged===warningKey(result)?'checked':'')+'>I understand these compatibility warnings</label>':'')+
            (result.review.length?'<details><summary>Technical review required ('+result.review.length+')</summary>'+result.review.map(t=>'<div>'+esc(t)+'</div>').join('')+'</details>':'')+
            (result.passed.length?'<details><summary>'+result.passed.length+' checks passed</summary>'+esc(result.passed.join(' · '))+'</details>':'');
        if($('#pcAck'))$('#pcAck').onchange=e=>{acknowledged=e.target.checked?warningKey(result):'';paint()};
        const inspect = document.createElement('button');
        inspect.type = 'button';
        inspect.textContent = 'Inspect build in 3D';
        inspect.onclick = inspectBuild;
        $('#checks').append(document.createElement('br'), inspect);
        $('#buildActions').innerHTML =
            (missing >= 0
                ? action(
                      'slot',
                      missing === slot ? 'Choose a part' : 'Next →',
                      missing,
                      missing === slot ? 'disabled' : yellow,
                  )
                : action('rig', 'Add PC to cart', '', blocked ? 'disabled' : yellow)) +
            action('save', 'Save build') + action('shareConfig','Share for 24h') +
            action('compare', 'Compare · ' + selectedItems.length) +
            action(
                'quote',
                prior ? 'Submit revision' : 'Get quote',
                '',
                blocked || missing >= 0 ? 'disabled' : '',
            ) +
            action('reset', 'Clear');
    }
    function row(p, actions = '') {
        return (
            '<div class="line">' +
            (p ? thumb(p) + info(p) + money(p.price) : 'No longer available') +
            actions +
            '</div>'
        );
    }
    function names(list) {
        return list.map((p) => esc(p?.name || 'Unavailable')).join(' + ');
    }
    function bag() {
        const el = $('#bagContents');
        let html = '';
        if (view === 'wish')
            html = state.wish
                .map((id) =>
                    row(
                        find(id),
                        action('heart', 'Remove', id) +
                            (find(id)?.purchasable ? action('add', 'Add to cart', id, yellow) : ''),
                    ),
                )
                .join('');
        if (view === 'cart') {
            let sum = 0;
            html = state.cart
                .map(({ id, qty }) => {
                    const p = find(id);
                    if (p?.purchasable) sum += p.price * qty;
                    return row(
                        p,
                        action('minus', '−', id) +
                            qty +
                            action('plus', '+', id) +
                            action('drop', 'Remove', id),
                    );
                })
                .join('');
            html+=(state.bundles||[]).map(line=>{
 const b=offers.find(x=>x.id===line.id);if(b)sum+=b.price*line.qty;
 return '<div class="line"><div class="info"><b>'+esc(b?.name||'Offer expired')+' × '+line.qty+'</b><small>'+esc(b?money(b.price*line.qty):'Remove this offer')+'</small></div>'+action('removeBundle','Remove',line.id)+'</div>';
 }).join('');
 html += state.rigs
                .map(({ ids, key }) => {
                    const list = ids.map(find),
                        bad = list.some((p) => !p) || validate(ordered(list)).length;
                    if (!bad) sum += total(list);
                    return (
                        '<div class="line"><div class="info"><b>Custom PC · ' +
                        (bad ? 'Unavailable' : money(total(list))) +
                        '</b><small>' +
                        names(list) +
                        '</small></div>' +
                        action('editRig', 'Edit', key) +
                        action('dropRig', 'Remove', key) +
                        '</div>'
                    );
                })
                .join('');
            if (html) html += '<h2>Available subtotal · ' + money(sum) + '</h2><a style="display:inline-block;background:#ffd333;color:#111;padding:14px 22px;border-radius:8px;font-weight:bold" href="/checkout">Review checkout →</a>';
        }
        if (view === 'saved') {
            html = saved
                .map(
                    (b) =>
                        '<div class="line"><div class="info"><b>On this device</b><small>' +
                        names(b.ids.map(find)) +
                        '</small></div>' +
                        action('load', 'Open', b.reference) +
                        action('delete', 'Delete', b.reference) +
                        (state.account ? action('import', 'Import to account', b.reference) : '') +
                        '</div>',
                )
                .join('');
            html += state.records
                .map(
                    (b) =>
                        '<div class="line"><div class="info"><b>' +
                        esc(b.kind) +
                        ' #' +
                        b.id +
                        ' · ' +
                        esc(b.status) + '<br>Generated ' + esc(new Date(b.generated_at).toLocaleString('en-IN',{timeZone:'Asia/Kolkata'})) + ' IST · Link expires ' + esc(new Date(b.link_until).toLocaleString('en-IN',{timeZone:'Asia/Kolkata'})) + ' IST' +
                        ' · ' +
                        money(b.total) +
                        '</b><small>' +
                        names(b.parts) +
                        '</small></div>' +
                        action('record', 'Open', b.id) +
                        (b.kind === 'quote' ? action('paper', 'Quote', b.id) : '') +
                        '</div>',
                )
                .join('');
        }
        el.innerHTML =
            '<h1>' +
            { cart: 'YOUR CART.', wish: 'WISHLIST.', saved: 'SAVED BUILDS & QUOTES.' }[view] +
            '</h1>' +
            (html || '<p>Nothing here yet.</p>') +
            '<div class="bagActions">' +
            action('catalog', 'Shop parts', '', yellow) +
            action('builder', 'Build a PC') +
            '</div>';
    }
    function ordered(list) {
        return cats.map((c) => list.find((p) => p?.category === c) || null);
    }
    let editing = null;
    function openBuild(list, prev = null, key = null) {
        acknowledged='';parts = ordered(list);
        prior = prev;
        editing = key;
        slot = Math.max(0, parts.indexOf(null));
        go('builder');
        if (ids().length !== list.length) notify('Some parts are no longer available.');
    }
    function quoteQuery() {
        const name = ($('#quoteCustName')?.value || '').trim();
        const contact = ($('#quoteCustContact')?.value || '').trim();
        try {
            if (name || contact) sessionStorage.setItem('genzpc_quote_cust', JSON.stringify({ name, contact }));
        } catch {}
        const params = new URLSearchParams();
        if (name) params.set('name', name);
        if (contact) params.set('contact', contact);
        return params;
    }
    function printQuoteFrame(share) {
        if (!share) {
            window.print();
            return;
        }
        const params = quoteQuery();
        params.set('iframe', '1');
        const url = '/quotes/' + share + '/print?' + params.toString();
        let frame = document.getElementById('quotePrintFrame');
        if (!frame) {
            frame = document.createElement('iframe');
            frame.id = 'quotePrintFrame';
            frame.setAttribute('aria-hidden', 'true');
            frame.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;opacity:0;pointer-events:none';
            document.body.appendChild(frame);
        }
        frame.onload = () => {
            try {
                frame.contentWindow.focus();
                frame.contentWindow.print();
            } catch {
                window.open('/quotes/' + share + '/print?autoprint=1', '_blank', 'noopener');
            }
        };
        frame.src = url;
    }
    function paper(b, own = true) {
        const expired = Date.parse(b.valid_until) <= Date.now();
        const link = location.origin + '/#quote-' + b.share;
        const quoteNo = b.id ? 'GP-QT-' + String(b.id).padStart(3, '0') : 'GP-QT-EST';
        const gross = Number(b.total) || 0;
        const exclGst = Math.round((gross * 100) / 118);
        const gstTax = gross - exclGst;
        const advance = Math.round(gross * 0.1);
        const balance = gross - advance;
        let savedCust = { name: '', contact: '' };
        try {
            savedCust = JSON.parse(sessionStorage.getItem('genzpc_quote_cust') || 'null') || savedCust;
        } catch {}
        const initName = state.customer?.name || savedCust.name || '';
        const initContact = state.customer?.contact || savedCust.contact || '';
        const genTime = b.generated_at
            ? new Date(b.generated_at).toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' }) + ' IST'
            : new Date().toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' }) + ' IST';
        const linkLine = b.link_until
            ? ' · Link expires ' + new Date(b.link_until).toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' }) + ' IST'
            : '';

        show(
            '<div id="printBuild"><div class="quoteHeadRow"><div><h2>GENZ PC / ' +
                (demo ? 'BUILD ESTIMATE' : 'QUOTATION') +
                '</h2><p class="quoteSubMeta">' +
                esc(b.status) +
                (expired ? ' · Expired' : '') +
                '<br>Generated ' +
                esc(genTime + linkLine) +
                '</p></div><div class="quoteBadgeNo">' +
                esc(quoteNo) +
                '</div></div>' +
                '<div class="quoteMetaInputs"><label><span>Customer Name <small>(optional, shown on PDF)</small></span><input id="quoteCustName" type="text" maxlength="120" placeholder="Enter your name" value="' +
                esc(initName) +
                '"></label><label><span>Contact <small>(phone / email)</small></span><input id="quoteCustContact" type="text" maxlength="160" placeholder="+91 98765 43210 or email" value="' +
                esc(initContact) +
                '"></label></div>' +
                '<div class="quotePrintOnlyMeta"><span><strong>Customer:</strong> <em id="quotePrintName">' +
                esc(initName || '—') +
                '</em></span><span><strong>Contact:</strong> <em id="quotePrintContact">' +
                esc(initContact || '—') +
                '</em></span></div>' +
                '<div class="quoteLinesWrap">' +
                b.parts
                    .map(
                        (p, idx) =>
                            '<div class="line"><span><small class="quoteIdx">' +
                            String(idx + 1).padStart(2, '0') +
                            '</small> ' +
                            esc(p.name) +
                            (p.option && !String(p.name).toLowerCase().includes(String(p.option).toLowerCase()) ? ' · ' + esc(p.option) : '') +
                            '</span><strong>' +
                            money(p.price) +
                            '</strong></div>',
                    )
                    .join('') +
                '</div>' +
                '<div class="quoteTotalsGrid">' +
                '<div class="quotePayBox"><div class="quoteBoxHead">PAYMENT BREAKDOWN (10% / 90%)</div>' +
                '<div class="quoteStatRow"><span>Booking Advance (10%)</span><strong>' +
                money(advance) +
                '</strong></div>' +
                '<div class="quoteStatRow"><span>Remaining Balance (90%)</span><strong>' +
                money(balance) +
                '</strong></div>' +
                '<p class="quoteNoteBanner">Prices valid for same day only. 10% advance confirms your custom build order.</p></div>' +
                '<div class="quoteTaxBox"><div class="quoteStatRow"><span>Subtotal (Excl. GST)</span><span>' +
                money(exclGst) +
                '</span></div>' +
                '<div class="quoteStatRow"><span>GST Tax Amount (18%)</span><span>' +
                money(gstTax) +
                '</span></div>' +
                '<div class="quoteStatRow quoteGrandRow"><span>GRAND TOTAL (Incl. GST)</span><strong>' +
                money(gross) +
                '</strong></div></div></div>' +
                '<p class="quoteValidFoot">Indicative pricing through ' +
                esc(new Date(b.valid_until).toLocaleString('en-IN', { timeZone: 'Asia/Kolkata' })) +
                ' IST. Stock is not reserved.</p></div><div class="bagActions">' +
                (b.share ? action('pdf', 'Download PDF', b.share) : '') +
                action('print', 'Print', b.share || '') +
                (!demo && own && b.share ? action('share', 'Copy 24h link', link) : '') +
                (own && b.status === 'verified' && !expired && state.account
                    ? action('approve', 'Approve', b.id) + action('revise', 'Request revision', b.id)
                    : '') +
                '</div>',
        );
        const syncPrintMeta = () => {
            if ($('#quotePrintName')) $('#quotePrintName').textContent = ($('#quoteCustName')?.value || '').trim() || '—';
            if ($('#quotePrintContact')) $('#quotePrintContact').textContent = ($('#quoteCustContact')?.value || '').trim() || '—';
        };
        $('#quoteCustName')?.addEventListener('input', syncPrintMeta);
        $('#quoteCustContact')?.addEventListener('input', syncPrintMeta);
    }
    async function commit(next) {
        if (!ready) throw Error('Shopping session unavailable. Refresh to retry.');
        if (demo) {
            localStorage.setItem('preview-bag', JSON.stringify(next));
            state = next;
        } else {
            const { cart, wish, rigs, bundles, version } = next;
            state = await api('shopping', { cart, wish, rigs, bundles, version });
        }
    }

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-do]');
        if (!btn || busy) return;
        const { do: k, id } = btn.dataset,
            n = Number(id),
            p = find(n);
        const next = structuredClone(state),
            line = next.cart.find((x) => x.id === n),
            b = state.records.find((r) => r.id === n),
            localBuild = saved.find((x) => x.reference === id);
        busy = true;
        try {
            if (['cart', 'wish', 'saved'].includes(k)) {
                view = k;
                go('bag');
            }
            if (['builder', 'catalog'].includes(k)) go(k);
            if (k === 'account') {
                if (demo) notify('Account access requires the Laravel app.');
                else location.href = '/account';
            }
            if(k==='bundle'){
 const offer=offers.find(x=>x.id===n),existing=next.bundles.find(x=>x.id===n);
 if(!offer?.available||existing?.qty>=offer.cap)throw Error('Offer limit reached.');
 if(existing)existing.qty++;else next.bundles.push({id:n,qty:1});
 await commit(next);notify('Bundle added to cart.');
 }
 if(k==='removeBundle'){next.bundles=next.bundles.filter(x=>x.id!==n);await commit(next)}
 if (k === 'details') detail(n);
            if (k === 'compare') compare();
            if (k === 'pin') toggle(n);
            if (k === 'slot') slot = n;
            if (k === 'clearBuilderSearch') {
                builderQuery = '';
                if ($('#builderSearch')) {
                    $('#builderSearch').value = '';
                    $('#builderSearch').focus();
                }
            }
            if (k === 'select') {
                acknowledged='';parts[slot] = parts[slot]?.id === n ? null : p;
                // Keep the current scroll position while the preview updates.
            }
            if (k === 'reset') {
                acknowledged='';parts.fill(null);
                slot = 0;
                prior = null;
                editing = null;
            }
            if(k==='shareConfig'){
 if(!ids().length)throw Error('Select a part first.');
 const config=await api('configuration',{ids:ids()});
 const link=location.origin+'/#build-'+config.share;
 try{await navigator.clipboard.writeText(link);notify('24-hour configuration link copied.')}catch{show('<h2>Share this build</h2><input readonly value="'+esc(link)+'">')}
 }
 if (k === 'save' && ids().length) {
                const reference = uuid();
                if (state.account) {
                    await api('builds', { reference, ids: ids(), kind: 'build' });
                    state = await api('shopping');
                } else await local('save', { reference, ids: ids(), schema_version: 1, saved_at: new Date().toISOString() });
                notify('Build saved.');
            }
            if (k === 'save' && !ids().length) notify('Select a part first.');
            if (k === 'load') openBuild(localBuild.ids.map(find));
            if (k === 'delete') await local('delete', localBuild);
            if (k === 'import') {
                await api('builds', { ...localBuild, kind: 'build' });
                state = await api('shopping');
                await local('delete', localBuild);
            }
            if (k === 'record')
                openBuild(
                    b.parts.map((p) => find(p.id)),
                    b.kind === 'quote' && !['approved', 'revised'].includes(b.status) ? b.id : null,
                );
            if (k === 'rig' || k === 'quote') {
                const result=builderLink.check(parts);if (ids().length !== 8 || validate(parts).length || result.warnings.length && acknowledged!==warningKey(result)) throw Error('Check your parts first.');
                if (k === 'rig') {
                    next.rigs = next.rigs.filter((r) => r.key !== editing);
                    next.rigs.push({ key: editing || uuid(), ids: ids() });
                    await commit(next);
                    editing = null;
                    view = 'cart';
                    go('bag');
                } else {
                    const ticket=demo?await builderLink.request(parts,result):'';const q = demo
                        ? {
                              status: ticket?'Sent for sales verification · '+ticket:'Offline estimate',
                              parts,
                              total: total(parts),
                              valid_until: new Date().toISOString().slice(0, 10) + 'T18:29:59Z',
                          }
                        : await api('builds', {
                              kind: 'quote',
                              ids: ids(),
                              reference: uuid(),
                              previous_id: prior,
                          });
                    prior = null;
                    if (!demo) state = await api('shopping');
                    paper(q);
                }
            }
            if (k === 'paper') paper(b);
            if (k === 'share') {
                await navigator.clipboard.writeText(id);
                btn.textContent = 'Copied';
            }
            if (k === 'pdf') {
                const qs = quoteQuery().toString();
                location.href = '/quotes/' + id + '/pdf' + (qs ? '?' + qs : '');
            }
            if (k === 'print') printQuoteFrame(id);
            if (k === 'approve' || k === 'revise') {
                await api('builds/' + n + '/decision', {
                    status: k === 'approve' ? 'approved' : 'revision requested',
                });
                state = await api('shopping');
                modal.close();
                if(k==='approve') location.href='/checkout?quote='+n; if (k === 'revise')
                    openBuild(
                        b.parts.map((p) => find(p.id)),
                        b.id,
                    );
            }
            if (k === 'editRig') openBuild(next.rigs.find((r) => r.key === id).ids.map(find), null, id);
            if (k === 'dropRig') {
                next.rigs = next.rigs.filter((r) => r.key !== id);
                await commit(next);
            }
            if (k === 'heart') {
                next.wish = next.wish.includes(n) ? next.wish.filter((v) => v !== n) : [...next.wish, n];
                await commit(next);
            }
            if (['add', 'plus', 'minus', 'drop'].includes(k)) {
                if (k === 'drop' || (k === 'minus' && line.qty === 1))
                    next.cart = next.cart.filter((x) => x.id !== n);
                else if (k === 'minus') line.qty--;
                else if (p?.purchasable) {
                    if (line) line.qty = Math.min(99, line.qty + 1);
                    else next.cart.push({ id: n, qty: 1 });
                } else throw Error('Unavailable.');
                await commit(next);
                if (k === 'add') {
                    modal.close();
                    notify('Added to cart');
                }
            }
        } catch (error) {
            notify(error.message);
            if (!demo && ready) state = await api('shopping').catch(() => state);
        } finally {
            busy = false;
            nav();
            paint();
            bag();
        }
    });
    function refresh() {
        if ($('#view-builder').classList.contains('active')) paint();
        else {
            scene?.destroy?.();
            scene = null;
        }
        nav();
        bag();
    }
    document.addEventListener('page-change', refresh);
    const builderSearchEl = $('#builderSearch'), builderClearEl = $('#builderSearchClear');
    if (builderSearchEl) {
        builderSearchEl.addEventListener('input', () => {
            builderQuery = builderSearchEl.value;
            const listEl = $('#choices .choiceList');
            if (listEl) listEl.scrollTop = 0;
            paint();
        });
        builderSearchEl.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && builderSearchEl.value) {
                e.preventDefault();
                builderSearchEl.value = '';
                builderQuery = '';
                paint();
            }
        });
    }
    if (builderClearEl) {
        builderClearEl.addEventListener('click', () => {
            builderQuery = '';
            if (builderSearchEl) {
                builderSearchEl.value = '';
                builderSearchEl.focus();
            }
            paint();
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === '/' && !modal.open && $('#view-builder')?.classList.contains('active') && document.activeElement !== builderSearchEl && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
            e.preventDefault();
            builderSearchEl?.focus();
        }
    });
    if (demo) {
        try {
            state = JSON.parse(localStorage.getItem('preview-bag')) || state;
        } catch {}
    } else
        api('shopping')
            .then((data) => {
                state = data;
                ready = true;
                refresh();
            })
            .catch(() => notify('Shopping session unavailable.'));
    local('read')
        .then(bag)
        .catch(() => notify('Device storage unavailable.'));
    if(/^#build-[a-f0-9-]{36}$/.test(location.hash))api('configuration/'+location.hash.slice(7)).then(c=>openBuild(c.ids.map(find))).catch(()=>notify('Configuration link expired.'));
 if (!demo && /^#quote-[a-f0-9-]{36}$/.test(location.hash))
        api('quotes/' + location.hash.slice(7))
            .then((q) => paper(q, false))
            .catch((e) => notify(e.message));
    refresh();
})();
