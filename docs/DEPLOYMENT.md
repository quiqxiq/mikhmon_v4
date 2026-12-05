# Deployment — cPanel / Shared Hosting

**MIKHMON v4 — GHAIB.NET Edition**  
Maintained by GHAIB.NET · Developer: quiqxiq.

This guide deploys the application with its runtime data **inside the project
directory** (`database/mikhmon.db`), which is the default configuration. An
optional external-data layout is described at the end.

## 1. Requirements

- PHP 8.0–8.3 recommended (PHP 7.4 compatible).
- Extensions: `pdo`, `pdo_sqlite`, `json`, `mbstring`.
- Composer (or upload `vendor/` from a trusted build).
- Apache/LiteSpeed with `mod_rewrite` and `.htaccess` support, or Nginx with
  equivalent deny rules.
- cPanel Terminal or SSH for Composer/migrations/cron.

Check in cPanel Terminal:

```bash
php -v
php -m | grep -Ei 'pdo|sqlite|json|mbstring'
which php
git --version
composer --version
```

Enable `pdo_sqlite`/`sqlite3` in **MultiPHP Manager → Extensions** if missing.

## 2. Quick setup (recommended)

After cloning/uploading the project, run from the project root:

```bash
bash setup.sh
```

The script checks PHP/extensions, creates `storage/` and `database/` directories, creates
`.env` from `.env.example` if missing, installs Composer dependencies, runs
the database migration with backup, and prints the next steps.

Options:

```bash
# Import an existing clean SQLite backup
bash setup.sh --import-db /home/USER/mikhmon-deploy.db

# Also run an initial router sync
bash setup.sh --sync livebarokah

# Use a specific PHP CLI
PHP_BIN=/usr/local/bin/php bash setup.sh
```

It does **not** overwrite an existing `.env`, and it backs up an existing
database before importing a replacement.

### cPanel Terminal shortcut

If cPanel provides Terminal, the complete first run is:

```bash
cd ~/mikhmon
bash setup.sh
nano .env
# set MIKHMON_PUBLIC_URL only if using webhooks
php bin/mikhmon db:migrate --backup
```

Then set the subdomain document root to `~/mikhmon`, open the site, and verify
`/database/mikhmon.db` and `/storage/` return 403/404.

## 3. Upload the code

Pick the branch:

| Branch | Use |
|---|---|
| `main` | Consolidated edition: SQLite report, PPP/auto-isolir, voucher Print New |
| `feature/no-server-sales-print-new` | Branch: tanpa kartu penjualan per-server di dashboard dan tanpa voucher Print New/template new |
| `feat/report-sqlite-ui` | Base only (historical, no longer ahead of `main`) |
| `99barokah` | Base + PPP (historical) |
| `parto` | Base + voucher (historical) |

For production use `main`:

```bash
cd ~
git clone -b main https://github.com/quiqxiq/mikhmon_v4.git mikhmon
cd mikhmon
```

Without Git: upload the branch ZIP via File Manager and extract to
`~/mikhmon`.

Do **not** upload another branch's checkout, `database/mikhmon.db`,
`storage/backups/`, `storage/logs/`, or `.env`.

## Import sesi lama dari `config.php`

Jika sebelumnya memakai Mikhmon v3 / branch lama yang masih menyimpan router
dan admin di `bootstrap/legacy/config.php`, impor sekali setelah database
dimigrasi:

```bash
cd ~/mikhmon

# Lihat daftar admin/session yang akan diimpor (tidak menulis apa pun)
php bin/mikhmon db:import-config --from=/path/ke/config.php --dry-run

# Impor; session yang sudah ada dilewati
php bin/mikhmon db:import-config --from=/path/ke/config.php

# Timpa session/admin yang sudah ada dengan data dari config.php
php bin/mikhmon db:import-config --from=/path/ke/config.php --overwrite
```

Nilai password router/admin lama (yang sudah terenkripsi di `config.php`)
disimpan apa adanya; tidak didekripsi dan tidak dienkripsi ulang. `host:port`
lama otomatis dipisah menjadi `ip_host` + `port_host`. Command membuat backup
database sebelum menulis (kecuali `--no-backup`), dan output `--json` tersedia
untuk otomatisasi.

