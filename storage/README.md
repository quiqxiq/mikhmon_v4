# Runtime storage directory

Everything the application writes at runtime lives here. The directory is
denied to HTTP by [`storage/.htaccess`](.htaccess) (Apache) and by the Nginx
configuration in [`docs/DEPLOYMENT.md`](../docs/DEPLOYMENT.md).

```text
storage/
├── app/                     # application-generated files (uploads, exports)
├── framework/
│   ├── cache/               # short-lived ResultCache / live-compare files
│   ├── locks/               # sync locks (flock)
│   └── views/               # compiled Blade templates
├── logs/                    # application, sync and cron logs
├── backups/                 # database backups (db:migrate, storage:upgrade)
└── .htaccess                # denies direct HTTP access
```

The SQLite database itself lives in `database/mikhmon.db` (see
[`database/`](../database)).

## Upgrading from v4.x

Legacy deployments store runtime files in `data/`. Run once:

```bash
php bin/mikhmon storage:upgrade --dry-run   # inspect
php bin/mikhmon storage:upgrade             # copy database + runtime files
```

The command never deletes the legacy `data/` directory; keep it until you have
verified the new location. `MIKHMON_DB_PATH` in `.env` always wins, so
deployments that set it continue to work unchanged.

## Security

- Test `https://your-domain/database/mikhmon.db` and
  `https://your-domain/storage/` — both must return **403/404**.
- On Nginx without `.htaccess`, add the deny rules from
  [`docs/DEPLOYMENT.md`](../docs/DEPLOYMENT.md).
- Never commit `database/mikhmon.db`, `-wal`, `-shm`, `storage/logs/*` or
  backups to Git.

## Permissions

The cPanel PHP user must own and be able to write the storage directories:

```bash
chmod 750 storage database
chmod -R u+rwX storage database
```

Do not use `777`.
