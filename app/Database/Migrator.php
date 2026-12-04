<?php

declare(strict_types=1);

namespace App\Database;

use App\Services\Router\RouterTarget;

/**
 * Baseline migrator for the new sales schema.
 *
 * The old sales tables are renamed, never dropped. The router scan is the
 * authoritative source for the new sales_records table.
 */
final class Migrator
{
    public const VERSION = 7;

    /** @var Database */
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function currentVersion(): int
    {
        $pdo = $this->db->pdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version INTEGER PRIMARY KEY, applied_at TEXT NOT NULL)');
        $value = $pdo->query('SELECT MAX(version) FROM schema_migrations')->fetchColumn();
        return $value === false || $value === null ? 0 : (int)$value;
    }

    public function isCurrent(): bool
    {
        return $this->currentVersion() >= self::VERSION;
    }

    /**
     * @return array<int,string> applied migration notes
     */
    public function migrateIfNeeded(): array
    {
        if ($this->isCurrent()) {
            return [];
        }
        return $this->migrate();
    }

    /**
     * @return array<int,string>
     */
    public function migrate(): array
    {
        $pdo = $this->db->pdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version INTEGER PRIMARY KEY, applied_at TEXT NOT NULL)');
        $notes = [];

        $version = $this->currentVersion();
        if ($version >= self::VERSION) {
            return $notes;
        }

        // 1. Park the old sales tables instead of destroying them.
        if ($version < 1 && $this->tableExists('sales_records') && !$this->columnExists('sales_records', 'date_key')) {
            $target = 'sales_records_legacy_v1';
            if ($this->tableExists($target)) {
                $target .= '_' . date('YmdHis');
            }
            $pdo->exec('ALTER TABLE "sales_records" RENAME TO "' . $target . '"');
            $notes[] = 'renamed sales_records -> ' . $target;
        }
        if ($version < 1 && $this->tableExists('sales_import_queue')) {
            $target = 'sales_import_queue_legacy_v1';
            if ($this->tableExists($target)) {
                $target .= '_' . date('YmdHis');
            }
            $pdo->exec('ALTER TABLE "sales_import_queue" RENAME TO "' . $target . '"');
            $notes[] = 'renamed sales_import_queue -> ' . $target;
        }

        // 2. Apply the baseline schema.
        if ($version < 1) {
            $pdo->exec($this->readSql('001_baseline.sql'));
            $notes[] = 'applied 001_baseline.sql';
        }

        // 3. Cover the report's default ORDER BY (date, time, id).
        if ($version < 2) {
            $pdo->exec($this->readSql('002_indexes.sql'));
            $notes[] = 'applied 002_indexes.sql';
        }

        // 4. Queue scans by (session, state) without a name sort.
        if ($version < 3) {
            $pdo->exec($this->readSql('003_queue_index.sql'));
            $notes[] = 'applied 003_queue_index.sql';
        }

        // 5. Per-server sales reporting.
        if ($version < 4) {
            if (!$this->columnExists('sales_records', 'server_name')) {
                $pdo->exec("ALTER TABLE sales_records ADD COLUMN server_name TEXT NOT NULL DEFAULT ''");
                $notes[] = 'added sales_records.server_name';
            }
            if (!$this->columnExists('sales_router_records', 'server_name')) {
                $pdo->exec("ALTER TABLE sales_router_records ADD COLUMN server_name TEXT NOT NULL DEFAULT ''");
                $notes[] = 'added sales_router_records.server_name';
            }
            $pdo->exec($this->readSql('004_server.sql'));
            $notes[] = 'applied 004_server.sql';
        }

        // 6. Manual import cleanup flags and on-login webhook settings.
        if ($version < 5) {
            $syncColumns = [
                'delete_after_import' => 'INTEGER NOT NULL DEFAULT 0',
                'deleted_router' => 'INTEGER NOT NULL DEFAULT 0',
                'delete_error' => "TEXT NOT NULL DEFAULT ''",
            ];
            foreach ($syncColumns as $column => $definition) {
                if (!$this->columnExists('sales_sync_runs', $column)) {
                    $pdo->exec('ALTER TABLE sales_sync_runs ADD COLUMN "' . $column . '" ' . $definition);
                    $notes[] = 'added sales_sync_runs.' . $column;
                }
            }
            $sessionColumns = [
                'webhook_url' => "TEXT NOT NULL DEFAULT ''",
                'webhook_token' => "TEXT NOT NULL DEFAULT ''",
            ];
            foreach ($sessionColumns as $column => $definition) {
                if (!$this->columnExists('mikhmon_sessions', $column)) {
                    $pdo->exec('ALTER TABLE mikhmon_sessions ADD COLUMN "' . $column . '" ' . $definition);
                    $notes[] = 'added mikhmon_sessions.' . $column;
                }
            }
            $pdo->exec($this->readSql('005_sync_webhook.sql'));
            $notes[] = 'applied 005_sync_webhook.sql';
        }

        // 3. Add port_host to existing sessions and split host:port values.
        $addedPort = false;
        if ($this->tableExists('mikhmon_sessions') && !$this->columnExists('mikhmon_sessions', 'port_host')) {
            $pdo->exec('ALTER TABLE mikhmon_sessions ADD COLUMN port_host INTEGER NOT NULL DEFAULT 8728');
            $addedPort = true;
            $notes[] = 'added mikhmon_sessions.port_host';
        }
        if ($this->tableExists('mikhmon_sessions')) {
            $this->migrateSessionTargets($addedPort);
            $notes[] = 'normalised session host/port';
        }

        // 7. Assign permanent numeric IDs to mikhmon_sessions and link sales tables via session_id.
        if ($version < 6) {
            foreach ($this->migrateV6() as $note) {
                $notes[] = $note;
            }
        }

        // 8. Database-backed queue (jobs + failed_jobs).
        if ($version < 7) {
            $pdo->exec($this->readSql('007_jobs.sql'));
            $notes[] = 'applied 007_jobs.sql';
        }

        $pdo->prepare('INSERT OR REPLACE INTO schema_migrations (version, applied_at) VALUES (?, ?)')
            ->execute([self::VERSION, date('Y-m-d H:i:s')]);
        $pdo->exec('PRAGMA user_version=' . self::VERSION);

        return $notes;
    }

    /**
     * Upgrade mikhmon_sessions to an integer primary key and backfill session_id
     * on sales_records, sales_router_records, and sales_sync_runs inside one transaction.
     *
     * @return array<int,string>
     */
    private function migrateV6(): array
    {
        $pdo = $this->db->pdo();
        $notes = [];

        // Ensure prerequisite columns exist even when upgrading from partial schemas.
        if ($this->tableExists('mikhmon_sessions')) {
            foreach ([
                'webhook_url' => "TEXT NOT NULL DEFAULT ''",
                'webhook_token' => "TEXT NOT NULL DEFAULT ''",
            ] as $column => $definition) {
                if (!$this->columnExists('mikhmon_sessions', $column)) {
                    $pdo->exec('ALTER TABLE mikhmon_sessions ADD COLUMN "' . $column . '" ' . $definition);
                }
            }
        }
        if ($this->tableExists('sales_records') && !$this->columnExists('sales_records', 'server_name')) {
            $pdo->exec("ALTER TABLE sales_records ADD COLUMN server_name TEXT NOT NULL DEFAULT ''");
        }
        if ($this->tableExists('sales_router_records') && !$this->columnExists('sales_router_records', 'server_name')) {
            $pdo->exec("ALTER TABLE sales_router_records ADD COLUMN server_name TEXT NOT NULL DEFAULT ''");
        }

        $this->db->transaction(function () use ($pdo, &$notes) {
            if ($this->tableExists('mikhmon_sessions') && !$this->columnExists('mikhmon_sessions', 'id')) {
                $pdo->exec(<<<'SQL'
CREATE TABLE mikhmon_sessions_v6 (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL UNIQUE,
  ip_host TEXT NOT NULL DEFAULT '',
  port_host INTEGER NOT NULL DEFAULT 8728,
  user_host TEXT NOT NULL DEFAULT '',
  pass_host TEXT NOT NULL DEFAULT '',
  hotspot_name TEXT NOT NULL DEFAULT '',
  dns_name TEXT NOT NULL DEFAULT '',
  currency TEXT NOT NULL DEFAULT '',
  areload TEXT NOT NULL DEFAULT '',
  iface TEXT NOT NULL DEFAULT '',
  infolp TEXT NOT NULL DEFAULT '',
  idleto TEXT NOT NULL DEFAULT '',
  live_report TEXT NOT NULL DEFAULT '',
  raw TEXT,
  webhook_url TEXT NOT NULL DEFAULT '',
  webhook_token TEXT NOT NULL DEFAULT ''
)
SQL);
                $pdo->exec(<<<'SQL'
INSERT INTO mikhmon_sessions_v6 (
  name, ip_host, port_host, user_host, pass_host, hotspot_name, dns_name,
  currency, areload, iface, infolp, idleto, live_report, raw, webhook_url, webhook_token
)
SELECT
  name, ip_host, port_host, user_host, pass_host, hotspot_name, dns_name,
  currency, areload, iface, infolp, idleto, live_report, raw, webhook_url, webhook_token
FROM mikhmon_sessions
ORDER BY rowid
SQL);
                $pdo->exec('DROP TABLE mikhmon_sessions');
                $pdo->exec('ALTER TABLE mikhmon_sessions_v6 RENAME TO mikhmon_sessions');
                $notes[] = 'rebuilt mikhmon_sessions with id PK';
            }

            if ($this->tableExists('sales_records') && !$this->columnExists('sales_records', 'session_id')) {
                $pdo->exec(<<<'SQL'
CREATE TABLE sales_records_v6 (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  session_id INTEGER NOT NULL DEFAULT 0,
  session TEXT NOT NULL,
  name TEXT NOT NULL,
  ros_script_id TEXT NOT NULL DEFAULT '',
  server_name TEXT NOT NULL DEFAULT '',
  source_date TEXT NOT NULL DEFAULT '',
  date_key TEXT NOT NULL,
  month_key TEXT NOT NULL,
  time_key TEXT NOT NULL DEFAULT '',
  username TEXT NOT NULL DEFAULT '',
  profile TEXT NOT NULL DEFAULT '',
  sale_comment TEXT NOT NULL DEFAULT '',
  address TEXT NOT NULL DEFAULT '',
  mac TEXT NOT NULL DEFAULT '',
  validity TEXT NOT NULL DEFAULT '',
  price REAL NOT NULL DEFAULT 0,
  price_raw TEXT NOT NULL DEFAULT '',
  script_comment TEXT NOT NULL DEFAULT '',
  imported_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S','now'))
)
SQL);
                $pdo->exec(<<<'SQL'
INSERT INTO sales_records_v6 (
  id, session_id, session, name, ros_script_id, server_name, source_date, date_key, month_key, time_key,
  username, profile, sale_comment, address, mac, validity, price, price_raw, script_comment, imported_at
)
SELECT
  r.id,
  COALESCE(s.id, 0),
  r.session, r.name, r.ros_script_id, r.server_name, r.source_date, r.date_key, r.month_key, r.time_key,
  r.username, r.profile, r.sale_comment, r.address, r.mac, r.validity, r.price, r.price_raw, r.script_comment, r.imported_at
FROM sales_records r
LEFT JOIN mikhmon_sessions s ON s.name = r.session
SQL);
                $pdo->exec('DROP TABLE sales_records');
                $pdo->exec('ALTER TABLE sales_records_v6 RENAME TO sales_records');
                $notes[] = 'rebuilt sales_records with session_id';
            }

            if ($this->tableExists('sales_router_records') && !$this->columnExists('sales_router_records', 'session_id')) {
                $pdo->exec(<<<'SQL'
CREATE TABLE sales_router_records_v6 (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  session_id INTEGER NOT NULL DEFAULT 0,
  session TEXT NOT NULL,
  name TEXT NOT NULL,
  ros_script_id TEXT NOT NULL DEFAULT '',
  server_name TEXT NOT NULL DEFAULT '',
  script_comment TEXT NOT NULL DEFAULT '',
  state TEXT NOT NULL DEFAULT 'pending',
  run_id INTEGER NOT NULL DEFAULT 0,
  first_seen_at TEXT NOT NULL DEFAULT '',
  last_seen_at TEXT NOT NULL DEFAULT '',
  imported_at TEXT NOT NULL DEFAULT '',
  dup_count INTEGER NOT NULL DEFAULT 1,
  error TEXT NOT NULL DEFAULT ''
)
SQL);
                $pdo->exec(<<<'SQL'
INSERT INTO sales_router_records_v6 (
  session_id, session, name, ros_script_id, server_name, script_comment,
  state, run_id, first_seen_at, last_seen_at, imported_at, dup_count, error
)
SELECT
  COALESCE(s.id, 0),
  r.session, r.name, r.ros_script_id, r.server_name, r.script_comment,
  r.state, r.run_id, r.first_seen_at, r.last_seen_at, r.imported_at, r.dup_count, r.error
FROM sales_router_records r
LEFT JOIN mikhmon_sessions s ON s.name = r.session
SQL);
                $pdo->exec('DROP TABLE sales_router_records');
                $pdo->exec('ALTER TABLE sales_router_records_v6 RENAME TO sales_router_records');
                $notes[] = 'rebuilt sales_router_records with session_id';
            }

            if ($this->tableExists('sales_sync_runs') && !$this->columnExists('sales_sync_runs', 'session_id')) {
                $pdo->exec('ALTER TABLE sales_sync_runs ADD COLUMN session_id INTEGER NOT NULL DEFAULT 0');
                $pdo->exec('UPDATE sales_sync_runs SET session_id = COALESCE((SELECT id FROM mikhmon_sessions WHERE mikhmon_sessions.name = sales_sync_runs.session), 0)');
                $notes[] = 'added sales_sync_runs.session_id';
            }

            $pdo->exec($this->readSql('006_session_id.sql'));
            $notes[] = 'applied 006_session_id.sql';
        });

        return $notes;
    }

    private function readSql(string $file): string
    {
        $path = ConfigPath::migrationsDir() . '/' . $file;
        if (!is_file($path)) {
            throw new \RuntimeException('Migration file missing: ' . $path);
        }
        return (string)file_get_contents($path);
    }

    private function tableExists(string $table): bool
    {
        $st = $this->db->pdo()->prepare("SELECT name FROM sqlite_master WHERE type='table' AND name = ?");
        $st->execute([$table]);
        return $st->fetchColumn() !== false;
    }

    private function columnExists(string $table, string $column): bool
    {
        $table = preg_replace('/[^A-Za-z0-9_]/', '', $table);
        $column = preg_replace('/[^A-Za-z0-9_]/', '', $column);
        $rows = $this->db->pdo()->query('PRAGMA table_info("' . $table . '")')->fetchAll();
        foreach ($rows as $row) {
            if (isset($row['name']) && (string)$row['name'] === $column) {
                return true;
            }
        }
        return false;
    }

    private function migrateSessionTargets(bool $onlyWhenAdded): void
    {
        $pdo = $this->db->pdo();
        $rows = $pdo->query('SELECT name, ip_host, port_host FROM mikhmon_sessions')->fetchAll();
        $update = $pdo->prepare('UPDATE mikhmon_sessions SET ip_host = ?, port_host = ? WHERE name = ?');
        foreach ($rows as $row) {
            $current = isset($row['port_host']) ? (int)$row['port_host'] : 8728;
            if (!$onlyWhenAdded && $current > 0 && strpos((string)$row['ip_host'], ':') === false) {
                continue;
            }
            $target = RouterTarget::fromString((string)$row['ip_host'], $current > 0 ? $current : 8728);
            $update->execute([$target->host(), $target->port(), $row['name']]);
        }
    }
}

/**
 * Small helper to keep the migration directory independent of Config.
 */
final class ConfigPath
{
    public static function migrationsDir(): string
    {
        return dirname(__DIR__, 2) . '/database/migrations';
    }
}
