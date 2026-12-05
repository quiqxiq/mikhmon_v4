<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Repositories\SalesRepository;

/**
 * Dashboard income card (loaded standalone through report/livereport.php so the
 * shell can refresh #r_4).
 */
final class IncomePanelService
{
    /**
     * @return array<string,mixed>
     */
    public function build(string $session): array
    {
        if (!function_exists('mikhmon_safe_session_row')) {
            // Standalone call (tests): load the legacy helper.
            require_once dirname(__DIR__, 3) . '/bootstrap/legacy/report_fallback.php';
        }
        $row = mikhmon_safe_session_row($session);
        if ($row === null) {
            return ['error' => 'Router session tidak ditemukan.'];
        }

        $currency = isset($row['currency']) && $row['currency'] !== '' ? (string)$row['currency'] : 'Rp';
        $decimals = in_array(strtoupper($currency), ['RP', 'IDR', 'RP.'], true) ? 0 : 2;
        $liveReport = isset($row['live_report']) ? (string)$row['live_report'] : 'enable';

        $data = [
            'session' => $session,
            'currency' => $currency,
            'disabled' => $liveReport === 'disable',
            'today' => '0',
            'month' => '0',
            'today_count' => '0',
            'month_count' => '0',
            'empty' => true,
            'db_error' => '',
        ];

        if ($liveReport === 'disable') {
            return $data;
        }

        try {
            mikhmon_require_schema();
            $sales = new SalesRepository(mikhmon_database());
            $stats = $sales->stats($session);

            $_SESSION[$session . 'dincome'] = number_format($stats['today_sum'], $decimals, ',', '.');
            $_SESSION[$session . 'mincome'] = number_format($stats['month_sum'], $decimals, ',', '.');
            $_SESSION[$session . 'totalBl'] = $stats['month_count'];
            $_SESSION[$session . 'totalHr'] = $stats['today_count'];
            $_SESSION[$session . 'idhr'] = date('Y-m-d');

            $data['today'] = (string)$_SESSION[$session . 'dincome'];
            $data['month'] = (string)$_SESSION[$session . 'mincome'];
            $data['today_count'] = number_format((int)$stats['today_count'], 0, ',', '.');
            $data['month_count'] = number_format((int)$stats['month_count'], 0, ',', '.');
            $data['empty'] = (int)$stats['total_count'] === 0;
        } catch (\Throwable $e) {
            $data['db_error'] = $e->getMessage();
            $data['empty'] = true;
        }

        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        return $data;
    }
}
