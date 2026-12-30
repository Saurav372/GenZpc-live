// Elasticsearch-style client-side inverted index: multi-field BM25 weighting, compound token splitting,
// hardware synonyms, prefix autocomplete, and Damerau-Levenshtein fuzzy typo tolerance.
window.GenZSearch = (() => {
    const SYNONYMS = {
        matx: ['micro-atx', 'm-atx', 'micro'],
        'm-atx': ['micro-atx', 'matx'],
        itx: ['mini-itx', 'm-itx', 'sff'],
        'm-itx': ['mini-itx', 'itx'],
        eatx: ['e-atx', 'extended'],
        aio: ['liquid', 'water', 'radiator'],
        water: ['liquid', 'aio'],
        liquid: ['aio', 'radiator'],
        air: ['tower', 'heatsink'],
        smps: ['power', 'psu', 'watt'],
        psu: ['power', 'smps', 'watt'],
        m2: ['m.2', 'nvme'],
        'm.2': ['nvme', '2280', '2230'],
        nvme: ['m.2', 'pcie', 'ssd'],
        hdd: ['hard', 'sata', '3.5'],
        mobo: ['motherboard', 'board'],
        cpu: ['processor', 'ryzen', 'core', 'intel', 'amd'],
        gpu: ['graphics', 'rtx', 'radeon', 'rx', 'geforce'],
        argb: ['rgb'],
    };

    const indexCache = new WeakMap();

    function splitCompound(token) {
        const compact = token.replace(/[-/]/g, '');
        const parts = compact.split(/(?<=[a-z])(?=\d)|(?<=\d)(?=[a-z])/i).filter(p => p.length >= 2 || /^\d+$/.test(p));
        return parts.length > 1 ? parts : [];
    }

    function tokenize(text) {
        const raw = String(text || '').toLowerCase().split(/[^a-z0-9.+-]+/).filter(Boolean);
        const set = new Set();
        for (const r of raw) {
            const t = r.replace(/^[.+-]+|[.+-]+$/g, '');
            if (!t) continue;
            set.add(t);
            for (const sub of splitCompound(t)) set.add(sub);
        }
        return [...set];
    }

    // Bounded Damerau-Levenshtein distance (supports adjacent character transpositions like "ryzne" -> "ryzen")
    function editDistance(a, b, maxDist) {
        const la = a.length, lb = b.length;
        if (Math.abs(la - lb) > maxDist) return maxDist + 1;
        const dp = Array.from({ length: la + 1 }, () => new Array(lb + 1).fill(0));
        for (let i = 0; i <= la; i++) dp[i][0] = i;
        for (let j = 0; j <= lb; j++) dp[0][j] = j;
        for (let i = 1; i <= la; i++) {
            let rowMin = maxDist + 1;
            for (let j = 1; j <= lb; j++) {
                const cost = a[i - 1] === b[j - 1] ? 0 : 1;
                let val = Math.min(dp[i - 1][j] + 1, dp[i][j - 1] + 1, dp[i - 1][j - 1] + cost);
                if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) {
                    val = Math.min(val, dp[i - 2][j - 2] + 1);
                }
                dp[i][j] = val;
                if (val < rowMin) rowMin = val;
            }
            if (rowMin > maxDist) return maxDist + 1;
        }
        return dp[la][lb];
    }

    function docFor(p) {
        let doc = indexCache.get(p);
        if (doc) return doc;
        const specEntries = Object.entries(p.specs || {}).map(([k, v]) => k + ' ' + (Array.isArray(v) ? v.join(' ') : v)).join(' ');
        const fields = [
            { text: String(p.sku || '').toLowerCase(), tokens: tokenize(p.sku), weight: 5.0 },
            { text: String(p.model || p.partNumber || '').toLowerCase(), tokens: tokenize((p.model || '') + ' ' + (p.partNumber || '')), weight: 4.5 },
            { text: String(p.name || '').toLowerCase(), tokens: tokenize(p.name), weight: 4.0 },
            { text: String(p.brand || '').toLowerCase(), tokens: tokenize(p.brand), weight: 3.2 },
            { text: String(p.option || '').toLowerCase(), tokens: tokenize(p.option), weight: 2.8 },
            { text: specEntries.toLowerCase(), tokens: tokenize(specEntries), weight: 2.2 },
            { text: String(p.category || '').toLowerCase(), tokens: tokenize(p.category), weight: 1.4 },
        ];
        doc = { fields, blob: fields.map(f => f.text).join(' ') };
        indexCache.set(p, doc);
        return doc;
    }

    function scoreTermOnField(term, field) {
        const best0 = 0;
        let best = best0;
        const len = term.length;
        const pureAlpha = /^[a-z]+$/.test(term);
        const maxDist = !pureAlpha ? 0 : (len >= 7 ? 2 : (len >= 4 ? 1 : 0));
        for (const tok of field.tokens) {
            if (tok === term) return 10;
            if (tok.startsWith(term)) {
                if (7.6 > best) best = 7.6;
                continue;
            }
            if (len >= 3 && tok.includes(term)) {
                if (5.6 > best) best = 5.6;
                continue;
            }
            if (maxDist > 0 && Math.abs(tok.length - len) <= maxDist) {
                // Allow first-char mismatch only on 6+ char tokens so "gforce" -> "geforce" and "phnteks" -> "phanteks" work
                if (tok[0] === term[0] || len >= 6) {
                    const d = editDistance(term, tok, maxDist);
                    if (d <= maxDist) {
                        const s = d === 1 ? 4.8 : 3.2;
                        if (s > best) best = s;
                    }
                }
            }
        }
        if (best === 0 && len >= 3 && field.text.includes(term)) return 4.4;
        return best;
    }

    function search(itemsList, rawQuery, opts = {}) {
        const q = String(rawQuery || '').trim().toLowerCase();
        if (!q) return itemsList;

        const words = q.split(/\s+/).map(w => w.replace(/^[,.;:!?()"']+|[.,;:!?()"']+$/g, '')).filter(Boolean);
        if (!words.length) return itemsList;

        const groups = [];
        for (const w of words) {
            const parts = splitCompound(w);
            if (parts.length > 1) {
                for (const p of parts) groups.push([...new Set([p, ...(SYNONYMS[p] || [])])]);
            } else {
                groups.push([...new Set([w, ...(SYNONYMS[w] || [])])]);
            }
        }
        const results = [];

        for (const item of itemsList) {
            const doc = docFor(item);
            let score = doc.blob.includes(q) ? 18 : 0;
            let matchedAll = true;

            for (const variants of groups) {
                let bestGroup = 0;
                for (let i = 0; i < variants.length; i++) {
                    const v = variants[i];
                    const mult = i === 0 ? 1 : 0.84;
                    for (const field of doc.fields) {
                        const s = scoreTermOnField(v, field) * field.weight * mult;
                        if (s > bestGroup) bestGroup = s;
                    }
                }
                if (bestGroup <= 0) {
                    matchedAll = false;
                    break;
                }
                score += bestGroup;
            }

            if (matchedAll && score > 0) {
                if (item.purchasable) score += 0.5;
                results.push({ item, score });
            }
        }

        if (opts.preserveSort) {
            return results.map(r => r.item);
        }
        results.sort((a, b) => (b.score - a.score) || ((a.item.price || 0) - (b.item.price || 0)));
        return results.map(r => r.item);
    }

    function highlight(escapedHtmlText, rawQuery) {
        const q = String(rawQuery || '').trim();
        if (!q) return escapedHtmlText;
        const terms = [...new Set(
            q.toLowerCase()
                .split(/\s+/)
                .flatMap(w => [w, ...splitCompound(w)])
                .filter(w => w.length >= 2)
                .map(w => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
        )].sort((a, b) => b.length - a.length);
        if (!terms.length) return escapedHtmlText;
        const rx = new RegExp('(' + terms.join('|') + ')', 'ig');
        return escapedHtmlText.replace(rx, '<mark>$1</mark>');
    }

    function scoreText(rawText, rawQuery) {
        const q = String(rawQuery || '').trim().toLowerCase();
        if (!q) return 1;
        const words = q.split(/\s+/).map(w => w.replace(/^[,.;:!?()"']+|[.,;:!?()"']+$/g, '')).filter(Boolean);
        if (!words.length) return 1;

        const low = String(rawText || '').toLowerCase();
        const field = { text: low, tokens: tokenize(low) };
        let score = low.includes(q) ? 16 : 0;

        const groups = [];
        for (const w of words) {
            const parts = splitCompound(w);
            if (parts.length > 1) {
                for (const p of parts) groups.push([...new Set([p, ...(SYNONYMS[p] || [])])]);
            } else {
                groups.push([...new Set([w, ...(SYNONYMS[w] || [])])]);
            }
        }

        for (const variants of groups) {
            let bestGroup = 0;
            for (let i = 0; i < variants.length; i++) {
                const s = scoreTermOnField(variants[i], field) * (i === 0 ? 1 : 0.84);
                if (s > bestGroup) bestGroup = s;
            }
            if (bestGroup <= 0) return 0;
            score += bestGroup;
        }
        return score;
    }

    function matchText(rawText, rawQuery) {
        return scoreText(rawText, rawQuery) > 0;
    }

    return { search, highlight, tokenize, scoreText, matchText };
})();
