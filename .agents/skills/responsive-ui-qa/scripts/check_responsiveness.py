#!/usr/bin/env python3
"""
GENZPC Automated Responsive UI/UX Verification Gate (Playwright).

Exits 0 when all viewports, zoom breakpoints, secondary pages, touch targets,
drawer/mega-menu interactions, and Save-Data guards pass. Exits 1 with exact
diagnostics on any regression.
"""

import argparse
import json
import os
import sys
from playwright.sync_api import sync_playwright

VIEWPORTS = [
    {"id": "compact_320", "name": "Compact 320px", "w": 320, "h": 568, "dpr": 2, "mobile": True, "touch": True},
    {"id": "fold_cover_344", "name": "Fold Cover (344x882)", "w": 344, "h": 882, "dpr": 2.5, "mobile": True, "touch": True},
    {"id": "iphone_se", "name": "iPhone SE (375x667)", "w": 375, "h": 667, "dpr": 2, "mobile": True, "touch": True},
    {"id": "iphone_16", "name": "iPhone 16 (393x852)", "w": 393, "h": 852, "dpr": 3, "mobile": True, "touch": True},
    {"id": "mobile_landscape", "name": "Mobile Landscape (852x393)", "w": 852, "h": 393, "dpr": 3, "mobile": True, "touch": True},
    {"id": "zoom_200", "name": "200% Zoom Reflow (720x450)", "w": 720, "h": 450, "dpr": 2, "mobile": False, "touch": False},
    {"id": "ipad_mini", "name": "iPad Mini (768x1024)", "w": 768, "h": 1024, "dpr": 2, "mobile": True, "touch": True},
    {"id": "surface_portrait", "name": "Surface Pro 10 Portrait (912x1368)", "w": 912, "h": 1368, "dpr": 2, "mobile": False, "touch": True},
    {"id": "zoom_150", "name": "150% Zoom (960x600)", "w": 960, "h": 600, "dpr": 1.5, "mobile": False, "touch": False},
    {"id": "ipad_pro_13", "name": "iPad Pro 13 (1032x1376)", "w": 1032, "h": 1376, "dpr": 2, "mobile": False, "touch": True},
    {"id": "zoom_125", "name": "125% Zoom Laptop (1152x720)", "w": 1152, "h": 720, "dpr": 1.25, "mobile": False, "touch": False},
    {"id": "nest_hub_max", "name": "Nest Hub Max (1280x800)", "w": 1280, "h": 800, "dpr": 2, "mobile": False, "touch": True},
    {"id": "laptop_1366", "name": "Laptop HD (1366x768)", "w": 1366, "h": 768, "dpr": 1, "mobile": False, "touch": False},
    {"id": "desktop_1440", "name": "Desktop (1440x900)", "w": 1440, "h": 900, "dpr": 1, "mobile": False, "touch": False},
    {"id": "desktop_1920", "name": "Full HD (1920x1080)", "w": 1920, "h": 1080, "dpr": 1, "mobile": False, "touch": False},
]

