# TapTapos — Session Memory

## INSTRUCTIONS (for AI Agents)
- Purpose: Prevent context loss across compactions/sessions
- Append only on ACHIEVED TASKS (not casual convo, clarifications, back-and-forth)
- New entries go under >> LATEST << at top of SESSION LOG section
- NEVER delete past entries — append only, preserve full history
- Format: 1-2 bullets per entry, concise
- **ALWAYS get current timestamp** using `powershell -Command "Get-Date -Format 'yyyy-MM-dd hh:mm tt'"` (yields e.g. `2026-06-01 09:58 AM`) and use it in a NEW `###` header. APPEND a new entry with new timestamp — never modify/merge existing entries or reuse old timestamps.
- **CRITICAL: Full-stack changes required** — When modifying a feature, ALWAYS update ALL layers: backend (PHP/API/DB), frontend (HTML/JS/CSS), admin UI (branding/settings page), and kiosk UI. Never leave a feature half-done (backend-only). If the user/admin needs to configure it, there must be a UI for it in the admin panel. If the customer sees it, the kiosk must handle it.

## SYSTEM OVERVIEW
### Architecture
- POS/kiosk system for Filipino F&B businesses. Two user surfaces: Admin panel (12 pages) and Customer kiosk (4 pages).
- Vanilla PHP backend (no framework) with REST-ish JSON endpoints under `/api/`. Shared bootstrap (`_bootstrap.php`) provides PDO helper, auth/session management, CORS, error handling, and utility functions (`tt_ok`, `tt_fail`, `tt_input`, `tt_str`, `tt_decimal`).
- Vanilla JS frontend (no framework, no jQuery, no build step). All JS is global scope loaded via `<script>` tags. `TT` namespace object centralizes API calls. `TTShell` renders the admin sidebar shell with order polling + push notifications.
- PWA with service worker (`sw.js`) using network-first strategy for API calls, cache-first for static assets. Manifests for both admin and kiosk are embedded as JS objects in the SW to bypass InfinityFree's `.json` blocking.
- No test suite. No linter for JS. PHP syntax checked via `php -l`.

### Project Paths
- **Deploy root**: `C:\Users\Dave\Downloads\latest to upload` (upload entirety to InfinityFree `htdocs/`)
- **Secondary mirror**: `C:\Users\Dave\Downloads\for infinityfree upload` (keep in sync)
- **DB**: InfinityFree MySQL `sql306.infinityfree.com`, db `if0_41350245_taptapos`
- **App domain**: `taptapos.gt.tc`
- **Config**: `api/_config.php` (DB creds, VAPID keys, app settings)
- **Bootstrap**: `api/_bootstrap.php` (PDO, helpers, error handling, CORS, sessions)
- **API client**: `assets/js/api.js` (`TT`, `TTfmt`, `ttToast`, kiosk helpers)
- **Admin shell**: `assets/js/shell.js` (`TTShell` — sidebar, order polling, push)
- **Kiosk JS**: `assets/js/kiosk.js`
- **Service worker**: `sw.js` (cache `tt-v5`, embedded manifests, push handlers)
- **Admin CSS**: `assets/css/style.css` (~2,420 lines, custom properties `--tt-*`)
- **Kiosk CSS**: `assets/css/kiosk.css` (custom properties `--k-*`)
- **Favicon badge**: `assets/js/favicon-badge.js`
- **Admin pages** (12): `admin/{dashboard,orders,products,inventory,payment,branding,reports,account,businesses,byod,data,kiosk-preview}.html`
- **Kiosk pages** (4): `kiosk/{index,checkout,status,receipt}.html`
- **API endpoints** (19): `api/auth/{login,logout,register,me,forgot-password,reset_password,change_password}.php`, `api/orders/{create,list,get,by_device,update_status}.php`, `api/products/index.php`, `api/categories/index.php`, `api/store/{get,update,payment_methods}.php`, `api/businesses/{list,create,select,delete}.php`, `api/reports/{sales,export}.php`, `api/uploads/{upload,delete}.php`, `api/backup/{export,restore}.php`, `api/data/manage.php`, `api/push/{subscribe,send}.php`, `api/system/lan-ip.php`, `api/migrate.php`
- **Uploads**: `uploads/logos/`, `uploads/products/`, `uploads/qr/`, `uploads/receipts/`
- **Root files**: `index.html`, `reset-password.html`, `favicon.png`, `icon-*.png`, `manifest.json`, `manifest-kiosk.json`, `.htaccess`, `composer.json`, `composer.lock`

