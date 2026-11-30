<?php

declare(strict_types=1);

namespace Mikhmon\Router;

use Mikhmon\Support\ResultCache;

/**
 * Resolves hotspot server names from cached /ip/hotspot/print results.
 *
 * Dashboard per-server KPI cards strictly use physical hotspot servers from
 * /ip/hotspot/print (never "all"), while report filters include "all" as an
 * explicit filter option.
 */
final class HotspotServerResolver
{
    public const CACHE_COMMAND = '/ip/hotspot/print';
    public const DEFAULT_TTL = 60;

    /**
     * @return array<string,string>
     */
    public static function cacheParams(): array
    {
        return array('.proplist' => 'name');
    }

    public static function cacheKey(): string
    {
        return self::CACHE_COMMAND . '|' . json_encode(self::cacheParams());
    }

    /**
     * Extract unique non-empty hotspot server names, excluding "all".
     *
     * @param mixed $rows
     * @return array<int,string>
     */
    public static function extractNames($rows): array
    {
        if (!is_array($rows)) {
            return array();
        }
        $seen = array();
        $out = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = isset($row['name']) ? trim((string)$row['name']) : '';
            if ($name === '' || strtolower($name) === 'all') {
                continue;
            }
            if (!isset($seen[$name])) {
                $seen[$name] = true;
                $out[] = $name;
            }
        }
        return $out;
    }

    /**
     * Read hotspot server names strictly from ResultCache without opening a
     * router connection.
     *
     * @return array{names:array<int,string>,fresh:bool,stale:bool,created_at:int}
     */
    public static function fromCache(string $session, bool $allowStale = true): array
    {
        $entry = ResultCache::peek($session, self::cacheKey(), $allowStale);
        if ($entry === null) {
            return array('names' => array(), 'fresh' => false, 'stale' => false, 'created_at' => 0);
        }
        $names = self::extractNames($entry['data']);
        return array(
            'names' => $names,
            'fresh' => !$entry['stale'],
            'stale' => (bool)$entry['stale'],
            'created_at' => (int)$entry['created_at'],
        );
    }

    /**
     * Read cached /ip/hotspot/print server names, refreshing from the router on
     * cache miss (with stale cache fallback if the router is unreachable).
     *
     * @return array{names:array<int,string>,cached:bool,stale:bool,created_at:int,error:string}
     */
    public static function fetchAndCache(string $session, int $ttl = self::DEFAULT_TTL): array
    {
        $ttl = max(5, min(300, $ttl));
        $key = self::cacheKey();
        if (!ResultCache::bypass()) {
            $fresh = ResultCache::peek($session, $key, false);
            if ($fresh !== null) {
                return array(
                    'names' => self::extractNames($fresh['data']),
                    'cached' => true,
                    'stale' => false,
                    'created_at' => (int)$fresh['created_at'],
                    'error' => '',
                );
            }
        }

        if (!function_exists('mikhmon_safe_router_client')) {
            require_once dirname(__DIR__, 2) . '/include/report_fallback.php';
        }

        $client = null;
        try {
            $client = \mikhmon_safe_router_client($session, true);
            $client->connect();
            $rows = $client->command(self::CACHE_COMMAND, self::cacheParams());
            $client->close();
            $client = null;
            if (is_array($rows) && !isset($rows['!trap'])) {
                ResultCache::put($session, $key, $rows, $ttl);
                return array(
                    'names' => self::extractNames($rows),
                    'cached' => false,
                    'stale' => false,
                    'created_at' => time(),
                    'error' => '',
                );
            }
            $err = isset($rows['!trap'][0]['message']) ? (string)$rows['!trap'][0]['message'] : 'invalid router response';
            throw new RouterException($err);
        } catch (\Throwable $e) {
            if ($client !== null) {
                try {
                    $client->close();
                } catch (\Throwable $ignored) {
                }
            }
            $stale = ResultCache::peek($session, $key, true);
            if ($stale !== null) {
                return array(
                    'names' => self::extractNames($stale['data']),
                    'cached' => true,
                    'stale' => true,
                    'created_at' => (int)$stale['created_at'],
                    'error' => $e->getMessage(),
                );
            }
            return array(
                'names' => array(),
                'cached' => false,
                'stale' => false,
                'created_at' => 0,
                'error' => $e->getMessage(),
            );
        }
    }

    /**
     * Build ordered report filter options:
     *   - cached /ip/hotspot/print server names
     *   - "all" (always available in report filters)
     *   - historical DB / active filter names not present in /ip/hotspot/print
     *   - "__none__" when legacy empty-server rows exist or are selected
     *
     * @param array<int,string> $hotspotServers
     * @param array<int,string> $dbServers
     * @return array<int,array{value:string,label:string}>
     */
    public static function filterOptions(array $hotspotServers, array $dbServers = array(), string $activeFilter = ''): array
    {
        $options = array();
        $added = array();
        $hasEmpty = ($activeFilter === '__none__');

        foreach ($hotspotServers as $srv) {
            $srv = trim((string)$srv);
            if ($srv === '' || strtolower($srv) === 'all' || $srv === '__none__') {
                continue;
            }
            if (!isset($added[$srv])) {
                $added[$srv] = true;
                $options[] = array('value' => $srv, 'label' => $srv);
            }
        }

        // "all" is always included in report filters (never in dashboard KPI cards).
        $added['all'] = true;
        $options[] = array('value' => 'all', 'label' => 'all');

        foreach ($dbServers as $srv) {
            $srv = trim((string)$srv);
            if ($srv === '' || $srv === '__none__') {
                $hasEmpty = true;
                continue;
            }
            if (!isset($added[$srv])) {
                $added[$srv] = true;
                $options[] = array('value' => $srv, 'label' => $srv);
            }
        }

        if ($activeFilter !== '' && $activeFilter !== '__none__' && !isset($added[$activeFilter])) {
            $added[$activeFilter] = true;
            $options[] = array('value' => $activeFilter, 'label' => $activeFilter);
        }

        if ($hasEmpty) {
            $options[] = array('value' => '__none__', 'label' => 'Tanpa server (data lama)');
        }

        return $options;
    }
}
