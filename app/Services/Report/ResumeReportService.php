<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Repositories\SalesRepository;
use App\Support\RecordParser;

/**
 * Data for the monthly "Resume Report" chart.
 */
final class ResumeReportService
{
    /**
     * @param array<string,mixed> $query
     * @return array<string,mixed>
     */
    public function build(string $session, array $query = []): array
    {
        $bucket = isset($query['idbl']) ? (string)$query['idbl'] : '';
        $serverFilter = isset($query['server']) ? trim((string)$query['server']) : '';
        $monthKey = RecordParser::monthKeyFromBucket($bucket);
        if ($monthKey === null) {
            $monthKey = date('Y-m');
            $bucket = (string)RecordParser::bucketFromMonthKey($monthKey);
        }
        $monthShort = substr($bucket, 0, 3);
        $year = substr($bucket, -4);

        $dailyMap = [];
        $totalCount = 0;
        $totalSum = 0.0;
        $dbError = '';

        try {
            mikhmon_require_schema();
            $sales = new SalesRepository(mikhmon_database());
            $dailyRows = [];
            if ($sales->count($session) > 0) {
                $dailyRows = $sales->daily($session, $monthKey, $serverFilter !== '' ? $serverFilter : null);
            } elseif (function_exists('mikhmon_live_sales_rows')) {
                $liveRows = mikhmon_live_sales_rows($session, ['month_key' => $monthKey, 'server' => $serverFilter], 120);
                $grouped = [];
                foreach ($liveRows as $liveRow) {
                    $dateKey = (string)($liveRow['date_key'] ?? '');
                    if ($dateKey === '') {
                        continue;
                    }
                    if (!isset($grouped[$dateKey])) {
                        $grouped[$dateKey] = ['date_key' => $dateKey, 'count' => 0, 'sum' => 0.0];
                    }
                    $grouped[$dateKey]['count']++;
                    $grouped[$dateKey]['sum'] += (float)($liveRow['price'] ?? 0);
                }
                ksort($grouped);
                $dailyRows = array_values($grouped);
            }

            foreach ($dailyRows as $dailyRow) {
                $dateKey = (string)$dailyRow['date_key'];
                $value = $dailyRow['count'] . '/' . $dailyRow['sum'];
                $dailyMap[$dateKey] = $value;
                $legacyDate = strtolower(date('M', strtotime($dateKey))) . '/' . date('d', strtotime($dateKey)) . '/' . date('Y', strtotime($dateKey));
                $dailyMap[$legacyDate] = $value;
                $totalCount += (int)$dailyRow['count'];
                $totalSum += (float)$dailyRow['sum'];
            }
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        $monthNumber = (int)date('n', strtotime($monthKey . '-01'));
        $daysInMonth = (int)date('t', strtotime($monthKey . '-01'));
        $totalDays = $monthNumber === (int)date('n') ? ((int)date('d') + 1) : ($daysInMonth + 1);

        $series = [];
        for ($day = 1; $day < $totalDays; $day++) {
            $dayPadded = str_pad((string)$day, 2, '0', STR_PAD_LEFT);
            $legacyDate = strtolower($monthShort . '/' . $dayPadded . '/' . $year);
            $value = $dailyMap[$legacyDate] ?? ($dailyMap[$monthKey . '-' . $dayPadded] ?? '');
            $parts = explode('/', (string)$value);
            $count = ($parts[0] ?? '') !== '' ? (int)$parts[0] : 0;
            $amount = ($parts[1] ?? '') !== '' ? (float)$parts[1] : 0.0;
            $series[] = [
                'label' => (string)$dayPadded . ' ' . ucfirst($monthShort) . ' ' . $count . 'vcr',
                'value' => $amount,
            ];
        }

        if ($totalCount === 0) {
            $sessionParts = isset($_SESSION['totalresume']) ? explode('/', (string)$_SESSION['totalresume']) : [];
            $totalCount = isset($sessionParts[0]) ? (int)$sessionParts[0] : 0;
            $totalSum = isset($sessionParts[1]) ? (float)$sessionParts[1] : 0.0;
        }
        $currency = isset($query['currency']) ? (string)$query['currency'] : 'Rp';
        $cekindo = isset($query['cekindo']) && is_array($query['cekindo']) ? $query['cekindo'] : [];
        $isIndo = in_array($currency, isset($cekindo['indo']) && is_array($cekindo['indo']) ? $cekindo['indo'] : [], true);
        $subtitle = 'Total ' . $totalCount . ' vcr : ' . $currency . ' '
            . number_format($totalSum, $isIndo ? 0 : 2, ',', '.');

        return [
            'title' => 'Selling Report ' . ucfirst($monthShort) . ' ' . $year,
            'subtitle' => $subtitle,
            'series' => $series,
            'db_error' => $dbError,
        ];
    }
}
