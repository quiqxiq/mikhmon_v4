# Changelog — MIKHMON v5 GHAIB.NET Edition

All notable changes to this edition. This project is based on Mikhmon v3 by
Laksamadi Guko and is maintained by **GHAIB.NET**.
Developer: **quiqxiq**.

## [branch: feature/no-server-sales-print-new] — 2026-12-06

Variant branch based on v5.0.12:

- Dashboard no longer renders/loads the **Penjualan Voucher Per-Server** card
  (view partial, AJAX fragment, JS and endpoint removed).
- Voucher printing no longer offers the **Print New / Baru** button or the
  `template-new.php` / `tpl=new` variant; default, QR, thermal and small print
  remain.
- Adds the `db:import-config` command from v5.0.13 (legacy `config.php` to
  SQLite sessions/admin).
- Tests/docs updated; `composer qa` green (231 tests, 1582 assertions).
- Includes the v5.0.14 `.htaccess` asset-routing fix and the v5.0.15
  per-server attribution fix.

## [5.0.15] — 2026-12-07

### Fix: per-server attribution in webhook/sync records

The first compact on-login generator resolved the hotspot server only from
`$interface`. It lost the older resolver order used by 99barokah/parto:

1. user's configured `server` (not `all`);
2. active session's `server` (matched by client address);
3. hotspot server bound to `$interface`.

With a bridge (`use-ip-firewall`), a bridge slave interface, or a login before
the active row was visible, records could be written to the wrong server or
with an empty `server_name`. Mixed profile generations (some profiles saved
before the compact generator, some after) made reports appear to land on only
one/some servers.

- Restored the robust resolver in `ServerLookupSnippet`, reused by the compact
  generator and the on-login upgrader.
- `router:onlogin-upgrade` now repairs profiles that already contain
  `|#MMSRV1#|` but still use the interface-only compact lookup; backup is
  created before apply.
- Existing historical rows with wrong/empty server names are not rewritten
  automatically; new logins after repair are accurate.
- Added regression tests, including RouterOS `:set name $value` syntax.
- `composer qa` green: 234 tests, 1621 assertions.

## [5.0.14] — 2026-12-06

### Fix: CSS/JS 404 when app is deployed in a docroot subfolder

The root `.htaccess` fallback used `%{DOCUMENT_ROOT}/public%{REQUEST_URI}`.
When cPanel serves the app from a subfolder such as
`/home/USER/public_html/sb-rizki-new`, DOCUMENT_ROOT is the parent directory,
so PHP entry files still worked but `css/`, `js/` and `img/` 404ed and the UI
rendered without styles.

- The fallback now resolves `%{REQUEST_FILENAME}` relative to the `.htaccess`
  directory (with a `/public/` loop guard), so assets are served correctly from
  both project-root and subfolder deployments.
- Added `PublicAssetRoutingTest` and deployment notes; `composer qa` green
  (232 tests, 1601 assertions).

## [5.0.13] — 2026-12-06

### Import legacy router sessions from `config.php`

- New command `db:import-config` reads the legacy
  `bootstrap/legacy/config.php` `$data` array and writes router sessions +
  admin credentials into SQLite:
  - parses `!`, `@|@`, `#|#`, `%`, `^`, `&`, `*`, `(`, `)`, `=` and `@!@`
    fields via the existing `SessionStore::rowFromLegacyData()`;
  - splits legacy `host:port` into `ip_host` + `port_host`;
  - preserves the already-encrypted legacy password bytes;
  - skips existing sessions/admin unless `--overwrite`;
  - creates a database backup by default.
- Options: `--from=`, `--dry-run`, `--overwrite`, `--no-backup`, `--json`.
- Documented in `docs/DEPLOYMENT.md`; tests added.

## [5.0.12] — 2026-12-06

### Fix: true validity / expiry for Mikhmon on-login (lab-verified)

A 30-day voucher could be removed early: the compact on-login wrote the
**login timestamp** into the hotspot user comment, while legacy Mikhmon
profile/global expiry monitors (`Mikhmon-Expire-Monitor`, profile scheduler)
parse a date-like comment as the expiry date. The next monitor run then
deleted the user long before the real expiry.

- The on-login now stores the **scheduler next-run** (the real expiry) in the
  user comment instead of the login time. The per-user expiry scheduler remains
  authoritative; the comment also keeps legacy monitors consistent.