Setelah impor berhasil dan login/router terbaca, simpan/arsipkan
`bootstrap/legacy/config.php` di luar webroot atau hapus dari deployment agar
password lama tidak tertinggal di file publik.

## 4. Document root

Recommended: a subdomain such as `mikhmon.example.com` with document root
pointing at the **`public/`** directory:

```text
/home/USER/mikhmon/public
```

Only `public/` is exposed (`index.php`, `admin.php`, `process/`, `report/`,
`status/`, `traffic/`, `dashboard/`, `hotspot/`, `ppp/`, `voucher/`, `css/`,
`js/`, `img/`). Everything else (`app/`, `bootstrap/`, `config/`, `database/`,
`resources/`, `routes/`, `storage/`, `vendor/`) lives one level above the
document root. The `bootstrap/legacy/` directory holds the compatibility shims
for legacy helpers; `resources/lang/` and `resources/voucher/` hold the
language files and the user-editable voucher templates.

If cPanel only allows `public_html`, install under:

```text
/home/USER/public_html/mikhmon
```

and open `https://example.com/mikhmon/`.

If the document root cannot be changed, keep it at the project folder: the
provided root `.htaccess` transparently rewrites requests into `public/`.
Nginx users should use the provided `nginx.conf` (or mirror the `root
/var/www/public;` line).

The root `.htaccess` still denies `app/`, `bootstrap/`, `config/`,
`database/`, `routes/`, `storage/`, `data/`, `vendor/`, `tests/`, `bin/`, and
`resources/` as defence in depth.

If the domain document root is a **parent folder** and the application lives
in a subfolder (common on cPanel: `/home/USER/public_html/sb-rizki-new`), the
root `.htaccess` fallback still works: it resolves `REQUEST_FILENAME` relative
to its own directory and rewrites missing `css/`, `js/`, `img/` requests to
`public/`. Upload hidden files (`.htaccess`) when deploying; otherwise LiteSpeed
serves the PHP pages but every CSS/JS asset returns 404. For best performance
and security, point the subdomain/addon domain document root directly at the
application's `public/` directory instead.

## 5. Install dependencies

```bash
cd ~/mikhmon
composer install --no-dev --optimize-autoloader
```

If Composer is unavailable:

```bash
mkdir -p ~/bin
curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
php /tmp/composer-setup.php --install-dir=$HOME/bin --filename=composer
~/bin/composer install --no-dev --optimize-autoloader
```

## 6. Configure `.env` (data inside project)

```bash
cd ~/mikhmon
cp .env.example .env
nano .env
```

```ini
MIKHMON_DB_PATH=database/mikhmon.db
MIKHMON_TIMEZONE=Asia/Jakarta
MIKHMON_SYNC_WORKER=cli
MIKHMON_PHP_CLI=/usr/local/bin/php
MIKHMON_LOG_LEVEL=info
# Optional: public URL for RouterOS on-login webhooks.
# Leave empty to keep webhook disabled; script fallback still records sales.
MIKHMON_PUBLIC_URL=https://mikhmon.example.com
```

If `MIKHMON_PUBLIC_URL` is filled, it must be reachable from RouterOS.
Do not use `localhost` or a LAN-only address. If it is empty, no webhook is
embedded in on-login; the `/system/script` fallback remains active.
Save the hotspot profile after changing this value so the on-login snippet is
regenerated.

`database/mikhmon.db` is resolved relative to the project root, so it also works
from cron or CLI.

Create the runtime folders and permissions:

```bash
mkdir -p storage/backups storage/framework/cache storage/framework/locks storage/logs
chmod 750 data
chmod -R u+rwX data
chmod 600 .env
```

## 7. Import existing sales data (optional)

Create a clean backup locally; do not copy an open `-wal`/`-shm` pair:

```bash
sqlite3 database/mikhmon.db ".backup '/tmp/mikhmon-deploy.db'"
gzip -9 /tmp/mikhmon-deploy.db
```

Upload `mikhmon-deploy.db.gz` via File Manager to `~/mikhmon/database/`, then:

