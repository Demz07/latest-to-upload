# TapTapos — Session Memory

## INSTRUCTIONS (for AI Agents)
- Purpose: Prevent context loss across compactions/sessions
- Append only on ACHIEVED TASKS (not casual convo, clarifications, back-and-forth)
- New entries go under >> LATEST << at top of SESSION LOG section
- NEVER delete past entries — append only, preserve full history
- Format: 1-2 bullets per entry, concise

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
- **API endpoints** (19): `api/auth/{login,logout,register,me,forgot-password,reset-password,change_password}.php`, `api/orders/{create,list,get,by_device,update_status}.php`, `api/products/index.php`, `api/categories/index.php`, `api/store/{get,update,payment_methods}.php`, `api/businesses/{list,create,select,delete}.php`, `api/reports/{sales,export}.php`, `api/uploads/{upload,delete}.php`, `api/backup/{export,restore}.php`, `api/data/manage.php`, `api/push/{subscribe,send}.php`, `api/system/lan-ip.php`, `api/migrate.php`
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

## SESSION LOG
### >> LATEST <<
### 2026-06-01
- Initialized project session memory + full system overview
