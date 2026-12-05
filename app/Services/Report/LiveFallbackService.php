<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Services\Router\NativeRouterClient;
use App\Services\Router\RouterClientInterface;
use App\Services\Router\RouterException;
use App\Services\Router\RouterTarget;
use App\Support\RecordParser;

/**
 * Router-backed fallback for the live sales reports: it resolves the session
 * row safely, builds the native router client and streams/caches sales rows
 * when the SQLite sales_records table is still empty.
 *
 * Extracted from bootstrap/legacy/report_fallback.php; the include file keeps only the
 * global wrapper functions (mikhmon_safe_session_row, mikhmon_safe_router_client,
 * mikhmon_live_sales_rows, ...) for the legacy process endpoints.
 */
final class LiveFallbackService
{
    /**
     * Read a session row from SQLite, falling back to bootstrap/legacy/config.php when
     * the database is unavailable or corrupt.
     *
     * @return array<string,mixed>|null
     */
    public static function sessionRow(string $session): ?array
    {
        if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
            return null;
        }

        try {
            if (function_exists('mikhmon_database')) {
                $db = mikhmon_database();
                $row = $db->fetchOne('SELECT * FROM mikhmon_sessions WHERE name = ?', [$session]);
                if (is_array($row)) {
                    return $row;
                }
            }
        } catch (\Throwable $e) {
            // Fall through to legacy bootstrap/legacy/config.php.
        }

        $base = dirname(__DIR__, 3);
        $cfgFile = $base . '/bootstrap/legacy/config.php';
        $storeFile = $base . '/bootstrap/legacy/sessions_store.php';
        if (is_file($cfgFile) && is_file($storeFile)) {
            /** @var array<string,mixed> $data */
            $data = [];
            include $cfgFile;
            require_once $storeFile;
            if (isset($data[$session]) && is_array($data[$session]) && function_exists('mikhmon_row_from_data')) {
                $row = mikhmon_row_from_data($session, $data[$session]);

                return is_array($row) ? $row : null;
            }
        }

        return null;
    }

    public static function routerClient(string $session, bool $fast = false): RouterClientInterface
    {
        $row = self::sessionRow($session);
        if (!is_array($row)) {
            throw new RouterException('router session not found: ' . $session);
        }

        if (!function_exists('decrypt')) {
            require_once dirname(__DIR__, 3) . '/bootstrap/legacy/routeros_api.class.php';
        }

        $target = RouterTarget::fromString(
            isset($row['ip_host']) ? (string)$row['ip_host'] : '',
            isset($row['port_host']) ? (int)$row['port_host'] : 8728,
        );
        $password = \decrypt(isset($row['pass_host']) ? (string)$row['pass_host'] : '');
        $options = $fast
            ? [
                'attempts' => 1,
                'delay' => 0,
                'timeout' => 3,
                'read_timeout' => 30,
                'debug' => false,
            ]
            : [
                'attempts' => 2,
                'delay' => 1,
                'timeout' => 5,
                'read_timeout' => 300,
                'debug' => false,
            ];

        return new NativeRouterClient(
            $target,
            isset($row['user_host']) ? (string)$row['user_host'] : '',
            $password,
            $options,
        );
    }

    /**
     * Match a parsed live sales row against SalesFilter criteria.
     *
     * @param array<string,mixed> $parsed
     * @param array<string,mixed> $filter
     */
    public static function rowMatches(array $parsed, array $filter): bool
    {
        $date = (string)($parsed['date_key'] ?? '');
        if (!empty($filter['date_from']) && $date < $filter['date_from']) {
            return false;
        }
        if (!empty($filter['date_to']) && $date > $filter['date_to']) {
            return false;
        }
        if (!empty($filter['month_key']) && (string)($parsed['month_key'] ?? substr($date, 0, 7)) !== $filter['month_key']) {
            return false;
        }
        if (!empty($filter['month_name']) && substr($date, 5, 2) !== $filter['month_name']) {
            return false;
        }
        if (!empty($filter['year']) && substr($date, 0, 4) !== $filter['year']) {
            return false;
        }
        if (!empty($filter['server'])) {
            $server = (string)($parsed['server_name'] ?? '');
            if ($filter['server'] === '__none__') {
                if ($server !== '') {
                    return false;
                }
            } elseif ($server !== $filter['server']) {
                return false;
            }
        }
        if (!empty($filter['q'])) {
            $q = strtolower((string)$filter['q']);
            $hay = strtolower(
                (string)($parsed['username'] ?? '') . ' '
                . (string)($parsed['sale_comment'] ?? '') . ' '
                . (string)($parsed['profile'] ?? ''),
            );
            if (strpos($hay, $q) === false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Load live sales rows (from cache or router stream) and filter them for
     * CSV/print/resume fallback when SQLite sales_records is empty.
     *
     * @param array<string,mixed> $filter
     * @return array<int,array<string,mixed>>
     */
    public static function salesRows(string $session, array $filter = [], int $cacheTtl = 120): array
    {
        $all = [];
        $cached = LiveFallbackCache::read('live-sales', $session, $cacheTtl);
        if (is_array($cached) && isset($cached['rows']) && is_array($cached['rows'])) {
            $all = $cached['rows'];
        } else {
            $client = self::routerClient($session, false);
            $client->connect();
            try {
                $invalid = 0;
                $res = $client->stream('/system/script/print', ['.proplist' => '.id,name,comment'], function (array $row) use (&$all, &$invalid) {
                    $name = isset($row['name']) ? (string)$row['name'] : '';
                    $comment = isset($row['comment']) ? (string)$row['comment'] : '';
                    if ($name === '' || !RecordParser::isSalesRecord($name, $comment)) {
                        return true;
                    }
                    $parsed = RecordParser::parse($name);
                    if ($parsed === null) {
                        $invalid++;

                        return true;
                    }
                    $parsed['name'] = $name;
                    $all[] = $parsed;

                    return true;
                }, 120.0);
                if ($res->ok) {
                    LiveFallbackCache::write('live-sales', $session, [
                        'rows' => $all,
                        'invalid' => $invalid,
                        'cached_at' => time(),
                    ]);
                }
            } finally {
                $client->close();
            }
        }

        $out = [];
        foreach ($all as $entry) {
            if (!is_array($entry) || !self::rowMatches($entry, $filter)) {
                continue;
            }
            $out[] = $entry;
        }
        usort($out, static function (array $a, array $b): int {
            $cmp = strcmp((string)($b['date_key'] ?? ''), (string)($a['date_key'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcmp((string)($b['time_key'] ?? ''), (string)($a['time_key'] ?? ''));
        });

        return $out;
    }
}
