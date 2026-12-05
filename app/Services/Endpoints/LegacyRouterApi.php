<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

use RouterosAPI;

/**
 * RouterOS access for the legacy process/ mutations.
 *
 * The legacy scripts called $API->comm() directly and suppressed warnings, so
 * this helper keeps the same "best effort" semantics: a disconnected router or
 * a trap reply yields no rows and never stops the redirect.
 */
final class LegacyRouterApi
{
    /**
     * The API instance from the page scope, or one built from the router
     * settings a direct endpoint shim loaded from bootstrap/legacy/config.php.
     *
     * @param array<string,mixed> $ctx
     */
    public static function fromContext(array $ctx): ?RouterosAPI
    {
        $api = EndpointContext::api($ctx);
        if ($api instanceof RouterosAPI) {
            return $api;
        }

        $router = isset($ctx['router']) && is_array($ctx['router']) ? $ctx['router'] : [];
        $ip = isset($router['ip']) ? trim((string)$router['ip']) : '';
        $user = isset($router['user']) ? (string)$router['user'] : '';
        if ($ip === '' || $user === '') {
            return null;
        }

        $api = new RouterosAPI();
        $api->debug = false;
        $api->connect($ip, $user, \decrypt(isset($router['pass']) ? (string)$router['pass'] : ''));

        return $api;
    }

    public static function connected(?RouterosAPI $api): bool
    {
        return $api instanceof RouterosAPI && $api->connected;
    }

    /**
     * Run a command and return only its data rows (error replies dropped).
     *
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    public static function rows(?RouterosAPI $api, string $command, array $params = []): array
    {
        if ($api === null) {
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

    /**
     * First row of a print query, or an empty array.
     *
     * @param array<string,mixed> $params
     * @return array<string,mixed>
     */
    public static function first(?RouterosAPI $api, string $command, array $params = []): array
    {
        $rows = self::rows($api, $command, $params);

        return isset($rows[0]) ? $rows[0] : [];
    }

    /**
     * Row value helper that keeps the legacy "missing key" case as ''.
     *
     * @param array<string,mixed> $row
     */
    public static function value(array $row, string $key): string
    {
        return isset($row[$key]) && is_scalar($row[$key]) ? (string)$row[$key] : '';
    }
}