- `OnloginCompactTest` updated with a regression test for the expiry comment.
- Existing profiles keep their old on-login until re-saved/recreated; profiles
  saved after this release get the fix.

Lab verification on the three GNS3 routers (ROS **6.49.17**, **7.22.1**,
**7.24.6**) with real hotspot logins, webhook and sync:

- 30d profile: on-login saved, login active, scheduler interval `4w2d`
  (=30d), next-run exactly **+30 days** (Dec 6 → Jan 5), user comment now
  `Jan 5 2027 …`.
- Real monitor cycle: 30d user **survives** `Mikhmon-Expire-Monitor`; a control
  user with a past comment is removed (proves the monitor ran).
- 15s validity: active and user removed after the interval; fallback script
  remains.
- Webhook success: DB rows carry `validity=30d` / `15s`, correct price,
  profile, sale comment, and server `hs-ether2`.
- Webhook down: login still succeeds, fallback script written, DB stays empty;
  after server restart a full sync imports rows (`1h`, price 25000) and reports
  `in_sync=true, coverage=100`.
- Sync idempotent, no duplicate webhook rows; all three routers `in_sync`.
- `composer qa` green: 228 tests, 1563 assertions.

## [5.0.11] — 2026-12-05

### Consistent white text on colored cards/buttons (admin pages included)

- All text and icons inside colored `.box` cards are now white on light
  themes, not only KPI links: admin session cards (Router List on
  `admin.php?id=sessions`), settings status cards and similar.
- Colored buttons and the login button (`.btn`/`.btn-login` with a color
  background, except `bg-light`/`bg-white`) now use white text on light
  themes, fixing the dark "Login" label on the blue button.
- Checked with headless Chrome: admin sessions, settings, template editor,
  login page and the dashboard (light/blue themes); dark theme unchanged.
- Also removed a test leftover session in the local DB and made the writer
  test delete its temporary `__unit_writer__` session in `tearDown`.
- `composer qa` green: 227 tests, 1557 assertions.

## [5.0.10] — 2026-12-05

### Colored KPI cards keep white text on light themes

- The KPI boxes with colored backgrounds (Hotspot/PPP/per-server: blue, green,
  yellow, red, indigo, purple, pink, orange, teal, cyan, primary, success,
  danger, warning, info, secondary) now always render their text and icons in
  **white** on light/white/blue/green/pink themes, matching the per-server
  cards. Previously the light-theme link color override could turn the anchor
  text inside those colored boxes dark.
- Verified visually with headless Chrome on light and blue themes; dark theme
  unchanged. `composer qa` green: 227 tests, 1557 assertions.

## [5.0.9] — 2026-12-05

### Per-server user KPI semantics + softer light-theme text

- Per-server dashboard cards now count **only users explicitly assigned to
  that hotspot server** (`/ip/hotspot/user/print` field `server`). Users with
  the RouterOS default server `all`/empty are not tied to a server and are no
  longer counted anywhere; active user count remains the active sessions on
  that server. Verified on the lab: two users assigned to `hs-ether2` + one
  active showed `Total User: 2 / Active User: 1`, while an `all` user was
  ignored.
- Light themes (white/light, blue, green, pink): replaced the harsh pure-black
  text from 5.0.4–5.0.8 with a consistent dark slate palette — main text
  `#1f2937`, secondary/muted `#374151`; sidebar headings remain normal text,
  muted labels no longer forced to black. Icons stay solid. Dark theme is
  unchanged. Checked visually with headless Chrome on light and blue themes.
- `composer qa` green: 227 tests, 1557 assertions.

## [5.0.8] — 2026-12-05

### Dashboard per-server KPI: total & active users

- The per-server dashboard cards now show **Total User** and **Active User**
  in addition to Today/Month sales:
  - total = users explicitly assigned to that hotspot server **plus** users
    using the RouterOS default server `all`/empty (they can log in via any
    server); the card shows the split (`X server + Y semua server`);
  - active = active hotspot sessions currently attached to that server.
  - user/active scans use a short ResultCache TTL (15s); sales KPIs still come
    from SQLite only. Router failures keep the sales cards usable with 0s.
- Lab-verified against the three GNS3 routers: ROS 6.49 (14 users), 7.22
  (5 users), 7.24 (9 users); with one user logged in the ROS6 card showed
  `Total User 15 / Active User 1`.
- Tests updated (`DashboardAjaxViewTest`, `HotspotServerResolverTest`).
  `composer qa` green: 227 tests, 1557 assertions.