### Stack / Tech Used
- **Backend**: PHP 8+ (vanilla, `declare(strict_types=1)`, `tt_`-prefixed helpers)
- **Frontend**: Vanilla JS (PascalCase namespaces, camelCase functions), Vanilla CSS (custom properties, kebab-case `--tt-*` / `--k-*`)
- **Database**: MySQL via PDO (InfinityFree)
- **Auth**: Server-side PHP sessions (`TT_SESSION`), bcrypt passwords
- **PWA**: Service worker with cache-first/network-first strategies + Web Push API (VAPID)
- **Dependencies (Composer)**: `phpmailer/phpmailer` (email), `minishlink/web-push` (push notifications)
- **Build**: None — pure file upload. No test framework. No JS linter.
- **Server**: Apache (InfinityFree), `.htaccess` for MIME types, caching, directory protection

### Key Decisions
- **No framework**: Pure PHP + vanilla JS keeps the stack lightweight for shared hosting. All PHP endpoints use a shared `_bootstrap.php` bootstrap.
- **`tt_` prefix**: All custom PHP functions prefixed to avoid collisions. JS helper functions also use `tt` prefix.
- **PWA manifests in SW**: InfinityFree bot protection intercepts `.json` requests; manifests are served from in-memory JS objects inside `sw.js` to bypass this.
- **No client trust**: Product prices are re-fetched server-side in order creation (`create.php`), never trusted from client payload.
- **Cache versioning**: `CACHE` constant in `sw.js` (e.g. `tt-v5`) bumped on changes. Asset URLs use `?v=TIMESTAMP` for cache-busting.
- **DB migrations triggered manually**: Visit `https://taptapos.gt.tc/api/migrate.php` as admin to create new columns/tables after uploads.
- **No modules/imports**: All JS is global scope, loaded via `<script>` tags. No ES modules, no bundler.
- **Order polling**: Admin sidebar polls for new orders every 15s, updates badge + triggers vibration.
- **Push notifications**: VAPID-based Web Push with 24h TTL. Subscription table `push_subscriptions`. Unique tag `tt-order-{orderId}` to avoid duplicate notifications.
- **Image compression**: Client-side canvas compression before upload (1200px max for products, 900px for others, JPEG 0.82 quality).
- **Kiosk context**: Store identified by `slug` query parameter, stored in `sessionStorage`. Shared across kiosk pages via `kioskSlug()` / `kioskSetContext()` helpers.
- **Order type config**: `stores.order_type_enabled` (0/1 toggle) + `order_type_label_1`/`order_type_label_2` (varchar 60). Configurable via Branding & Theme page in admin. Kiosk checkout checks store config to show/hide the order type toggle. Backend `orders/create.php` only saves dine_option when enabled.

### Database Schema (MySQL — MariaDB 11.4)

**14 tables** in `if0_41350245_taptapos`:

