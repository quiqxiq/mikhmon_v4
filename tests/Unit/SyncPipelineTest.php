<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Database;
use App\Database\Migrator;
use App\Repositories\RouterRecordRepository;
use App\Repositories\SalesRepository;
use App\Repositories\SyncRunRepository;
use App\Services\Router\RouterClientInterface;
use App\Services\Sync\Importer;
use App\Services\Sync\Reconciler;
use App\Services\Sync\Scanner;
use App\Services\Sync\ScanResult;
use PHPUnit\Framework\TestCase;

final class FakeRouterClient implements RouterClientInterface
{
    /** @var array<int,array<string,mixed>> */
    private $rows;
    private $connected = false;

    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }
    public function connect(): void
    {
        $this->connected = true;
    }
    public function count(string $command, array $queries = []): int
    {
        return count($this->rows);
    }
    public function stream(string $command, array $attributes, callable $onRow, ?float $timeout = null): ScanResult
    {
        $result = new ScanResult();
        $n = 0;
        foreach ($this->rows as $row) {
            $n++;
            if ($onRow($row) === false) {
                $result->ok = false;
                $result->error = 'cancelled';
                break;
            }
        }
        $result->seen = $n;
        return $result;
    }
    public function command(string $command, array $attributes = []): array
    {
        return [];
    }
    public function close(): void
    {
        $this->connected = false;
    }
    public function isConnected(): bool
    {
        return $this->connected;
    }
    public function lastError(): string
    {
        return '';
    }
}

final class SyncPipelineTest extends TestCase
{
    private $path;
    private $db;

    protected function setUp(): void
    {
        $this->path = __DIR__ . '/tmp/test-' . bin2hex(random_bytes(4)) . '.db';
        $this->db = new Database($this->path);
        (new Migrator($this->db))->migrate();
        $this->db->execute(
            'INSERT INTO mikhmon_sessions (name, ip_host, port_host, user_host, pass_host, hotspot_name) VALUES (?,?,?,?,?,?)',
            ['s1', '127.0.0.1', 8728, 'admin', '', 'test'],
        );
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
        @unlink($this->path . '-wal');
        @unlink($this->path . '-shm');
    }

    private function rows(int $n, string $prefix = 'user'): array
    {
        $rows = [];
        for ($i = 0; $i < $n; $i++) {
            $day = 1 + ($i % 28);
            $rows[] = [
                '.id' => '*' . $i,
                'name' => sprintf('nov/%02d/2026-|-10:00:00-|-%s%d-|-5000-|-addr-|-AA:BB:CC:DD:EE:%02d-|-30d-|-1mb-|-ok', $day, $prefix, $i, $i % 100),
                'comment' => 'mikhmon',
            ];
        }
        return $rows;
    }

    public function testFullPipelineAtScale(): void
    {
        $runs = new SyncRunRepository($this->db);
        $records = new RouterRecordRepository($this->db);
        $sales = new SalesRepository($this->db);
        $runId = $runs->create('s1', 'full', 'cli', -1);
        $scanner = new Scanner(new FakeRouterClient($this->rows(5000)), $records, $runs, 500);
        $result = $scanner->scanFull('s1', $runId);
        $this->assertTrue($result->complete);
        $this->assertSame(5000, $result->seen);

        $importer = new Importer($this->db, $sales, $records, $runs, 500);
        $imported = $importer->run('s1', $runId);
        $this->assertSame(5000, $imported['inserted']);
        $this->assertSame(5000, $sales->count('s1'));

        $reconcile = (new Reconciler($this->db, $runs))->reconcile('s1');
        $this->assertTrue($reconcile['in_sync']);
        $this->assertSame(100.0, $reconcile['exact']);
    }

