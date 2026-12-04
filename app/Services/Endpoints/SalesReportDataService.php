<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

use App\Repositories\SalesRepository;
use App\Services\Router\HotspotServerResolver;
use App\Services\Sync\SalesSyncService;
use App\Support\Pagination;
use App\Support\SalesFilter;

/**
 * JSON endpoint for the 10-second DB-first sales report auto-refresh
 * (process/sales_report_data.php): paginated rows, KPI stats and the current
 * sync summary for the active filter.
 */
final class SalesReportDataService
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function build(array $ctx, string $session): array
    {
        $db = EndpointContext::database($ctx);
        $sessionRow = $db->fetchOne(
            'SELECT name, currency FROM mikhmon_sessions WHERE name = ?',
            [$session],
        );
        if (!is_array($sessionRow)) {
            throw new EndpointHttpError(404, ['ok' => false, 'error' => 'session tidak ditemukan']);
        }

        $currency = isset($sessionRow['currency']) && $sessionRow['currency'] !== ''
            ? (string)$sessionRow['currency']
            : 'Rp';
        $decimals = in_array(strtoupper($currency), ['RP', 'IDR', 'RP.'], true) ? 0 : 2;

        $get = EndpointContext::get($ctx);
        $sales = new SalesRepository($db);
        $service = new SalesSyncService($db);

        $filterMeta = SalesFilter::fromQuery($get);
        $filter = $filterMeta['filter'];
        $page = Pagination::page(isset($get['page']) ? $get['page'] : 1);
        $perPage = Pagination::perPage(isset($get['per_page']) ? $get['per_page'] : 50);

        $data = $sales->paginate($session, $filter, $page, $perPage, 'date', 'desc');
        $stats = $sales->stats(
            $session,
            $filterMeta['server'] !== '' ? $filterMeta['server'] : null,
        );
        $status = $service->summary($session);
        $cachedHotspot = HotspotServerResolver::fromCache($session, true);
        $serverOptions = HotspotServerResolver::filterOptions(
            $cachedHotspot['names'],
            $sales->serverNames($session),
            $filterMeta['server'],
        );

        $baseQuery = SalesFilter::query($filterMeta, $session);
        $baseUrl = './?' . http_build_query($baseQuery);

        $rows = [];
        foreach ($data['rows'] as $row) {
            $rows[] = [
                'date_key' => (string)($row['date_key'] ?? ''),
                'time_key' => (string)($row['time_key'] ?? ''),
                'server_name' => (string)($row['server_name'] ?? ''),
                'username' => (string)($row['username'] ?? ''),
                'profile' => (string)($row['profile'] ?? ''),
                'sale_comment' => (string)($row['sale_comment'] ?? ''),
                'price' => (float)($row['price'] ?? 0),
            ];
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $pagerHtml = '';
        if (function_exists('mikhmon_pager')) {
            $pagerHtml = mikhmon_pager(
                (int)$data['total'],
                (int)$data['page'],
                (int)$data['perPage'],
                $baseUrl,
            );
        }
        $sourceBadgeHtml = '';
        if (function_exists('mikhmon_source_badge')) {
            $sourceBadgeHtml = mikhmon_source_badge($status);
        }

        $payload = [
            'ok' => true,
            'session' => $session,
            'currency' => $currency,
            'decimals' => $decimals,
            'period_label' => SalesFilter::label($filterMeta),
            'total' => (int)$data['total'],
            'sum' => (float)$data['sum'],
            'page' => (int)$data['page'],
            'pages' => (int)$data['pages'],
            'perPage' => (int)$data['perPage'],
            'rows' => $rows,
            'pager_html' => $pagerHtml,
            'stats' => $stats,
            'status' => $status,
            'server_options' => $serverOptions,
            'source_badge_html' => $sourceBadgeHtml,
            'checked_at' => date('Y-m-d H:i:s'),
        ];

        return $payload;
    }
}
