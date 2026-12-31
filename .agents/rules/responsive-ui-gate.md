---
description: Enforce automated Playwright multi-viewport responsiveness, zoom, and Save-Data verification on every UI/UX change before finalizing or deploying.
---

# GENZPC Responsive UI/UX Quality Gate

Whenever you create or modify any frontend UI, layout, navigation, Blade view (`resources/views/*.blade.php`), stylesheet (`public/*.css`, `public/home/*.css`), or storefront script (`public/*.js`, `public/home/*.js`):

1. **Mandatory Verification Before Commit/Deploy**:
   - You MUST load and follow the `responsive-ui-qa` skill (`.agents/skills/responsive-ui-qa/SKILL.md`) and run its Playwright gate script (`.agents/skills/responsive-ui-qa/scripts/check_responsiveness.py`).
   - Do not consider a UI/UX task complete until the script exits with code `0` (`ALL CHECKS PASSED`).

2. **Non-Negotiable Responsive Invariants**:
   - **Zero horizontal overflow (`scrollWidth <= innerWidth + 1`)** across Mobile (`320px`–`440px`), Foldables (`344px` cover & `768px`/`882px` unfolded), Tablets (`768px`–`1032px`), Smart Displays (`1280px`), Desktops (`1366px`–`2560px`), and Browser Zoom (`125%` / `1152px`, `150%` / `960px`, `200%` / `720px`).
   - **Zero header clipping or overlap**: All visible `.top-nav` children (logo, links, toggles, cart, sign-in, CTA, `MENU`) must remain inside the viewport (`right <= vw + 1`) without overlapping each other, including at `125%` Windows/browser display scaling (`1152px`).
   - **Dynamic mobile drawer top offset**: `.mobile-drawer.open` must open strictly below `.top-nav` (`--drawer-top`) so the first menu row (`HOME`) is never obscured by the sticky header or announcement bar.
   - **Zero sidebar/ruler collisions**: At `> 980px`, `.networks` (left edge) and `.positions` (right interactive ruler + section pills + `.readout` odometer) must maintain `0 px` overlap with `.site-frame` and with each other; at `<= 980px`, both must stay hidden and native scrollbars must remain active.
   - **Accessible touch targets**: Visible header, announcement, and section CTA buttons on touch viewports (`<= 980px`) must be at least `32×32 px`.
   - **Data-saver & slow-network respect**: Heavy ambient media (such as `brand-flow.mp4`) must not download when `Save-Data: on` or `2g`/`3g` connections or `prefers-reduced-motion: reduce` are active.
   - **Zero runtime errors**: `0` console errors, `0` uncaught JS exceptions, `0` broken images, and `0` HTTP `4xx`/`5xx` asset failures.
