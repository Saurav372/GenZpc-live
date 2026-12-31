---
name: responsive-ui-qa
description: >-
  Run automated Playwright multi-resolution, browser zoom (125%–200%),
  Save-Data network, touch-target, and interactive layout regression checks
  across mobile, foldable, tablet, smart display, and desktop viewports.
  Use after ANY UI, UX, CSS, Blade view, or frontend JS change before
  committing or deploying.
---

# Responsive UI/UX Verification Gate (`responsive-ui-qa`)

Run this workflow after modifying any Blade template, CSS stylesheet, or frontend JavaScript in the GENZPC application to guarantee zero responsive, zoom, clipping, overlap, or data-saver regressions.

## Prerequisites

- Python Playwright (`playwright`) installed with Microsoft Edge (`channel="msedge"`) or Chromium available.
- A running local Laravel server (or target URL passed via `--base-url`).

## Procedure

1. **Start a temporary local server** (if testing local uncommitted edits) pointing at `public/` via a lightweight router, or pass `--base-url https://genzpc.com` when auditing live production.
2. **Execute the Playwright responsiveness gate**:
   ```powershell
   python .agents/skills/responsive-ui-qa/scripts/check_responsiveness.py --base-url http://127.0.0.1:8138
   ```
   Pass `--screenshots <folder>` whenever you want fresh visual verification screenshots (e.g., `125%` zoom, mobile drawer, mobile PC builder, tablet, and desktop) to inspect visually.
3. **Evaluate the exit code and diagnostics**:
   - **Exit code `0`**: Every viewport, secondary page (`/account`, `/support`, `/policies`, `/admin/login`), zoom breakpoint (`125%`, `150%`, `200%`), mobile drawer offset, desktop `SHOP` mega-menu hover+click check, `Save-Data: on` video guard, and mobile touch-target check passed.
   - **Non-zero exit code (`1`)**: Read the exact failing check(s) printed by the script, fix the root cause in CSS/JS/Blade, and re-run until the script exits `0`.
4. **Visually inspect modified screens**: For major layout or component changes, re-run with `--screenshots` and visually inspect the changed viewport PNGs before committing and deploying.

## What the Script Enforces

- **14 Viewports & Zoom Scales**: `320×568`, `344×882` (Fold Cover), `375×667` (iPhone SE), `393×852` (iPhone 16), `852×393` (Mobile Landscape), `768×1024` (iPad Mini), `912×1368` (Surface Pro 10 Portrait), `1032×1376` (iPad Pro 13), `1152×720` (125% Zoom), `960×600` (150% Zoom), `720×450` (200% Zoom), `1280×800` (Nest Hub Max), `1366×768` (Laptop HD), `1440×900` (Desktop), and `1920×1080` (Full HD).
- **Layout Invariants**: `0 px` horizontal overflow (`scrollWidth <= innerWidth + 1`), `0 px` header child clipping/overlap, `0 px` left `.networks` & right `.positions` ruler/label overlap with `.site-frame` or `.readout`, `0` broken images, and `0` console/JS/HTTP errors.
- **Interactive & Network Guards**:
  - Mobile `#mobileDrawer` first item (`HOME`) starts strictly below `.top-nav` bottom (`no top obstruction`).
  - Desktop `SHOP ▾` mega-menu remains open if clicked immediately after `mouseenter`.
  - `Save-Data: on` requests do **not** download `brand-flow.mp4`.
  - Touch targets (`<= 980px`) on header, announcement bar, and section CTAs are at least `32×32 px`.
- **Secondary Standalone Routes**: `/account`, `/support`, `/policies`, and `/admin/login` checked at `375×667` and `1440×900`.
