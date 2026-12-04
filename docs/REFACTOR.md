# Refactor roadmap — native PHP, Laravel-style structure, Blade, queue

Approved plan (2026-12-04). `main` stays deployable after every phase; each
phase is implemented on its own `refactor/phase-N-*` branch, merged with a
merge commit once its acceptance criteria pass.

## Target

```text
app/            application code (Controllers, Services, Repositories, Models, Jobs, Queue, Support, ...)
bootstrap/      bootstrap/app.php (env, config, container, error handler)
config/         app.php, database.php, queue.php, sync.php, logging.php, view.php
database/       migrations/, mikhmon.db (SQLite default)
public/         document root: index.php, admin.php, process/, voucher/, status/, css/, js/, img/
resources/      views/ (Blade), lang/, voucher/
routes/         web.php, admin.php, ajax.php, console.php
storage/        app/, framework/{cache,locks,views}, logs/, backups/
tests/          Unit/, Feature/
tools/          check-file-size.php, url-contract.php
bin/mikhmon     CLI (db:*, sync:*, onlogin:*, queue:*, cron:run, view:clear, storage:upgrade)
```

Key decisions:

- Native PHP + Composer; no full framework, no Eloquent/ORM.
- Namespace `App\` → `app/`; PHP >= 8.1.
- Blade standalone (`illuminate/view`) for views with auto-escaping.
- Queue on SQLite (`jobs`, `failed_jobs`) driven by one cPanel cron line
  (`bin/mikhmon cron:run`); web fallback kept for hosts without cron/exec.
- URLs, RouterOS scripts and voucher templates stay backward compatible.
- File-size gate: controllers <= 300, services/repositories <= 400,
  Blade <= 250, route tables <= 200, tests <= 600 lines
  (`php tools/check-file-size.php`, allowlist `lib/routeros_api.class.php`).

## Phase status

| Phase | Scope | Status |
|---|---|---|
| 0 | Guardrails: URL contract fixture + checker/test, file-size gate, quality tooling (PHPStan, PHP-CS-Fixer), docs | **done** |
| 1 | Skeleton + namespace `App\` + move `src/` into `app/`, config/bootstrap/routes/database dirs | **done** |
| 2 | `storage/` + `database/mikhmon.db` default, `storage:upgrade`, setup.sh, docs | **done** |
| 3 | Blade layer (illuminate/view, components, Translator, legacy bridge); pilot pages `about` + `login` converted | **done** |
| 4 | Jobs & queue (`jobs`/`failed_jobs`, `app/Queue`, `cron:run`), migrate sync/backup/maintenance | **done** |
| 5 | Page-by-page decomposition (report, dashboard, hotspot, PPP, settings, endpoints) + Blade shell/layout for index.php/admin.php | **in progress** — batch 1: about, login, scheduler, hotspot log, DHCP leases; batch 2: Blade shell/layout; batch 3: dashboard home (controller/service/Blade + JS extraction); batch 4a: user log + resume report; batch 4b: print report + dashboard income panel; batch 4c: selling report (controller/service/partials + JS extraction); batch 5: hotspot users/profiles/quick cluster; batch 6: PPP + settings/system + traffic/status; batch 7: dashboard async fragments + Blade menu shell; batch 8: process endpoints + include helpers + voucher + session store |
| 6 | `public/` document root + assets move; .htaccess/nginx/cPanel runbook | pending |
| 7 | Hardening, docs, `v5.0.0` release | pending |

## Quality commands

```bash
composer lint          # php -l on tracked PHP files
composer cs:check      # PHP-CS-Fixer (PSR-12 + strict types) dry run
composer stan          # PHPStan level 5 (baseline for legacy code)
composer file-size     # readability gate
composer url-contract  # legacy URL contract check
composer qa            # all of the above + PHPUnit
```

`composer qa` must be green before a phase is merged.

## Rollback

- Each phase is tagged (`refactor-phase-N-done`); roll back with
  `git revert -m 1 <merge-commit>` (or redeploy the previous tag).
- Database changes are additive (`jobs`/`failed_jobs`); storage migration
  keeps a backup and leaves `data/` in place.