| Table | Key Columns | Notes |
|-------|-------------|-------|
| `accounts` | id, email, password_hash, full_name, role(owner/staff) | Auth users |
| `account_stores` | account_id, store_id, role | Many-to-many: accounts ↔ stores |
| `stores` | id, store_slug, store_name, tagline, platform_name, logo_url, theme_*, font_*, login_hero_*, btn_*, loading_*, vat_enabled, vat_rate, currency(PHP), receipt_footer, is_open, order_type_enabled, order_type_label_1, order_type_label_2 | Main store config, 40+ branding columns |
| `categories` | id, store_id, name, emoji, icon_key, image_url, sort_order, is_active | Product categories |
| `products` | id, store_id, category_id, name, description, price, image_url, stock, stock_alert, track_stock, is_available, sort_order | Product catalog |
| `product_variants` | id, product_id, group_label, option_label, price, is_default, sort_order | Variant groups (Size, Temp, etc.) |
| `product_addons` | id, product_id, name, price, is_active, sort_order | Add-on items per product |
| `orders` | id, store_id, order_no, channel(kiosk/byod), device_key, customer_name, customer_phone, dine_option(dine_in/take_out), notes, subtotal, vat, total, payment_kind, payment_label, payment_ref, status(pending/paid/preparing/ready/completed/cancelled), paid_at, completed_at | Order records |
| `order_items` | id, order_id, product_id, name_snapshot, variants_text, unit_price, quantity, line_total | Line items per order |
| `order_counter` | store_id, business_day, last_no | Daily order numbering (PK: store_id+business_day) |
| `payment_methods` | id, store_id, kind, display_name, account_name, account_no, qr_url, instructions, is_active, sort_order | Payment config per store |
| `push_subscriptions` | id, store_id, account_id, endpoint, auth_key, p256dh_key | Web Push subscriptions (VAPID) |
| `otp_codes` | id, email, code_hash, attempts, expires_at, used_at | Email verification codes |
| `password_reset_tokens` | id, email, token, expires_at, used | Forgot-password tokens |

**Key constraints**: All tables InnoDB with FK cascades. `stores` ↔ all child tables cascade on DELETE. `orders` → `order_items` cascade. `products` → `product_variants` + `product_addons` cascade. Charset: `utf8mb4_unicode_ci`.

## SESSION LOG
### >> LATEST <<
### 2026-06-03 06:21 PM
- Mobile login page redesign (Option A): bottom-sheet slides up from bottom, glassmorphism card (85% white + 20px backdrop blur), animated mesh gradient background (red/orange/off-white swirl), logo centered inside card top, floating labels (text-only, no background) for all 6 fields, field icon shows on focus/type, password toggle in both sign in and sign up (centered, shows only when typed), larger fields (56px height, 16px font), more spacing between fields (32px margin-bottom, 40px extra for register email/password), restored original tab style (no sliding pill). Files: index.html, assets/css/style.css. Design spec: docs/superpowers/specs/2026-06-03-login-bottom-sheet-design.md
- Added favicon + theme-color meta to admin/businesses.html (was missing). File: admin/businesses.html
- Added order notification badges on business cards: red pill badge (top-left of card) shows pending order count per store, polls every 5s, works in both grid and list view. Files: `api/orders/pending_counts.php` (NEW), `assets/js/api.js`, `assets/css/style.css`, `admin/businesses.html`
- Fixed kanbanWarn modal: was using `style.display = "flex"` but modal has `.tt-modal-overlay` class — now uses `classList.add("show")` instead. Files: `admin/orders.html`
- Fixed shell.js OrderPoll: only polls on orders.html/dashboard.html pages (was running on all admin pages causing "Server returned non-JSON" error on mobile). Files: `assets/js/shell.js`
- Added missing `.btn-secondary` base class, preset buttons #presetToday/#preset7/#preset30 styled properly in mobile. Files: `assets/css/style.css`
- Kiosk preview mobile: hides frame/#tabletBtn/#phoneBtn on <768px, shows full-width #liveKioskLink button instead, displays "Screen too small" message. Files: `admin/kiosk-preview.html`
- Made prod-card more square on mobile, bulk-bar mobile layout fixes from previous session. Files: `assets/css/style.css`
### 2026-06-02 10:21 AM
- Store selector made accessible as "🏪 Switch store" menu item in kiosk header dropdown (mobile menu). `showStoreSelector()` function re-shows the existing overlay on-demand. Files: `kiosk/index.html`. No CSS/backend changes.
- Added QR code scanner: new `assets/js/qr-scanner.js` (TTQR namespace, camera+jsQR lazy-load), new `assets/js/jsQR.min.js` (130KB, MIT). Scanner overlay with viewfinder, "📷 Scan QR code" menu item. Auto-navigates on valid slug match, shows "Not a TapTapos QR code" on invalid. Files: `kiosk/index.html`, `assets/js/qr-scanner.js`, `assets/js/jsQR.min.js`, `assets/css/kiosk.css`. Synced to mirror.