CHECK_JS = """
() => {
  const vw = window.innerWidth;
  const docW = document.documentElement.scrollWidth;
  const horizOverflowPx = Math.max(0, Math.round(docW - vw));

  // Header clipping & sibling overlap check (supports 1-row and 2-row headers)
  const headerIssues = [];
  const topNav = document.querySelector('.top-nav');
  if (topNav) {
    const visibleItems = Array.from(topNav.querySelectorAll('.nav-logo, .header-search-box, .nav-link, .nav-cta, .mobile-menu-btn, .theme-toggle, .quick-search, .nav-util-inline'))
      .filter(el => {
        const s = getComputedStyle(el);
        const r = el.getBoundingClientRect();
        return s.display !== 'none' && s.visibility !== 'hidden' && r.width > 0 && r.height > 0 && !el.closest('#shopMegaMenu, .nav-sub-menu, .header-search-dropdown');
      });
    for (const el of visibleItems) {
      const r = el.getBoundingClientRect();
      if (r.right > vw + 1.5 || r.left < -1.5) {
        headerIssues.push('header item clipped: ' + (el.textContent || el.getAttribute('aria-label') || el.className).trim().slice(0, 28) + ' (right=' + Math.round(r.right) + ', vw=' + vw + ')');
      }
    }
    const rowContainers = Array.from(topNav.querySelectorAll('.header-row-1, .header-row-2'));
    for (const row of (rowContainers.length ? rowContainers : [topNav])) {
      if (getComputedStyle(row).display === 'none') continue;
      const direct = Array.from(row.children).filter(el => {
        const s = getComputedStyle(el);
        return s.display !== 'none' && s.position !== 'absolute' && el.getBoundingClientRect().width > 0;
      });
      for (let i = 0; i < direct.length; i++) {
        for (let j = i + 1; j < direct.length; j++) {
          const a = direct[i].getBoundingClientRect();
          const b = direct[j].getBoundingClientRect();
          const xo = Math.min(a.right, b.right) - Math.max(a.left, b.left);
          const yo = Math.min(a.bottom, b.bottom) - Math.max(a.top, b.top);
          if (xo > 2 && yo > 2) {
            headerIssues.push('header row overlap (' + Math.round(xo) + 'px)');
          }
        }
      }
    }
  }

  // Side rails (.networks & .positions) vs .site-frame and .readout
  const frame = document.querySelector('.site-frame');
  const net = document.querySelector('.networks');
  const pos = document.querySelector('.positions');
  let leftOverlapPx = 0;
  let labelFrameOverlapPx = 0;
  let readoutOverlapPx = 0;
  const rulerVisible = !!(pos && !pos.hidden && getComputedStyle(pos).display !== 'none');
  const networksVisible = !!(net && getComputedStyle(net).display !== 'none');

  if (frame) {
    const fr = frame.getBoundingClientRect();
    if (networksVisible) {
      const nr = net.getBoundingClientRect();
      if (nr.width > 0 && nr.right > fr.left + 1) {
        leftOverlapPx = Math.round(nr.right - fr.left);
      }
    }
    if (rulerVisible) {
      const rd = pos.querySelector('.readout');
      const rr = rd ? rd.getBoundingClientRect() : null;
      for (const btn of pos.querySelectorAll('button')) {
        const br = btn.getBoundingClientRect();
        if (br.left < fr.right - 1) {
          labelFrameOverlapPx = Math.max(labelFrameOverlapPx, Math.round(fr.right - br.left));
        }
        if (rr) {
          const vo = Math.min(rr.bottom, br.bottom) - Math.max(rr.top, br.top);
          const ho = Math.min(rr.right, br.right) - Math.max(rr.left, br.left);
          if (vo > 1 && ho > 1) {
            readoutOverlapPx = Math.max(readoutOverlapPx, Math.round(vo));
          }
        }
      }
    }
  }

  // Broken visible images
  const brokenImages = [];
  for (const img of document.querySelectorAll('img')) {
    const r = img.getBoundingClientRect();
    if (r.width === 0 && r.height === 0) continue;
    if (img.complete && img.naturalWidth === 0) {
      brokenImages.push(img.getAttribute('src') || 'unknown');
    }
  }

  // Mobile/touch target audit (<= 980px, minimum 32x32px; slim announcement bar buttons fill bar height >= 26px)
  const smallTargets = [];
  if (vw <= 980) {
    for (const el of document.querySelectorAll('header button, header a, .announce-bar button, #view-home.active button, #view-home.active a')) {
      const s = getComputedStyle(el);
      if (s.display === 'none' || s.visibility === 'hidden') continue;
      const r = el.getBoundingClientRect();
      if (r.width === 0 || r.height === 0) continue;
      const inAnnounce = !!el.closest('.announce-bar');
      const minH = inAnnounce ? 25.5 : 31.5;
      if (r.width < 31.5 || r.height < minH) {
        smallTargets.push(((el.getAttribute('aria-label') || el.textContent || el.tagName).trim().replace(/\\s+/g, ' ').slice(0, 28)) + ' (' + Math.round(r.width) + 'x' + Math.round(r.height) + ')');
      }
    }
  }

  return {
    vw,
    horizOverflowPx,
    headerIssues,
    leftOverlapPx,
    labelFrameOverlapPx,
    readoutOverlapPx,
    rulerVisible,
    networksVisible,
    brokenImages,
    smallTargets,
  };
}
"""


def launch_browser(p):
    for kwargs in ({"channel": "msedge", "headless": True}, {"headless": True}):
        try:
            return p.chromium.launch(**kwargs)
        except Exception:
            continue
    raise RuntimeError("Could not launch Chromium or Microsoft Edge via Playwright.")


