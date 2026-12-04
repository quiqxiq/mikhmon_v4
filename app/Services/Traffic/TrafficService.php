<?php

declare(strict_types=1);

namespace App\Services\Traffic;

use RouterosAPI;

/**
 * Data behind the traffic monitor page and its JSON endpoint.
 *
 * Converted from traffic/trafficmonitor.php (page data) and traffic/traffic.php
 * (the JSON payload polled by the chart). RouterOS may be offline; every
 * method degrades to an empty value so the page/endpoint stays usable.
 */
final class TrafficService
{
    /**
     * Interface names for the selector (legacy: /interface/print).
     *
     * @return array<int,string>
     */
    public function interfaces(?RouterosAPI $api): array
    {
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return [];
        }

        try {
            $raw = $api->comm('/interface/print');
        } catch (\Throwable $e) {
            return [];
        }

        $names = [];
        foreach ((array)$raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = (string)($row['name'] ?? '');
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * Interface selected by the session "Traffic Interface" setting.
     *
     * The setting is a 1-based number; the legacy page computed it but never
     * marked the option. We keep the same fallback to the first interface.
     *
     * @param array<int,string> $interfaces
     */
    public function selectedInterface(array $interfaces, string $iface): string
    {
        $index = is_numeric($iface) && (int)$iface > 0 ? (int)$iface - 1 : 0;

        return $interfaces[$index] ?? ($interfaces[0] ?? '');
    }

    /**
     * Poll interval in milliseconds (legacy $areload is in seconds).
     */
    public function autoReloadMs(string $areload): int
    {
        $seconds = (int)$areload;

        return $seconds > 0 ? $seconds * 1000 : 10000;
    }

    /**
     * One /interface/monitor-traffic sample in the exact payload shape the
     * legacy traffic/traffic.php endpoint echoed:
     * [{"name":"Tx","data":["..."]},{"name":"Rx","data":["..."]}].
     *
     * @return array<int,array{name:string,data:array<int,mixed>}>
     */
    public function payload(?RouterosAPI $api, string $interface): array
    {
        if (!$api instanceof RouterosAPI || !$api->connected || $interface === '') {
            return [];
        }

        try {
            $traffic = $api->comm('/interface/monitor-traffic', [
                'interface' => $interface,
                'once' => '',
            ]);
        } catch (\Throwable $e) {
            return [];
        }

        if (!isset($traffic[0]) || !is_array($traffic[0])) {
            return [];
        }

        $tx = $traffic[0]['tx-bits-per-second'] ?? 0;
        $rx = $traffic[0]['rx-bits-per-second'] ?? 0;

        return [
            ['name' => 'Tx', 'data' => [$tx]],
            ['name' => 'Rx', 'data' => [$rx]],
        ];
    }

    /**
     * Fresh connection used by the direct JSON endpoint (legacy traffic.php).
     * Traffic polling must fail fast: one attempt, 2s connect, 8s read.
     */
    public function connect(string $session): ?RouterosAPI
    {
        if ($session === '' || !function_exists('mikhmon_router_connect')) {
            return null;
        }

        $api = mikhmon_router_connect($session, [
            'attempts' => 1,
            'delay' => 0,
            'timeout' => 2,
            'read_timeout' => 8,
        ]);

        return $api instanceof RouterosAPI ? $api : null;
    }
}
