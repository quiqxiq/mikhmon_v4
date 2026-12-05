<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

use App\Repositories\SalesRepository;
use App\Services\Router\HotspotServerResolver;
use App\Support\PppStatus;
use RouterosAPI;

/**
 * Data for the dashboard async fragments (dashboard/aload.php?load=...).
 */
final class DashboardAjaxService
{
    /**
     * @return array<string,mixed>
     */
    public function sysresource(string $session): array
    {
        $clock = [];
        $resource = [];
        $routerboard = [];
        $api = $this->connect($session);
        if ($api instanceof RouterosAPI) {
            try {
                $rawClock = $api->comm('/system/clock/print', ['.proplist' => 'date,time,time-zone-name,gmt-offset']);
                $clock = isset($rawClock[0]) && is_array($rawClock[0]) ? $rawClock[0] : [];
                $rawResource = $api->comm('/system/resource/print', ['.proplist' => 'uptime,board-name,version,cpu-load,free-memory,free-hdd-space']);
                $resource = isset($rawResource[0]) && is_array($rawResource[0]) ? $rawResource[0] : [];
                $rb = mikhmon_router_cached($api, $session, '/system/routerboard/print', ['.proplist' => 'model'], 300);
                $rows = (array)$rb['data'];
                $routerboard = isset($rows[0]) && is_array($rows[0]) ? $rows[0] : [];
            } catch (\Throwable $e) {
                // Keep empty data; the shell shows dashes.
            } finally {
                $api->disconnect();
            }
        }
        $timezone = function_exists('mikhmon_timezone_from_clock') ? mikhmon_timezone_from_clock($clock) : 'Asia/Jakarta';
        @date_default_timezone_set($timezone);

        $boardModel = (string)($routerboard['model'] ?? '');
        if ($boardModel === '') {
            $boardModel = (string)($resource['board-name'] ?? '');
        }

        return [
            'clock' => [
                'date' => (string)($clock['date'] ?? ''),
                'time' => (string)($clock['time'] ?? ''),
                'uptime' => isset($resource['uptime']) ? (string)formatDTM((string)$resource['uptime']) : '-',
            ],
            'resource' => [
                'board_name' => (string)($resource['board-name'] ?? ''),
                'model' => $boardModel,
                'version' => (string)($resource['version'] ?? ''),
                'cpu_load' => (string)($resource['cpu-load'] ?? ''),
                'free_memory' => isset($resource['free-memory']) ? (string)formatBytes((int)$resource['free-memory'], 2) : '',
                'free_hdd' => isset($resource['free-hdd-space']) ? (string)formatBytes((int)$resource['free-hdd-space'], 2) : '',
            ],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public function hotspot(string $session): array
    {
        $countUsers = 0;
        $countActive = 0;
        $api = $this->connect($session);
        if ($api instanceof RouterosAPI) {
            try {
                $users = mikhmon_router_cached($api, $session, '/ip/hotspot/user/print', ['count-only' => ''], 15);
                $countUsers = (int)$users['data'];
                $active = mikhmon_router_cached($api, $session, '/ip/hotspot/active/print', ['count-only' => ''], 15);
                $countActive = (int)$active['data'];
            } catch (\Throwable $e) {
                // Leave counts at zero.
            } finally {
                $api->disconnect();
            }
        }

        return [
            'users' => ['count' => $countUsers, 'unit' => $countUsers > 1 ? 'items' : 'item'],
            'active' => ['count' => $countActive, 'unit' => $countActive > 1 ? 'items' : 'item'],
        ];
    }

    /**
     * @param array<string,mixed> $cekindo
     * @return array<string,mixed>
     */
    public function servers(string $session, string $currency, array $cekindo): array
    {
        try {
            $serverLookup = HotspotServerResolver::fetchAndCache($session, 300);
            if (empty($serverLookup['names']) && !empty($serverLookup['error'])) {
                throw new \RuntimeException((string)$serverLookup['error']);
            }
            $salesStats = [];
            $repo = new SalesRepository(mikhmon_database());
            foreach ($repo->serverStats($session) as $row) {
                $salesStats[(string)$row['server_name']] = $row;
            }

            // User KPIs per hotspot server: own users plus users with the
            // RouterOS default server "all"/empty (they can log in anywhere),
            // and the active sessions currently attached to each server.
            $usersByServer = [];
            $allServerUsers = 0;
            $activeByServer = [];
            $api = $this->connect($session);
            if ($api instanceof RouterosAPI) {
                try {
                    $usersRead = mikhmon_router_cached($api, $session, '/ip/hotspot/user/print', ['.proplist' => 'server'], 15);
                    foreach ((array)($usersRead['data'] ?? []) as $userRow) {
                        if (!is_array($userRow)) {
                            continue;
                        }
                        $serverName = trim((string)($userRow['server'] ?? ''));
                        if ($serverName === '' || strtolower($serverName) === 'all') {
                            $allServerUsers++;
                        } else {
                            $usersByServer[$serverName] = ($usersByServer[$serverName] ?? 0) + 1;
                        }
                    }
                    $activeRead = mikhmon_router_cached($api, $session, '/ip/hotspot/active/print', ['.proplist' => 'server'], 15);
                    foreach ((array)($activeRead['data'] ?? []) as $activeRow) {
                        if (!is_array($activeRow)) {
                            continue;
                        }
                        $serverName = trim((string)($activeRow['server'] ?? ''));
                        if ($serverName !== '' && strtolower($serverName) !== 'all') {
                            $activeByServer[$serverName] = ($activeByServer[$serverName] ?? 0) + 1;
                        }
                    }
                } catch (\Throwable $e) {
                    // Keep sales cards usable when the router cannot answer.
                } finally {
                    $api->disconnect();
                }
            }

            $indo = isset($cekindo['indo']) && is_array($cekindo['indo']) ? $cekindo['indo'] : ['Rp'];
            $decimals = in_array($currency, $indo, true) ? 0 : 2;
            $rows = [];
            foreach ((array)$serverLookup['names'] as $name) {
                $stats = $salesStats[(string)$name] ?? null;
                $specificUsers = $usersByServer[(string)$name] ?? 0;
                $rows[] = [
                    'name' => (string)$name,
                    'today_count' => $stats ? (int)$stats['today_count'] : 0,
                    'today_sum_fmt' => $currency . ' ' . number_format($stats ? (float)$stats['today_sum'] : 0.0, $decimals, ',', '.'),
                    'month_count' => $stats ? (int)$stats['month_count'] : 0,
                    'month_sum_fmt' => $currency . ' ' . number_format($stats ? (float)$stats['month_sum'] : 0.0, $decimals, ',', '.'),
                    'specific_users' => $specificUsers,
                    'all_users' => $allServerUsers,
                    'total_users' => $specificUsers + $allServerUsers,
                    'active_users' => $activeByServer[(string)$name] ?? 0,
                ];
            }
            return ['rows' => $rows, 'session' => $session, 'error' => ''];
        } catch (\Throwable $e) {
            return ['rows' => [], 'session' => $session, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array<string,mixed>|null null when the router is offline
     */
    public function ppp(string $session): ?array
    {
        $api = $this->connect($session);
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return null;
        }
        try {
            $profiles = $api->comm('/ppp/profile/print', ['.proplist' => '.id,name']);
            $secrets = $api->comm('/ppp/secret/print', ['.proplist' => '.id,name']);
            $active = $api->comm('/ppp/active/print', ['.proplist' => '.id,name']);
            $diff = PppStatus::diffNonActive(is_array($secrets) ? $secrets : [], is_array($active) ? $active : []);
            $countProfiles = is_array($profiles) ? count($profiles) : 0;
            $countSecrets = (int)$diff['secret_count'];
            $countActive = (int)$diff['active_count'];
            $countNonActive = (int)$diff['nonactive_count'];
        } catch (\Throwable $e) {
            return null;
        } finally {
            $api->disconnect();
        }

        return [
            'profiles' => $countProfiles,
            'profiles_unit' => $countProfiles < 2 ? 'item' : 'items',
            'secrets' => $countSecrets,
            'secrets_unit' => $countSecrets < 2 ? 'item' : 'items',
            'active' => $countActive,
            'active_unit' => $countActive < 2 ? 'item' : 'items',
            'nonactive' => $countNonActive,
            'nonactive_unit' => $countNonActive < 2 ? 'item' : 'items',
            'session' => $session,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public function logs(string $session, bool $needsLoggingSetup, string $liveReport): array
    {
        $rows = [];
        $api = $this->connect($session);
        if ($api instanceof RouterosAPI) {
            try {
                if ($needsLoggingSetup) {
                    $logging = $api->comm('/system/logging/print', ['?prefix' => '->', '.proplist' => '.id,prefix']);
                    if (!(isset($logging[0]['prefix']) && $logging[0]['prefix'] === '->')) {
                        $api->comm('/system/logging/add', ['action' => 'disk', 'prefix' => '->', 'topics' => 'hotspot,info,debug']);
                    }
                    if (session_status() !== PHP_SESSION_ACTIVE) {
                        @session_start();
                    }
                    $_SESSION[$session . 'logging_disk'] = true;
                    session_write_close();
                }
                $logRead = mikhmon_router_cached($api, $session, '/log/print', ['?topics' => 'hotspot,info,debug', '.proplist' => 'time,message'], 15);
                $log = array_reverse((array)$logRead['data']);
                foreach ($log as $entry) {
                    if (!is_array($entry)) {
                        continue;
                    }
                    $message = (string)($entry['message'] ?? '');
                    if (substr($message, 0, 2) !== '->') {
                        continue;
                    }
                    $parts = explode(':', $message);
                    $count = count($parts);
                    $user = $count > 6
                        ? implode(':', array_slice($parts, 1, 6))
                        : (string)($parts[1] ?? '');
                    $text = $count > 6
                        ? implode(' ', array_slice($parts, 7, 4))
                        : implode(' ', array_slice($parts, 2, 4));
                    $rows[] = [
                        'time' => (string)($entry['time'] ?? ''),
                        'user' => $user,
                        'message' => str_replace('trying to', '', $text),
                    ];
                    if (count($rows) >= 20) {
                        break;
                    }
                }
            } catch (\Throwable $e) {
                $rows = [];
            } finally {
                $api->disconnect();
            }
        }

        return [
            'rows' => $rows,
            'log_height' => $liveReport === 'disable' ? '457px' : '350px',
            'session' => $session,
        ];
    }

    private function connect(string $session)
    {
        return mikhmon_router_connect($session, [
            'attempts' => 1,
            'delay' => 0,
            'timeout' => 2,
            'read_timeout' => 10,
        ]);
    }
}
