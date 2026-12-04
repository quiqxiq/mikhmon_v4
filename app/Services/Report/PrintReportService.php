<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Http\Csrf;
use App\Repositories\SalesRepository;
use App\Support\SalesFilter;

/**
 * Data for the printable selling report (DB-first, streamed rows).
 */
final class PrintReportService
{
    /** Hard cap for one print page (same as the legacy page). */
    public const CAP = 20000;

    /**
     * @param array<string,mixed> $query
     * @return array<string,mixed>
     */
    public function build(string $session, array $query = []): array
    {
        $db = mikhmon_database();
        mikhmon_require_schema();
        $row = $db->fetchOne('SELECT * FROM mikhmon_sessions WHERE name = ?', [$session]);
        if ($row === null) {
            return ['error' => 'Router session tidak ditemukan.'];
        }

        $currency = isset($row['currency']) && $row['currency'] !== '' ? (string)$row['currency'] : 'Rp';
        $hotspotName = isset($row['hotspot_name']) ? (string)$row['hotspot_name'] : $session;
        $decimals = in_array(strtoupper($currency), ['RP', 'IDR', 'RP.'], true) ? 0 : 2;

        $filterMeta = SalesFilter::fromQuery($query);
        $filter = $filterMeta['filter'];
        $periodLabel = SalesFilter::label($filterMeta);
        $sales = new SalesRepository($db);

        $useLiveFallback = $sales->count($session) === 0;
        if ($useLiveFallback) {
            $liveRows = [];
            try {
                $liveRows = function_exists('mikhmon_live_sales_rows')
                    ? mikhmon_live_sales_rows($session, $filter, 300)
                    : [];
            } catch (\Throwable $e) {
                // Offline router: print an empty report instead of a fatal.
                $liveRows = [];
            }
            $liveRows = is_array($liveRows) ? $liveRows : [];
            $rows = $this->liveRows($liveRows, $currency, $decimals);
            $total = count($liveRows);
            $sum = 0.0;
            foreach ($liveRows as $liveRow) {
                $sum += (float)($liveRow['price'] ?? 0);
            }
        } else {
            $total = $sales->countFiltered($session, $filter);
            $sum = $sales->sumFiltered($session, $filter);
            $rows = $this->statementRows($sales->exportStatement($session, $filter), $currency, $decimals);
        }

        $queryParams = SalesFilter::query($filterMeta, $session);
        $csvUrl = './process/export_sales.php?' . http_build_query(array_merge($queryParams, [
            'token' => Csrf::token(),
        ]));

        return [
            'hotspot_name' => $hotspotName,
            'currency' => $currency,
            'total' => $total,
            'sum' => $sum,
            'sum_fmt' => mikhmon_money($sum, $currency, $decimals),
            'rows' => $rows,
            'cap' => self::CAP,
            'period_label' => $periodLabel,
            'csv_url' => $csvUrl,
            'back_url' => './?' . http_build_query($queryParams),
        ];
    }

    /**
     * @param array<int,array<string,mixed>> $liveRows
     * @return \Generator<int,array<string,mixed>>
     */
    private function liveRows(array $liveRows, string $currency, int $decimals): \Generator
    {
        $count = 0;
        foreach ($liveRows as $data) {
            if (++$count > self::CAP) {
                break;
            }
            yield [
                'date_key' => (string)($data['date_key'] ?? ''),
                'time_key' => (string)($data['time_key'] ?? ''),
                'server_name' => (string)($data['server_name'] ?? ''),
                'username' => (string)($data['username'] ?? ''),
                'profile' => (string)($data['profile'] ?? ''),
                'sale_comment' => (string)($data['sale_comment'] ?? ''),
                'price_fmt' => mikhmon_money((float)($data['price'] ?? 0), $currency, $decimals),
            ];
        }
    }

    /**
     * @return \Generator<int,array<string,mixed>>
     */
    private function statementRows(\PDOStatement $statement, string $currency, int $decimals): \Generator
    {
        $count = 0;
        while (($data = $statement->fetch(\PDO::FETCH_ASSOC)) !== false) {
            if (++$count > self::CAP) {
                break;
            }
            $data['price_fmt'] = mikhmon_money((float)($data['price'] ?? 0), $currency, $decimals);
            yield $data;
        }
    }
}
