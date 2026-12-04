<?php

declare(strict_types=1);

namespace App\Services\Sync;

use App\Database\Database;
use App\Repositories\RouterRecordRepository;
use App\Repositories\SalesRepository;
use App\Repositories\SessionResolver;
use App\Repositories\SyncRunRepository;
use App\Services\Router\RouterClientFactory;
use App\Services\Router\RouterException;
use App\Support\Config;
use App\Support\Log;
use App\Support\RecordParser;

/**
 * Orchestrates full/month scans, import and reconciliation.
 * The status endpoint only reads SQLite; router work happens in a worker or
 * in explicit scan_month chunks.
 */
final class SalesSyncService
{
    /** @var Database */
    private $db;

    /** @var SalesRepository */
    private $sales;

    /** @var RouterRecordRepository */
    private $records;

    /** @var SyncRunRepository */
    private $runs;

    /** @var Reconciler */
    private $reconciler;

    /** @var RouterClientFactory */
    private $factory;

    /** @var resource|null */
    private $lockHandle = null;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->sales = new SalesRepository($db);
        $this->records = new RouterRecordRepository($db);
        $this->runs = new SyncRunRepository($db);
        $this->reconciler = new Reconciler($db, $this->runs);
        $this->factory = new RouterClientFactory($db);
    }

    /**
     * @param array<string,mixed> $opts
     * @return array<string,mixed>
     */
    public function start(string $session, array $opts = []): array
    {
        $this->assertSession($session);
        $this->runs->recoverStale($session);
        $active = $this->runs->active($session);
        if ($active !== null) {
            return $this->status($session);
        }

        $month = isset($opts['month']) && $opts['month'] !== '' ? (string)$opts['month'] : null;
        if ($month !== null && RecordParser::monthKeyFromBucket($month) !== null) {
            $month = (string)RecordParser::monthKeyFromBucket($month);
        }
        if ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            throw new RouterException('invalid month');
        }
        $mode = $month !== null ? 'month' : 'full';
        $worker = $this->chooseWorker();
        $runId = $this->runs->create($session, $mode, $worker, -1);
        $deleteAfter = !empty($opts['delete_after_import']);
        $this->runs->update($runId, [
            'delete_after_import' => $deleteAfter ? 1 : 0,
        ]);
        if ($month !== null) {
            $this->runs->update($runId, ['month_key' => $month]);
        }

        if ($worker === 'queue') {
            try {
                $queue = new \App\Queue\Queue(new \App\Database\Database(\App\Support\Config::dbPath()));
                $queue->push(new \App\Jobs\SyncSalesJob($runId));
                $this->runs->update($runId, ['phase' => 'queued']);
                return $this->status($session);
            } catch (\Throwable $e) {
                // Queue schema missing or database busy: keep the legacy worker path.
                $worker = $this->canSpawn() ? 'cli' : 'web';
                $this->runs->update($runId, ['worker' => $worker]);
            }
        }

        if ($worker === 'cli') {
            if ($this->spawnWorker($runId)) {
                $this->runs->update($runId, ['phase' => 'starting']);
            } else {
                $worker = 'web';
                $this->runs->update($runId, ['worker' => 'web', 'status' => 'scanning', 'phase' => 'scan']);
            }
        }

        if ($worker === 'web') {
            $this->runs->update($runId, ['worker' => 'web', 'status' => 'scanning', 'phase' => 'scan']);
        }

        return $this->status($session);
    }

    /**
     * Create a run and execute it synchronously (CLI / fastcgi fallback).
     *
     * @return array<string,mixed>
     */
    public function runNow(string $session, ?string $month = null): array
    {
        $this->assertSession($session);
        $this->runs->recoverStale($session);
        $active = $this->runs->active($session);
        if ($active !== null) {
            return $this->status($session);
        }
        if ($month !== null && preg_match('/^[a-z]{3}\d{4}$/', $month) === 1) {
            $month = (string)RecordParser::monthKeyFromBucket($month);
        }
        if ($month !== null && preg_match('/^\d{4}-\d{2}$/', $month) !== 1) {
            throw new RouterException('invalid month');
        }
        $mode = $month !== null ? 'month' : 'full';
        $runId = $this->runs->create($session, $mode, 'cli', -1);
        if ($month !== null) {
            $this->runs->update($runId, ['month_key' => $month]);
        }
        return $this->runWorker($runId);
    }

    /**
     * Run a queued run in the current process (CLI worker or fastcgi).
     *
     * @return array<string,mixed>
     */
    public function runWorker(int $runId): array
    {
        $run = $this->runs->find($runId);
        if ($run === null) {
            throw new RouterException('sync run not found');
        }
        $runSid = isset($run['session_id']) ? (int)$run['session_id'] : 0;
        $session = (string)$run['session'];
        if ($runSid > 0) {
            $resolved = SessionResolver::resolve($this->db, $runSid);
            if ($resolved['name'] !== '') {
                $session = $resolved['name'];
            }
        }
        if (!$this->acquireLock($session)) {
            throw new RouterException('another sync is already running for this session');
        }

        try {
            $this->runs->update($runId, [
                'status' => 'scanning',
                'phase' => 'scan',
                'heartbeat_at' => date('Y-m-d H:i:s'),
            ]);
            $client = $this->factory->forSession($session);
            $client->connect();
            $scanner = new Scanner($client, $this->records, $this->runs);
            $scan = $run['mode'] === 'month' && !empty($run['month_key'])
                ? $scanner->scanMonth($session, $runId, (string)$run['month_key'])
                : $scanner->scanFull($session, $runId);

            if ($this->runs->isCancelRequested($runId) || $scan->error === 'cancelled') {
                $this->runs->update($runId, [
                    'status' => 'canceled',
                    'finished_at' => date('Y-m-d H:i:s'),
                    'error' => 'cancelled',
                ]);
                return $this->status($session);
            }
            if (!$scan->ok) {
                $this->runs->update($runId, [
                    'status' => 'failed',
                    'phase' => 'scan',
                    'error' => $scan->error !== '' ? $scan->error : 'scan failed',
                    'finished_at' => date('Y-m-d H:i:s'),
                ]);
                return $this->status($session);
            }

            $this->records->requeueMissingInSales($session);
            $importer = new Importer($this->db, $this->sales, $this->records, $this->runs);
            $importer->run($session, $runId);
            $this->runs->update($runId, ['status' => 'verifying', 'phase' => 'verify', 'heartbeat_at' => date('Y-m-d H:i:s')]);
            $result = $this->reconciler->reconcile($session);
            $this->reconciler->persist($runId, $session, $result);
            if (!empty($run['delete_after_import']) && $result['complete'] && (int)$result['missing'] === 0) {
                $this->runs->update($runId, ['phase' => 'cleanup', 'heartbeat_at' => date('Y-m-d H:i:s')]);
                $this->cleanupImportedScripts($session, $runId, $client);
                $result = $this->reconciler->reconcile($session);
                $this->reconciler->persist($runId, $session, $result);
            }
            $this->runs->update($runId, [
                'status' => 'done',
                'phase' => 'done',
                'finished_at' => date('Y-m-d H:i:s'),
                'heartbeat_at' => date('Y-m-d H:i:s'),
                'error' => '',
            ]);
            $this->syncCompareCache($session, $result);
            $client->close();
            return $this->status($session);
        } catch (\Throwable $e) {
            Log::error('sync worker failed', ['run' => $runId, 'session' => $session, 'error' => $e->getMessage()]);
            $this->runs->update($runId, [
                'status' => 'failed',
                'error' => $e->getMessage(),
                'finished_at' => date('Y-m-d H:i:s'),
            ]);
            return $this->status($session);
        } finally {
            $this->releaseLock();
        }
    }

    /**
     * @return array<string,mixed>
     */
    public function status(string $session): array
    {
        $run = $this->runs->latest($session);
        if ($run !== null) {
            $rStatus = (string)($run['status'] ?? '');
            $rWorker = (string)($run['worker'] ?? '');
            $rStarted = (string)($run['started_at'] ?? '');
            $rHeartbeat = (string)($run['heartbeat_at'] ?? '');
            $queuedStale = $rStatus === 'queued' && $rStarted !== '' && $rStarted < date('Y-m-d H:i:s', time() - 30)
                && ($rHeartbeat === '' || $rHeartbeat < date('Y-m-d H:i:s', time() - 30));
            $cliStale = $rWorker === 'cli' && in_array($rStatus, ['scanning', 'importing', 'verifying'], true)
                && $rHeartbeat !== '' && $rHeartbeat < date('Y-m-d H:i:s', time() - 90);
            if ($queuedStale || $cliStale) {
                $this->runs->recoverStale($session);
                $run = $this->runs->latest($session);
            }
        }
        $active = $run !== null && in_array((string)$run['status'], ['queued', 'scanning', 'importing', 'verifying'], true);
        $recon = $active ? $this->reconciler->light($session) : $this->reconciler->reconcile($session);
        $months = [];

        $worker = $run !== null ? (string)$run['worker'] : '';
        $mode = $run !== null ? (string)$run['mode'] : '';
        if ($worker === 'web' && $mode === 'full' && $run !== null && in_array((string)$run['status'], ['scanning', 'queued'], true)) {
            $months = $this->monthsToScan($session);
        }

        $available = $run !== null && (int)$run['expected_scripts'] >= 0 && (string)$run['status'] !== 'failed';
        if ($run !== null && (string)$run['error'] !== '' && stripos((string)$run['error'], 'connection') !== false) {
            $available = false;
        }

        $dbTotal = (int)$recon['db_records'];
        $source = $dbTotal > 0 ? 'database' : (($recon['router_records'] > 0) ? 'router' : 'none');

        return [
            'ok' => true,
            'session' => $session,
            'source' => $source,
            'db' => [
                'total' => $dbTotal,
                'matched' => (int)$recon['matched'],
                'missing' => (int)$recon['missing'],
                'extra' => $recon['extra'],
                'extra_valid' => (bool)$recon['extra_valid'],
                'duplicates' => (int)$recon['duplicates'],
                'invalid' => (int)$recon['invalid'],
                'pending' => (int)$recon['pending'],
                'imported' => (int)$recon['imported'],
            ],
            'router' => [
                'available' => $available,
                'records' => (int)$recon['router_records'],
                'expected_scripts' => $run !== null ? (int)$run['expected_scripts'] : -1,
                'scanned_scripts' => $run !== null ? (int)$run['scanned_scripts'] : 0,
                'complete' => (bool)$recon['complete'],
            ],
            'coverage' => $recon['coverage'],
            'exact' => $recon['exact'],
            'unsynced' => isset($recon['unsynced']) ? (int)$recon['unsynced'] : (int)$recon['missing'],
            'unsynced_percent' => isset($recon['unsynced_percent']) ? $recon['unsynced_percent'] : null,
            'synced_percent' => isset($recon['synced_percent']) ? $recon['synced_percent'] : null,
            'archive_extra' => isset($recon['archive_extra']) ? $recon['archive_extra'] : null,
            'verified' => isset($recon['verified']) ? (bool)$recon['verified'] : (bool)$recon['complete'],
            'in_sync' => (bool)$recon['in_sync'],
            'empty' => (bool)$recon['empty'],
            'progress' => $this->buildProgress($run, $recon),
            'run' => $run,
            'months' => $months,
            'samples' => $recon['samples'],
        ];
    }

    /**
     * Cheap page-load summary based on persisted run counters. It avoids the
     * multi-subquery reconciliation for every report page view; the AJAX
     * status endpoint still computes the exact current values.
     *
     * @return array<string,mixed>
     */
    public function summary(string $session): array
    {
        $latest = $this->runs->latest($session);
        $completeRun = $this->runs->lastCompleteScan($session);
        $run = $completeRun !== null ? $completeRun : $latest;
        $dbTotal = $this->sales->count($session);
        $snapshot = $this->records->count($session);
        $missing = $run !== null ? (int)$run['missing'] : 0;
        $extra = $run !== null ? (int)$run['extra'] : 0;
        $invalid = $run !== null ? (int)$run['invalid'] : 0;
        $complete = $run !== null && (int)$run['complete'] === 1;
        $validSnapshot = max(0, $snapshot - $invalid);
        $matched = max(0, $validSnapshot - $missing);
        $matched = min($matched, $dbTotal);
        // DB rows that are not in the current router snapshot are archive/extra.
        // Compute from the indexed DB count so a restored legacy table cannot
        // leave the page showing a stale 100%.
        $extra = $complete ? max(0, $dbTotal - $matched) : 0;
        $coverage = $validSnapshot > 0 ? round($matched / $validSnapshot * 100, 1) : null;
        $denom = $matched + $missing + ($complete ? $extra : 0);
        $exact = $denom > 0 ? round($matched / $denom * 100, 1) : null;
        $unsynced = $missing;
        $unsyncedPercent = $complete && $validSnapshot > 0 ? round($unsynced / $validSnapshot * 100, 1) : null;
        $syncedPercent = $complete && $validSnapshot > 0 ? round($matched / $validSnapshot * 100, 1) : null;
        $available = $latest !== null && (int)$latest['expected_scripts'] >= 0 && (string)$latest['status'] !== 'failed';
        if ($latest !== null && (string)$latest['error'] !== '' && stripos((string)$latest['error'], 'connection') !== false) {
            $available = false;
        }
        return [
            'ok' => true,
            'session' => $session,
            'source' => $dbTotal > 0 ? 'database' : ($snapshot > 0 ? 'router' : 'none'),
            'db' => [
                'total' => $dbTotal,
                'matched' => $matched,
                'missing' => $missing,
                'extra' => $complete ? $extra : null,
                'extra_valid' => $complete,
                'duplicates' => $run !== null ? (int)$run['duplicates'] : 0,
                'invalid' => $invalid,
                'pending' => 0,
                'imported' => $matched,
            ],
            'router' => [
                'available' => $available,
                'records' => $snapshot,
                'expected_scripts' => $latest !== null ? (int)$latest['expected_scripts'] : -1,
                'scanned_scripts' => $latest !== null ? (int)$latest['scanned_scripts'] : 0,
                'complete' => $complete,
            ],
            'coverage' => $coverage,
            'exact' => $exact,
            'unsynced' => $unsynced,
            'unsynced_percent' => $unsyncedPercent,
            'synced_percent' => $syncedPercent,
            'archive_extra' => $complete ? $extra : null,
            'verified' => $complete,
            'in_sync' => $complete && $validSnapshot > 0 && $missing === 0 && $extra === 0,
            'empty' => $snapshot === 0 && $dbTotal === 0,
            'run' => $latest,
            'months' => [],
            'samples' => ['missing' => [], 'extra' => [], 'invalid' => []],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public function scanMonth(string $session, int $runId, string $monthKey): array
    {
        $run = $this->runs->find($runId);
        if (!$this->runMatchesSession($run, $session)) {
            throw new RouterException('sync run not found');
        }
        $client = $this->factory->forSession($session);
        $client->connect();
        try {
            $scanner = new Scanner($client, $this->records, $this->runs);
            $result = $scanner->scanMonth($session, $runId, $monthKey);
            $this->runs->update($runId, [
                'status' => 'scanning',
                'phase' => 'scan',
                'scanned_scripts' => $result->seen,
                'router_records' => $this->records->count($session),
                'invalid' => $result->invalid,
                'error' => $result->error,
                'heartbeat_at' => date('Y-m-d H:i:s'),
            ]);
        } finally {
            $client->close();
        }
        return $this->status($session);
    }

    /**
     * Single-pass web scan fallback when script count fits safely in one HTTP
     * request; returns use_months=true if the router exceeds the web threshold.
     *
     * @return array<string,mixed>
     */
    public function scanFullWeb(string $session, int $runId): array
    {
        $run = $this->runs->find($runId);
        if (!$this->runMatchesSession($run, $session)) {
            throw new RouterException('sync run not found');
        }
        $maxFull = max(1000, Config::int('MIKHMON_SYNC_WEB_FULL_MAX', 15000));
        $client = $this->factory->forSession($session);
        $client->connect();
        try {
            $count = $client->count('/system/script/print');
            if ($count > $maxFull) {
                $this->runs->update($runId, [
                    'expected_scripts' => $count,
                    'heartbeat_at' => date('Y-m-d H:i:s'),
                ]);
                $status = $this->status($session);
                $status['use_months'] = true;
                return $status;
            }
            $scanner = new Scanner($client, $this->records, $this->runs);
            $result = $scanner->scanFull($session, $runId);
            $this->runs->update($runId, [
                'status' => $result->ok ? 'importing' : 'failed',
                'phase' => $result->ok ? 'import' : 'scan',
                'error' => $result->error,
                'heartbeat_at' => date('Y-m-d H:i:s'),
            ]);
        } finally {
            $client->close();
        }
        $status = $this->status($session);
        $status['use_months'] = false;
        return $status;
    }

    /**
     * @return array<string,mixed>
     */
    public function importChunk(string $session, int $runId): array
    {
        $run = $this->runs->find($runId);
        if ($run !== null && (string)$run['phase'] !== 'import') {
            $this->records->requeueMissingInSales($session);
        }
        $importer = new Importer($this->db, $this->sales, $this->records, $this->runs);
        $importer->run($session, $runId, null, 4);
        return $this->status($session);
    }

    /**
     * @return array<string,mixed>
     */
    public function verify(string $session, int $runId): array
    {
        $run = $this->runs->find($runId);
        if ($run === null) {
            throw new RouterException('sync run not found');
        }
        $this->runs->update($runId, ['status' => 'verifying', 'phase' => 'verify', 'heartbeat_at' => date('Y-m-d H:i:s')]);
        $result = $this->reconciler->reconcile($session);
        $this->reconciler->persist($runId, $session, $result);
        if (!empty($run['delete_after_import']) && $result['complete'] && (int)$result['missing'] === 0) {
            try {
                $this->runs->update($runId, ['phase' => 'cleanup', 'heartbeat_at' => date('Y-m-d H:i:s')]);
                $client = $this->factory->forSession($session);
                $client->connect();
                $this->cleanupImportedScripts($session, $runId, $client);
                $client->close();
            } catch (\Throwable $e) {
                $this->runs->update($runId, ['delete_error' => $e->getMessage()]);
            }
            $result = $this->reconciler->reconcile($session);
            $this->reconciler->persist($runId, $session, $result);
        }
        $this->runs->update($runId, [
            'status' => 'done',
            'phase' => 'done',
            'finished_at' => date('Y-m-d H:i:s'),
            'heartbeat_at' => date('Y-m-d H:i:s'),
            'error' => '',
        ]);
        $this->syncCompareCache($session, $result);
        return $this->status($session);
    }

    public function cancel(string $session, int $runId): array
    {
        $this->runs->requestCancel($runId);
        $this->runs->update($runId, ['status' => 'canceled', 'finished_at' => date('Y-m-d H:i:s')]);
        return $this->status($session);
    }

    /**
     * Single-pass NDJSON streaming sync for the web UI:
     * connects once, streams /system/script/print without pre-count, imports
     * valid records in SQLite transactions, isolates invalid scripts without
     * blocking sync completion, and optionally cleans up imported scripts.
     *
     * @param array<string,mixed> $opts
     * @return array<string,mixed>
     */
    public function streamSync(string $session, array $opts = [], ?callable $emit = null, $clientOverride = null): array
    {
        $this->assertSession($session);
        $this->runs->recoverStale($session);
        $active = $this->runs->active($session);
        if ($active !== null && (string)($active['worker'] ?? '') === 'stream') {
            $hb = (string)($active['heartbeat_at'] ?? '');
            if ($hb !== '' && $hb < date('Y-m-d H:i:s', time() - 30)) {
                $this->runs->update((int)$active['id'], [
                    'status' => 'stalled',
                    'error' => 'stream sync interrupted',
                    'finished_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        if (!$this->acquireLock($session)) {
            throw new RouterException('Sinkronisasi lain sedang berjalan untuk sesi ini.');
        }

        $emitFn = static function (string $type, array $payload) use ($emit): void {
            if ($emit !== null) {
                $emit($type, $payload);
            }
        };

        $deleteAfter = !empty($opts['delete_after_import']);
        $runId = $this->runs->create($session, 'full', 'stream', -1);
        $this->runs->update($runId, [
            'status' => 'scanning',
            'phase' => 'scan',
            'delete_after_import' => $deleteAfter ? 1 : 0,
            'heartbeat_at' => date('Y-m-d H:i:s'),
        ]);

        $emitFn('meta', ['run_id' => $runId, 'session' => $session]);

        $client = $clientOverride !== null ? $clientOverride : $this->factory->forSession($session);
        $ownClient = $clientOverride === null;

        try {
            if ($ownClient) {
                $client->connect();
            }

            $resolved = SessionResolver::resolve($this->db, $session);
            $sid = $resolved['id'];
            $sname = $resolved['name'] !== '' ? $resolved['name'] : $session;

            $seen = 0;
            $validRecords = 0;
            $inserted = 0;
            $skipped = 0;
            $invalid = 0;
            $invalidSamples = [];
            $salesBuffer = [];
            $snapshotBuffer = [];
            $cancelled = false;
            $lastFlushAt = microtime(true);

            $flush = function () use (
                $session,
                $runId,
                $sid,
                $sname,
                &$salesBuffer,
                &$snapshotBuffer,
                &$seen,
                &$validRecords,
                &$inserted,
                &$skipped,
                &$invalid,
                &$lastFlushAt,
                $emitFn
            ): void {
                $lastFlushAt = microtime(true);
                if (!empty($salesBuffer)) {
                    $this->db->transaction(function () use ($salesBuffer, $sid, $sname, &$inserted, &$skipped) {
                        foreach ($salesBuffer as $item) {
                            try {
                                $did = $this->sales->insertParsed(
                                    $sname,
                                    $item['name'],
                                    $item['parsed'],
                                    $item['ros_id'],
                                    $item['comment'],
                                    $sid,
                                );
                                if ($did) {
                                    $inserted++;
                                } else {
                                    $skipped++;
                                }
                            } catch (\Throwable $ignored) {
                                $skipped++;
                            }
                        }
                    });
                    $salesBuffer = [];
                }
                if (!empty($snapshotBuffer)) {
                    $this->records->upsertMany($snapshotBuffer, $runId);
                    $snapshotBuffer = [];
                }
                $this->runs->update($runId, [
                    'scanned_scripts' => $seen,
                    'router_records' => $validRecords + $invalid,
                    'imported' => $inserted + $skipped,
                    'invalid' => $invalid,
                    'heartbeat_at' => date('Y-m-d H:i:s'),
                ]);
                $emitFn('progress', [
                    'run_id' => $runId,
                    'scanned' => $seen,
                    'valid' => $validRecords,
                    'inserted' => $inserted,
                    'skipped' => $skipped,
                    'invalid' => $invalid,
                ]);
            };

            $result = $client->stream(
                '/system/script/print',
                ['.proplist' => '.id,name,comment'],
                function (array $row) use (
                    $session,
                    $runId,
                    &$seen,
                    &$validRecords,
                    &$invalid,
                    &$invalidSamples,
                    &$salesBuffer,
                    &$snapshotBuffer,
                    &$cancelled,
                    &$lastFlushAt,
                    $flush
                ) {
                    $seen++;
                    $name = isset($row['name']) ? (string)$row['name'] : '';
                    if ($name === '') {
                        if (($seen % 500) === 0 || (microtime(true) - $lastFlushAt) >= 1.5) {
                            $flush();
                        }
                        return true;
                    }
                    $comment = isset($row['comment']) ? (string)$row['comment'] : '';
                    if (!RecordParser::isSalesRecord($name, $comment)) {
                        if (($seen % 500) === 0 || (microtime(true) - $lastFlushAt) >= 1.5) {
                            $flush();
                        }
                        return true;
                    }

                    $rosId = isset($row['.id']) ? (string)$row['.id'] : '';
                    $parsed = RecordParser::parse($name);
                    if ($parsed === null) {
                        $invalid++;
                        if (count($invalidSamples) < 10) {
                            $invalidSamples[] = $name;
                        }
                        $snapshotBuffer[] = [$session, $name, $rosId, $comment, '', 'invalid', 'format record tidak valid'];
                    } else {
                        $validRecords++;
                        $serverName = isset($parsed['server_name']) ? (string)$parsed['server_name'] : '';
                        $salesBuffer[] = [
                            'name' => $name,
                            'parsed' => $parsed,
                            'ros_id' => $rosId,
                            'comment' => $comment,
                        ];
                        $snapshotBuffer[] = [$session, $name, $rosId, $comment, $serverName, 'imported', ''];
                    }

                    if (count($snapshotBuffer) >= 500 || (microtime(true) - $lastFlushAt) >= 1.5) {
                        $flush();
                    }
                    if (($seen % 500) === 0 && $this->runs->isCancelRequested($runId)) {
                        $cancelled = true;
                        return false;
                    }
                    return true;
                },
                300.0,
            );

            $flush();

            if ($cancelled || $this->runs->isCancelRequested($runId)) {
                $this->runs->update($runId, [
                    'status' => 'canceled',
                    'finished_at' => date('Y-m-d H:i:s'),
                    'error' => 'dibatalkan',
                ]);
                $statusPayload = $this->status($session);
                $emitFn('canceled', ['status' => $statusPayload]);
                return $statusPayload;
            }

            if (!$result->ok) {
                $errMsg = $result->error !== '' ? $result->error : 'scan MikroTik terputus';
                $this->runs->update($runId, [
                    'status' => 'failed',
                    'phase' => 'scan',
                    'error' => $errMsg,
                    'finished_at' => date('Y-m-d H:i:s'),
                ]);
                throw new RouterException($errMsg);
            }

            $this->records->deleteNotSeen($session, $runId);
            $this->records->requeueMissingInSales($session);
            if ($this->records->pendingCount($session) > 0) {
                $importer = new Importer($this->db, $this->sales, $this->records, $this->runs);
                $importer->run($session, $runId);
            }

            $this->runs->update($runId, [
                'expected_scripts' => $seen,
                'scanned_scripts' => $seen,
                'complete' => 1,
                'status' => 'verifying',
                'phase' => 'verify',
                'heartbeat_at' => date('Y-m-d H:i:s'),
            ]);
            $reconcile = $this->reconciler->reconcile($session);
            $this->reconciler->persist($runId, $session, $reconcile);

            if ($deleteAfter && (int)$reconcile['missing'] === 0) {
                $emitFn('phase', ['phase' => 'cleanup', 'label' => 'Membersihkan script penjualan di MikroTik…']);
                $this->runs->update($runId, ['phase' => 'cleanup', 'heartbeat_at' => date('Y-m-d H:i:s')]);
                $this->cleanupImportedScripts($session, $runId, $client);
                $reconcile = $this->reconciler->reconcile($session);
                $this->reconciler->persist($runId, $session, $reconcile);
            }

            $this->runs->update($runId, [
                'status' => 'done',
                'phase' => 'done',
                'finished_at' => date('Y-m-d H:i:s'),
                'heartbeat_at' => date('Y-m-d H:i:s'),
                'error' => '',
            ]);
            $this->syncCompareCache($session, $reconcile);
            $statusPayload = $this->status($session);
            $statusPayload['inserted'] = $inserted;
            $statusPayload['skipped'] = $skipped;
            $statusPayload['invalid_samples'] = $invalidSamples;
            $emitFn('done', [
                'status' => $statusPayload,
                'inserted' => $inserted,
                'skipped' => $skipped,
                'invalid' => $invalid,
                'invalid_samples' => $invalidSamples,
            ]);
            return $statusPayload;
        } catch (\Throwable $e) {
            Log::error('stream sync failed', ['run' => $runId, 'session' => $session, 'error' => $e->getMessage()]);
            $curRun = $this->runs->find($runId);
            if ($curRun !== null && (string)($curRun['status'] ?? '') !== 'canceled') {
                $this->runs->update($runId, [
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                    'finished_at' => date('Y-m-d H:i:s'),
                ]);
            }
            throw $e;
        } finally {
            if ($ownClient) {
                try {
                    $client->close();
                } catch (\Throwable $ignored) {
                }
            }
            $this->releaseLock();
        }
    }

    /**
     * Explicitly remove invalid sales-marked scripts (comment=mikhmon or corrupt
     * record names that failed parsing) from MikroTik when requested by the user.
     *
     * @return array{deleted:int,errors:array<int,string>}
     */
    public function deleteInvalidScripts(string $session, $clientOverride = null): array
    {
        $this->assertSession($session);
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        $rows = $this->db->fetchAll(
            'SELECT name, ros_script_id, script_comment
               FROM sales_router_records
              WHERE ' . $sWhere . " AND state = 'invalid'",
            $sParams,
        );
        if (empty($rows)) {
            return ['deleted' => 0, 'errors' => []];
        }

        $client = $clientOverride !== null ? $clientOverride : $this->factory->forSession($session);
        $ownClient = $clientOverride === null;
        $deleted = 0;
        $errors = [];

        try {
            if ($ownClient) {
                $client->connect();
            }
            foreach ($rows as $row) {
                $name = (string)($row['name'] ?? '');
                $rosId = (string)($row['ros_script_id'] ?? '');
                $comment = (string)($row['script_comment'] ?? '');
                if ($name === '' || !RecordParser::isSalesRecord($name, $comment)) {
                    continue;
                }
                if ($rosId === '') {
                    $errors[] = 'script id tidak tersedia: ' . $name;
                    continue;
                }
                try {
                    $response = $client->command('/system/script/remove', ['.id' => $rosId]);
                    if (isset($response['!trap'])) {
                        $errors[] = 'gagal hapus: ' . $name;
                        continue;
                    }
                    $this->records->deleteOne($session, $name);
                    $deleted++;
                } catch (\Throwable $e) {
                    $errors[] = $name . ': ' . $e->getMessage();
                }
            }
        } finally {
            if ($ownClient) {
                try {
                    $client->close();
                } catch (\Throwable $ignored) {
                }
            }
        }

        $recon = $this->reconciler->reconcile($session);
        $latestRun = $this->runs->latest($session);
        if ($latestRun !== null) {
            $this->reconciler->persist((int)$latestRun['id'], $session, $recon);
        }
        $this->syncCompareCache($session, $recon);
        return ['deleted' => $deleted, 'errors' => $errors];
    }

    /**
     * Explicit connection test; never called by status polling.
     *
     * @return array<string,mixed>
     */
    public function probe(string $session): array
    {
        try {
            $client = $this->factory->forSession($session);
            $client->connect();
            $count = $client->count('/system/script/print');
            $client->close();
            return ['ok' => true, 'scripts' => $count, 'error' => ''];
        } catch (\Throwable $e) {
            return ['ok' => false, 'scripts' => -1, 'error' => $e->getMessage()];
        }
    }

    /**
     * Delete local rows and/or router scripts for the current filter.
     * The router deletion is explicit and can be slow; it is never automatic.
     *
     * @param array<string,mixed> $filter
     * @return array{db:int,router:int,errors:array<int,string>}
     */
    /**
     * Delete only sales-record scripts that were successfully imported.
     * Never deletes arbitrary scripts. Returns the number removed.
     */
    private function cleanupImportedScripts(string $session, int $runId, $client): int
    {
        $cleaner = new ImportedSalesCleaner($this->records, $client);
        $cleanup = $cleaner->cleanup($session);
        $this->runs->update($runId, [
            'deleted_router' => (int)$cleanup['deleted'],
            'delete_error' => empty($cleanup['errors']) ? '' : substr(implode('; ', array_slice($cleanup['errors'], 0, 10)), 0, 2000),
        ]);
        if ((int)$cleanup['deleted'] > 0) {
            $this->runs->update($runId, ['router_records' => $this->records->count($session)]);
        }
        return (int)$cleanup['deleted'];
    }

    public function deleteData(string $session, array $filter, bool $deleteDb, bool $deleteRouter): array
    {
        $this->assertSession($session);
        $out = ['db' => 0, 'router' => 0, 'errors' => []];
        $normalized = $this->sales->normalizeFilter($filter);

        if ($deleteDb) {
            if ($normalized['date_from'] === null && $normalized['date_to'] === null
                && $normalized['month_key'] === null && $normalized['month_name'] === null
                && $normalized['year'] === null && $normalized['q'] === null
                && $normalized['username_prefix'] === null && $normalized['server'] === null) {
                $out['db'] = $this->sales->deleteAll($session);
            } else {
                $out['db'] = $this->sales->deleteFiltered($session, $normalized);
            }
        }

        if (!$deleteRouter) {
            return $out;
        }

        $client = $this->factory->forSession($session);
        $client->connect();
        try {
            $queries = [];
            $dateFrom = $normalized['date_from'];
            $dateTo = $normalized['date_to'];
            $dateKey = $dateFrom !== null && $dateTo !== null && $dateFrom === $dateTo ? $dateFrom : null;
            $monthKey = $normalized['month_key'];
            $monthName = $normalized['month_name'];
            $year = $normalized['year'];
            $serverName = $normalized['server'];
            if ($dateKey !== null) {
                $legacy = strtolower(date('M', strtotime($dateKey))) . '/' . date('d', strtotime($dateKey)) . '/' . date('Y', strtotime($dateKey));
                $queries[] = ['?<name' => RecordParser::prefixUpperBound($legacy), '?>name' => $legacy];
                $queries[] = ['?<name' => RecordParser::prefixUpperBound($dateKey), '?>name' => $dateKey];
            } elseif ($monthKey !== null) {
                $bucket = RecordParser::bucketFromMonthKey($monthKey);
                if ($bucket !== null) {
                    $legacy = substr($bucket, 0, 3) . '/';
                    $queries[] = ['?<name' => RecordParser::prefixUpperBound($legacy), '?>name' => $legacy];
                }
                $queries[] = ['?<name' => RecordParser::prefixUpperBound($monthKey), '?>name' => $monthKey];
            } else {
                // A range/month-name/year/server filter is evaluated per row.
                $queries[] = [];
            }

            $ids = [];
            foreach ($queries as $q) {
                $result = $client->stream(
                    '/system/script/print',
                    array_merge(['.proplist' => '.id,name,comment'], $q),
                    function (array $row) use (&$ids, $dateFrom, $dateTo, $dateKey, $monthKey, $monthName, $year, $serverName) {
                        $name = isset($row['name']) ? (string)$row['name'] : '';
                        $comment = isset($row['comment']) ? (string)$row['comment'] : '';
                        if ($name === '' || !RecordParser::isSalesRecord($name, $comment)) {
                            return true;
                        }
                        $parsed = RecordParser::parse($name);
                        if ($parsed === null) {
                            return true;
                        }
                        if ($dateKey !== null && $parsed['date_key'] !== $dateKey) {
                            return true;
                        }
                        if ($dateFrom !== null && $parsed['date_key'] < $dateFrom) {
                            return true;
                        }
                        if ($dateTo !== null && $parsed['date_key'] > $dateTo) {
                            return true;
                        }
                        if ($monthKey !== null && $parsed['month_key'] !== $monthKey) {
                            return true;
                        }
                        if ($monthName !== null && substr((string)$parsed['date_key'], 5, 2) !== $monthName) {
                            return true;
                        }
                        if ($year !== null && substr((string)$parsed['date_key'], 0, 4) !== $year) {
                            return true;
                        }
                        if ($serverName !== null) {
                            if ($serverName === '__none__') {
                                if ((string)$parsed['server_name'] !== '') {
                                    return true;
                                }
                            } elseif ((string)$parsed['server_name'] !== $serverName) {
                                return true;
                            }
                        }
                        if (!empty($row['.id'])) {
                            $ids[] = [(string)$row['.id'], $name];
                        }
                        return true;
                    },
                    300.0,
                );
                if (!$result->ok && $result->error !== '') {
                    $out['errors'][] = $result->error;
                }
            }

            foreach ($ids as $pair) {
                try {
                    $response = $client->command('/system/script/remove', ['.id' => $pair[0]]);
                    if (!isset($response['!trap'])) {
                        $out['router']++;
                        $this->records->markDeleted($session, $pair[1]);
                    }
                } catch (\Throwable $e) {
                    $out['errors'][] = $e->getMessage();
                }
            }
        } finally {
            $client->close();
        }
        $this->clearCompareCache($session);
        return $out;
    }

    /**
     * @param array<string,mixed>|null $run
     * @param array<string,mixed>      $recon
     * @return array{percent:float,indeterminate:bool,phase:string,label:string}
     */
    private function buildProgress(?array $run, array $recon): array
    {
        if ($run === null) {
            return ['percent' => 0.0, 'indeterminate' => false, 'phase' => 'idle', 'label' => 'Siap sinkronisasi'];
        }
        $status = (string)($run['status'] ?? 'idle');
        $phase = (string)($run['phase'] ?? $status);
        $expected = (int)($run['expected_scripts'] ?? -1);
        $scanned = (int)($run['scanned_scripts'] ?? 0);

        if ($status === 'queued' || $phase === 'starting') {
            return ['percent' => 2.0, 'indeterminate' => true, 'phase' => 'queued', 'label' => 'Menyiapkan sinkronisasi…'];
        }
        if ($status === 'scanning') {
            if ($expected > 0) {
                $ratio = min(1.0, max(0.0, $scanned / $expected));
                $pct = round(5.0 + $ratio * 55.0, 1);
                return [
                    'percent' => $pct,
                    'indeterminate' => false,
                    'phase' => 'scanning',
                    'label' => 'Memindai script MikroTik (' . number_format($scanned, 0, ',', '.') . ' / ' . number_format($expected, 0, ',', '.') . ')…',
                ];
            }
            $pct = $scanned > 0 ? 30.0 : 10.0;
            $label = $scanned > 0
                ? 'Memindai script MikroTik (' . number_format($scanned, 0, ',', '.') . ' terbaca)…'
                : 'Menghubungi MikroTik…';
            return ['percent' => $pct, 'indeterminate' => true, 'phase' => 'scanning', 'label' => $label];
        }
        if ($status === 'importing') {
            $totalValid = max(0, (int)($recon['router_records'] ?? 0) - (int)($recon['invalid'] ?? 0));
            $pending = max(0, (int)($recon['pending'] ?? 0));
            $done = max(0, $totalValid - $pending);
            $ratio = $totalValid > 0 ? min(1.0, $done / $totalValid) : 1.0;
            $pct = round(60.0 + $ratio * 35.0, 1);
            return [
                'percent' => $pct,
                'indeterminate' => false,
                'phase' => 'importing',
                'label' => 'Mengimpor ke database (' . number_format($done, 0, ',', '.') . ' / ' . number_format($totalValid, 0, ',', '.') . ')…',
            ];
        }
        if ($status === 'verifying') {
            if ($phase === 'cleanup') {
                return ['percent' => 98.0, 'indeterminate' => false, 'phase' => 'cleanup', 'label' => 'Membersihkan script penjualan di MikroTik…'];
            }
            return ['percent' => 96.0, 'indeterminate' => false, 'phase' => 'verifying', 'label' => 'Memverifikasi data & rekonsiliasi…'];
        }
        if ($status === 'done') {
            return ['percent' => 100.0, 'indeterminate' => false, 'phase' => 'done', 'label' => 'Sinkronisasi selesai'];
        }
        if ($status === 'stalled') {
            return ['percent' => 0.0, 'indeterminate' => false, 'phase' => 'stalled', 'label' => 'Sinkronisasi terhenti (timeout)'];
        }
        if ($status === 'canceled') {
            return ['percent' => 0.0, 'indeterminate' => false, 'phase' => 'canceled', 'label' => 'Sinkronisasi dibatalkan'];
        }
        return ['percent' => 0.0, 'indeterminate' => false, 'phase' => 'failed', 'label' => 'Sinkronisasi gagal'];
    }

    /**
     * @param array<string,mixed> $recon
     */
    private function syncCompareCache(string $session, array $recon): void
    {
        $file = $this->compareCacheFile($session);
        if (empty($recon['complete'])) {
            if (is_file($file)) {
                @unlink($file);
            }
            return;
        }
        $routerTotal = max(0, (int)($recon['router_records'] ?? 0) - (int)($recon['invalid'] ?? 0));
        $matched = (int)($recon['matched'] ?? 0);
        $missing = (int)($recon['missing'] ?? 0);
        $dbTotal = (int)($recon['db_records'] ?? 0);
        $compare = [
            'type' => 'compare',
            'source' => 'sync',
            'router_total' => $routerTotal,
            'db_total' => $dbTotal,
            'matched' => $matched,
            'missing' => $missing,
            'invalid' => (int)($recon['invalid'] ?? 0),
            'archive_extra' => max(0, $dbTotal - $matched),
            'synced_percent' => $routerTotal > 0 ? round($matched / $routerTotal * 100, 1) : null,
            'unsynced_percent' => $routerTotal > 0 ? round($missing / $routerTotal * 100, 1) : null,
            'verified' => true,
            'complete' => true,
            'checked_at' => date('Y-m-d H:i:s'),
        ];
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($file, json_encode($compare, JSON_UNESCAPED_SLASHES));
    }

    private function clearCompareCache(string $session): void
    {
        $file = $this->compareCacheFile($session);
        if (is_file($file)) {
            @unlink($file);
        }
        $legacy = Config::cacheDir() . '/live-compare-' . hash('sha256', $session) . '.json';
        if ($legacy !== $file && is_file($legacy)) {
            @unlink($legacy);
        }
    }

    private function compareCacheFile(string $session): string
    {
        $scope = SessionResolver::cacheScope($this->db, $session);
        return Config::cacheDir() . '/live-compare-' . hash('sha256', $scope) . '.json';
    }

    /**
     * @return array<int,string>
     */
    public function monthsToScan(string $session): array
    {
        $lookback = max(1, Config::int('MIKHMON_SYNC_LOOKBACK_MONTHS', 36));
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        $min = $this->db->value('SELECT MIN(month_key) FROM sales_records WHERE ' . $sWhere, $sParams);
        $start = new \DateTimeImmutable(date('Y-m-01'));
        if (is_string($min) && preg_match('/^\d{4}-\d{2}$/', $min) === 1) {
            $dbStart = new \DateTimeImmutable($min . '-01');
            if ($dbStart < $start) {
                $start = $dbStart;
            }
        }
        $limit = new \DateTimeImmutable('-' . $lookback . ' months');
        if ($limit > $start) {
            $start = $limit;
        }
        $end = new \DateTimeImmutable(date('Y-m-01'));
        $months = [];
        $cursor = $start;
        while ($cursor <= $end) {
            $months[] = $cursor->format('Y-m');
            $cursor = $cursor->modify('+1 month');
        }
        return $months;
    }

    private function assertSession(string $session): void
    {
        $row = $this->db->fetchOne('SELECT id, name FROM mikhmon_sessions WHERE name = ?', [$session]);
        if ($row === null) {
            throw new RouterException('router session not found');
        }
    }

    /**
     * @param array<string,mixed>|null $run
     */
    private function runMatchesSession(?array $run, string $session): bool
    {
        if ($run === null) {
            return false;
        }
        $sid = SessionResolver::resolveId($this->db, $session);
        $runSid = isset($run['session_id']) ? (int)$run['session_id'] : 0;
        if ($sid > 0 && $runSid > 0) {
            return $sid === $runSid;
        }
        return (string)($run['session'] ?? '') === $session;
    }

    private function chooseWorker(): string
    {
        $mode = strtolower((string)Config::get('MIKHMON_SYNC_WORKER', 'auto'));
        if ($mode === 'web') {
            return 'web';
        }
        if ($mode === 'queue') {
            return 'queue';
        }
        if (($mode === 'cli' || $mode === 'auto') && $this->canSpawn()) {
            return 'cli';
        }
        return 'web';
    }

    private function canSpawn(): bool
    {
        if (!function_exists('exec')) {
            return false;
        }
        $disabled = array_map('trim', explode(',', (string)ini_get('disable_functions')));
        return !in_array('exec', $disabled, true);
    }

    private function spawnWorker(int $runId): bool
    {
        $bin = Config::baseDir() . '/bin/mikhmon';
        if (!is_file($bin)) {
            return false;
        }
        $log = Config::logDir() . '/sync-run-' . $runId . '.log';
        $php = (string)Config::get('MIKHMON_PHP_CLI', '');
        if ($php === '' || !is_executable($php)) {
            $candidate = PHP_BINDIR . '/php';
            $php = is_executable($candidate) ? $candidate : PHP_BINARY;
        }
        $cmd = escapeshellarg($php) . ' ' . escapeshellarg($bin) . ' sync:worker --run-id=' . (int)$runId
            . ' >> ' . escapeshellarg($log) . ' 2>&1 &';
        $output = [];
        $code = 0;
        @exec($cmd, $output, $code);
        return $code === 0;
    }

    private function acquireLock(string $session): bool
    {
        $sid = SessionResolver::resolveId($this->db, $session);
        $lockKey = $sid > 0 ? ('id-' . $sid) : preg_replace('/[^A-Za-z0-9_-]/', '_', $session);
        $dir = Config::lockDir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $handle = @fopen($dir . '/sync-' . $lockKey . '.lock', 'c');
        if ($handle === false) {
            return false;
        }
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return false;
        }
        $this->lockHandle = $handle;
        return true;
    }

    private function releaseLock(): void
    {
        if (is_resource($this->lockHandle)) {
            flock($this->lockHandle, LOCK_UN);
            fclose($this->lockHandle);
        }
        $this->lockHandle = null;
    }
}
