<?php

declare(strict_types=1);

namespace Mikhmon\Storage;

/**
 * Snapshot of all sales records currently present in the router.
 * Its state column doubles as a persistent import queue.
 */
final class RouterRecordRepository
{
    /** @var Database */
    private $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Upsert a batch of scanned rows. Each row:
     * [session, name, ros_script_id, script_comment, server_name, state, error]
     *
     * @param array<int,array{0:string,1:string,2:string,3:string,4:string,5:string,6:string}> $rows
     */
    public function upsertMany(array $rows, int $runId, ?string $now = null): int
    {
        if (empty($rows)) {
            return 0;
        }
        if ($now === null) {
            $now = date('Y-m-d H:i:s');
        }
        $pdo = $this->db->pdo();
        $stWithId = null;
        $stOrphan = null;
        $resolvedCache = array();
        $count = 0;
        $this->db->transaction(function () use ($pdo, &$stWithId, &$stOrphan, &$resolvedCache, $rows, $runId, $now, &$count) {
            foreach ($rows as $row) {
                $sessName = (string)$row[0];
                if (!isset($resolvedCache[$sessName])) {
                    $resolvedCache[$sessName] = SessionResolver::resolve($this->db, $sessName);
                }
                $resolved = $resolvedCache[$sessName];
                $sid = $resolved['id'];
                $sname = $resolved['name'] !== '' ? $resolved['name'] : $sessName;
                if ($sid > 0) {
                    if ($stWithId === null) {
                        $stWithId = $pdo->prepare($this->upsertSql(true));
                    }
                    $st = $stWithId;
                } else {
                    if ($stOrphan === null) {
                        $stOrphan = $pdo->prepare($this->upsertSql(false));
                    }
                    $st = $stOrphan;
                }
                $st->execute(array(
                    $sid,
                    $sname,
                    $row[1],
                    $row[2],
                    $row[3],
                    $row[4],
                    $row[5],
                    $runId,
                    $now,
                    $now,
                    $row[6],
                ));
                $count++;
            }
        });
        return $count;
    }

