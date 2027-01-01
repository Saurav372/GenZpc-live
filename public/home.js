(function () {
      const buildSpecs = {
        '01': {
          title: '01 / APEX GAMING RIGS',
          cat: 'STARTING FROM ₹50,000+ · ESPORTS & 1080P/1440P/4K',
          summary: 'Built for competitive esports titles and ultra-settings 1440p/4K AAA gaming with tuned airflow and multi-hour thermal burn-in.',
          use: 'GAMING'
        },
        '02': {
          title: '02 / CREATOR WORKSTATIONS',
          cat: 'STARTING FROM ₹90,000+ · EDITING, 3D & STREAMING',
          summary: 'Multi-core CPU and high-VRAM GPU configurations engineered for Premiere Pro, DaVinci Resolve, Blender, and live streaming.',
          use: 'WORKSTATION'
        },
        '03': {
          title: '03 / BESPOKE CUSTOM BUILDS',
          cat: 'CUSTOM FROM ₹45,000+ · QUOTE ON REQUEST',
          summary: 'Hand-picked around your exact target budget, desk footprint, and aesthetic direction with zero forced bundles.',
          use: 'CONTENT CREATION'
        },
        '04': {
          title: '04 / AI, THREADRIPPER & XEON WORKSTATIONS',
          cat: 'QUOTE ON REQUEST · ENTERPRISE & GST INVOICING AVAILABLE',
          summary: 'Multi-GPU & ECC memory ready workstations for LLM training, rendering, CAD, and 24/7 studio workloads.',
          use: 'WORKSTATION'
        }
      };

      // THEME TOGGLE (DEFAULT DARK MODE)
      const root = document.documentElement;
      const themeBtns = document.querySelectorAll('[data-theme-toggle]');
      try { localStorage.removeItem('genzpc-theme'); } catch {}
      function applyTheme(mode, persist = true) {
        const next = mode === 'light' ? 'light' : 'dark';
        root.setAttribute('data-theme', next);
        if (persist) {
          try { sessionStorage.setItem('genzpc-theme', next); } catch {}
        }
        themeBtns.forEach(function (btn) {
          btn.setAttribute('aria-pressed', String(next === 'light'));
          btn.setAttribute('aria-checked', String(next === 'dark'));
          if (!btn.querySelector('.theme-switch-track')) {
            btn.textContent = next === 'light' ? 'DARK MODE' : 'LIGHT MODE';
          }
        });
      }
      let savedTheme = 'dark';
      try { savedTheme = sessionStorage.getItem('genzpc-theme') === 'light' ? 'light' : 'dark'; } catch {}
      applyTheme(savedTheme, false);
      themeBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          applyTheme(root.getAttribute('data-theme') === 'light' ? 'dark' : 'light', true);
        });
      });

      // CURSOR-FOLLOW YELLOW-GOLD GLOW
      const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (!reducedMotion) {
        document.addEventListener('pointermove', function (e) {
          const el = e.target.closest('.glow-target, .btn-brutal, .build-row, .arch-card, .bento-cell, .grid-4-cell, .catalog-card, #cards .card');
          if (!el) return;
          const r = el.getBoundingClientRect();
          el.style.setProperty('--mx', (e.clientX - r.left) + 'px');
          el.style.setProperty('--my', (e.clientY - r.top) + 'px');
        });
      }

      // GLOBAL SCROLL PROGRESS RULER (0% - 100%)
      const rulerMarker = document.getElementById('scrollRulerMarker');
      function updateScrollRuler() {
        if (!rulerMarker) return;
        const max = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        const pct = max > 0 ? Math.min(100, Math.max(0, Math.round((window.scrollY / max) * 100))) : 0;
        rulerMarker.style.top = pct + '%';
        rulerMarker.textContent = pct + '%';
      }
      window.addEventListener('scroll', updateScrollRuler, { passive: true });
      window.addEventListener('resize', updateScrollRuler, { passive: true });

      const toastBar = document.getElementById('toastBar');
      let toastTimer = null;
      function showToast(msg) {
        toastBar.textContent = msg;
        toastBar.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
          toastBar.classList.remove('show');
        }, 3000);
      }

      // ROUTING & HEADER OVERLAY REFS (HOISTED TO AVOID TDZ ON INITIAL ROUTE)
      const views = document.querySelectorAll('.view-section');
      const navLinks = document.querySelectorAll('.nav-link');
      const mobileDrawer = document.getElementById('mobileDrawer');
      const mobileMenuBtn = document.getElementById('mobileMenuBtn');
      const megaBackdrop = document.getElementById('megaBackdrop');
      const subWraps = Array.from(document.querySelectorAll('[data-sub-wrap]'));
      const megaWrap = document.getElementById('shopMegaWrap');
      const megaTrigger = document.getElementById('shopMegaTrigger');
      const megaMenu = document.getElementById('shopMegaMenu');
      const megaTabs = megaMenu ? Array.from(megaMenu.querySelectorAll('[data-mega-tab]')) : [];
      const megaPanels = megaMenu ? Array.from(megaMenu.querySelectorAll('[data-mega-panel]')) : [];
      let megaCloseTimer = null;
      let megaHoverOpenedAt = 0;
      const hSearchInput = document.getElementById('headerSearchInput');
      const hSearchClear = document.getElementById('headerSearchClear');
      const hSearchDrop = document.getElementById('headerSearchDropdown');
      let hSearchActiveIdx = -1;
      let hSearchMatches = [];

      function navigateTo(route, push = true) {
        const targetId = 'view-' + route;
        const targetEl = document.getElementById(targetId);
        if (!targetEl || !targetEl.classList.contains('view-section')) return;
        if (push && (location.pathname.startsWith('/products/') || route !== (location.hash.slice(1) || 'home'))) {
          history.pushState(null, '', (true ? '' : '/') + '#' + route);
        }

        views.forEach(function (v) { v.classList.remove('active'); });
        targetEl.classList.add('active');
        document.dispatchEvent(new CustomEvent('page-change', { detail: route }));

        navLinks.forEach(function (btn) {
          if (btn.hasAttribute('data-nav-deals')) {
            btn.classList.remove('active');
          } else if (btn.id === 'shopMegaTrigger') {
            btn.classList.toggle('active', route === 'catalog');
          } else {
            btn.classList.toggle('active', btn.getAttribute('data-route') === route);
          }
        });

        mobileDrawer.querySelectorAll('button').forEach(function (btn) {
          if (!btn.classList.contains('mobile-cta') && btn.hasAttribute('data-route')) {
            btn.classList.toggle('active', btn.getAttribute('data-route') === route);
          }
        });

        document.querySelectorAll('.networks [data-route]').forEach(function (btn) {
          const on = btn.getAttribute('data-route') === route;
          btn.classList.toggle('active', on);
          if (on) btn.setAttribute('aria-current', 'page');
          else btn.removeAttribute('aria-current');
        });

        closeMegaMenu();
        closeAllSubMenus();
        closeHeaderSearch();
        mobileDrawer.classList.remove('open');
        mobileMenuBtn.setAttribute('aria-expanded', 'false');
        window.scrollTo({ top: 0, behavior: reducedMotion ? 'instant' : 'smooth' });
        requestAnimationFrame(updateScrollRuler);
      }

      function syncMegaBackdrop() {
        if (!megaBackdrop) return;
        const isMegaOpen = Boolean(megaWrap && megaWrap.classList.contains('is-open'));
        megaBackdrop.classList.toggle('is-visible', isMegaOpen);
      }
      megaBackdrop?.addEventListener('click', function () {
        closeMegaMenu();
        closeAllSubMenus();
      });

      // ROW 2 SUB-MENU DROPDOWNS (COMPONENTS & PERIPHERALS)
      function closeAllSubMenus(exceptWrap = null) {
        subWraps.forEach(function (wrap) {
          if (wrap === exceptWrap) return;
          wrap.classList.remove('is-open');
          const trig = wrap.querySelector('.nav-sub-trigger');
          const menu = wrap.querySelector('.nav-sub-menu');
          if (trig) trig.setAttribute('aria-expanded', 'false');
          if (menu) menu.hidden = true;
          clearTimeout(wrap._closeTimer);
        });
        syncMegaBackdrop();
      }
      function openSubMenu(wrap) {
        closeMegaMenu();
        closeAllSubMenus(wrap);
        clearTimeout(wrap._closeTimer);
        wrap.classList.add('is-open');
        const trig = wrap.querySelector('.nav-sub-trigger');
        const menu = wrap.querySelector('.nav-sub-menu');
        if (trig) trig.setAttribute('aria-expanded', 'true');
        if (menu) menu.hidden = false;
        syncMegaBackdrop();
      }
      subWraps.forEach(function (wrap) {
        const trig = wrap.querySelector('.nav-sub-trigger');
        let hoverAt = 0;
        wrap.addEventListener('mouseenter', function () {
          if (window.innerWidth > 1080) {
            if (!wrap.classList.contains('is-open')) hoverAt = Date.now();
            openSubMenu(wrap);
          }
        });
        wrap.addEventListener('mouseleave', function () {
          if (window.innerWidth > 1080) {
            wrap._closeTimer = setTimeout(function () { closeAllSubMenus(); }, 140);
          }
        });
        trig?.addEventListener('click', function (e) {
          e.stopPropagation();
          if (wrap.classList.contains('is-open')) {
            if (Date.now() - hoverAt < 350) return;
            closeAllSubMenus();
          } else {
            openSubMenu(wrap);
          }
        });
      });

      // 3-SECTION SHOP MEGA MENU CONTROLLER (HOVER SIDEBAR TABS, CLICK, KEYBOARD & DIMMING)
      function activateMegaTab(tabId) {
        megaTabs.forEach(function (btn) {
          const on = btn.getAttribute('data-mega-tab') === tabId;
          btn.classList.toggle('is-active', on);
          btn.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        megaPanels.forEach(function (panel) {
          panel.classList.toggle('is-active', panel.getAttribute('data-mega-panel') === tabId);
        });
      }

      megaTabs.forEach(function (btn) {
        const tabId = btn.getAttribute('data-mega-tab');
        btn.addEventListener('mouseenter', function () {
          activateMegaTab(tabId);
        });
        btn.addEventListener('focus', function () {
          activateMegaTab(tabId);
        });
        btn.addEventListener('keydown', function (e) {
          if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            const idx = megaTabs.indexOf(btn);
            const next = megaTabs[(idx + (e.key === 'ArrowDown' ? 1 : -1) + megaTabs.length) % megaTabs.length];
            next?.focus();
          }
        });
      });

      function openMegaMenu(byHover = false) {
        if (!megaWrap || !megaMenu || !megaTrigger) return;
        closeAllSubMenus();
        closeHeaderSearch();
        clearTimeout(megaCloseTimer);
        if (byHover && !megaWrap.classList.contains('is-open')) {
          megaHoverOpenedAt = Date.now();
        }
        megaWrap.classList.add('is-open');
        megaTrigger.setAttribute('aria-expanded', 'true');
        megaMenu.hidden = false;
        syncMegaBackdrop();
      }

      function closeMegaMenu() {
        if (!megaWrap || !megaMenu || !megaTrigger) return;
        clearTimeout(megaCloseTimer);
        megaWrap.classList.remove('is-open');
        megaTrigger.setAttribute('aria-expanded', 'false');
        megaMenu.hidden = true;
        syncMegaBackdrop();
      }

      if (megaWrap && megaTrigger && megaMenu) {
        megaWrap.addEventListener('mouseenter', function () {
          if (window.innerWidth > 1080) openMegaMenu(true);
        });
        megaWrap.addEventListener('mouseleave', function () {
          if (window.innerWidth > 1080) {
            megaCloseTimer = setTimeout(closeMegaMenu, 150);
          }
        });
        megaMenu.addEventListener('mouseenter', function () {
          clearTimeout(megaCloseTimer);
        });
        megaMenu.addEventListener('mouseleave', function () {
          if (window.innerWidth > 1080) {
            megaCloseTimer = setTimeout(closeMegaMenu, 150);
          }
        });
        megaTrigger.addEventListener('click', function (e) {
          e.stopPropagation();
          if (megaWrap.classList.contains('is-open')) {
            if (Date.now() - megaHoverOpenedAt < 350) return;
            closeMegaMenu();
            navigateTo('catalog');
            if (window.genzBrowseCatalog) window.genzBrowseCatalog({});
          } else {
            openMegaMenu(false);
          }
        });
        document.addEventListener('click', function (e) {
          if (megaWrap.classList.contains('is-open') && !e.target.closest('#shopMegaWrap, #shopMegaMenu')) {
            closeMegaMenu();
          }
          if (!e.target.closest('[data-sub-wrap]')) {
            closeAllSubMenus();
          }
          if (!e.target.closest('#headerSearchWrap')) {
            closeHeaderSearch();
          }
        });
        document.addEventListener('keydown', function (e) {
          if (e.key === 'Escape') {
            if (megaWrap.classList.contains('is-open')) {
              closeMegaMenu();
              megaTrigger.focus();
            }
            closeAllSubMenus();
            closeHeaderSearch();
          }
        });
      }

      // PERMANENT HEADER SEARCH BAR WITH LIVE PRODUCT SUGGESTIONS
      function formatInr(paise) {
        return '₹' + Math.round(Number(paise || 0) / 100).toLocaleString('en-IN');
      }

      function closeHeaderSearch() {
        if (!hSearchDrop || !hSearchInput) return;
        hSearchDrop.hidden = true;
        hSearchInput.setAttribute('aria-expanded', 'false');
        hSearchActiveIdx = -1;
      }

      function commitHeaderSearchQuery(rawQ) {
        const q = String(rawQ || '').trim();
        closeHeaderSearch();
        navigateTo('catalog');
        if (window.genzBrowseCatalog) {
          window.genzBrowseCatalog({ query: q });
        }
      }

      function renderHeaderSuggestions() {
        if (!hSearchInput || !hSearchDrop) return;
        const q = hSearchInput.value.trim();
        if (hSearchClear) hSearchClear.hidden = q.length === 0;
        const catalogList = typeof items !== 'undefined' && Array.isArray(items) ? items : [];

        if (!q) {
          hSearchMatches = [];
          hSearchActiveIdx = -1;
          const quickTerms = ['RTX 4070', 'Ryzen 7', 'DDR5 RAM', '1TB NVMe', 'Liquid Cooler', 'B650 Motherboard', 'Gaming Monitor'];
          hSearchDrop.innerHTML =
            '<div class="hsearch-head"><span>POPULAR HARDWARE SEARCHES</span><span>CTRL + K</span></div>' +
            '<div class="hsearch-chips">' +
            quickTerms.map(function (term) {
              return '<button type="button" class="hsearch-chip" data-hsearch-chip="' + escapeHtml(term) + '">' + escapeHtml(term) + '</button>';
            }).join('') +
            '</div>';
          hSearchDrop.hidden = false;
          hSearchInput.setAttribute('aria-expanded', 'true');
          return;
        }

        const matched = window.GenZSearch
          ? window.GenZSearch.search(catalogList, q)
          : catalogList.filter(function (p) { return String(p.name || '').toLowerCase().includes(q.toLowerCase()); });

        hSearchMatches = matched.slice(0, 6);
        hSearchActiveIdx = -1;

        if (!hSearchMatches.length) {
          hSearchDrop.innerHTML =
            '<div class="hsearch-head"><span>LIVE SUGGESTIONS</span><span>0 MATCHES</span></div>' +
            '<div class="hsearch-empty">No components matched "<strong>' + escapeHtml(q) + '</strong>". Try brand, model, socket, or category.</div>';
          hSearchDrop.hidden = false;
          hSearchInput.setAttribute('aria-expanded', 'true');
          return;
        }

        const rowsHtml = hSearchMatches.map(function (p, idx) {
          const hlName = window.GenZSearch ? window.GenZSearch.highlight(escapeHtml(p.name), q) : escapeHtml(p.name);
          const stockCls = p.purchasable ? '' : ' is-out';
          return (
            '<button type="button" class="hsearch-item" role="option" data-hsearch-id="' + p.id + '" data-hsearch-idx="' + idx + '">' +
              '<img class="hsearch-thumb" src="' + escapeHtml(p.image || '') + '" alt="" loading="lazy">' +
              '<span class="hsearch-copy">' +
                '<span class="hsearch-meta">' + escapeHtml((p.brand || 'GENZPC') + ' · ' + (p.category || 'Hardware')) + '</span>' +
                '<span class="hsearch-name">' + hlName + '</span>' +
              '</span>' +
              '<span class="hsearch-price">' +
                formatInr(p.price) +
                '<small class="' + stockCls.trim() + '">' + escapeHtml(p.label || '') + '</small>' +
              '</span>' +
            '</button>'
          );
        }).join('');

        hSearchDrop.innerHTML =
          '<div class="hsearch-head"><span>LIVE PRODUCT SUGGESTIONS</span><span>' + matched.length + ' FOUND</span></div>' +
          '<div class="hsearch-list">' + rowsHtml + '</div>' +
          '<button type="button" class="hsearch-foot" data-hsearch-all>' +
            '<span>View all ' + matched.length + ' results for "' + escapeHtml(q) + '"</span>' +
            '<span>&#8594;</span>' +
          '</button>';
        hSearchDrop.hidden = false;
        hSearchInput.setAttribute('aria-expanded', 'true');
      }

      if (hSearchInput && hSearchDrop) {
        hSearchInput.addEventListener('focus', function () {
          closeMegaMenu();
          closeAllSubMenus();
          renderHeaderSuggestions();
        });
        hSearchInput.addEventListener('input', renderHeaderSuggestions);
        hSearchInput.addEventListener('keydown', function (e) {
          if (e.key === 'ArrowDown' && hSearchMatches.length) {
            e.preventDefault();
            hSearchActiveIdx = (hSearchActiveIdx + 1) % hSearchMatches.length;
          } else if (e.key === 'ArrowUp' && hSearchMatches.length) {
            e.preventDefault();
            hSearchActiveIdx = (hSearchActiveIdx - 1 + hSearchMatches.length) % hSearchMatches.length;
          } else if (e.key === 'Enter') {
            e.preventDefault();
            if (hSearchActiveIdx >= 0 && hSearchMatches[hSearchActiveIdx]) {
              const chosen = hSearchMatches[hSearchActiveIdx];
              closeHeaderSearch();
              if (window.genzOpenProduct) window.genzOpenProduct(chosen.id);
              else commitHeaderSearchQuery(chosen.name);
            } else if (hSearchInput.value.trim()) {
              commitHeaderSearchQuery(hSearchInput.value);
            }
            return;
          } else {
            return;
          }
          hSearchDrop.querySelectorAll('.hsearch-item').forEach(function (btn, idx) {
            const on = idx === hSearchActiveIdx;
            btn.classList.toggle('is-active', on);
            if (on) btn.scrollIntoView({ block: 'nearest' });
          });
        });

        hSearchClear?.addEventListener('click', function () {
          hSearchInput.value = '';
          hSearchClear.hidden = true;
          renderHeaderSuggestions();
          hSearchInput.focus();
        });

        hSearchDrop.addEventListener('click', function (e) {
          const chip = e.target.closest('[data-hsearch-chip]');
          if (chip) {
            hSearchInput.value = chip.getAttribute('data-hsearch-chip') || '';
            renderHeaderSuggestions();
            hSearchInput.focus();
            return;
          }
          const itemBtn = e.target.closest('[data-hsearch-id]');
          if (itemBtn) {
            const pid = Number(itemBtn.getAttribute('data-hsearch-id'));
            closeHeaderSearch();
            if (window.genzOpenProduct) window.genzOpenProduct(pid);
            return;
          }
          if (e.target.closest('[data-hsearch-all]')) {
            commitHeaderSearchQuery(hSearchInput.value);
          }
        });
      }

      document.querySelectorAll('[data-mega-cat], [data-mega-all]').forEach(function (el) {
        el.addEventListener('click', function () {
          closeMegaMenu();
          closeAllSubMenus();
          navigateTo('catalog');
          if (window.genzBrowseCatalog) {
            if (el.hasAttribute('data-mega-all')) {
              window.genzBrowseCatalog({});
            } else {
              window.genzBrowseCatalog({
                categoryName: el.getAttribute('data-mega-cat') || '',
                query: el.getAttribute('data-mega-q') || '',
                fallbackCategory: el.getAttribute('data-mega-fallback') || '',
                deals: el.getAttribute('data-mega-deals') === '1'
              });
            }
          }
        });
      });

      document.querySelectorAll('[data-nav-deals]').forEach(function (el) {
        el.addEventListener('click', function () {
          closeMegaMenu();
          navigateTo('catalog');
          navLinks.forEach(function (b) { b.classList.remove('active'); });
          document.querySelectorAll('.top-nav [data-nav-deals]').forEach(function (b) { b.classList.add('active'); });
          if (window.genzBrowseCatalog) {
            window.genzBrowseCatalog({ deals: true });
          }
        });
      });

      document.querySelectorAll('[data-route]').forEach(function (el) {
        el.addEventListener('click', function () {
          const r = el.getAttribute('data-route');
          navigateTo(r);
          if (el.classList.contains('quick-search')) {
            setTimeout(function () {
              const qEl = document.getElementById('query');
              document.getElementById('shop')?.scrollIntoView({ behavior: reducedMotion ? 'instant' : 'smooth' });
              qEl?.focus();
            }, 60);
          }
        });
      });

      document.addEventListener('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
          e.preventDefault();
          const inBuilder = document.getElementById('view-builder')?.classList.contains('active');
          if (inBuilder) {
            document.getElementById('builderSearch')?.focus();
          } else if (hSearchInput) {
            hSearchInput.focus();
            hSearchInput.select();
          }
        }
      });

      const topNavEl = document.querySelector('.top-nav');
      function syncDrawerTop() {
        if (!topNavEl) return;
        const bottom = Math.max(56, Math.round(topNavEl.getBoundingClientRect().bottom));
        root.style.setProperty('--drawer-top', bottom + 'px');
      }
      window.addEventListener('resize', syncDrawerTop, { passive: true });
      window.addEventListener('scroll', syncDrawerTop, { passive: true });
      document.querySelector('.announce-close')?.addEventListener('click', function () {
        requestAnimationFrame(syncDrawerTop);
      });
      syncDrawerTop();

      mobileMenuBtn.addEventListener('click', function () {
        syncDrawerTop();
        const isOpen = mobileDrawer.classList.toggle('open');
        mobileMenuBtn.setAttribute('aria-expanded', String(isOpen));
      });

      // CATALOG OVERVIEW CARD FILTER SHORTCUT
      document.querySelectorAll('[data-catalog-cat]').forEach(function (card) {
        card.addEventListener('click', function () {
          const mode = card.getAttribute('data-catalog-cat');
          if (mode === 'builder') {
            navigateTo('builder');
            return;
          }
          if (mode === 'builds') {
            navigateTo('builds');
            return;
          }
          const shopEl = document.getElementById('shop');
          shopEl?.scrollIntoView({ behavior: reducedMotion ? 'instant' : 'smooth' });
        });
      });

      // HOME ACCORDION
      document.querySelectorAll('#homeAccordion .acc-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const item = btn.parentElement;
          const isOpen = item.classList.contains('open');
          document.querySelectorAll('#homeAccordion .acc-item').forEach(function (el) {
            el.classList.remove('open');
            el.querySelector('.acc-icon').textContent = '+';
          });
          if (!isOpen) {
            item.classList.add('open');
            btn.querySelector('.acc-icon').textContent = '−';
          }
        });
      });

      // MODAL CONTROLS
      const infoModal = document.getElementById('infoModal');
      const modalTitle = document.getElementById('modalTitle');
      const modalBody = document.getElementById('modalBody');
      const modalCloseBtn = document.getElementById('modalCloseBtn');

      function openModal(title, htmlContent) {
        modalTitle.textContent = title;
        modalBody.innerHTML = htmlContent;
        infoModal.classList.add('open');
      }

      function closeModal() {
        infoModal.classList.remove('open');
      }

      modalCloseBtn.addEventListener('click', closeModal);
      infoModal.addEventListener('click', function (e) {
        if (e.target === infoModal) closeModal();
      });

      function prefillAndGoToContact(useType, notesPrefix) {
        navigateTo('contact');
        document.querySelectorAll('#primaryUseTags .use-tag').forEach(function (tag) {
          tag.classList.toggle('selected', tag.getAttribute('data-use') === useType);
        });
        if (notesPrefix) {
          document.getElementById('fieldNotes').value = 'INTERESTED IN: ' + notesPrefix + ' — ';
        }
      }

      document.querySelectorAll('[data-prefill]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
          e.stopPropagation();
          const use = btn.getAttribute('data-prefill');
          prefillAndGoToContact(use, use + ' TIER');
        });
      });

      document.querySelectorAll('.build-row[data-build-id]').forEach(function (row) {
        row.addEventListener('click', function (e) {
          if (e.target.closest('button')) return;
          const id = row.getAttribute('data-build-id');
          const spec = buildSpecs[id];
          if (!spec) return;
          openModal(
            spec.title,
            '<p style="font-size:12px;font-weight:700;text-transform:uppercase;margin:0 0 12px;color:var(--yellow);">' + spec.cat + '</p>' +
            '<p style="font-size:14px;line-height:1.5;margin:0 0 20px;">' + spec.summary + '</p>' +
            '<div style="display:flex;flex-wrap:wrap;gap:10px;">' +
              '<button type="button" class="btn-brutal yellow" id="modalSpecBtn"><span>START THIS BUILD</span><span>&#8599;</span></button>' +
              '<button type="button" class="btn-brutal" id="modalBuilderBtn"><span>OPEN 3D BUILDER</span><span>&#8599;</span></button>' +
            '</div>'
          );
          document.getElementById('modalSpecBtn').addEventListener('click', function () {
            closeModal();
            prefillAndGoToContact(spec.use, spec.title);
          });
          document.getElementById('modalBuilderBtn').addEventListener('click', function () {
            closeModal();
            navigateTo('builder');
          });
        });
      });

      document.getElementById('brandSystemBtn')?.addEventListener('click', function () {
        openModal(
          'GENZPC / VISUAL CONSISTENCY SYSTEM',
          '<p style="font-size:13px;font-weight:700;text-transform:uppercase;margin:0 0 14px;">EDITORIAL HAIRLINE GRID (DARK &amp; LIGHT)</p>' +
          '<ul style="padding-left:18px;font-size:13px;line-height:1.6;margin:0 0 18px;">' +
            '<li><strong>Colors:</strong> #080808 Pitch Black, #141414 Charcoal Surface, #FFD400 Brand Yellow-Gold, #FFFFFF Crisp White.</li>' +
            '<li><strong>Typography:</strong> Space Grotesk (Geometric UI &amp; Grid Copy) + Anton (Condensed Display All Caps).</li>' +
            '<li><strong>Grid Rules:</strong> 1px solid hairline borders, 0px border-radius, Dark &amp; Light mode toggle.</li>' +
          '</ul>' +
          '<button type="button" class="btn-brutal yellow" id="goToGuidesBtn"><span>OPEN BRAND GUIDES PAGE</span><span>&#8599;</span></button>'
        );
        document.getElementById('goToGuidesBtn').addEventListener('click', function () {
          closeModal();
          navigateTo('guides');
        });
      });

      document.addEventListener('shop-route', function (e) { navigateTo(e.detail); });
      function restoreRoute() {
        closeModal();
        document.querySelector('dialog[open]')?.close();
        const product = location.pathname.match(/^\/products\/(\d+)$/);
        navigateTo(product ? 'catalog' : (location.hash.slice(1) || 'home'), false);
        if (product) document.dispatchEvent(new CustomEvent('product', { detail: Number(product[1]) }));
      }
      window.addEventListener('popstate', restoreRoute);
      if (location.hash || location.pathname.startsWith('/products/')) restoreRoute();
      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeModal();
      });
      document.querySelectorAll('.build-row[data-build-id]').forEach(function (row) {
        if (row.querySelector('button')) return;
        row.tabIndex = 0;
        row.setAttribute('role', 'button');
        row.addEventListener('keydown', function (e) {
          if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); row.click(); }
        });
      });

      async function submitForm(form, url, data) {
        
        const button = form.querySelector('button[type=submit]');
        button.disabled = true;
        try {
          const response = await fetch(url, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
            },
            body: JSON.stringify(data)
          });
          if (response.ok) return true;
          showToast(response.status === 429 ? 'PLEASE WAIT BEFORE TRYING AGAIN.' : 'CHECK YOUR DETAILS AND TRY AGAIN.');
        } catch {
          showToast('CONNECTION UNAVAILABLE. PLEASE TRY AGAIN.');
        } finally {
          button.disabled = false;
        }
        return false;
      }

      // CONTACT FORM INTERACTION
      document.querySelectorAll('#primaryUseTags .use-tag').forEach(function (tag) {
        tag.addEventListener('click', function () {
          document.querySelectorAll('#primaryUseTags .use-tag').forEach(function (t) {
            t.classList.remove('selected');
          });
          tag.classList.add('selected');
        });
      });

      document.getElementById('buildInquiryForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const receipt = document.getElementById('specReceipt');
        receipt.classList.remove('visible');
        const name = document.getElementById('fieldName').value.trim();
        const contact = document.getElementById('fieldContact').value.trim();
        const budget = document.getElementById('fieldBudget').value.trim();
        const notes = document.getElementById('fieldNotes').value.trim();
        const selectedTag = document.querySelector('#primaryUseTags .use-tag.selected');
        const primaryUse = selectedTag ? selectedTag.getAttribute('data-use') : 'GAMING';

        if (!name || !contact || !budget) {
          showToast('PLEASE FILL IN NAME, CONTACT & TARGET BUDGET.');
          return;
        }

        if (!await submitForm(e.target, '/build-inquiries', { name, contact, budget, notes, use: primaryUse })) return;
        e.target.reset();
        receipt.innerHTML =
          '<div style="font-size:12px;font-weight:700;text-transform:uppercase;margin-bottom:8px;">CUSTOM SPEC REQUEST LOGGED &#10003;</div>' +
          '<div style="font-size:13px;line-height:1.5;">' +
            '<strong>CLIENT:</strong> ' + escapeHtml(name) + '<br>' +
            '<strong>CONTACT:</strong> ' + escapeHtml(contact) + '<br>' +
            '<strong>PRIMARY USE:</strong> ' + escapeHtml(primaryUse) + '<br>' +
            '<strong>TARGET BUDGET:</strong> ' + escapeHtml(budget) +
            (notes ? '<br><strong>REQUIREMENTS:</strong> ' + escapeHtml(notes) : '') +
          '</div>';
        receipt.classList.add('visible');
        showToast('CUSTOM SPEC REQUEST RECEIVED!');
      });

      // NEWSLETTER & SOCIALS
      document.getElementById('newsletterForm')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const emailInput = document.getElementById('newsletterEmail');
        if (!emailInput.value.trim()) return;
        if (!await submitForm(e.target, '/newsletter', { email: emailInput.value.trim() })) return;
        showToast('SUBSCRIPTION SAVED.');
        emailInput.value = '';
      });

      document.querySelectorAll('.social-btn[data-social]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          showToast(btn.getAttribute('data-social').toUpperCase() + ' LINK COMING SOON.');
        });
      });

      function escapeHtml(str) {
        return str.replace(/[&<>"']/g, function (m) {
          return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
        });
      }

      // TOP ANNOUNCEMENT 1-LINE SLIDER
      const announceBar = document.getElementById('announceBar');
      const announceTrack = document.getElementById('announceTrack');
      if (announceBar && announceTrack) {
        const slides = Array.from(announceTrack.querySelectorAll('.announce-slide'));
        if (slides.length > 1) {
          let announceIdx = 0;
          let announcePaused = false;
          let announceTimer = null;

          function goAnnounce(nextIdx) {
            announceIdx = (nextIdx + slides.length) % slides.length;
            announceTrack.style.transform = 'translate3d(-' + (announceIdx * 100) + '%, 0, 0)';
            slides.forEach(function (s, idx) {
              const active = idx === announceIdx;
              s.classList.toggle('is-active', active);
              if (active) s.removeAttribute('aria-hidden');
              else s.setAttribute('aria-hidden', 'true');
            });
          }

          function restartAnnounceTimer() {
            clearInterval(announceTimer);
            if (reducedMotion) return;
            announceTimer = setInterval(function () {
              if (!announcePaused && !document.hidden && !announceBar.hidden) {
                goAnnounce(announceIdx + 1);
              }
            }, 4200);
          }

          announceBar.querySelectorAll('[data-announce-dir]').forEach(function (btn) {
            btn.addEventListener('click', function () {
              goAnnounce(announceIdx + Number(btn.getAttribute('data-announce-dir') || 1));
              restartAnnounceTimer();
            });
          });
          announceBar.addEventListener('mouseenter', function () { announcePaused = true; });
          announceBar.addEventListener('mouseleave', function () { announcePaused = false; });
          announceBar.addEventListener('focusin', function () { announcePaused = true; });
          announceBar.addEventListener('focusout', function () { announcePaused = false; });
          restartAnnounceTimer();
        }
      }

      // HOMEPAGE BRAND-FLOW VIDEO PLAYBACK MANAGEMENT (Save-Data & slow-network aware)
      const brandFlowVideo = document.getElementById('homeBrandFlowVideo');
      function shouldSkipBackgroundVideo() {
        if (reducedMotion) return true;
        if (brandFlowVideo?.getAttribute('data-save-data') === '1') return true;
        const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        if (conn && (conn.saveData || /^(slow-2g|2g|3g)$/.test(conn.effectiveType || ''))) return true;
        return false;
      }
      function syncBrandFlowPlayback() {
        if (!brandFlowVideo) return;
        const onHome = document.getElementById('view-home')?.classList.contains('active');
        const isDark = root.getAttribute('data-theme') !== 'light';
        if (!shouldSkipBackgroundVideo() && onHome && isDark && !document.hidden) {
          if (!brandFlowVideo.getAttribute('src') && brandFlowVideo.dataset.src) {
            brandFlowVideo.setAttribute('src', brandFlowVideo.dataset.src);
          }
          brandFlowVideo.play().catch(function () {});
        } else {
          brandFlowVideo.pause();
        }
      }
      document.addEventListener('page-change', syncBrandFlowPlayback);
      document.addEventListener('visibilitychange', syncBrandFlowPlayback);
      new MutationObserver(syncBrandFlowPlayback).observe(root, { attributes: true, attributeFilter: ['data-theme'] });
      syncBrandFlowPlayback();

      updateScrollRuler();
    })();
