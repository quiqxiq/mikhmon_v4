<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Http\Csrf;
use App\Repositories\SalesRepository;
use App\Services\Router\HotspotServerResolver;
use App\Support\Pagination;
use App\Support\RecordParser;

/**
 * Data for the User Log report (DB-first sales history).
 */
final class UserLogService
{
    /**
     * @param array<string,mixed> $query
     * @return array<string,mixed>
     */
    public function build(string $session, array $query = []): array
    {
        $db = mikhmon_database();
        if ($session === '' || $db->fetchOne('SELECT name FROM mikhmon_sessions WHERE name = ?', [$session]) === null) {
            return ['redirect' => true];
        }

        $dateKey = null;
        if (!empty($query['date_key']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$query['date_key']) === 1) {
            $dateKey = (string)$query['date_key'];
        } elseif (!empty($query['idhr'])) {
            $dateKey = RecordParser::dateKeyFromLegacy((string)$query['idhr']);
        }
        $monthKey = null;
        if (!empty($query['month_key']) && preg_match('/^\d{4}-\d{2}$/', (string)$query['month_key']) === 1) {
            $monthKey = (string)$query['month_key'];
        } elseif (!empty($query['idbl'])) {
            $monthKey = RecordParser::monthKeyFromBucket((string)$query['idbl']);
        }
        if ($dateKey !== null) {
            $monthKey = null;
        }
        $q = isset($query['q']) ? trim((string)$query['q']) : '';
        $serverFilter = isset($query['server']) ? trim((string)$query['server']) : '';
        $page = Pagination::page($query['page'] ?? 1);
        $perPage = Pagination::perPage($query['per_page'] ?? 50);

        $filter = [
            'date_from' => $dateKey,
            'date_to' => $dateKey,
            'month_key' => $monthKey,
            'q' => $q,
            'server' => $serverFilter,
        ];
        $sales = new SalesRepository($db);
        $serverNames = $sales->serverNames($session);
        $cachedHotspot = HotspotServerResolver::fromCache($session, true);
        $serverOptions = HotspotServerResolver::filterOptions($cachedHotspot['names'], $serverNames, $serverFilter);
        $data = $sales->paginate($session, $filter, $page, $perPage, 'date', 'desc');

        $baseQuery = ['report' => 'userlog', 'session' => $session];
        if ($dateKey !== null) {
            $baseQuery['date_key'] = $dateKey;
        }
        if ($monthKey !== null) {
            $baseQuery['month_key'] = $monthKey;
        }
        if ($q !== '') {
            $baseQuery['q'] = $q;
        }
        if ($serverFilter !== '') {
            $baseQuery['server'] = $serverFilter;
        }
        $baseUrl = './?' . http_build_query($baseQuery);
        $periodLabel = $dateKey !== null
            ? date('d M Y', strtotime($dateKey))
            : ($monthKey !== null ? date('F Y', strtotime($monthKey . '-01')) : 'Semua data');
        $csvUrl = './process/export_sales.php?' . http_build_query(array_merge($baseQuery, [
            'token' => Csrf::token(),
        ]));

        return [
            'session' => $session,
            'date_key' => $dateKey,
            'month_key' => $monthKey,
            'q' => $q,
            'server_filter' => $serverFilter,
            'server_options' => $serverOptions,
            'cached_hotspot_fresh' => !empty($cachedHotspot['fresh']),
            'data' => $data,
            'base_url' => $baseUrl,
            'period_label' => $periodLabel,
            'csv_url' => $csvUrl,
        ];
    }
}