    private function upsertSql(bool $hasId): string
    {
        $target = $hasId ? '(session_id, name) WHERE session_id > 0' : '(session, name) WHERE session_id = 0';
        return "INSERT INTO sales_router_records
    (session_id, session, name, ros_script_id, script_comment, server_name, state, run_id,
     first_seen_at, last_seen_at, imported_at, dup_count, error)
VALUES (?,?,?,?,?,?,?,?,?,?,'',1,?)
ON CONFLICT" . $target . " DO UPDATE SET
    session = excluded.session,
    ros_script_id = CASE WHEN excluded.ros_script_id != '' THEN excluded.ros_script_id ELSE sales_router_records.ros_script_id END,
    script_comment = excluded.script_comment,
    server_name = excluded.server_name,
    last_seen_at = excluded.last_seen_at,
    run_id = excluded.run_id,
    dup_count = CASE WHEN sales_router_records.run_id = excluded.run_id
                     THEN sales_router_records.dup_count + 1 ELSE 1 END,
    state = CASE
        WHEN sales_router_records.state = 'imported' THEN 'imported'
        WHEN excluded.state = 'invalid' THEN 'invalid'
        ELSE 'pending'
    END,
    error = CASE WHEN excluded.state = 'invalid' THEN excluded.error ELSE sales_router_records.error END";
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function pendingBatch(string $session, int $limit): array
    {
        $limit = max(1, min(5000, $limit));
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        return $this->db->fetchAll(
            "SELECT * FROM sales_router_records WHERE " . $sWhere . " AND state = 'pending' LIMIT " . $limit,
            $sParams
        );
    }

    public function markImported(string $session, string $name, string $rosScriptId = ''): void
    {
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        $this->db->execute(
            "UPDATE sales_router_records
             SET state = 'imported',
                 imported_at = ?,
                 error = '',
                 ros_script_id = CASE WHEN ? != '' THEN ? ELSE ros_script_id END
             WHERE " . $sWhere . " AND name = ?",
            array_merge(array(date('Y-m-d H:i:s'), $rosScriptId, $rosScriptId), $sParams, array($name))
        );
    }

    /**
     * Mark a whole imported batch in one UPDATE (much faster than per row).
     *
     * @param array<int,string> $names
     */
    public function bulkMarkImported(string $session, array $names): void
    {
        if (empty($names)) {
            return;
        }
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        $names = array_values(array_unique($names));
        foreach (array_chunk($names, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $params = array_merge(array(date('Y-m-d H:i:s')), $sParams, $chunk);
            $this->db->execute(
                "UPDATE sales_router_records SET state = 'imported', imported_at = ?, error = ''
                 WHERE " . $sWhere . " AND name IN (" . $placeholders . ")",
                $params
            );
        }
    }

    /**
     * @param array<int,string> $names
     */
    public function bulkMarkInvalid(string $session, array $names, string $error): void
    {
        if (empty($names)) {
            return;
        }
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        $names = array_values(array_unique($names));
        foreach (array_chunk($names, 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $params = array_merge(array($error), $sParams, $chunk);
            $this->db->execute(
                "UPDATE sales_router_records SET state = 'invalid', error = ?
                 WHERE " . $sWhere . " AND name IN (" . $placeholders . ")",
                $params
            );
        }
    }

    public function markInvalid(string $session, string $name, string $error): void
    {
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        $this->db->execute(
            "UPDATE sales_router_records SET state = 'invalid', error = ? WHERE " . $sWhere . " AND name = ?",
            array_merge(array($error), $sParams, array($name))
        );
    }

    public function markDeleted(string $session, string $name): void
    {
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        $this->db->execute(
            "UPDATE sales_router_records SET state = 'deleted' WHERE " . $sWhere . " AND name = ?",
            array_merge($sParams, array($name))
        );
    }

    public function deleteNotSeen(string $session, int $runId): int
    {
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        return $this->db->execute(
            'DELETE FROM sales_router_records WHERE ' . $sWhere . ' AND run_id < ?',
            array_merge($sParams, array($runId))
        );
    }

    public function count(string $session): int
    {
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        return (int)$this->db->value(
            'SELECT COUNT(*) FROM sales_router_records WHERE ' . $sWhere,
            $sParams
        );
    }

    public function countState(string $session, string $state): int
    {
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        return (int)$this->db->value(
            'SELECT COUNT(*) FROM sales_router_records WHERE ' . $sWhere . ' AND state = ?',
            array_merge($sParams, array($state))
        );
    }

    public function pendingCount(string $session): int
    {
        return $this->countState($session, 'pending');
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function importedBatch(string $session, int $limit): array
    {
        $limit = max(1, min(5000, $limit));
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        return $this->db->fetchAll(
            "SELECT * FROM sales_router_records
             WHERE " . $sWhere . " AND state = 'imported'
             LIMIT " . $limit,
            $sParams
        );
    }

    /**
     * @return array<int,string>
     */
    public function sampleNames(string $session, string $state, int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        $rows = $this->db->fetchAll(
            'SELECT name FROM sales_router_records WHERE ' . $sWhere . ' AND state = ? ORDER BY name LIMIT ' . $limit,
            array_merge($sParams, array($state))
        );
        $out = array();
        foreach ($rows as $row) {
            $out[] = (string)$row['name'];
        }
        return $out;
    }

    public function find(string $session, string $name): ?array
    {
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        return $this->db->fetchOne(
            'SELECT * FROM sales_router_records WHERE ' . $sWhere . ' AND name = ?',
            array_merge($sParams, array($name))
        );
    }

    /**
     * Imported rows with their router script IDs, for optional cleanup after
     * a successful manual import.
     *
     * @return array<int,array<string,mixed>>
     */
    public function importedWithIds(string $session, int $limit = 500): array
    {
        $limit = max(1, min(2000, $limit));
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        return $this->db->fetchAll(
            "SELECT name, ros_script_id, script_comment, state
               FROM sales_router_records
              WHERE " . $sWhere . " AND state = 'imported'
              ORDER BY name LIMIT " . $limit,
            $sParams
        );
    }

    public function deleteOne(string $session, string $name): void
    {
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        $this->db->execute(
            'DELETE FROM sales_router_records WHERE ' . $sWhere . ' AND name = ?',
            array_merge($sParams, array($name))
        );
    }

    public function deleteBySession(string $session): int
    {
        list($sWhere, $sParams) = SessionResolver::where($this->db, $session);
        return $this->db->execute('DELETE FROM sales_router_records WHERE ' . $sWhere, $sParams);
    }

    /**
     * Reset rows marked 'imported' that are missing from sales_records back to 'pending'
     * so a subsequent import recovers records deleted or lost from the local table.
     */
    public function requeueMissingInSales(string $session): int
    {
        list($sWhere, $sParams, $sid) = SessionResolver::where($this->db, $session);
        if ($sid > 0) {
            return $this->db->execute(
                "UPDATE sales_router_records
                 SET state = 'pending'
                 WHERE " . $sWhere . "
                   AND state = 'imported'
                   AND NOT EXISTS (
                     SELECT 1 FROM sales_records d
                     WHERE d.session_id = sales_router_records.session_id
                       AND d.name = sales_router_records.name
                   )",
                $sParams
            );
        }
        return $this->db->execute(
            "UPDATE sales_router_records
             SET state = 'pending'
             WHERE " . $sWhere . "
               AND state = 'imported'
               AND NOT EXISTS (
                 SELECT 1 FROM sales_records d
                 WHERE d.session_id = 0
                   AND d.session = sales_router_records.session
                   AND d.name = sales_router_records.name
               )",
            $sParams
        );
    }
}
