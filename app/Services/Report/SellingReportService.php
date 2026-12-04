<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Http\Csrf;
use App\Repositories\SalesRepository;
use App\Services\Router\HotspotServerResolver;
use App\Services\Sync\SalesSyncService;
use App\Support\Pagination;
use App\Support\SalesFilter;

/**
 * Data + POST actions for the selling report (DB-first).
 */
final class SellingReportService
{
    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed> $post
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function build(string $session, array $query = [], array $post = [], array $context = []): array
    {
        $sessionRow = mikhmon_safe_session_row($session);
        if ($session === '' || $sessionRow === null) {
            return ['redirect' => "<script>window.location='./admin.php?id=sessions'</script>"];
        }

        $currency = (string)($context['currency'] ?? ($sessionRow['currency'] ?? ''));
        if ($currency === '') {
            $currency = 'Rp';
        }
        $areload = (string)($context['areload'] ?? ($sessionRow['areload'] ?? '10'));
        $decimals = in_array(strtoupper($currency), ['RP', 'IDR', 'RP.'], true) ? 0 : 2;

        $filterMeta = SalesFilter::fromQuery($query);
        $filter = $filterMeta['filter'];
        $page = Pagination::page($query['page'] ?? 1);
        $perPage = Pagination::perPage($query['per_page'] ?? 50);
        $autoReloadMs = max(1000, (max(1, (int)$areload)) * 1000);
        $csrf = Csrf::token();
        $baseQuery = SalesFilter::query($filterMeta, $session);
        $baseUrl = './?' . http_build_query($baseQuery);
        $periodLabel = SalesFilter::label($filterMeta);

        $dbError = '';
        $db = null;
        $sales = null;
        $syncService = null;
        $data = ['rows' => [], 'total' => 0, 'sum' => 0.0, 'page' => 1, 'pages' => 1, 'perPage' => $perPage];
        $stats = ['month_sum' => 0.0, 'prev_sum' => 0.0, 'today_count' => 0, 'today_sum' => 0.0, 'total_count' => 0, 'total_sum' => 0.0];
        $status = ['empty' => true, 'in_sync' => false, 'db' => ['total' => 0, 'missing' => 0], 'router' => ['records' => 0, 'complete' => false]];
        $serverNames = [];
        $yearKeys = [];
        $dbSessionCount = 0;

        try {
            mikhmon_require_schema();
            $db = mikhmon_database();
            $sales = new SalesRepository($db);
            $syncService = new SalesSyncService($db);

            $data = $sales->paginate($session, $filter, $page, $perPage, 'date', 'desc');
            $stats = $sales->stats($session, ($filterMeta['server'] ?? '') !== '' ? (string)$filterMeta['server'] : null);
            $status = $syncService->summary($session);
            $serverNames = $sales->serverNames($session);
            $yearKeys = $sales->yearKeys($session);
            $dbSessionCount = $sales->count($session);
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        $cachedHotspot = HotspotServerResolver::fromCache($session, true);
        $serverOptions = HotspotServerResolver::filterOptions(
            $cachedHotspot['names'],
            $serverNames,
            (string)($filterMeta['server'] ?? ''),
        );

        $filterTotal = (int)$data['total'];
        $filterSum = (float)$data['sum'];
        $delta = (float)$stats['month_sum'] - (float)$stats['prev_sum'];
        $deltaPct = (float)$stats['prev_sum'] > 0
            ? ($delta / (float)$stats['prev_sum'] * 100)
            : ((float)$stats['month_sum'] > 0 ? 100 : 0);
        $monthOptions = SalesFilter::months();
        $yearOptions = array_values(array_unique(array_merge($yearKeys, [date('Y')])));
        rsort($yearOptions);
        $useLiveFallback = ($dbError !== '') || ($dbSessionCount === 0);

        if ($post !== [] && isset($post['delete_data'])) {
            return $this->handleDelete(
                $session,
                $post,
                $syncService,
                $filter,
                $dbError,
                (string)($filterMeta['q'] ?? ''),
                $baseQuery,
            );
        }

        $rows = $data['rows'];
        foreach ($rows as $index => $row) {
            $rows[$index]['price_fmt'] = mikhmon_money((float)($row['price'] ?? 0), $currency, $decimals);
        }
        $data['rows'] = $rows;

        return [
            'session' => $session,
            'currency' => $currency,
            'decimals' => $decimals,
            'period_label' => $periodLabel,
            'db_error' => $dbError,
            'base_url' => $baseUrl,
            'base_query' => $baseQuery,
            'csv_url' => './process/export_sales.php?' . http_build_query(array_merge($baseQuery, ['token' => $csrf])),
            'print_url' => './report/print.php?' . http_build_query(array_merge($baseQuery, ['token' => $csrf])),
            'csrf' => $csrf,
            'filter_total' => $filterTotal,
            'filter_sum' => $filterSum,
            'filter_sum_fmt' => mikhmon_money($filterSum, $currency, $decimals),
            'stats' => $stats,
            'stats_month_fmt' => mikhmon_money((float)$stats['month_sum'], $currency, $decimals),
            'stats_today_fmt' => mikhmon_money((float)$stats['today_sum'], $currency, $decimals),
            'stats_total_sum_fmt' => mikhmon_money((float)$stats['total_sum'], $currency, $decimals),
            'stats_today_count' => (int)$stats['today_count'],
            'stats_total_count' => (int)$stats['total_count'],
            'delta' => $delta,
            'delta_pct' => $deltaPct,
            'delta_abs_fmt' => mikhmon_money(abs($delta), $currency, $decimals),
            'month_options' => $monthOptions,
            'year_options' => $yearOptions,
            'server_options' => $serverOptions,
            'cached_hotspot_fresh' => !empty($cachedHotspot['fresh']),
            'use_live_fallback' => $useLiveFallback,
            'status' => $status,
            'rows' => $data['rows'],
            'total' => (int)$data['total'],
            'page' => (int)$data['page'],
            'per_page' => (int)$data['perPage'],
            'month_key' => $filterMeta['month_key'],
            'month_name' => $filterMeta['month_name'],
            'date_from' => $filterMeta['date_from'],
            'date_to' => $filterMeta['date_to'],
            'year' => $filterMeta['year'],
            'q' => (string)($filterMeta['q'] ?? ''),
            'server_filter' => (string)($filterMeta['server'] ?? ''),
            'auto_reload_ms' => $autoReloadMs,
            'notice' => isset($query['notice']) ? (string)$query['notice'] : '',
        ];
    }

    /**
     * @param array<string,mixed> $post
     * @param array<string,mixed> $filter
     * @param array<string,mixed> $baseQuery
     * @return array<string,string>
     */
    private function handleDelete(
        string $session,
        array $post,
        ?SalesSyncService $service,
        array $filter,
        string $dbError,
        string $q,
        array $baseQuery,
    ): array {
        @set_time_limit(0);
        $notice = '';
        if (!Csrf::check(isset($post['csrf']) ? (string)$post['csrf'] : null)) {
            $notice = 'csrf';
        } elseif ($service === null) {
            $notice = 'db_error';
        } else {
            $scope = isset($post['del_scope']) && $post['del_scope'] === 'all' ? 'all' : 'view';
            $deleteDb = isset($post['del_db']) && $post['del_db'] === '1';
            $deleteRouter = isset($post['del_router']) && $post['del_router'] === '1';
            if ($deleteRouter && $q !== '') {
                $notice = 'q_router';
            } else {
                $deleted = $service->deleteData($session, $scope === 'all' ? [] : $filter, $deleteDb, $deleteRouter);
                $notice = 'deleted:' . (int)$deleted['db'] . ':' . (int)$deleted['router'];
            }
        }
        $target = './?' . http_build_query(array_merge($baseQuery, ['notice' => $notice]));

        return ['redirect' => '<script>window.location=' . json_encode($target) . ';</script>'];
    }

    /**
     * @param array<string,mixed> $data
     */
    public function noticeHtml(array $data): string
    {
        if (!function_exists('mikhmon_alert')) {
            return '';
        }
        $dbError = (string)($data['db_error'] ?? '');
        $notice = (string)($data['notice'] ?? '');
        if ($dbError !== '') {
            return mikhmon_alert('warning', '<i class="fa fa-exclamation-triangle"></i> <b>Database bermasalah</b> (' . mikhmon_e($dbError) . '). Otomatis beralih ke data langsung dari script MikroTik.');
        }
        if (strpos($notice, 'deleted:') === 0) {
            $parts = explode(':', $notice);
            return mikhmon_alert('info', 'Dihapus: <b>' . (int)($parts[1] ?? 0) . '</b> baris database, <b>' . (int)($parts[2] ?? 0) . '</b> script MikroTik.');
        }
        if ($notice === 'csrf') {
            return mikhmon_alert('danger', 'Token keamanan tidak valid. Silakan coba lagi.');
        }
        if ($notice === 'db_error') {
            return mikhmon_alert('danger', 'Database sedang tidak tersedia untuk menghapus data.');
        }
        if ($notice === 'q_router') {
            return mikhmon_alert('warning', 'Hapus script MikroTik tidak diizinkan saat filter pencarian aktif. Hapus per tanggal/bulan.');
        }
        return '';
    }
}