    public function testServerFilterAndStats(): void
    {
        $sales = new SalesRepository($this->db);
        $rows = [
            ['2026-11-19-|-10:00-|-u1-|-5000-|-a-|-m-|-1d-|-p-|-c|#MMSRV1#|hs-a', 'hs-a'],
            ['2026-11-19-|-10:01-|-u2-|-7000-|-a-|-m-|-1d-|-p-|-c|#MMSRV1#|hs-b', 'hs-b'],
            ['2026-11-19-|-10:02-|-u3-|-3000-|-a-|-m-|-1d-|-p-|-c', ''],
        ];
        foreach ($rows as $row) {
            $parsed = \App\Support\RecordParser::parse($row[0]);
            $this->assertSame($row[1], $parsed['server_name']);
            $sales->insertParsed('s1', $row[0], $parsed, '', 'mikhmon');
        }
        $this->assertSame(['', 'hs-a', 'hs-b'], $sales->serverNames('s1'));
        $this->assertSame(1, $sales->countFiltered('s1', ['server' => 'hs-a']));
        $this->assertSame(3, $sales->countFiltered('s1', ['month_name' => '11', 'year' => '2026']));
        $this->assertSame(0, $sales->countFiltered('s1', ['month_name' => '10']));
        $this->assertSame(1, $sales->countFiltered('s1', ['server' => '__none__']));
        $stats = $sales->serverStats('s1');
        $this->assertCount(3, $stats);
        $byName = [];
        foreach ($stats as $stat) {
            $byName[$stat['server_name']] = $stat;
        }
        $this->assertSame(1, $byName['hs-a']['total_count']);
        $this->assertSame(1, $byName['__none__']['total_count']);
    }

    public function testSameCountButDifferentRecordsIsNotOneHundredPercent(): void
    {
        $runs = new SyncRunRepository($this->db);
        $records = new RouterRecordRepository($this->db);
        $sales = new SalesRepository($this->db);
        $runId = $runs->create('s1', 'full', 'cli', -1);
        $scanner = new Scanner(new FakeRouterClient($this->rows(500, 'router')), $records, $runs, 500);
        $scanner->scanFull('s1', $runId);

        // 500 different DB records of the same size.
        foreach ($this->rows(500, 'db') as $row) {
            $parsed = \App\Support\RecordParser::parse((string)$row['name']);
            $sales->insertParsed('s1', (string)$row['name'], $parsed, '', 'mikhmon');
        }

        $reconcile = (new Reconciler($this->db, $runs))->reconcile('s1');
        $this->assertSame(0, $reconcile['matched']);
        $this->assertSame(500, $reconcile['missing']);
        $this->assertSame(500, $reconcile['extra']);
        $this->assertSame(0.0, (float)$reconcile['exact']);
        $this->assertFalse($reconcile['in_sync']);
    }
    public function testExactUnsyncedMetricsAndArchive(): void
    {
        $runs = new SyncRunRepository($this->db);
        $records = new RouterRecordRepository($this->db);
        $sales = new SalesRepository($this->db);
        $runId = $runs->create('s1', 'full', 'web', 3);
        $runs->update($runId, ['status' => 'done', 'complete' => 1, 'router_records' => 3, 'missing' => 1, 'invalid' => 0, 'extra' => 0]);
        $rows = $this->rows(3);
        $snapshot = [];
        foreach ($rows as $row) {
            $parsed = \App\Support\RecordParser::parse($row['name']);
            $snapshot[] = ['s1', $row['name'], $row['.id'], 'mikhmon', (string)($parsed['server_name'] ?? ''), 'pending', ''];
        }
        $records->upsertMany($snapshot, $runId);
        foreach (array_slice($rows, 0, 2) as $row) {
            $parsed = \App\Support\RecordParser::parse($row['name']);
            $sales->insertParsed('s1', $row['name'], $parsed, $row['.id'], 'mikhmon');
        }
        $recon = (new Reconciler($this->db, $runs))->reconcile('s1');
        $this->assertSame(1, $recon['unsynced']);
        $this->assertSame(33.3, $recon['unsynced_percent']);
        $this->assertTrue($recon['verified']);
        $this->assertSame(0, $recon['archive_extra']);

        $extra = \App\Support\RecordParser::parse('nov/20/2026-|-10:00:00-|-archive-|-5000-|-addr-|-AA:BB:CC:DD:EE:99-|-30d-|-1mb-|-ok');
        $sales->insertParsed('s1', 'nov/20/2026-|-10:00:00-|-archive-|-5000-|-addr-|-AA:BB:CC:DD:EE:99-|-30d-|-1mb-|-ok', $extra, '', 'mikhmon');
        $recon = (new Reconciler($this->db, $runs))->reconcile('s1');
        $this->assertSame(1, $recon['archive_extra']);
        $this->assertSame(33.3, $recon['unsynced_percent']);
    }

