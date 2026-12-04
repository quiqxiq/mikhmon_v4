<?php

declare(strict_types=1);

namespace App\Services\Ppp;

use RouterosAPI;

/**
 * Small RouterOS read helper shared by the PPP services.
 *
 * The legacy PPP pages called `$API->comm()` directly (no result cache), so
 * these services keep the same read path and only normalise the API output:
 * error replies (`!trap`, `!fatal`, `!error`) are dropped instead of being
 * rendered as data rows.
 */
final class PppRouter
{
    /**
     * @param array<string,mixed> $ctx
     */
    public static function api(array $ctx): ?RouterosAPI
    {
        $api = $ctx['API'] ?? null;

        return $api instanceof RouterosAPI ? $api : null;
    }

    public static function connected(?RouterosAPI $api): bool
    {
        return $api instanceof RouterosAPI && $api->connected;
    }

    /**
     * Run a read-only command and return its data rows.
     *
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    public static function read(?RouterosAPI $api, string $command, array $params = []): array
    {
        if (!self::connected($api)) {
            return [];
        }

        try {
            $raw = $api->comm($command, $params);
        } catch (\Throwable $e) {
            return [];
        }
        if (!is_array($raw)) {
            return [];
        }

        $rows = [];
        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            if (isset($row['!trap']) || isset($row['!fatal']) || isset($row['!error'])) {
                continue;
            }
            $rows[] = $row;
        }

        return $rows;
    }
}
