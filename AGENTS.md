# TapTapos AGENTS.md

TapTapos is a POS/kiosk system for Filipino F&B businesses. Deployed on InfinityFree at `taptapos.gt.tc`.

## Project context

- **Deploy folder**: `C:\Users\Dave\Downloads\latest to upload` (this folder). Upload entirety to InfinityFree `htdocs/`
- **DB**: InfinityFree MySQL `sql306.infinityfree.com`, db `if0_41350245_taptapos`
- **App domain**: `taptapos.gt.tc`
- **InfinityFree bot protection** intercepts `.json` requests; the SW serves manifests from embedded code to bypass this
- **After file uploads**, the user must visit `https://taptapos.gt.tc/api/migrate.php` while logged in as admin to create new DB columns/tables

## Critical AI instructions

- **After every update**, list the exact files you changed (e.g. `admin/businesses.html`, `assets/css/style.css`) so the user knows what was modified
- **Reference file**: `Session Memory/taptapos/session_memory.md` is the source of truth for what was done — read it to understand the project history and update it after each session

## Build / lint / test

No build system or test framework is set up. The project is pure PHP + vanilla JS + CSS. To validate changes:

- **PHP syntax check**: `php -l path/to/file.php` (check for parse errors)
- **No JS linter** — manually verify in browsers. Check console for errors
- **No test suite** — test manually via the admin web UI and kiosk flow
- **Composer** (if deps change): `composer update --no-dev` in deploy folder, then upload `vendor/`
- **Service worker**: bump `CACHE` version constant (e.g. `tt-v5` → `tt-v6`) and bump `?v=` timestamps on HTML pages when assets change

## Code style

### General

- **Indentation**: 2 spaces. No tabs
- **Encoding**: UTF-8
- **Line length**: soft limit ~100 chars for readability
- **Semicolons**: always required (PHP, JS)
- **Strict mode**: `declare(strict_types=1);` at top of every PHP endpoint file
- **No framework** — vanilla PHP backend, vanilla JS frontend

### PHP

- **Naming**: `tt_` prefix for all custom functions + snake_case (`tt_db()`, `tt_fail()`, `tt_store_id()`). PascalCase for classes (`RuntimeException`). snake_case for variables (`$order_no`, `$customer_name`). snake_case for DB columns (`payment_kind`, `is_available`)
- **File names**: kebab-case (`update_status.php`, `forgot-password.php`)
- **Imports**: `require __DIR__ . '/../_bootstrap.php';` at top of endpoints. No `use` statements for global helpers since they're defined in `_bootstrap.php`. Use `require_once` for library includes
- **Response helpers**: Use `tt_ok($data)` for success, `tt_fail(string $error, string $message, int $code)` for errors. Never echo raw JSON
- **Error handling**: Catch `Throwable`, call `$db->rollBack()` if in a transaction, then `tt_fail()`. Use individual try/catch for non-fatal steps. Log to `error_log()` with `[TapTapos]` or `[TapTapos Push]` prefix
- **DB**: Always use PDO prepared statements. Use `FOR UPDATE` row locks inside transactions. Use `tt_db()` for the connection. Use `tt_decimal()` to format money values
- **Input**: Use `tt_input()` to parse request body (handles JSON/POST/GET). Use `tt_str()` for string sanitization. Use `tt_require_auth()` for protected endpoints. Use `tt_require_method()` to restrict HTTP methods
- **No client trust**: Re-fetch product prices server-side in `create.php`
- **Config**: in `_config.php` returned as array, consumed via `global $CONFIG`

### JavaScript

- **Naming**: PascalCase for namespace/class objects (`TT`, `TTShell`, `TTFavicon`, `TTfmt`, `APIError`, `Cart`). camelCase for functions and variables (`kioskSlug()`, `deviceKey`, `load()`). `tt` prefix for standalone helper functions (`ttToast()`, `ttCacheClear()`)
- **File names**: kebab-case (`api.js`, `shell.js`, `favicon-badge.js`)
- **API**: All API calls go through `TT.request()` which returns promises. Use `TT.*` convenience methods (`TT.createOrder()`, `TT.listOrders()`, etc.)
- **Error handling**: Catch API errors with `try/catch` and display via `ttToast(e.message, 'error')` or `showErr()`. `APIError` class carries `code`, `message`, `status`, `payload`
- **Formatting**: Use `TTfmt.money()` for currency, `TTfmt.date()` for timestamps, `TTfmt.escape()` for HTML escaping
- **No jQuery** — vanilla DOM APIs only (`querySelector`, `innerHTML`, `textContent`, etc.)
- **Sidebar shell**: All admin pages use `TTShell.init(activePage)` which loads store data and renders the nav. CSS theme vars applied via `TTShell.applyTheme()`. Order polling via `_initOrderPoll()` (15s interval, badge + vibration). Push subscription via `_initPush()`
- **No modules/imports** — all JS is global scope, loaded via `<script>` tags in HTML