def main():
    parser = argparse.ArgumentParser(description="GENZPC Playwright Responsive UI/UX Gate")
    parser.add_argument("--base-url", default="http://127.0.0.1:8138", help="Target base URL")
    parser.add_argument("--screenshots", default="", help="Optional directory to save verification screenshots")
    parser.add_argument("--json-out", default="", help="Optional path to save JSON report")
    args = parser.parse_args()

    base_url = args.base_url.rstrip("/")
    shot_dir = args.screenshots.strip()
    if shot_dir:
        os.makedirs(shot_dir, exist_ok=True)

    failures = []
    report = {"base_url": base_url, "viewports": [], "secondary_pages": [], "guards": [], "failures": failures}

    with sync_playwright() as p:
        browser = launch_browser(p)

        # 1. Multi-Viewport & Zoom Matrix
        for vp in VIEWPORTS:
            ctx = browser.new_context(
                viewport={"width": vp["w"], "height": vp["h"]},
                device_scale_factor=vp["dpr"],
                is_mobile=vp["mobile"],
                has_touch=vp["touch"],
            )
            page = ctx.new_page()
            console_errs, page_errs, http_errs = [], [], []
            page.on("console", lambda m: console_errs.append(m.text) if m.type == "error" else None)
            page.on("pageerror", lambda e: page_errs.append(str(e)))
            page.on("response", lambda r: http_errs.append(f"{r.status} {r.url}") if r.status >= 400 else None)

            page.goto(base_url + "/", wait_until="load", timeout=25000)
            page.wait_for_timeout(240)
            m = page.evaluate(CHECK_JS)

            vp_fails = []
            if m["horizOverflowPx"] > 1:
                vp_fails.append(f"horizOverflowPx={m['horizOverflowPx']}")
            if m["headerIssues"]:
                vp_fails.extend(m["headerIssues"])
            if m["leftOverlapPx"] > 0:
                vp_fails.append(f"leftOverlapPx={m['leftOverlapPx']}")
            if m["labelFrameOverlapPx"] > 0:
                vp_fails.append(f"labelFrameOverlapPx={m['labelFrameOverlapPx']}")
            if m["readoutOverlapPx"] > 0:
                vp_fails.append(f"readoutOverlapPx={m['readoutOverlapPx']}")
            if m["brokenImages"]:
                vp_fails.append(f"brokenImages={m['brokenImages']}")
            if m["smallTargets"]:
                vp_fails.append(f"smallTargets={m['smallTargets']}")
            if console_errs:
                vp_fails.append(f"consoleErrors={console_errs[:3]}")
            if page_errs:
                vp_fails.append(f"pageErrors={page_errs[:3]}")
            if http_errs:
                vp_fails.append(f"httpErrors={http_errs[:3]}")
            if vp["w"] <= 980 and (m["rulerVisible"] or m["networksVisible"]):
                vp_fails.append("side rails should be hidden <=980px")
            if vp["w"] > 980 and not m["rulerVisible"]:
                vp_fails.append("interactive ruler should be visible >980px")

            if shot_dir and vp["id"] in ("iphone_16", "zoom_125", "nest_hub_max", "laptop_1366", "desktop_1440"):
                page.screenshot(path=os.path.join(shot_dir, f"verify_{vp['id']}.png"))

            if vp_fails:
                failures.append({"scope": vp["name"], "issues": vp_fails})
            report["viewports"].append({"id": vp["id"], "name": vp["name"], "passed": not vp_fails, "issues": vp_fails, "metrics": m})
            ctx.close()

        # 2. Mobile Drawer Top Offset & Mobile PC Builder Check (iPhone 16)
        mctx = browser.new_context(viewport={"width": 393, "height": 852}, device_scale_factor=3, is_mobile=True, has_touch=True)
        mpage = mctx.new_page()
        mpage.goto(base_url + "/", wait_until="load", timeout=25000)
        mpage.wait_for_timeout(200)
        mpage.locator("#mobileMenuBtn").click()
        mpage.wait_for_timeout(200)
        drawer_check = mpage.evaluate("""() => {
          const nav = document.querySelector('.top-nav').getBoundingClientRect();
          const firstBtn = document.querySelector('#mobileDrawer button');
          const br = firstBtn.getBoundingClientRect();
          return {
            navBottom: Math.round(nav.bottom),
            firstBtnText: firstBtn.textContent.trim(),
            firstBtnTop: Math.round(br.top),
            obscuredPx: Math.max(0, Math.round(nav.bottom - br.top))
          };
        }""")
        if shot_dir:
            mpage.screenshot(path=os.path.join(shot_dir, "verify_mobile_drawer.png"))
        drawer_ok = drawer_check["obscuredPx"] <= 1
        if not drawer_ok:
            failures.append({"scope": "Mobile Drawer Offset", "issues": [f"first item '{drawer_check['firstBtnText']}' obscured by {drawer_check['obscuredPx']}px"]})
        report["guards"].append({"name": "Mobile Drawer Top Offset", "passed": drawer_ok, "details": drawer_check})

        # Mobile PC Builder zero-overflow check
        mpage.locator('#mobileDrawer [data-route="builder"]').first.click()
        mpage.wait_for_timeout(300)
        builder_over = mpage.evaluate("Math.max(0, Math.round(document.documentElement.scrollWidth - window.innerWidth))")
        if shot_dir:
            mpage.screenshot(path=os.path.join(shot_dir, "verify_mobile_builder.png"))
        if builder_over > 1:
            failures.append({"scope": "Mobile PC Builder", "issues": [f"horizOverflowPx={builder_over}"]})
        report["guards"].append({"name": "Mobile PC Builder Layout", "passed": builder_over <= 1, "details": {"horizOverflowPx": builder_over}})
        mctx.close()

        # 3. Desktop SHOP Mega-Menu Hover + Immediate Click Guard (1440x900)
        dctx = browser.new_context(viewport={"width": 1440, "height": 900})
        dpage = dctx.new_page()
        dpage.goto(base_url + "/", wait_until="load", timeout=25000)
        dpage.wait_for_timeout(200)
        dpage.hover("#shopMegaTrigger")
        dpage.wait_for_timeout(80)
        dpage.locator("#shopMegaTrigger").dispatch_event("click")
        dpage.wait_for_timeout(120)
        mega_still_open = dpage.locator("#shopMegaMenu").is_visible()
        if not mega_still_open:
            failures.append({"scope": "SHOP Mega-Menu Hover+Click", "issues": ["mega menu collapsed on immediate click after mouseenter"]})
        report["guards"].append({"name": "SHOP Mega-Menu Hover+Click Race", "passed": mega_still_open})

        # Sticky header stays pinned at top:0 while announcement bar scrolls out of view
        dpage.keyboard.press("Escape")
        dpage.evaluate("window.scrollTo(0, 240)")
        dpage.wait_for_timeout(120)
        sticky_check = dpage.evaluate("""() => {
          const navTop = Math.round(document.querySelector('.top-nav').getBoundingClientRect().top);
          const ann = document.getElementById('announceBar');
          const annBottom = (ann && !ann.hidden) ? Math.round(ann.getBoundingClientRect().bottom) : 0;
          return { navTop, annBottom };
        }""")
        sticky_ok = abs(sticky_check["navTop"]) <= 1 and sticky_check["annBottom"] <= 1
        if not sticky_ok:
            failures.append({"scope": "Sticky Header & Hide Announcement on Scroll", "issues": [f"navTop={sticky_check['navTop']}, annBottom={sticky_check['annBottom']}"]})
        report["guards"].append({"name": "Sticky Header Pins & Announcement Scrolls Away", "passed": sticky_ok, "details": sticky_check})
        dctx.close()

        # 4. Save-Data: on Background Video Skip Guard
        sctx = browser.new_context(viewport={"width": 1440, "height": 900}, extra_http_headers={"Save-Data": "on"})
        spage = sctx.new_page()
        video_requested = False

        def on_req(req):
            nonlocal video_requested
            if "brand-flow.mp4" in req.url:
                video_requested = True

        spage.on("request", on_req)
        spage.goto(base_url + "/", wait_until="load", timeout=25000)
        spage.wait_for_timeout(300)
        if video_requested:
            failures.append({"scope": "Save-Data: on Video Guard", "issues": ["brand-flow.mp4 was requested despite Save-Data: on"]})
        report["guards"].append({"name": "Save-Data: on Skips Background Video", "passed": not video_requested})
        sctx.close()

        # 5. Secondary Standalone Routes (/account, /support, /policies, /admin/login)
        for label, w, h, mob in [("Mobile 375", 375, 667, True), ("Desktop 1440", 1440, 900, False)]:
            pctx = browser.new_context(viewport={"width": w, "height": h}, is_mobile=mob, has_touch=mob)
            ppage = pctx.new_page()
            for route in ("/account", "/support", "/policies", "/admin/login"):
                resp = ppage.goto(base_url + route, wait_until="load", timeout=20000)
                ppage.wait_for_timeout(120)
                over = ppage.evaluate("Math.max(0, Math.round(document.documentElement.scrollWidth - window.innerWidth))")
                ok = resp is not None and resp.status == 200 and over <= 1
                if not ok:
                    failures.append({"scope": f"{route} @ {label}", "issues": [f"status={resp.status if resp else 0}, horizOverflowPx={over}"]})
                report["secondary_pages"].append({"route": route, "viewport": label, "status": resp.status if resp else 0, "horizOverflowPx": over, "passed": ok})
            pctx.close()

        browser.close()

    if args.json_out:
        os.makedirs(os.path.dirname(os.path.abspath(args.json_out)), exist_ok=True)
        with open(args.json_out, "w", encoding="utf-8") as f:
            json.dump(report, f, indent=2)

    if failures:
        print(f"RESPONSIVENESS GATE FAILED ({len(failures)} failing check(s)):")
        for item in failures:
            print(f"  - {item['scope']}: {', '.join(item['issues'])}")
        sys.exit(1)

    print(f"ALL CHECKS PASSED ({len(VIEWPORTS)} viewports + {len(report['guards'])} UX/Save-Data guards + {len(report['secondary_pages'])} secondary route checks)")
    sys.exit(0)


if __name__ == "__main__":
    main()
