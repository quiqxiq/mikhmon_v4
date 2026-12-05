<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Repositories\SalesRepository;
use App\Support\PppStatus;
use RouterosAPI;

/**
 * Collects the data for the dashboard home page.
 *
 * Legacy helpers (mikhmon_router_cached, mikhmon_timezone_from_clock,
 * formatBytes, formatDTM, mikhmon_database) are provided by lib/ and
 * bootstrap/legacy/bootstrap.php, which every entry script loads.
 */
final class DashboardService
{
    /**
     * Filter /interface/print rows to Ethernet interfaces and return names.
     *
     * RouterOS marks physical Ethernet ports with type "ether" (both RouterOS
     * 6 and 7); older cached rows may omit the type, in which case the
     * conventional "ether*" name prefix is used.
     *
     * @param array<int,mixed> $rows
     * @return array<int,string>
     */
    public static function ethernetInterfaceNames(array $rows): array
    {
        $names = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string)($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $type = strtolower(trim((string)($row['type'] ?? '')));
            $isEthernet = in_array($type, ['ether', 'ethernet'], true)
                || ($type === '' && stripos($name, 'ether') === 0);
            if ($isEthernet && !in_array($name, $names, true)) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function home(RouterosAPI $api, string $session, array $context = []): array
    {
        $clock = [];
        $resource = [];
        $routerboard = [];
        $countUsers = 0;
        $countActive = 0;

        if ($api->connected) {
            $rawClock = $api->comm('/system/clock/print', [
                '.proplist' => 'date,time,time-zone-name,gmt-offset',
            ]);
            $clock = isset($rawClock[0]) && is_array($rawClock[0]) ? $rawClock[0] : [];

            $rawResource = $api->comm('/system/resource/print', [
                '.proplist' => 'uptime,board-name,version,cpu-load,free-memory,free-hdd-space',
            ]);
            $resource = isset($rawResource[0]) && is_array($rawResource[0]) ? $rawResource[0] : [];

            try {
                $rb = mikhmon_router_cached($api, $session, '/system/routerboard/print', ['.proplist' => 'model'], 300);
                $boardRows = (array)$rb['data'];
                $routerboard = isset($boardRows[0]) && is_array($boardRows[0]) ? $boardRows[0] : [];
            } catch (\Throwable $e) {
                $routerboard = [];
            }

            try {
                $usersRead = mikhmon_router_cached($api, $session, '/ip/hotspot/user/print', ['count-only' => ''], 15);
                $countUsers = (int)$usersRead['data'];
            } catch (\Throwable $e) {
                $countUsers = 0;
            }

            try {
                $activeRead = mikhmon_router_cached($api, $session, '/ip/hotspot/active/print', ['count-only' => ''], 15);
                $countActive = (int)$activeRead['data'];
            } catch (\Throwable $e) {
                $countActive = 0;
            }
        }

        $timezone = mikhmon_timezone_from_clock($clock);
        $_SESSION['timezone'] = $timezone;
        date_default_timezone_set($timezone);

        $boardModel = (string)($routerboard['model'] ?? '');
        if ($boardModel === '') {
            $boardModel = (string)($resource['board-name'] ?? '');
        }

        $countProfiles = 0;
        $countSecrets = 0;
        $countPppActive = 0;
        $countPppNonActive = 0;
        if ($api->connected) {
            $profiles = $api->comm('/ppp/profile/print', ['.proplist' => '.id,name']);
            $countProfiles = is_array($profiles) ? count($profiles) : 0;

            $secrets = $api->comm('/ppp/secret/print', ['.proplist' => '.id,name']);
            $pppActive = $api->comm('/ppp/active/print', ['.proplist' => '.id,name']);
            $diff = PppStatus::diffNonActive(
                is_array($secrets) ? $secrets : [],
                is_array($pppActive) ? $pppActive : [],
            );
            $countSecrets = (int)$diff['secret_count'];
            $countPppActive = (int)$diff['active_count'];
            $countPppNonActive = (int)$diff['nonactive_count'];
        }

        $liveReport = (string)($context['livereport'] ?? '');
        $logHeight = '350px';
        $income = ['visible' => true];
        if ($liveReport === 'disable') {
            $logHeight = '457px';
            $income = ['visible' => false];
        } else {
            mikhmon_require_schema();
            $repo = new SalesRepository(mikhmon_database());
            $stats = $repo->stats($session);
            $currency = (string)($context['currency'] ?? 'Rp');
            $cekindo = isset($context['cekindo']) && is_array($context['cekindo']) ? $context['cekindo'] : [];
            $indo = isset($cekindo['indo']) && is_array($cekindo['indo'])
                ? $cekindo['indo']
                : ['RP', 'Rp', 'rp', 'IDR', 'idr', 'RP.', 'Rp.', 'rp.', 'IDR.', 'idr.'];
            $decimals = in_array($currency, $indo, true) ? 0 : 2;

            $_SESSION[$session . 'totalHr'] = $stats['today_count'];
            $_SESSION[$session . 'dincome'] = number_format($stats['today_sum'], $decimals, ',', '.');
            $_SESSION[$session . 'totalBl'] = $stats['month_count'];
            $_SESSION[$session . 'mincome'] = number_format($stats['month_sum'], $decimals, ',', '.');
            $_SESSION[$session . 'idhr'] = date('Y-m-d');

            $income = [
                'visible' => true,
                'currency' => $currency,
                'today' => (string)$_SESSION[$session . 'dincome'],
                'month' => (string)$_SESSION[$session . 'mincome'],
                'today_count' => (int)$stats['today_count'],
                'month_count' => (int)$stats['month_count'],
                'empty' => (int)$stats['total_count'] === 0,
            ];
        }

        $interface = '';
        $interfaces = [];
        if ($api->connected) {
            try {
                $ifaceRead = mikhmon_router_cached($api, $session, '/interface/print', ['.proplist' => 'name,type'], 120);
                $interfaces = (array)$ifaceRead['data'];
            } catch (\Throwable $e) {
                $interfaces = [];
            }
            $api->disconnect();
        }
        // Traffic chart is for Ethernet interfaces only (user request):
        // bridges/vlans/wlan/pppoe are not selectable in the dashboard card.
        $interfaceNames = self::ethernetInterfaceNames($interfaces);
        $iface = $context['iface'] ?? '';
        $ifaceIndex = (is_numeric($iface) && (int)$iface > 0) ? ((int)$iface - 1) : 0;
        $interface = $interfaceNames[$ifaceIndex] ?? ($interfaceNames[0] ?? '');

        $sessionDate = isset($clock['date']) ? \App\Support\RecordParser::dateKey((string)$clock['date']) : null;
        $_SESSION[$session . 'sdate'] = $sessionDate !== null ? $sessionDate : date('Y-m-d');

        $autoReloadMs = isset($context['areload']) && (int)$context['areload'] > 0
            ? (int)$context['areload'] * 1000
            : 10000;

        return [
            'session' => $session,
            'clock' => [
                'date' => (string)($clock['date'] ?? ''),
                'time' => (string)($clock['time'] ?? ''),
                'uptime' => isset($resource['uptime']) ? (string)formatDTM((string)$resource['uptime']) : '',
            ],
            'resource' => [
                'board_name' => (string)($resource['board-name'] ?? ''),
                'model' => $boardModel,
                'version' => (string)($resource['version'] ?? ''),
                'cpu_load' => (string)($resource['cpu-load'] ?? ''),
                'free_memory' => isset($resource['free-memory']) ? (string)formatBytes((int)$resource['free-memory'], 2) : '',
                'free_hdd' => isset($resource['free-hdd-space']) ? (string)formatBytes((int)$resource['free-hdd-space'], 2) : '',
            ],
            'users' => ['count' => $countUsers, 'unit' => $countUsers > 1 ? 'items' : 'item'],
            'active' => ['count' => $countActive, 'unit' => $countActive > 1 ? 'items' : 'item'],
            'ppp' => [
                'profiles' => $countProfiles,
                'profiles_unit' => $countProfiles < 2 ? 'item' : 'items',
                'secrets' => $countSecrets,
                'secrets_unit' => $countSecrets < 2 ? 'item' : 'items',
                'active' => $countPppActive,
                'active_unit' => $countPppActive < 2 ? 'item' : 'items',
                'nonactive' => $countPppNonActive,
                'nonactive_unit' => $countPppNonActive < 2 ? 'item' : 'items',
            ],
            'income' => $income,
            'interface' => $interface,
            'interfaces' => $interfaceNames,
            'auto_reload_ms' => $autoReloadMs,
            'log_height' => $logHeight,
            'refresh' => !empty($context['refresh']),
        ];
    }
}
