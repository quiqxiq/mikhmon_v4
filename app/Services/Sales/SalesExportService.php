<?php

declare(strict_types=1);

namespace App\Services\Sales;

use App\Database\Database;
use App\Repositories\SalesRepository;
use App\Services\Endpoints\EndpointContext;

/**
 * Streams the filtered selling report as CSV (process/export_sales.php).
 *
 * Rows are written straight to the output stream so a 1M-row export does not
 * have to be buffered in memory; when sales_records is empty the legacy live
 * router fallback is used exactly like the page-level CSV link.
 */
final class SalesExportService
{
    private const MAX_ROWS = 1000000;

    /** @var Database|null */
    private $db;

    public function __construct(?Database $db = null)
    {
        $this->db = $db;
    }

    /**
     * Reproduce the legacy download filename.
     *
     * @param array<string,mixed> $filterMeta
     */
    public static function filename(string $session, array $filterMeta): string
    {
        $dateKey = $filterMeta['date_key'] ?? null;
        $monthKey = $filterMeta['month_key'] ?? null;
        $suffix = $dateKey !== null ? (string)$dateKey : ($monthKey !== null ? (string)$monthKey : 'filtered');
        $safeSession = (string)preg_replace('/[^A-Za-z0-9_-]/', '_', $session);

        return 'selling-' . $safeSession . '-' . $suffix . '.csv';
    }

    /**
     * @param array<string,mixed> $filterMeta
     * @param resource $out
     * @param array<string,mixed> $ctx
     */
    public function stream(string $session, array $filterMeta, $out, array $ctx = []): void
    {
        $filter = $filterMeta['filter'];

        $sessionTimezone = EndpointContext::sessionValue($ctx, 'timezone');
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if ($sessionTimezone !== '' && function_exists('mikhmon_valid_timezone')) {
            @date_default_timezone_set(mikhmon_valid_timezone($sessionTimezone));
        }

        set_time_limit(0);
        @ini_set('memory_limit', '256M');

        $db = $this->db instanceof Database ? $this->db : EndpointContext::database($ctx, false);
        $sales = new SalesRepository($db);
        $useLiveFallback = ($sales->count($session) === 0);
        $st = $useLiveFallback ? null : $sales->exportStatement($session, $filter);
        $liveRows = $useLiveFallback ? mikhmon_live_sales_rows($session, $filter, 300) : [];

        // The legacy endpoint set the download headers after preparing the
        // export statement; keep that order so a database failure is not
        // reported as a half-written CSV attachment.
        if (!headers_sent()) {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . self::filename($session, $filterMeta) . '"');
            header('Cache-Control: no-store');
        }

        fputcsv(
            $out,
            ['date', 'time', 'server', 'username', 'profile', 'comment', 'address', 'mac', 'validity', 'price', 'name'],
            ',',
            '"',
            '',
        );
        $n = 0;
        if ($useLiveFallback) {
            foreach ($liveRows as $row) {
                fputcsv($out, [
                    $row['date_key'] ?? '',
                    $row['time_key'] ?? '',
                    $row['server_name'] ?? '',
                    $row['username'] ?? '',
                    $row['profile'] ?? '',
                    $row['sale_comment'] ?? '',
                    $row['address'] ?? '',
                    $row['mac'] ?? '',
                    $row['validity'] ?? '',
                    $row['price'] ?? 0,
                    $row['name'] ?? '',
                ], ',', '"', '');
                $n++;
                if ($n >= self::MAX_ROWS) {
                    break;
                }
            }

            return;
        }

        while (($row = $st->fetch(\PDO::FETCH_ASSOC)) !== false) {
            fputcsv($out, [
                $row['date_key'],
                $row['time_key'],
                $row['server_name'],
                $row['username'],
                $row['profile'],
                $row['sale_comment'],
                $row['address'],
                $row['mac'],
                $row['validity'],
                $row['price'],
                $row['name'],
            ], ',', '"', '');
            $n++;
            if ($n >= self::MAX_ROWS) {
                break;
            }
        }
    }
}