## [5.0.7] — 2026-12-05

### Universal, shorter on-login script (validated on a real GNS3 lab)

Lab: RouterOS **6.49.17**, **7.22.1**, **7.24.6**, with hotspot clients and a
running Mikhmon webhook. Every feature below was exercised with real logins.

- **One compact on-login generator for v6 and v7** (`~1.32k` characters with
  webhook, down from 1.9k on v6 and 2.9k on v7):
  - `$server`, `$comment` and `$profile` are empty on ROS 7.22/7.24 (and
    `$comment` empty on v6): the script now resolves the hotspot server from
    `$interface` and the sale comment from the user row.
  - no `owner` on the sale-record script (safe on ROS 7.24 owner changes);
  - `:pick`/`and`/`or` and `/system scheduler` (space path) — verified across
    all three versions;
  - expiry via a per-user scheduler (`start-date=$date interval=$validity`),
    no long date/next-run parser.
- **Webhook header fixed:** the generated script sent `X-App-Token` while the
  endpoint reads `X-Mikhmon-Token`; webhook now inserts sales (verified: DB
  row with correct `session`, `server_name`, `profile`, `sale_comment`).
- **Webhook failure fallback verified:** bad URL → `script,warning` logged,
  fallback record script still created, then `bin/mikhmon sync:run` imports
  it into `sales_records` (tested on 6.49 and on 7.24 after the owner change).
- **Expiry, lock-MAC (`getlock=Enable`) and notification mode (`ntf`)** were
  exercised with real logins on v6 and v7.24; sessions stay connected.
- **Hotspot profile writer** now always uses the universal generator; it also
  omits empty optional RouterOS properties (`address-pool`, `rate-limit`,
  `parent-queue`) and reports `!trap` errors instead of silently creating a
  profile without `on-login` (found during lab testing).
- Existing profiles keep their old on-login until re-saved/recreated from the
  profile page; new/updated profiles get the universal script.

Tests: new `HotspotProfileWriterTest`, updated `OnloginCompactTest` /
`LegacyHelpersTest` / webhook header assertion. `composer qa` green:
227 tests, 1551 assertions.

## [5.0.6] — 2026-12-05

### RouterOS v6 on-login fix

- Fixed the v6 compact on-login generator: `:pic` (invalid RouterOS
  function) is now `:pick`. A scripting error in the profile on-login can make
  the Hotspot login session end immediately.
- Replaced `&&`/`||` with the text operators `and`/`or` in the generated v6
  script for compatibility with older RouterOS 6 releases.
- Added regression assertions to `OnloginCompactTest` (no `:pic`, no `&&`/`||`,
  `:pick` present). RouterOS 7 generation is unchanged.
- Existing v6 profiles must be re-saved (or recreated) from the profile page to
  regenerate their on-login script with the fix.

## [5.0.5] — 2026-12-05

### UI contrast (light/white themes)

- Removed the remaining gray text in white/light, blue, green and pink
  themes: muted/section text is now black (`--mm-muted: #111111`), table
  cells/headers, plain `.box` cards, modals, sidebar section headings, page
  titles (`#cpage`), links and form placeholders are forced to the theme text
  color. Legacy `.text-grey`/`.text-muted`/`.text-secondary` and the raw
  `#3e3e3e`/`#2f353a`/`#73818f` rules from the theme CSS are overridden on
  light themes; the dark theme is unchanged.
- Verified visually with headless Chrome on the dashboard and table pages for
  light, blue, green and pink themes (black text, solid icons), and dark theme
  remains light-on-dark.

## [5.0.4] — 2026-12-05

### UI fixes

