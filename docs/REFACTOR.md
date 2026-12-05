# Refactor roadmap — native PHP, Laravel-style structure, Blade, queue

Approved plan (2026-12-04). `main` stays deployable after every phase; each
phase is implemented on its own `refactor/phase-N-*` branch, merged with a
merge commit once its acceptance criteria pass.

## Target

```text
app/            application code (Controllers, Services, Repositories, Models, Jobs, Queue, Support, ...)
bootstrap/      bootstrap/app.php (env, config, container, error handler) + legacy/ compatibility shims
config/         app.php, database.php, queue.php, sync.php, logging.php, view.php
database/       migrations/, mikhmon.db (SQLite default)
public/         document root: index.php, admin.php, process/, voucher/, status/, css/, js/, img/
resources/      views/ (Blade), lang/, voucher/
routes/         web.php, admin.php, ajax.php, console.php
storage/        app/, framework/{cache,locks,views}, logs/, backups/
tests/          Unit/, Feature/
tools/          check-file-size.php, url-contract.php, check-structure.php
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
  (`php tools/check-file-size.php`, allowlist `bootstrap/legacy/routeros_api.class.php`).

## Phase status

| Phase | Scope | Status |
|---|---|---|
| 0 | Guardrails: URL contract fixture + checker/test, file-size gate, quality tooling (PHPStan, PHP-CS-Fixer), docs | **done** |
| 1 | Skeleton + namespace `App\` + move `src/` into `app/`, config/bootstrap/routes/database dirs | **done** |
| 2 | `storage/` + `database/mikhmon.db` default, `storage:upgrade`, setup.sh, docs | **done** |
| 3 | Blade layer (illuminate/view, components, Translator, legacy bridge); pilot pages `about` + `login` converted | **done** |
| 4 | Jobs & queue (`jobs`/`failed_jobs`, `app/Queue`, `cron:run`), migrate sync/backup/maintenance | **done** |
| 5 | Page-by-page decomposition (report, dashboard, hotspot, PPP, settings, endpoints) + Blade shell/layout for index.php/admin.php | **done** — batches 1–8: about/login/scheduler/log/leases, Blade shell, dashboard home, user log/resume, print+income, selling report, hotspot users/profiles/quick, PPP+settings+traffic/status, dashboard async+menu, process endpoints+include helpers+voucher+session store |
| 6 | `public/` document root + assets move; .htaccess/nginx/cPanel runbook | **done** — all web entries + css/js/img moved to `public/`; root `.htaccess` fallback; nginx/Docker updated |
| 7 | Hardening, docs, `v5.0.0` release | **done** — docs/CHANGELOG/verson updated, release tag `v5.0.0` |
| 7b | Structure cleanup (`v5.0.1`): no `include/`, `lib/`, `lang/`, `voucher/` roots — shims under `bootstrap/legacy/`, languages under `resources/lang/`, voucher templates under `resources/voucher/`; structure gate enforces this | **done** |

## Quality commands

```bash
composer lint          # php -l on tracked PHP files
composer cs:check      # PHP-CS-Fixer (PSR-12 + strict types) dry run
composer stan          # PHPStan level 5 (baseline for legacy code)
composer structure     # target layout gate (public-only entries, thin shims)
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
