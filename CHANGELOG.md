# Changelog — MIKHMON v4 GHAIB.NET Edition

All notable changes to this edition. This project is based on Mikhmon v3 by
Laksamadi Guko and is maintained by **GHAIB.NET**.
Developer: **quiqxiq**.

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
