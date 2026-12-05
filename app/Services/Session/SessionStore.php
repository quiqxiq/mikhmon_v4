<?php

declare(strict_types=1);

namespace App\Services\Session;

use App\Database\Database;
use App\Repositories\SessionRepository;
use PDO;
use PDOStatement;
use Throwable;

/**
 * Compatibility facade for the legacy bootstrap/legacy/sessions_store.php surface.
 *
 * Session/admin CRUD lives in SessionRepository. This class keeps the two
 * remaining legacy surfaces so bootstrap/legacy/sessions_store.php can stay thin:
 *
 * - rowFromLegacyData(): converts an bootstrap/legacy/config.php `$data` entry into a
 *   session row.
 * - the mikhmon_sales_*() adapter: it still speaks the pre-v2 sales_records
 *   columns (source/owner/c_date/...) and uses the legacy mikhmon_db()
 *   connection when available, so the legacy importers' transactions keep
 *   working. On a migrated database those columns are gone and the methods
 *   return the same empty/zero fallbacks as before.
 */
final class SessionStore
{
    /** @var SessionRepository */
    private $sessions;

    public function __construct(?SessionRepository $sessions = null)
    {
        $this->sessions = $sessions !== null ? $sessions : new SessionRepository();
    }

    public function sessions(): SessionRepository
    {
        return $this->sessions;
    }

    public static function rowFromLegacyData($name, $dataRow): array
    {
        if (!is_array($dataRow)) {
            $dataRow = [];
        }
        $val = static function ($idx, $delim) use ($dataRow) {
            $value = isset($dataRow[$idx]) ? $dataRow[$idx] : '';
            if (!is_string($value) || $delim === '') {
                return '';
            }
            $parts = explode($delim, $value, 2);

            return isset($parts[1]) ? $parts[1] : '';
        };
        if ((string)$name === 'mikhmon') {
            // App admin entry: user from [1] with '<|<', password from [2] with '>|>'.
            return ['name' => 'mikhmon', 'user_host' => $val(1, '<|<'), 'pass_host' => $val(2, '>|>')];
        }
        $areload = $val(7, '*');
        if ($areload === '' || !is_numeric($areload)) {
            $areload = '10';
        }

        return [
            'name' => (string)$name,
            'ip_host' => $val(1, '!'),
            'port_host' => 8728,
            'user_host' => $val(2, '@|@'),
            'pass_host' => $val(3, '#|#'),
            'hotspot_name' => $val(4, '%'),
            'dns_name' => $val(5, '^'),
            'currency' => $val(6, '&'),
            'areload' => $areload,
            'iface' => $val(8, '('),
            'infolp' => $val(9, ')'),
            'idleto' => $val(10, '='),
            'live_report' => $val(11, '@!@'),
            'raw' => serialize($dataRow),
        ];
    }