- Light themes (white/light, blue, green, pink) now use black text and dark
  labels instead of washed-out gray: body text follows `--mm-text` (#000),
  `--mm-muted` is a readable dark gray (#1f2937), and muted/legacy utility
  classes (`text-grey`, `text-muted`, `text-secondary`) are darkened.
  Navbar/sidebar/table/empty-state icons lost their translucent opacity on
  light themes, so they render solid and legible; the dark theme is unchanged.
- Dashboard layout restored to the original grid: one `.row` with a `.col-8`
  (hotspot KPI + per-server cards + PPP + traffic chart) and `.col-4`
  (income-today KPI + hotspot log). Previously the row closed too early and
  the income/log column floated beside the hotspot KPI cards.
- Income "voucher" counts use the theme variable instead of inline gray.

Verified: dashboard grid DOM test (cards in the right columns), full
`composer qa` green: 224 tests, 1529 assertions.

## [5.0.3] — 2026-12-05

### Bug fixes

- Fatal `Call to undefined function mikhmon_safe_session_row()` on selling
  reports: the legacy helper shims were only loaded by some entries. A central
  compatibility loader (`bootstrap/compat.php`, required from
  `bootstrap/app.php`) now registers the helper functions
  (`mikhmon_safe_session_row`, `mikhmon_live_sales_rows`,
  `mikhmon_v3_onlogin_script`, session/sales helpers, RouterOS client, ...)
  for **every** entry point. `?report=selling&session=parto` renders again.
- Dashboard traffic card lists **Ethernet interfaces only** (`type=ether`);
  cached rows without a type fall back to the `ether*` name prefix. Bridges,
  VLANs, WLAN and PPPoE interfaces are no longer offered in the traffic
  selector.
- Tests are now independent of the runtime language preference: PHPUnit sets
  `MIKHMON_LANG=id` and `Translator` honours that override, so changing the
  UI language in the app no longer breaks the test suite.

Verified: every URL in the contract renders (71 pages, sessions
`livebarokah` + `parto`, router offline): 0 fatal; `composer qa` green:
223 tests, 1523 assertions.

## [5.0.2] — 2026-12-05

### Bug fixes

- PHP 8 fatal errors (HTTP 500) on pages whose query parameters are absent:
  `public/index.php` now reads every `$_GET` value with a default (e.g.
  `?hotspot=user-profiles&session=...` no longer crashes with
  `substr(): Argument #1 must be of type string, null given` in
  `routes/web.php`). A regression test scans all public entries/routes for
  direct `$_GET[...]` assignments.
- Dashboard traffic card now renders an **interface `<select>`** populated
  from `/interface/print` (selected interface resolved from the session's
  Traffic Interface setting, persisted per session in sessionStorage, chart
  resets and reloads immediately on change). The old static
  `dashboard-traffic.js` contained a raw `<?= $_interface ?>` PHP tag and had
  no selector at all.
- Verified by rendering every URL in the contract (71 pages with the real
  database, router offline): 0 fatal errors; `composer qa` green:
  222 tests, 1522 assertions.

## [5.0.1] — 2026-12-05

### Structure cleanup

- Removed the legacy root directories `include/`, `lib/`, `lang/` and
  `voucher/`. They are now: `bootstrap/legacy/` (compatibility shims for the
  legacy helper functions + clean-up of the RouterOS API/session store/readcfg
  bootstrap), `resources/lang/` (language files) and `resources/voucher/`
  (user-editable voucher templates + generated state).
- Updated all includes, `App\Support\Translator`/`MenuBuilder`/
  `PreferencesService`, voucher services and the voucher editor to the new
  locations; the public URLs (`/voucher/print.php`, ...) are unchanged.
- `tools/check-structure.php` now **forbids** `include/`, `lib/`, `lang/` and
  `voucher/` at the repository root and requires `bootstrap/legacy/`,
  `resources/lang/` and `resources/voucher/`.
- `.htaccess` deny list and deployment docs updated; `setup.sh` keeps
  `resources/voucher/` writable for the voucher editor.
- PHPStan ignores the `bootstrap/legacy/` compatibility layer (as it did for
  the former `include/`/`lib/`); `composer qa` green: 220 tests,
  1460 assertions. HTTP smoke on `public/` docroot verified (login 200,
  status 200, sales_sync 401 JSON, assets 200) and all legacy entry shims
  (report/voucher print, hotspot/ppp fragments) render correctly.

## [5.0.0] — 2026-12-05

### Structural refactor (native PHP, Laravel-style layout, no framework)

- Application moved to `App\` classes: `app/Http/Controllers`,
  `app/Services`, `app/Repositories`, `app/Queue`, `app/Jobs`, `app/Providers`,
  `app/Support`, plus `bootstrap/`, `config/`, `routes/`, `database/migrations/`.
- All legacy pages converted to controller + service + Blade views
  (dashboard, selling/user-log/resume/print reports, hotspot users/profiles/
  quick/generate/active/hosts/cookies, PPP secrets/profiles/active, settings,
  traffic, status, voucher print/preview). Shared shell (menu/topbar/sidenav)
  is a Blade partial driven by `App\Support\MenuBuilder`.
- Legacy helpers (`bootstrap/legacy/ui.php`, `report_fallback.php`,
  `mikhmon_records.php`, `mikhmon_scripts.php`, `userlog.php`,
  `bootstrap/legacy/sessions_store.php`) reduced to byte-compatible shims over classes;
  `process/*.php` endpoints are thin entries over endpoint controllers.
- Inventory of features from `parto`, `99barokah` and
  `feat/report-sqlite-ui` retained on `main` (PPP/auto-isolir, voucher
  templates, SQLite sales report, per-server cards).

### Deployment / security

- **New `public/` document root**: `index.php`, `admin.php`, `process/`,
  `report/`, `status/`, `traffic/`, `dashboard/`, `hotspot/`, `ppp/`,
  `voucher/`, `css/`, `js/`, `img/` now live under `public/`.
- Root `.htaccess` fallback rewrites to `public/` when the cPanel document
  root cannot be changed; `public/.htaccess` adds security headers, dotfile
  and database-artifact blocks, and static-asset caching.
- nginx example and Docker test lab updated to PHP 8.3 + `public/` docroot.
- Minimum PHP raised to **8.1** (cPanel 8.3/8.5 recommended).
- Print report and live-fallback paths degrade gracefully when the router is
  offline (no fatal error).
- URL contract, file-size gate, PHPStan and PHPUnit remain part of
  `composer qa` (219 tests, 1459 assertions at release).

### Upgrade notes

- Upload/keep the project folder, then point the domain document root at
  `public/` (or keep the root and rely on `.htaccess`).
- Run `bash setup.sh` (or the documented `composer install`, `db:migrate`,
  `view:clear` steps) after upgrading.
- Database location and schema are unchanged; existing sessions, vouchers,
  reports and URL parameters keep working.

## [4.1.0] — 2026-12-04

### Branch `main` — consolidated edition

`main` is now the single consolidated branch and contains **all** features
that previously lived on the separate feature branches (`feat/report-sqlite-ui`,
`parto`, and `99barokah`):

- PPP/PPPoE module: secrets, profiles, active connections, non-active users,
  and add/edit forms (`ppp/`, `process/psecret.php`,
  `process/removepprofile.php`, `src/Support/PppStatus.php`).
- Auto-isolir: scheduler and on-up integration with
  `ISOLIR:<profile>:<interval>` profile comments.
- PPP dashboard cards (Active, Non-Aktif, Profiles, Secrets) with realtime
  refresh, rendered together with the per-server sales cards.
- Voucher: server-aware small template, new templates
  (`voucher/default-new.php`, `voucher/template-new.php`), and the localized
  **Print New / Baru** button on user list, generate, and quick-user pages.
- Per-server sales/income dashboard cards (`dashboard/aload.php?load=servers`).
- All base-edition features: SQLite sales report, server tracking, on-login
  server awareness, responsive UI, performance cache, and streamed sync with
  exact reconciliation.

### Base edition (`feat/report-sqlite-ui`)

- SQLite-backed sales report with pagination, search, date/month/server
  filters, filtered totals, CSV export, print view, and sync status.
- Streamed RouterOS sales scan and exact reconciliation, including large
  archives.
- Hotspot server tracking in sales records (`|#MMSRV1#|<server>`) with
  per-server filters and dashboard cards.
- Server-aware on-login generator and safe profile upgrade/rollback.
- Responsive modern UI, consistent button sizing, accessible modals, and
  mobile layout.
- Performance work: short-lived result cache, async dashboard server cards,
  removal of duplicate count-only API calls, cached profile/scheduler reads,
  and `.proplist` payload reduction.

## [4.0.0] — 2026-11-26

### Branch `parto`

- Server-aware small voucher template.
- New voucher templates (`default-new.php`, `template-new.php`) and
  localized **Print New / Baru** button.
- Per-server sales/income and active-user dashboard cards.
- Base report, server tracking, responsive UI, and performance cache.

### Branch `99barokah`

- PPP module: secrets, profiles, active connections, and add/edit forms.
- Auto-isolir: scheduler and on-up integration with
  `ISOLIR:<profile>:<interval>` comments.
- PPP Active/Profiles/Secrets dashboard cards.
- Base report, server tracking, responsive UI, and performance cache.

### License and attribution

- Original project: Mikhmon by Laksamadi Guko (GPLv2).
- Modified and maintained by GHAIB.NET.
- Developer: quiqxiq.
- See `NOTICE.md` for attribution.