    public function testCleanupDeletesOnlyImportedSalesRecords(): void
    {
        $records = new RouterRecordRepository($this->db);
        $valid = $this->rows(1)[0]['name'];
        $records->upsertMany([
            ['s1', $valid, '*valid', 'mikhmon', 'hotspot1', 'imported', ''],
            ['s1', 'system backup script', '*other', '', 'hotspot1', 'imported', ''],
        ], 1);
        $cleaner = new \App\Services\Sync\ImportedSalesCleaner($records, new FakeRouterClient([]));
        $result = $cleaner->cleanup('s1');
        $this->assertSame(1, $result['deleted']);
        $this->assertNull($records->find('s1', $valid));
        $this->assertNotNull($records->find('s1', 'system backup script'));
    }

    public function testStaleRunRecoveryAndProgressAndRequeueMissing(): void
    {
        $runs = new SyncRunRepository($this->db);
        $records = new RouterRecordRepository($this->db);
        $sales = new SalesRepository($this->db);
        $svc = new \App\Services\Sync\SalesSyncService($this->db);

        // 1. Stale CLI run with old heartbeat must recover automatically so status() is not stuck.
        $staleId = $runs->create('s1', 'full', 'cli', 100);
        $old = date('Y-m-d H:i:s', time() - 300);
        $runs->update($staleId, ['status' => 'scanning', 'phase' => 'scan', 'heartbeat_at' => $old, 'started_at' => $old]);
        $status = $svc->status('s1');
        $this->assertSame('stalled', $status['run']['status']);
        $this->assertSame(0.0, (float)$status['progress']['percent']);

        // 2. Progress percentages reflect scanning (5..60), importing (60..95), done (100).
        $runId = $runs->create('s1', 'full', 'cli', 100);
        $runs->update($runId, ['status' => 'scanning', 'phase' => 'scan', 'scanned_scripts' => 50, 'heartbeat_at' => date('Y-m-d H:i:s')]);
        $stScan = $svc->status('s1');
        $this->assertGreaterThan(30.0, (float)$stScan['progress']['percent']);
        $this->assertLessThan(60.0, (float)$stScan['progress']['percent']);

        $row = $this->rows(1)[0];
        $records->upsertMany([['s1', $row['name'], $row['.id'], 'mikhmon', 'hotspot1', 'imported', '']], $runId);
        // Simulate missing from sales_records even though snapshot says 'imported'.
        $requeued = $records->requeueMissingInSales('s1');
        $this->assertSame(1, $requeued);

        $importer = new Importer($this->db, $sales, $records, $runs, 500);
        $imp = $importer->run('s1', $runId);
        $this->assertSame(1, $imp['inserted']);
        $this->assertSame(1, $sales->count('s1'));

        $runs->update($runId, ['complete' => 1]);
        $svc->verify('s1', $runId);
        $stDone = $svc->status('s1');
        $this->assertSame(100.0, (float)$stDone['progress']['percent']);
        $this->assertTrue($stDone['in_sync']);
    }