### CSS

- **Custom properties**: `--tt-` prefix for admin, `--k-` prefix for kiosk. kebab-case (`--tt-primary`, `--tt-base-font-size`, `--k-bg`)
- **Class naming**: kebab-case with prefixes (`btn-primary`, `queue-card`, `sb-nav`, `k-app`, `k-header`, `k-pay-opt`). Admin classes use no prefix or `sb-`/`tt-`, kiosk classes use `k-`
- **Formatting**: one property per line, 2-space indent, space after colon
- **No preprocessor** — plain CSS only

### HTML

- **File names**: kebab-case (`orders.html`, `reset-password.html`, `kiosk-preview.html`)
- **PWA manifest**: injected via inline script that registers SW, then appends manifest `<link>`. All 18 HTML files follow same pattern
- **Version cache-busting**: CSS/JS references append `?v=TIMESTAMP` (e.g. `style.css?v=1779900200`). Bump when assets change
- **IDs**: camelCase (`orderBadge`, `storePill`, `loginForm`, `placeBtn`)
- **Data attributes**: kebab-case (`data-id`, `data-value`, `data-product-id`)

### PWA / Service Worker

- **Cache name**: increment on changes (`tt-v5`, `tt-v6`, etc.)
- **Version bump**: update all `?v=` params on HTML pages when assets change
- **Push notifications**: unique tag `tt-order-{orderId}` per notification. `requireInteraction: true`, `silent: false`
- **SW strategies**: network-first for API and HTML; cache-first for static assets; in-memory for manifests (bypasses InfinityFree `.json` blocking)
- **Manifests**: embedded as JS objects in `sw.js` (`ADM_MANIFEST`, `KSK_MANIFEST`) — do NOT delete `manifest.json`/`manifest-kiosk.json` from the server

### What was done recently

- Redesigned business list grid view: cards now vertical/stacked (logo 72x72 centered on top, text below), list view stays horizontal. Fixed push subscription flow (unsubscribe stale subs first). Files: `assets/css/style.css`, `assets/js/shell.js`
- Status flow: all 6 statuses now toggleable (removed `always` lock). Fixed `.sf-toggle` width and `.sf-row` gap to prevent overlapping UI. Files: `admin/branding.html`
- Dynamic empty state in orders page — shows active tab label (e.g. "No Preparing orders right now.") instead of hardcoded text. Files: `admin/orders.html`
- Fixed trash icon position: grid view = top-right corner, list view = vertically centered. Split CSS for `.business-delete-btn`. Files: `assets/css/style.css`
- Added splash screen (full-page overlay with logo + spinner) showing on login, register, business select, and business create — uses `icon-512x512.png` with pop-in animation. Files: `index.html`, `admin/businesses.html`, `assets/css/style.css`
- Moved `.business-delete-btn` inside `.business-card`, positioned at top-right on hover. Touch devices always show delete button via `@media (hover:none)`
- Changed business list grid from `auto-fit` to `auto-fill` for equal card widths
- Added list/grid view toggle on business page with localStorage persistence. Grid = multi-column, List = single column horizontal layout
- Fixed `.business-card span` CSS conflict — renamed to `.biz-name` so delete button span isn't affected
- Added `.row-3` base CSS definition (3-column grid with responsive breakpoints)
- Added PWA push notifications with VAPID keys, `push_subscriptions` DB table, subscribe/send PHP endpoints, SW push/notificationclick/pushsubscriptionchange handlers
- Added `payment_label` column to `orders` — stores `pay.display_name` from checkout, displayed on receipts and admin queue
- Made QR code clickable on checkout page (modal overlay)
- Added order notification badge + vibration in admin sidebar (15s polling)
- Added product variation price display ("Starts at ₱X")
- Fixed `&middot;` rendering (use `·` UTF-8 character instead of HTML entity in JS)
- Set push TTL to 86400s (24h) and urgency to high for reliable delivery
- Removed store selector text form — store selection is now QR-only. No-slug flow shows a welcome screen with QR scan button; menu has only "Scan QR code". Files: `kiosk/index.html`, `assets/css/kiosk.css`, `sw-kiosk.js`
- Switched QR scanner from embedded jsQR (133KB qr-scanner.js file) to CDN-based jsQR (jsDelivr) for reliability; inlined TTQR wrapper code in HTML to avoid InfinityFree MIME issues. Deleted `qr-scanner.js` and `jsQR.min.js`. Files: `kiosk/index.html`, `sw-kiosk.js`
- Push notifications now use store-specific branding: icon shows the store's logo_url, title is prefixed with store name (e.g. "Big Brew — New Order #123"). Files: `api/push/send.php`
- UI polish: animated scan line on QR scanner, glassmorphism viewfinder, welcome screen with pop-in animation, micro-interactions (card hover lift, button press, smooth dropdown, modal transitions). Files: `assets/css/kiosk.css`
- Removed secondary mirror sync from AGENTS.md