    public static function dateVariants($date): array
    {
        $date = trim((string)$date);
        if ($date === '') {
            return [];
        }
        $variants = [$date];
        $monthNames = 'janfebmaraprmayjunjulaugsepoctnovdec';
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $date, $matches)) {
            $year = (int)$matches[1];
            $month = (int)$matches[2];
            $day = (int)$matches[3];
            if ($month >= 1 && $month <= 12) {
                $monthName = substr($monthNames, ($month - 1) * 3, 3);
                $variants[] = sprintf('%04d-%02d-%02d', $year, $month, $day);
                $variants[] = $monthName . '/' . sprintf('%02d', $day) . '/' . $year;
                $variants[] = $monthName . '/' . $day . '/' . $year;
            }
        } elseif (preg_match('/^([A-Za-z]{3})\/(\d{1,2})\/(\d{2,4})$/', $date, $matches)) {
            $monthName = strtolower($matches[1]);
            $position = strpos($monthNames, $monthName);
            $month = $position !== false ? (int)($position / 3) + 1 : 1;
            $day = (int)$matches[2];
            $year = (int)$matches[3];
            if ($year < 100) {
                $year += 2000;
            }
            $variants[] = sprintf('%04d-%02d-%02d', $year, $month, $day);
            $variants[] = $monthName . '/' . sprintf('%02d', $day) . '/' . $year;
            $variants[] = $monthName . '/' . $day . '/' . $year;
        }

        return array_values(array_unique($variants));
    }

    public static function salesWhere($session, $source = null, $owner = null, $comment = null, $prefix = null): array
    {
        $where = 'session = ?';
        $params = [(string)$session];
        if ($source !== null && $source !== '') {
            $variants = self::dateVariants($source);
            if (!empty($variants)) {
                $placeholders = implode(',', array_fill(0, count($variants), '?'));
                $where .= ' AND (source IN (' . $placeholders . ') OR c_date IN (' . $placeholders . '))';
                foreach ($variants as $variant) {
                    $params[] = $variant;
                }
                foreach ($variants as $variant) {
                    $params[] = $variant;
                }
            } else {
                $where .= ' AND (source = ? OR c_date = ?)';
                $params[] = (string)$source;
                $params[] = (string)$source;
            }
        }
        if ($owner !== null && $owner !== '') {
            $where .= ' AND owner = ?';
            $params[] = (string)$owner;
        }
        if ($comment !== null && $comment !== '') {
            $where .= ' AND comment = ?';
            $params[] = (string)$comment;
        }
        if ($prefix !== null && $prefix !== '') {
            $where .= ' AND c_username LIKE ?';
            $params[] = (string)$prefix . '%';
        }

        return [$where, $params];
    }

    public function salesInsert(array $row): int
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return 0;
        }
        $allowed = [
            'session', 'ros_script_id', 'name', 'source', 'owner', 'comment',
            'c_date', 'c_time', 'c_username', 'c_price', 'c_address', 'c_mac',
            'c_validity', 'c_profile', 'c_comment',
        ];
        $row = array_intersect_key($row, array_flip($allowed));
        try {
            // Dedupe on script id or record name: the page-load sync inserts
            // records without a script id, the importer inserts them with one.
            $scriptId = !empty($row['ros_script_id']) ? (string)$row['ros_script_id'] : '';
            $recordName = isset($row['name']) ? (string)$row['name'] : '';
            if (!empty($row['session']) && ($scriptId !== '' || $recordName !== '')) {
                $conditions = [];
                $params = [$row['session']];
                if ($scriptId !== '') {
                    $conditions[] = 'ros_script_id = ?';
                    $params[] = $scriptId;
                }
                if ($recordName !== '') {
                    $conditions[] = 'name = ?';
                    $params[] = $recordName;
                }
                $st = $pdo->prepare(
                    'SELECT id, ros_script_id FROM sales_records WHERE session = ? AND ('
                        . implode(' OR ', $conditions) . ') LIMIT 1',
                );
                $st->execute($params);
                $existing = $st->fetch(PDO::FETCH_ASSOC);
                if ($existing) {
                    if ($scriptId !== '' && empty($existing['ros_script_id'])) {
                        // Learned the router id for a row inserted by the sync;
                        // return it so --delete can clean up the script.
                        $pdo->prepare('UPDATE sales_records SET ros_script_id = ? WHERE id = ?')
                            ->execute([$scriptId, $existing['id']]);

                        return (int)$existing['id'];
                    }

                    return 0;
                }
            }
            $params = [];
            foreach ($allowed as $column) {
                $params[] = isset($row[$column]) ? $row[$column] : '';
            }
            $pdo->prepare(
                'INSERT INTO sales_records (' . implode(',', $allowed) . ') VALUES ('
                    . implode(',', array_fill(0, count($allowed), '?')) . ')',
            )->execute($params);

            return (int)$pdo->lastInsertId();
        } catch (Throwable $e) {
            return 0;
        }
    }

    public function salesFind($session, $source = null, $owner = null, $comment = null, $limit = null, $offset = 0, $prefix = null): array
    {
        list($where, $params) = self::salesWhere($session, $source, $owner, $comment, $prefix);
        $sql = 'SELECT * FROM sales_records WHERE ' . $where . ' ORDER BY imported_at DESC, id DESC';
        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset;
        }
        $st = $this->statement($sql, $params);

        return $st === null ? [] : $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function salesCountFor($session, $source = null, $owner = null, $comment = null, $prefix = null): int
    {
        list($where, $params) = self::salesWhere($session, $source, $owner, $comment, $prefix);
        $st = $this->statement('SELECT COUNT(*) FROM sales_records WHERE ' . $where, $params);

        return $st === null ? 0 : (int)$st->fetchColumn();
    }

    public function salesSumFor($session, $source = null, $owner = null, $comment = null, $prefix = null): float
    {
        list($where, $params) = self::salesWhere($session, $source, $owner, $comment, $prefix);
        $st = $this->statement('SELECT COALESCE(SUM(c_price), 0) FROM sales_records WHERE ' . $where, $params);

        return $st === null ? 0.0 : (float)$st->fetchColumn();
    }

    public function salesResumeDaily($session, $idbl): array
    {
        $result = ['summary' => '', 'total_count' => 0, 'total_sum' => 0.0, 'map' => []];
        $st = $this->statement(
            'SELECT c_date, COUNT(*) c, COALESCE(SUM(c_price), 0) s FROM sales_records'
                . ' WHERE session = ? AND owner = ? GROUP BY c_date',
            [(string)$session, (string)$idbl],
        );
        if ($st === null) {
            return $result;
        }
        $summary = '';
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $date = (string)$row['c_date'];
            $count = (int)$row['c'];
            $sum = (float)$row['s'];
            $result['total_count'] += $count;
            $result['total_sum'] += $sum;
            $value = $count . '/' . $sum;
            $summary .= $date . $sum;
            $result['map'][$date] = $value;
            foreach (self::dateVariants($date) as $variant) {
                $result['map'][$variant] = $value;
            }
        }
        $result['summary'] = $summary;

        return $result;
    }

    public function salesToday($session): array
    {
        $legacy = strtolower(date('M')) . '/' . date('d') . '/' . date('Y');
        $st = $this->statement(
            'SELECT COUNT(*) c, COALESCE(SUM(c_price), 0) s FROM sales_records'
                . ' WHERE session = ? AND (c_date = ? OR c_date = ?)',
            [$session, $legacy, date('Y-m-d')],
        );
        $row = $st === null ? false : $st->fetch(PDO::FETCH_ASSOC);

        return ['count' => $row ? (int)$row['c'] : 0, 'sum' => $row ? (float)$row['s'] : 0.0];
    }

    public function salesStats($session): array
    {
        $thisBucket = strtolower(date('M')) . date('Y');
        $previousTimestamp = strtotime(date('Y-m-01') . ' -1 month');
        $previousBucket = strtolower(date('M', $previousTimestamp)) . date('Y', $previousTimestamp);
        $today = $this->salesToday($session);

        return [
            'total_count' => $this->salesCountFor($session),
            'total_sum' => $this->salesSumFor($session),
            'month_count' => $this->salesCountFor($session, null, $thisBucket),
            'month_sum' => $this->salesSumFor($session, null, $thisBucket),
            'prev_sum' => $this->salesSumFor($session, null, $previousBucket),
            'today_count' => $today['count'],
            'today_sum' => $today['sum'],
            'month_bucket' => $thisBucket,
        ];
    }

    public function salesCount($session): int
    {
        $st = $this->statement('SELECT COUNT(*) FROM sales_records WHERE session = ?', [$session]);

        return $st === null ? 0 : (int)$st->fetchColumn();
    }

    public function salesFindByName($session, $name): bool
    {
        $st = $this->statement('SELECT id FROM sales_records WHERE session = ? AND name = ? LIMIT 1', [$session, $name]);

        return $st !== null && $st->fetch(PDO::FETCH_ASSOC) !== false;
    }

    public function salesSumByOwner($session, $owner): float
    {
        $st = $this->statement(
            'SELECT COALESCE(SUM(c_price), 0) AS total FROM sales_records WHERE session = ? AND owner = ?',
            [$session, $owner],
        );
        $row = $st === null ? false : $st->fetch(PDO::FETCH_ASSOC);

        return $row ? (float)$row['total'] : 0.0;
    }

    public function salesDelete($session, $source = null, $owner = null): int
    {
        $where = 'session = ?';
        $params = [$session];
        if ($source !== null) {
            $where .= ' AND source = ?';
            $params[] = $source;
        }
        if ($owner !== null) {
            $where .= ' AND owner = ?';
            $params[] = $owner;
        }

        return $this->statement('DELETE FROM sales_records WHERE ' . $where, $params) === null ? 0 : 1;
    }

    private function statement(string $sql, array $params = []): ?PDOStatement
    {
        $pdo = $this->pdo();
        if ($pdo === null) {
            return null;
        }
        try {
            $st = $pdo->prepare($sql);
            $st->execute($params);

            return $st;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Legacy PDO connection when the old layer is loaded (keeps callers'
     * transactions working), otherwise the shared repository connection.
     */
    private function pdo(): ?PDO
    {
        if (function_exists('mikhmon_db')) {
            try {
                $legacy = \mikhmon_db();
            } catch (Throwable $e) {
                return null;
            }

            return $legacy instanceof PDO ? $legacy : null;
        }
        $db = $this->sessions->database();

        return $db instanceof Database ? $db->pdo() : null;
    }
}