    public function testScannerCountFallbackStillCompletesViaStream(): void
    {
        $runs = new SyncRunRepository($this->db);
        $records = new RouterRecordRepository($this->db);
        $rows = $this->rows(3);
        $fake = new class ($rows) implements RouterClientInterface {
            private $rows;
            public function __construct(array $rows)
            {
                $this->rows = $rows;
            }
            public function connect(): void
            {
            }
            public function count(string $command, array $queries = []): int
            {
                return -1;
            }
            public function stream(string $command, array $attributes, callable $onRow, ?float $timeout = null): ScanResult
            {
                $r = new ScanResult();
                foreach ($this->rows as $row) {
                    $onRow($row);
                    $r->seen++;
                }
                return $r;
            }
            public function command(string $command, array $attributes = []): array
            {
                return [];
            }
            public function close(): void
            {
            }
            public function isConnected(): bool
            {
                return true;
            }
            public function lastError(): string
            {
                return 'count timeout';
            }
        };
        $runId = $runs->create('s1', 'full', 'cli', -1);
        $res = (new Scanner($fake, $records, $runs, 500))->scanFull('s1', $runId);
        $this->assertTrue($res->complete);
        $this->assertSame(3, $res->seen);
        $this->assertSame(3, $res->expected);
    }

    public function testSessionRenamePreservesHistoryAndPreventsNameReuseCollisions(): void
    {
        $runs = new SyncRunRepository($this->db);
        $records = new RouterRecordRepository($this->db);
        $sales = new SalesRepository($this->db);
        $rows = $this->rows(3);

        $runId = $runs->create('s1', 'full', 'cli', -1);
        $scanner = new Scanner(new FakeRouterClient($rows), $records, $runs, 50);
        $scan = $scanner->scanFull('s1', $runId);
        $this->assertTrue($scan->complete);
        $importer = new Importer($this->db, $sales, $records, $runs, 50);
        $imp = $importer->run('s1', $runId);
        $this->assertSame(3, $imp['inserted']);

        $s1Id = (int)$this->db->value('SELECT id FROM mikhmon_sessions WHERE name = ?', ['s1']);
        $this->assertGreaterThan(0, $s1Id);
        $this->assertSame($s1Id, (int)$this->db->value('SELECT DISTINCT session_id FROM sales_records'));

        // Rename s1 -> s1-renamed while preserving its permanent id.
        $this->db->execute('UPDATE mikhmon_sessions SET name = ? WHERE id = ?', ['s1-renamed', $s1Id]);

        $this->assertSame(3, $sales->count('s1-renamed'));
        $this->assertSame(3, (int)$sales->stats('s1-renamed')['total_count']);
        $this->assertSame(3, $records->count('s1-renamed'));
        $this->assertNotNull($runs->latest('s1-renamed'));
        $recon = (new Reconciler($this->db, $runs))->reconcile('s1-renamed');
        $this->assertTrue($recon['in_sync']);

        // Creating a brand-new router with the recycled name 's1' starts empty and does not collide.
        $this->db->execute(
            'INSERT INTO mikhmon_sessions (name, ip_host, port_host, user_host, pass_host, hotspot_name) VALUES (?,?,?,?,?,?)',
            ['s1', '127.0.0.2', 8728, 'admin', '', 'new-router'],
        );
        $newS1Id = (int)$this->db->value('SELECT id FROM mikhmon_sessions WHERE name = ?', ['s1']);
        $this->assertNotSame($s1Id, $newS1Id);
        $this->assertSame(0, $sales->count('s1'));
        $this->assertSame(0, $records->count('s1'));

        $parsed = \App\Support\RecordParser::parse((string)$rows[0]['name']);
        $this->assertNotNull($parsed);
        $this->assertTrue($sales->insertParsed('s1', (string)$rows[0]['name'], $parsed, '', 'mikhmon'));
        $this->assertSame(1, $sales->count('s1'));
        $this->assertSame(3, $sales->count('s1-renamed'));
    }

