<?php

declare(strict_types=1);

namespace App\Services\Legacy;

/**
 * App v3 "sale record" helpers (legacy global functions).
 *
 * Sales records are /system/script entries with comment=mikhmon, created by
 * the user profile on-login script (see OnloginScriptBuilder). A record name
 * encodes the sale in "-|-"-separated columns:
 *
 *   [0] date    (legacy "nov/19/2026" or RouterOS 7 "2026-11-19")
 *   [1] time
 *   [2] user name
 *   [3] price
 *   [4] address
 *   [5] mac address
 *   [6] validity
 *   [7] profile name
 *   [8] comment
 *
 * The script "owner" is a month bucket ("nov2026"). RouterOS 7.24+ uses
 * owner=*sys for scripts created by the internal hotspot daemon, so
 * ?owner=<month> filters return nothing there.
 *
 * Extracted from bootstrap/legacy/mikhmon_records.php; the include keeps the global
 * wrapper functions with their original signatures.
 */
final class RecordBuilder
{
    /**
     * The 9 parsed columns of a record script name (indexes 0..8, compatible
     * with the explode("-|-", $name) reads used by the pages).
     *
     * @param mixed $name
     * @return array<int,string>
     */
    public static function parse($name): array
    {
        $cols = explode('-|-', (string)$name);
        $cols = array_slice($cols, 0, 9, true);
        for ($i = 0; $i < 9; $i++) {
            if (!isset($cols[$i])) {
                $cols[$i] = '';
            }
        }

        return $cols;
    }

