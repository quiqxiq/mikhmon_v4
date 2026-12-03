<?php

declare(strict_types=1);

namespace Mikhmon\Sync;

use Mikhmon\Storage\Database;
use Mikhmon\Storage\SessionResolver;
use Mikhmon\Storage\SyncRunRepository;

/**
 * Exact set reconciliation between the router snapshot and SQLite.
 * Counts alone are not enough: a DB with different records of the same size
 * must never look "100% synced".
 */
final class Reconciler
{
    /** @var Database */
    private $db;

    /** @var SyncRunRepository */
    private $runs;

    public function __construct(Database $db, SyncRunRepository $runs)
    {
        $this->db = $db;
        $this->runs = $runs;
    }

    /**
     * @return array<string,mixed>
     */
    public function reconcile(string $session): array
    {
        // Completeness of the snapshot is proven by a full scan, not by a
        // later partial/month repair run.
        $run = $this->runs->lastCompleteScan($session);
        $complete = $run !== null && (int)$run['complete'] === 1;

        list($rPlainWhere, $rParams, $sid) = SessionResolver::where($this->db, $session);
        list($rWhere, $rAliasParams) = SessionResolver::where($this->db, $session, 'r');
        list($dWhere, $dAliasParams) = SessionResolver::where($this->db, $session, 'd');
        $joinCond = $sid > 0
            ? 'd.session_id = r.session_id AND d.name = r.name'
            : 'd.session_id = 0 AND d.session = r.session AND d.name = r.name';
        $revJoinCond = $sid > 0
            ? 'r.session_id = d.session_id AND r.name = d.name'
            : 'r.session_id = 0 AND r.session = d.session AND r.name = d.name';

        $params = array_merge(
            $rParams,
            $rParams,
            $rAliasParams,
            $rAliasParams,
            $dAliasParams,
            $rParams,
            $rParams,
            $rParams,
            $rParams
        );
        $row = $this->db->fetchOne(
            'SELECT
                (SELECT COUNT(*) FROM sales_router_records WHERE ' . $rPlainWhere . ') AS router_records,
                (SELECT COUNT(*) FROM sales_records WHERE ' . $rPlainWhere . ') AS db_records,
                (SELECT COUNT(*)
                   FROM sales_router_records r
                   JOIN sales_records d ON ' . $joinCond . '
                  WHERE ' . $rWhere . ') AS matched,
                (SELECT COUNT(*)
                   FROM sales_router_records r
                  WHERE ' . $rWhere . '
                    AND r.state != \'invalid\'
                    AND NOT EXISTS (SELECT 1 FROM sales_records d WHERE ' . $joinCond . ')) AS missing,
                (SELECT COUNT(*)
                   FROM sales_records d
                  WHERE ' . $dWhere . '
                    AND NOT EXISTS (SELECT 1 FROM sales_router_records r WHERE ' . $revJoinCond . ')) AS extra,
                (SELECT COALESCE(SUM(CASE WHEN dup_count > 1 THEN dup_count - 1 ELSE 0 END),0)
                   FROM sales_router_records WHERE ' . $rPlainWhere . ') AS duplicates,
                (SELECT COUNT(*) FROM sales_router_records WHERE ' . $rPlainWhere . ' AND state = \'invalid\') AS invalid,
                (SELECT COUNT(*) FROM sales_router_records WHERE ' . $rPlainWhere . ' AND state = \'pending\') AS pending,
                (SELECT COUNT(*) FROM sales_router_records WHERE ' . $rPlainWhere . ' AND state = \'imported\') AS imported',
            $params
        );
        if (!is_array($row)) {
            $row = array();
        }

        $router = (int)(isset($row['router_records']) ? $row['router_records'] : 0);
        $dbCount = (int)(isset($row['db_records']) ? $row['db_records'] : 0);
        $matched = (int)(isset($row['matched']) ? $row['matched'] : 0);
        $missing = (int)(isset($row['missing']) ? $row['missing'] : 0);
        $extra = $complete ? (int)(isset($row['extra']) ? $row['extra'] : 0) : null;
        $duplicates = (int)(isset($row['duplicates']) ? $row['duplicates'] : 0);
        $invalid = (int)(isset($row['invalid']) ? $row['invalid'] : 0);
        $pending = (int)(isset($row['pending']) ? $row['pending'] : 0);
        $imported = (int)(isset($row['imported']) ? $row['imported'] : 0);

        $validRouter = max(0, $router - $invalid);
        $coverage = $validRouter > 0 ? round($matched / $validRouter * 100, 1) : null;
        $denominator = $matched + $missing + ($extra === null ? 0 : $extra);
        $exact = $denominator > 0 ? round($matched / $denominator * 100, 1) : null;
        $unsynced = $missing;
        $unsyncedPercent = $complete && $validRouter > 0 ? round($unsynced / $validRouter * 100, 1) : null;
        $syncedPercent = $complete && $validRouter > 0 ? round($matched / $validRouter * 100, 1) : null;
        $inSync = $complete && $validRouter > 0 && $missing === 0 && $extra === 0;

        return array(
            'run' => $run,
            'complete' => $complete,
            'empty' => $router === 0 && $dbCount === 0,
            'router_records' => $router,
            'db_records' => $dbCount,
            'matched' => $matched,
            'missing' => $missing,
            'extra' => $extra,
            'extra_valid' => $extra !== null,
            'duplicates' => $duplicates,
            'invalid' => $invalid,
            'pending' => $pending,
            'imported' => $imported,
            'coverage' => $coverage,
            'exact' => $exact,
            'unsynced' => $unsynced,
            'unsynced_percent' => $unsyncedPercent,
            'synced_percent' => $syncedPercent,
            'archive_extra' => $extra,
            'verified' => $complete,
            'in_sync' => $inSync,
            'samples' => array(
                'missing' => $this->sample('sales_router_records', $session, true),
                'extra' => $extra !== null ? $this->sample('sales_records', $session, false) : array(),
                'invalid' => $this->db->fetchAll(
                    'SELECT name FROM sales_router_records WHERE ' . $rPlainWhere . ' AND state = \'invalid\' ORDER BY name LIMIT 10',
                    $rParams
                ),
            ),
        );
    }

    /**
     * Fast progress view used while a scan/import is running. It relies on
     * indexed counts instead of set-difference subqueries.
     *
     * @return array<string,mixed>
     */
    public function light(string $session): array
    {
        $run = $this->runs->lastCompleteScan($session);
        $complete = $run !== null && (int)$run['complete'] === 1;
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        $snapshot = (int)$this->db->value('SELECT COUNT(*) FROM sales_router_records WHERE ' . $sWhere, $sParams);
        $dbCount = (int)$this->db->value('SELECT COUNT(*) FROM sales_records WHERE ' . $sWhere, $sParams);
        $pending = (int)$this->db->value('SELECT COUNT(*) FROM sales_router_records WHERE ' . $sWhere . ' AND state = \'pending\'', $sParams);
        $invalid = (int)$this->db->value('SELECT COUNT(*) FROM sales_router_records WHERE ' . $sWhere . ' AND state = \'invalid\'', $sParams);
        $missing = $pending;
        $validSnapshot = max(0, $snapshot - $invalid);
        $matched = max(0, $validSnapshot - $pending);
        $coverage = $validSnapshot > 0 ? round($matched / $validSnapshot * 100, 1) : null;
        $denom = $matched + $missing;
        $exact = $denom > 0 ? round($matched / $denom * 100, 1) : null;
        $unsynced = $missing;
        $unsyncedPercent = $validSnapshot > 0 ? round($unsynced / $validSnapshot * 100, 1) : null;
        $syncedPercent = $validSnapshot > 0 ? round($matched / $validSnapshot * 100, 1) : null;

        return array(
            'run' => $run,
            'complete' => $complete,
            'empty' => $snapshot === 0 && $dbCount === 0,
            'router_records' => $snapshot,
            'db_records' => $dbCount,
            'matched' => $matched,
            'missing' => $missing,
            'extra' => null,
            'extra_valid' => false,
            'duplicates' => 0,
            'invalid' => $invalid,
            'pending' => $pending,
            'imported' => max(0, $snapshot - $pending - $invalid),
            'coverage' => $coverage,
            'exact' => $exact,
            'unsynced' => $unsynced,
            'unsynced_percent' => $unsyncedPercent,
            'synced_percent' => $syncedPercent,
            'archive_extra' => null,
            'verified' => false,
            'in_sync' => false,
            'samples' => array('missing' => array(), 'extra' => array(), 'invalid' => array()),
        );
    }

    /**
     * @param array<string,mixed> $result
     */
    public function persist(int $runId, string $session, array $result): void
    {
        $this->runs->update($runId, array(
            'router_records' => $result['router_records'],
            'missing' => $result['missing'],
            'extra' => $result['extra'] === null ? 0 : $result['extra'],
            'duplicates' => $result['duplicates'],
            'invalid' => $result['invalid'],
            'complete' => $result['complete'] ? 1 : 0,
        ));
    }

    /**
     * @return array<int,string>
     */
    private function sample(string $table, string $session, bool $routerSide): array
    {
        if ($routerSide) {
            list($rWhere, $rParams, $sid) = SessionResolver::where($this->db, $session, 'r');
            $joinCond = $sid > 0
                ? 'd.session_id = r.session_id AND d.name = r.name'
                : 'd.session_id = 0 AND d.session = r.session AND d.name = r.name';
            $rows = $this->db->fetchAll(
                'SELECT name FROM sales_router_records r
                 WHERE ' . $rWhere . '
                   AND r.state != \'invalid\'
                   AND NOT EXISTS (SELECT 1 FROM sales_records d WHERE ' . $joinCond . ')
                 ORDER BY r.name LIMIT 10',
                $rParams
            );
        } else {
            list($dWhere, $dParams, $sid) = SessionResolver::where($this->db, $session, 'd');
            $joinCond = $sid > 0
                ? 'r.session_id = d.session_id AND r.name = d.name'
                : 'r.session_id = 0 AND r.session = d.session AND r.name = d.name';
            $rows = $this->db->fetchAll(
                'SELECT name FROM sales_records d
                 WHERE ' . $dWhere . '
                   AND NOT EXISTS (SELECT 1 FROM sales_router_records r WHERE ' . $joinCond . ')
                 ORDER BY d.name LIMIT 10',
                $dParams
            );
        }
        $out = array();
        foreach ($rows as $row) {
            $out[] = (string)$row['name'];
        }
        return $out;
    }
}