    public function testMigrateV5ToV6BackfillsSessionIdAndPreservesOrphans(): void
    {
        $v5Path = __DIR__ . '/tmp/v5-' . bin2hex(random_bytes(4)) . '.db';
        $v5Db = new Database($v5Path);
        try {
            $pdo = $v5Db->pdo();
            $pdo->exec('CREATE TABLE schema_migrations (version INTEGER PRIMARY KEY, applied_at TEXT NOT NULL)');
            $pdo->exec('INSERT INTO schema_migrations (version, applied_at) VALUES (5, "2026-11-26 00:00:00")');
            $pdo->exec(<<<'SQL'
CREATE TABLE mikhmon_sessions (
  name TEXT PRIMARY KEY,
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
);
CREATE TABLE sales_records (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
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
  imported_at TEXT NOT NULL DEFAULT '',
  UNIQUE(session, name)
);
CREATE TABLE sales_router_records (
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
  error TEXT NOT NULL DEFAULT '',
  PRIMARY KEY (session, name)
);
CREATE TABLE sales_sync_runs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  session TEXT NOT NULL,
  mode TEXT NOT NULL DEFAULT 'full',
  month_key TEXT NOT NULL DEFAULT '',
  status TEXT NOT NULL DEFAULT 'queued',
  phase TEXT NOT NULL DEFAULT '',
  worker TEXT NOT NULL DEFAULT '',
  expected_scripts INTEGER NOT NULL DEFAULT -1,
  scanned_scripts INTEGER NOT NULL DEFAULT 0,
  router_records INTEGER NOT NULL DEFAULT 0,
  imported INTEGER NOT NULL DEFAULT 0,
  missing INTEGER NOT NULL DEFAULT 0,
  extra INTEGER NOT NULL DEFAULT 0,
  duplicates INTEGER NOT NULL DEFAULT 0,
  invalid INTEGER NOT NULL DEFAULT 0,
  complete INTEGER NOT NULL DEFAULT 0,
  cancel_requested INTEGER NOT NULL DEFAULT 0,
  error TEXT NOT NULL DEFAULT '',
  started_at TEXT NOT NULL DEFAULT '',
  heartbeat_at TEXT NOT NULL DEFAULT '',
  finished_at TEXT NOT NULL DEFAULT '',
  delete_after_import INTEGER NOT NULL DEFAULT 0,
  deleted_router INTEGER NOT NULL DEFAULT 0,
  delete_error TEXT NOT NULL DEFAULT ''
);
INSERT INTO mikhmon_sessions (name, ip_host, webhook_token) VALUES ('alpha', '10.0.0.1', 'tok-a');
INSERT INTO sales_records (session, name, date_key, month_key, username, price) VALUES
  ('alpha', 'r1', '2026-11-26', '2026-11', 'u1', 5000),
  ('orphan-old', 'r1', '2026-10-01', '2026-10', 'u2', 3000);
INSERT INTO sales_router_records (session, name, state) VALUES ('alpha', 'r1', 'imported');
INSERT INTO sales_sync_runs (session, mode, status) VALUES ('alpha', 'full', 'done');
SQL);

            $migrator = new Migrator($v5Db);
            $this->assertFalse($migrator->isCurrent());
            $migrator->migrate();
            $this->assertTrue($migrator->isCurrent());

            $alphaId = (int)$v5Db->value('SELECT id FROM mikhmon_sessions WHERE name = ?', ['alpha']);
            $this->assertGreaterThan(0, $alphaId);
            $this->assertSame('tok-a', $v5Db->value('SELECT webhook_token FROM mikhmon_sessions WHERE id = ?', [$alphaId]));
            $this->assertSame($alphaId, (int)$v5Db->value('SELECT session_id FROM sales_records WHERE session = ?', ['alpha']));
            $this->assertSame(0, (int)$v5Db->value('SELECT session_id FROM sales_records WHERE session = ?', ['orphan-old']));
            $this->assertSame($alphaId, (int)$v5Db->value('SELECT session_id FROM sales_router_records WHERE session = ?', ['alpha']));
            $this->assertSame($alphaId, (int)$v5Db->value('SELECT session_id FROM sales_sync_runs WHERE session = ?', ['alpha']));

            $sales = new SalesRepository($v5Db);
            $this->assertSame(1, $sales->count('alpha'));
            $this->assertSame(1, $sales->count('orphan-old'));
        } finally {
            @unlink($v5Path);
            @unlink($v5Path . '-wal');
            @unlink($v5Path . '-shm');
        }
    }

    public function testStreamSyncIsolatesInvalidScriptsWithoutBlockingInSyncOrCleanup(): void
    {
        $validRows = $this->rows(3, 'ok');
        $routerRows = array_merge($validRows, [
            ['.id' => '*bad1', 'name' => 'broken-mikhmon-script', 'comment' => 'mikhmon'],
            ['.id' => '*bad2', 'name' => 'invalid-date-|-10:00:00-|-u', 'comment' => 'mikhmon'],
            ['.id' => '*sys1', 'name' => 'daily-backup', 'comment' => ''],
        ]);

        $fake = new class ($routerRows) implements RouterClientInterface {
            public $rows;
            public $removed = [];
            public $countCalls = 0;
            public function __construct(array $rows)
            {
                $this->rows = $rows;
            }
            public function connect(): void
            {
            }
            public function count(string $command, array $queries = []): int
            {
                $this->countCalls++;
                return count($this->rows);
            }
            public function stream(string $command, array $attributes, callable $onRow, ?float $timeout = null): ScanResult
            {
                $r = new ScanResult();
                foreach ($this->rows as $row) {
                    $r->seen++;
                    if ($onRow($row) === false) {
                        $r->ok = false;
                        break;
                    }
                }
                return $r;
            }
            public function command(string $command, array $attributes = []): array
            {
                if ($command === '/system/script/remove' && isset($attributes['.id'])) {
                    $this->removed[] = $attributes['.id'];
                    $this->rows = array_values(array_filter($this->rows, static function ($r) use ($attributes) {
                        return ($r['.id'] ?? '') !== $attributes['.id'];
                    }));
                }
                return [];
            }
            public function close(): void
            {
            }
            public function isConnected(): bool
            {
                return true;
            }
            public function lastError(): string
            {
                return '';
            }
        };

        $svc = new \App\Services\Sync\SalesSyncService($this->db);
        $events = [];
        $st1 = $svc->streamSync('s1', ['delete_after_import' => false], static function (string $t, array $p) use (&$events) {
            $events[] = $t;
        }, $fake);

        $this->assertSame(0, $fake->countCalls, 'streamSync should scan in 1 pass without pre-count');
        $this->assertContains('meta', $events);
        $this->assertContains('progress', $events);
        $this->assertContains('done', $events);
        $this->assertSame(3, $st1['db']['total']);
        $this->assertSame(3, $st1['db']['matched']);
        $this->assertSame(0, $st1['db']['missing']);
        $this->assertSame(2, $st1['db']['invalid']);
        $this->assertTrue($st1['in_sync'], 'invalid scripts must not block 100% in_sync for valid records');
        $this->assertSame(['broken-mikhmon-script', 'invalid-date-|-10:00:00-|-u'], $st1['invalid_samples']);

        // Now run with delete_after_import=true: only the 3 valid imported scripts should be deleted.
        $st2 = $svc->streamSync('s1', ['delete_after_import' => true], null, $fake);
        $this->assertSame(['*0', '*1', '*2'], $fake->removed);
        $this->assertSame(3, (int)$st2['run']['deleted_router']);
        $this->assertSame(2, $st2['db']['invalid']);

        // Explicit deleteInvalidScripts deletes only the 2 invalid sales scripts, preserving system script.
        $delInvalid = $svc->deleteInvalidScripts('s1', $fake);
        $this->assertSame(2, $delInvalid['deleted']);
        $this->assertSame(['*0', '*1', '*2', '*bad1', '*bad2'], $fake->removed);
        $this->assertCount(1, $fake->rows);
        $this->assertSame('daily-backup', $fake->rows[0]['name']);
    }

}
