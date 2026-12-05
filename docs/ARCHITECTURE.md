# Mikhmon architecture

**MIKHMON v4 — GHAIB.NET Edition**  
Maintained by GHAIB.NET · Developer: quiqxiq  
Original Mikhmon by Laksamadi Guko (GPLv2).

## Layers

- Compatibility shims for legacy helpers live in `bootstrap/legacy/`
  (`ui.php`, `report_fallback.php`, `readcfg.php`, RouterOS API, session
  store, ...). New code must not depend on them; they exist so the public
  entry shims and third-party RouterOS client keep the same global API.
- Entry points live in `public/` (the only web-exposed directory):
  `public/index.php`, `public/admin.php`, `public/process/*.php`,
  `public/status/*.php`, `public/voucher/*.php`, `public/report/*.php` and the
  async/dashboard fragments. They bootstrap the kernel and dispatch a
  controller action; they must stay thin. `public/css`, `public/js` and
  `public/img` hold the static assets.
- `bootstrap/app.php` loads the environment, config and autoloader for every
  entry point (legacy `bootstrap/legacy/bootstrap.php` is a temporary shim).
- `app/Http` handles request/response, routing, views, auth and CSRF.
- `app/Http/Controllers` contains one controller per page/action (added page by
  page from Phase 5; `routes/web.php` + `routes/admin.php` are the route tables).
- `resources/views/layouts/app.blade.php` is the HTML shell used by
  `public/index.php`/`public/admin.php` (head, assets, wrapper); `partials/` and
  `components/` hold reusable fragments.
- `resources/views` contains Blade page templates. Blade runs standalone through
  `illuminate/view` (`App\Providers\ViewServiceProvider`); `view()` and
  `t()` are available from `bootstrap/app.php`. Pages are converted from the
  legacy `bootstrap/legacy/` files one by one; until then `LegacyPageController`-style
  includes keep the old URLs working.
- `app/Database` owns SQLite access (PDO, migrations, migration runner).
- `app/Repositories` owns the SQL queries and row mapping.
- `app/Services/Sync` owns the streamed router -> snapshot -> sales pipeline.
- `app/Services/Router` owns RouterOS transport and connection policy.
- `app/Support` contains small, framework-free helpers.
- `database/` contains `migrations/` and the SQLite database (`mikhmon.db` by
  default, `MIKHMON_DB_PATH` override).
- `storage/` contains runtime files: compiled views, cache, locks, logs and
  database backups. Both directories are denied to HTTP.
- `bin/mikhmon` is the CLI (migrate, maintenance, sync, import, queue, cron).

## Data flow

```
RouterOS /system/script
  -> Scanner (commStream, one row at a time)
  -> sales_router_records (snapshot + queue)
  -> Importer (batched)
  -> sales_records (report table, indexed)
  -> SalesRepository
  -> Controllers -> Views
```

Reports never open a router connection. Only sync/probe actions do.

## Async flow (queue)

```
Sync button -> jobs (SyncSalesJob) -> bin/mikhmon cron:run (every minute)
            -> Queue\Worker -> SalesSyncService::runWorker(run_id)
            -> sales_sync_runs progress (the UI polls status as before)
```

`jobs`/`failed_jobs` are transport only; `sales_sync_runs` remains the source
of truth for progress. Scheduled jobs (maintenance, backup, failed-job prune)
are dispatched by `App\Queue\Scheduler` from the same cron entry. The worker
takes a lock file and reclaims stale reservations (`retry_after`), and a job
that exhausts its attempts is moved to `failed_jobs` for `queue:retry`.

## Sales record format

Nine legacy fields separated by `-|-`:

```
date | time | user | price | address | mac | validity | profile | comment
```

Server-aware records append:

```
|#MMSRV1#|<hotspot-server-name>
```

`RecordParser` strips the suffix before parsing the nine columns. Records
without the suffix have `server_name = ''` (legacy/unknown) and are exposed
through the "Tanpa server" filter.

## Rules

- Do not put SQL or router calls in views.
- Escape output with the view helper.
- Use prepared statements for all user input.
- Mutating POST actions require a CSRF token.
- Keep legacy URL query parameters (`report`, `hotspot`, `ppp`, `admin id`).
- Prefer adding a service/repository over growing a page file.