- Fixed kiosk manifest: moved from SW intercept / PHP to inline base64 data URI in all 4 kiosk HTML pages. Manifest embedded as `data:application/json;base64,...` — zero network requests, zero PHP, zero cache issues. Manifest validates correctly. Files: kiosk/index.html, kiosk/checkout.html, kiosk/status.html, kiosk/receipt.html. Synced to mirror.
### 2026-06-02 02:29 AM
- Kanban now uses cfg.flow (from branding status_config) instead of ALL_STATUSES for fetching orders and rendering columns. Only statuses that are toggled ON (TRUE) in Branding > Status Flow appear as kanban columns. File: admin/orders.html. Synced to mirror.
### 2026-06-01 09:27 PM
- Kanban view now always fetches ALL statuses (ignores active filter tab) so orders show regardless of which tab was selected in grid view. Empty state message "No active orders right now." now renders inside kanban columns when no orders. File: admin/orders.html. Synced to mirror.
### 2026-06-01 08:27 PM
- Added push notification to `api/orders/update_status.php` — now sends push to admin subscribers whenever order status changes (same as create.php does on new order). Fixes admin not receiving push when Kanban drag-drop changes order status. Also fixed SyntaxError in kiosk/status.html (dangling STATUS_COLORS properties after bad edit), and reduced kiosk polling to 3s. Files: api/orders/update_status.php, kiosk/status.html. Synced to mirror.
### 2026-06-01 08:06 PM
- Reduced kiosk status page polling from 6s to 3s (POLL_INTERVAL constant in kiosk/status.html) so customer-facing status updates faster after admin changes via Kanban. Also updated "Auto-refreshing every Xs" text to be dynamic. File: kiosk/status.html. Synced to mirror.
### 2026-06-01 07:53 PM
- Fixed kanban layout: `.kanban-board` now uses `flex:1; min-height:0; overflow-x:auto; overflow-y:hidden` so it fills screen and scrolls horizontally. `.kanban-col` uses `height:100%; overflow:hidden`. `.kanban-col-body` uses `flex:1; min-height:0; overflow-y:auto` so each column scrolls its cards vertically. `.content` and `.main` updated with `flex:1; min-height:0` for proper flex stretching. Also made view-toggle only appear on Order Queue page by making it conditional in shell.js renderShell (activePage === 'orders.html'). Files: assets/css/style.css, assets/js/shell.js. Synced to mirror.
### 2026-06-01 07:39 PM
- Hotfix: gridViewBtn was null because `TTShell.renderShell()` overwrites topbar-right HTML (including our view-toggle buttons) when it initializes. Moved view-toggle buttons INTO renderShell's topbar-right string in assets/js/shell.js, removed duplicate buttons from admin/orders.html HTML. Synced to mirror.
### 2026-06-01 07:23 PM
- Added Grid/Kanban toggle to Order Queue (admin/orders.html). Kanban view shows one column per configured status (all 6: pending/paid/preparing/ready/completed/cancelled), drag-drop to move orders between statuses, touch support for mobile/tablet. Grid view unchanged. View preference saved to localStorage. Full-stack: CSS (style.css + --tt-surface-2 var), orders.html (toggle buttons, setView(), renderKanban(), kanbanCol(), kanbanCard(), modified load() for dual-view, attachDragListeners() + touch handlers). Files: admin/orders.html, assets/css/style.css. Synced to mirror. Bumped CSS ?v= to 1780312972.
### 2026-06-01 01:01 PM
- Major businesses list redesign: grid now uses `repeat(auto-fill, minmax(280px, 1fr))` for fixed 280px card widths that naturally respond 4→3→2 cols. Cards fixed at 200px height with column justify-content:center. List view now has border-bottom dividers + soft gray hover (--tt-line-2) on each item, delete button always visible. View toggle active state now uses filled `--tt-primary` background (not white). Cleaned up duplicate/old CSS rules. Files: `assets/css/style.css`. Synced to mirror.
### 2026-06-01 12:12 PM
- Added animations to business list: staggered `bizFadeScale` entrance on render, `bizSlideFade` transition on list/grid toggle. Added `min-height: 180px` for fixed card heights in grid view. Grid columns: 2 cols phone, 3 cols tablet, 4 cols desktop (unchanged from current). Files: `assets/css/style.css`, `admin/businesses.html`. Synced to mirror.
### 2026-06-01 11:11 AM
- Redesigned business list grid view: cards now vertical/stacked (logo 72x72 centered on top, text below). List view stays horizontal. Consolidated duplicate mobile media queries. Fixed push subscription flow (unsubscribe stale subs before re-subscribing). Files: `assets/css/style.css`, `assets/js/shell.js`. Synced to mirror.
### 2026-06-01 10:59 AM
- Fixed #bizForm button alignment — wrapped `.btn-primary` in `<div class="field"><label>&nbsp;</label></div>` so button height matches inputs/selects vertically. File: `admin/businesses.html`. Synced to mirror.
### 2026-06-01 10:40 AM (2nd update)
- Fixed trash icon position: grid view = top-right corner, list view = vertically centered (split CSS rules). Dynamic empty state in orders page — shows active tab label (e.g. "No Preparing orders right now."). Status flow: all 6 statuses now toggleable (removed `always` lock). Fixed `.sf-toggle` width (20px→40px) and `.sf-row` gap (10px→12px) to prevent overlapping. Files: `assets/css/style.css`, `admin/orders.html`, `admin/branding.html`. Synced to mirror.
### 2026-06-01 10:53 AM
- Businesses list enhancements: centered `.business-delete-btn` vertically (top:50%+translateY); changed grid to `auto-fill` for equal card widths; added list/grid view toggle with localStorage persistence; fixed `.business-card span` CSS conflict (renamed to `.biz-name`); added `.row-3` base definition; mobile fixes — hover:none rule for delete button visibility on touch, page head stacks on small screens. Files: `admin/businesses.html`, `assets/css/style.css`. Synced to mirror.
### 2026-06-01 10:40 AM
- Card delete button UX: moved `.business-delete-btn` inside `.business-card` (as span), hover trigger on `.business-card:hover` instead of wrapper, positioned absolutely inside card. Added splash screen (full-page overlay with logo + spinner) showing on login, register, business select, and business create — uses `icon-512x512.png` with pop-in animation. Files: `admin/businesses.html`, `index.html`, `assets/css/style.css`. Synced to secondary mirror.
### 2026-06-01 10:07 AM
- Full-stack: Configurable status flow + labels with business type templates. Added status_config JSON column, 5 templates (F&B, SPA, Retail, Service, Parcel), template dropdown on create business, status flow UI in Branding & Theme (toggle steps + edit labels), dynamic tabs/badges/buttons in admin orders, dynamic progress bar + labels in kiosk tracking, custom labels in receipt and dashboard. Per-business, no interference.
### 2026-06-01 09:58 AM
- Planned: Configurable status flow + labels per business with business type templates (F&B, SPA, Retail, Service, Parcel) — auto-config on business creation, customizable later in Branding & Theme. Full-stack scope: DB status_flow JSON column, migrate.php, store API, branding UI, admin orders, kiosk tracking, receipt, dashboard, update_status.php validation.
### 2026-06-01 09:31 AM
- Fixed order type display: queue cards + receipt now respect order_type_enabled toggle and use store's configured labels (order_type_label_1/2) instead of hardcoded "Dine-in"/"Take-out". Hides on both when disabled.
### 2026-06-01 02:00 AM
- SMB generalization (full-stack): made dine_option optional/configurable per store with toggle UI in Branding & Theme admin page, renamed F&B labels to generic terms across all files, updated seed defaults (categories/taglines/receipt footer) for non-F&B businesses, added order_type_enabled + order_type_label columns to stores table via migrate.php, bumped SW to tt-v6 with generic manifest descriptions. CRITICAL RULE added: always update ALL layers (backend + frontend + admin UI + kiosk UI)
- Initialized project session memory + full system overview

(End of file - total 131 lines)