# Branch strategy and attribution

**MIKHMON v4 — GHAIB.NET Edition**  
Maintained by **GHAIB.NET** · Developer: **quiqxiq**  
Original Mikhmon by Laksamadi Guko (GPLv2).

## Active branch

| Branch | Purpose | Notes |
|---|---|---|
| `main` | Consolidated edition | All features: base SQLite report/sync, PPP/auto-isolir, and voucher Print New |
| `feature/no-ppp` | PPP-free edition | Same as `main` without PPP pages, menu, dashboard KPI card, routes, services and auto-isolir |

`main` is the single development and deployment branch. On 2026-12-04 the
former feature branches were merged into it:

| Former branch | Features now in `main` |
|---|---|
| `feat/report-sqlite-ui` | SQLite sales report/sync, server tracking, responsive UI, performance cache |
| `99barokah` | PPP module, auto-isolir, PPP dashboard cards |
| `parto` | Server-aware small/new voucher templates and Print New button |

Those branches are kept only as historical references. They are no longer
ahead of `main` and should not receive new work; branch from `main` for any
new feature.

## Development rules

- Work directly on `main` or on a short-lived feature branch merged back into
  `main` with a normal merge commit. Do not keep long-lived `integration/*`
  branches and do not force-push shared history.
- Keep the legacy URL query parameters (`report`, `hotspot`, `ppp`, `admin id`).
- This branch intentionally has no PPP module: do not add PPP pages, menu
  entries, dashboard cards or auto-isolir back into it.
- Preserve the voucher templates (`default-new.php`, `template-new.php`) when
  changing the shared UI.
- Update `verson.txt` (`"branch":"main"`) and `CHANGELOG.md` for user-visible
  changes.

```bash
git checkout main
git checkout -b feat/my-change
# ... work ...
composer test
git checkout main && git merge --no-ff feat/my-change
```

## Verification

```bash
composer install
composer test
php -l (all changed files)
```

Smoke test: dashboard (hotspot/per-server/traffic; no PPP card), report
selling, server filter, voucher Print New, and no PPP menu/page.

## Attribution

See [`NOTICE.md`](../NOTICE.md) and [`CHANGELOG.md`](../CHANGELOG.md).