    /**
     * Month bucket ("nov2026") of a record from its date column, or "" when
     * the date cannot be parsed.
     *
     * @param mixed $name
     */
    public static function month($name): string
    {
        $d = trim(self::parse($name)[0]);
        if ($d === '') {
            return '';
        }
        if (preg_match('/^(\d{2,4})-(\d{1,2})-(\d{1,2})/', $d, $m)) {
            // RouterOS 7 style date, e.g. "2026-11-19".
            $ts = @strtotime(sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]));
        } elseif (preg_match('/^([A-Za-z]{3})\/(\d{1,2})\/(\d{2,4})$/', $d, $m)) {
            // Legacy App date, e.g. "nov/19/2026".
            $mnum = (int)((int)strpos('janfebmaraprmayjunjulaugsepoctnovdec', strtolower($m[1])) / 3) + 1;
            $year = (int)$m[3];
            if ($year < 100) {
                $year += 2000;
            }
            $ts = @strtotime(sprintf('%04d-%02d-%02d', $year, $mnum, (int)$m[2]));
        } else {
            return '';
        }

        return ($ts === false) ? '' : strtolower(date('M', $ts)) . date('Y', $ts);
    }

    /**
     * Count of record rows in a /system/script/print result, 0 on error/trap.
     *
     * @param mixed $rows
     */
    public static function countRows($rows): int
    {
        if (!is_array($rows) || isset($rows['!trap'])) {
            return 0;
        }

        return count($rows);
    }

    /**
     * RouterOS 7.24+ sets owner=*sys when a record script is added by the
     * internal hotspot daemon; move those records to $curMonth (default: the
     * current month bucket). Returns the number of records rewritten.
     *
     * @param mixed $api
     * @param mixed $curMonth
     */
    public static function normalizeOwner($api, $curMonth = null): int
    {
        $curMonth = ($curMonth === null) ? strtolower(date('M')) . date('Y') : $curMonth;
        $res = $api->comm('/system/script/print', [
            '?comment' => 'mikhmon',
            '?owner' => '*sys',
            '.proplist' => '.id',
        ]);
        if (!is_array($res) || isset($res['!trap']) || isset($res['!marker'])) {
            return 0;
        }
        $n = 0;
        foreach ($res as $sr) {
            if (!isset($sr['.id'])) {
                continue;
            }
            $set = $api->comm('/system/script/set', [
                '.id' => $sr['.id'],
                'owner' => $curMonth,
            ]);
            if (!is_array($set) || !isset($set['!trap'])) {
                $n++;
            }
        }

        return $n;
    }

    /**
     * All record scripts (comment=mikhmon). With the default single-prop
     * proplist the rows carry only the given prop (memory-friendly on large
     * routers); pass null for full rows (e.g. for imports).
     *
     * @param mixed $api
     * @param mixed $proplist
     * @return array<int,array<string,mixed>>
     */
    public static function all($api, $proplist = 'name'): array
    {
        $arr = ['?comment' => 'mikhmon'];
        if ($proplist !== null) {
            $arr['.proplist'] = $proplist;
        }
        $res = $api->comm('/system/script/print', $arr);
        if (!is_array($res) || isset($res['!trap']) || isset($res['!marker'])) {
            return [];
        }
        $rows = [];
        foreach ($res as $sr) {
            if (isset($sr['.id']) || ($proplist !== null && isset($sr['name']))) {
                $rows[] = $sr;
            }
        }

        return $rows;
    }

    /**
     * Filter record rows (from all()) by month bucket ($idbl).
     *
     * @param array<int,array<string,mixed>> $rows
     * @param mixed $idbl
     * @return array<int,array<string,mixed>>
     */
    public static function byMonth($rows, $idbl): array
    {
        $out = [];
        foreach ($rows as $r) {
            if (isset($r['name']) && self::month((string)$r['name']) === (string)$idbl) {
                $out[] = $r;
            }
        }

        return $out;
    }

    /**
     * Filter record rows by source date ($idhr, e.g. "nov/19/2026").
     *
     * @param array<int,array<string,mixed>> $rows
     * @param mixed $idhr
     * @return array<int,array<string,mixed>>
     */
    public static function bySource($rows, $idhr): array
    {
        $out = [];
        foreach ($rows as $r) {
            if (isset($r['name']) && self::parse((string)$r['name'])[0] === (string)$idhr) {
                $out[] = $r;
            }
        }

        return $out;
    }

    /**
     * New sales are recorded on the router via profile on-login scripts; fetch
     * the records with a light proplist (single-prop proplist is the
     * memory-friendly form that works on the app's PHP memory limit) and insert
     * new ones into sales_records. Already-imported records (same script name)
     * are skipped.
     *
     * @param mixed $api
     * @param mixed $session
     */
    public static function salesSync($api, $session): int
    {
        if (!function_exists('mikhmon_sales_insert')) {
            require_once dirname(__DIR__, 3) . '/bootstrap/legacy/mikhmon_db.php';
            require_once dirname(__DIR__, 3) . '/bootstrap/legacy/sessions_store.php';
        }
        $inserted = 0;
        $db = mikhmon_db();
        $inTx = false;
        if ($db !== false) {
            try {
                $inTx = $db->beginTransaction();
            } catch (\PDOException $e) {
                $inTx = false;
            }
        }
        $rows = $api->comm('/system/script/print', ['?comment' => 'mikhmon', '.proplist' => 'name']);
        foreach ($rows as $r) {
            if (!isset($r['name'])) {
                continue;
            }
            $name = (string)$r['name'];
            if (mikhmon_sales_find_by_name((string)$session, $name)) {
                continue;
            }
            $fields = self::parse($name);
            $id = mikhmon_sales_insert([
                'session' => (string)$session,
                'ros_script_id' => '',
                'name' => $name,
                'source' => $fields[0],
                'owner' => self::month($name),
                'comment' => 'mikhmon',
                'c_date' => $fields[0],
                'c_time' => $fields[1],
                'c_username' => $fields[2],
                'c_price' => $fields[3],
                'c_address' => $fields[4],
                'c_mac' => $fields[5],
                'c_validity' => $fields[6],
                'c_profile' => $fields[7],
                'c_comment' => $fields[8],
            ]);
            if ($id > 0) {
                $inserted++;
            }
        }
        if ($inTx) {
            try {
                $db->commit();
            } catch (\PDOException $e) {
            }
        }

        return $inserted;
    }

    /**
     * Sum of the price column (index 3) of record rows.
     *
     * @param array<int,array<string,mixed>> $rows
     */
    public static function sumPrice($rows): float
    {
        $total = 0.0;
        foreach ($rows as $r) {
            if (isset($r['name'])) {
                $total += (float)self::parse((string)$r['name'])[3];
            }
        }

        return $total;
    }

    /**
     * KPI statistics from router record rows (same shape as mikhmon_sales_stats).
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<string,int|float|string>
     */
    public static function stats($rows): array
    {
        $thisBucket = strtolower(date('M')) . date('Y');
        $prevTs = strtotime(date('Y-m-01') . ' -1 month');
        $prevBucket = strtolower(date('M', (int)$prevTs)) . date('Y', (int)$prevTs);
        $todayLegacy = strtolower(date('M')) . '/' . date('d') . '/' . date('Y');
        $todayV7 = date('Y-m-d');
        $stats = [
            'total_count' => 0, 'total_sum' => 0.0,
            'month_count' => 0, 'month_sum' => 0.0, 'prev_sum' => 0.0,
            'today_count' => 0, 'today_sum' => 0.0, 'month_bucket' => $thisBucket,
        ];
        foreach ($rows as $r) {
            if (!isset($r['name'])) {
                continue;
            }
            $name = (string)$r['name'];
            $f = self::parse($name);
            $price = (float)$f[3];
            $bucket = self::month($name);
            $stats['total_count']++;
            $stats['total_sum'] += $price;
            if ($bucket === $thisBucket) {
                $stats['month_count']++;
                $stats['month_sum'] += $price;
            }
            if ($bucket === $prevBucket) {
                $stats['prev_sum'] += $price;
            }
            if ($f[0] === $todayLegacy || $f[0] === $todayV7) {
                $stats['today_count']++;
                $stats['today_sum'] += $price;
            }
        }

        return $stats;
    }
}