```bash
cd ~/mikhmon/data
gunzip mikhmon-deploy.db.gz
mv mikhmon-deploy.db mikhmon.db
chmod 640 mikhmon.db
```

For a fresh install, skip this section.

## 8. Migrate and verify

```bash
cd ~/mikhmon
php bin/mikhmon db:migrate --backup
php bin/mikhmon db:maintenance --check
php bin/mikhmon sync:status --session=livebarokah
```

If the database is new:

```bash
php bin/mikhmon sync:run --session=livebarokah
```

Backups are written to `storage/backups/`.

## 9. Web security check

Open:

```text
https://your-domain/database/mikhmon.db
https://your-domain/.env
https://your-domain/app/Http/Controllers/SellingController.php
```

All must return **403 Forbidden** or **404**. With the recommended
`public/` document root they are outside the web root and can never be
served. When using the root `.htaccess` fallback, verify the same URLs are
blocked by the rewrite rules.

If they download the file, the web server ignores `.htaccess` (for example
plain Nginx). Move the database outside the document root immediately:

```bash
mkdir -p /home/USER/mikhmon-data
# edit .env:
# MIKHMON_DB_PATH=/home/USER/mikhmon-database/mikhmon.db
```

Add the Nginx equivalent:

```nginx
location ^~ /database/ { deny all; }
location ^~ /storage/ { deny all; }
location ^~ /migrations/ { deny all; }
location ~ /\.(?!well-known) { deny all; }
```

## 10. Cron: queue, schedule, and sync (recommended)

One cron entry per minute drives the database queue and the scheduled jobs
(daily maintenance at 02:00, weekly backup Sunday 03:00, failed-job pruning at
04:00):

```cron
* * * * * /usr/local/bin/php /home/USER/mikhmon/bin/mikhmon cron:run >> /home/USER/mikhmon/storage/logs/cron.log 2>&1
```

Set `MIKHMON_SYNC_WORKER=queue` in `.env` so the Sync button queues a
`SyncSalesJob` instead of spawning a process from the web request. Without
cron or with `exec` disabled, keep `auto`/`web`: the UI then falls back to the
streamed web worker, as before.

Optional hourly full sync (only if you want automatic sales sync):

```cron
0 * * * * /usr/local/bin/php /home/USER/mikhmon/bin/mikhmon sync:run --session=livebarokah >> /home/USER/mikhmon/storage/logs/sync.log 2>&1
```

Use the same PHP binary as `MIKHMON_PHP_CLI`.

## 11. First login and hardening

1. Open the domain/subdomain.
2. Login with `mikhmon` / `1234`.
3. Change the admin password in **Pengaturan**.
4. Add the router session and test Dashboard, Report, Users, and About.
5. Confirm About shows `MIKHMON v4.1.0 — GHAIB.NET Edition`.
6. Enable HTTPS.

## 12. Update procedure

> Voucher templates live in `resources/voucher/`. The voucher editor
> (`id=editor`) needs write access to that directory; when running the web
> server as another user, keep it writable (`chmod -R u+rwX resources/voucher`).

```bash
cd ~/mikhmon
git pull
composer install --no-dev --optimize-autoloader
php bin/mikhmon db:migrate --backup
```

Never overwrite `.env` or `database/mikhmon.db` during an update.

## 13. Optional: data outside the document root

```bash
mkdir -p /home/USER/mikhmon-data/{backups,cache,logs,locks}
# .env:
# MIKHMON_DB_PATH=/home/USER/mikhmon-database/mikhmon.db
```

Keep `storage/` and `database/` for application-created backups/logs/cache when needed, and make
sure both locations are writable by the cPanel user.

## Troubleshooting

- **500 / blank page**: check `error_log`, PHP version, and `pdo_sqlite`.
- **Database is read-only**: fix ownership/permissions of `database/` and `storage/`.
- **Data URL downloads**: `.htaccess` is ignored; move data outside webroot.
- **Composer platform error**: select a supported PHP version or run
  `composer install --ignore-platform-req=php` only after checking extensions.
- **Sync never finishes**: use cron, check `storage/logs/sync-*.log`, and ensure
  RouterOS API port is reachable.
