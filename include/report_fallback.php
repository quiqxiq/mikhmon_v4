<?php

declare(strict_types=1);

/**
 * Cache directory resolver for legacy pages. Uses the storage/ location when
 * the application bootstrap is loaded, with a safe fallback for isolated
 * includes (tests).
 */
if (!function_exists('mikhmon_cache_dir')) {
    function mikhmon_cache_dir(): string
    {
        if (class_exists('\\App\\Support\\Config')) {
            return \App\Support\Config::cacheDir();
        }
        $dir = dirname(__DIR__) . '/storage/framework/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }
}

/**
 * Resilient session lookup and router client construction with legacy
 * include/config.php fallback when SQLite is unavailable or corrupted.
 */

if (!function_exists('mikhmon_safe_session_row')) {
    /**
     * @return array<string,mixed>|null
     */
    function mikhmon_safe_session_row(string $session): ?array
    {
        if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
            return null;
        }

        try {
            if (function_exists('mikhmon_database')) {
                $db = mikhmon_database();
                $row = $db->fetchOne('SELECT * FROM mikhmon_sessions WHERE name = ?', array($session));
                if (is_array($row)) {
                    return $row;
                }
            }
        } catch (Throwable $e) {
            // Fall through to legacy include/config.php.
        }

        $cfgFile = dirname(__DIR__) . '/include/config.php';
        $storeFile = dirname(__DIR__) . '/lib/sessions_store.php';
        if (is_file($cfgFile) && is_file($storeFile)) {
            $data = array();
            include $cfgFile;
            require_once $storeFile;
            if (isset($data[$session]) && is_array($data[$session]) && function_exists('mikhmon_row_from_data')) {
                $row = mikhmon_row_from_data($session, $data[$session]);
                return is_array($row) ? $row : null;
            }
        }
        return null;
    }
}

if (!function_exists('mikhmon_safe_router_client')) {
    function mikhmon_safe_router_client(string $session, bool $fast = false): \App\Services\Router\RouterClientInterface
    {
        $row = mikhmon_safe_session_row($session);
        if (!is_array($row)) {
            throw new \App\Services\Router\RouterException('router session not found: ' . $session);
        }

        if (!function_exists('decrypt')) {
            require_once dirname(__DIR__) . '/lib/routeros_api.class.php';
        }

        $target = \App\Services\Router\RouterTarget::fromString(
            isset($row['ip_host']) ? (string)$row['ip_host'] : '',
            isset($row['port_host']) ? (int)$row['port_host'] : 8728
        );
        $password = \decrypt(isset($row['pass_host']) ? (string)$row['pass_host'] : '');
        $options = $fast
            ? array(
                'attempts' => 1,
                'delay' => 0,
                'timeout' => 3,
                'read_timeout' => 30,
                'debug' => false,
            )
            : array(
                'attempts' => 2,
                'delay' => 1,
                'timeout' => 5,
                'read_timeout' => 300,
                'debug' => false,
            );
        return new \App\Services\Router\NativeRouterClient(
            $target,
            isset($row['user_host']) ? (string)$row['user_host'] : '',
            $password,
            $options
        );
    }
}

if (!function_exists('mikhmon_session_cache_scope')) {
    function mikhmon_session_cache_scope(string $session): string
    {
        try {
            if (function_exists('mikhmon_database')) {
                return \App\Repositories\SessionResolver::cacheScope(mikhmon_database(), $session);
            }
        } catch (Throwable $e) {
            // Fall back to session name string.
        }
        return $session;
    }
}

if (!function_exists('mikhmon_live_compare_cache_file')) {
    function mikhmon_live_compare_cache_file(string $session): string
    {
        return mikhmon_cache_dir() . '/live-compare-' . hash('sha256', mikhmon_session_cache_scope($session)) . '.json';
    }
}

if (!function_exists('mikhmon_write_live_compare_cache')) {
    /**
     * @param array<string,mixed> $compare
     */
    function mikhmon_write_live_compare_cache(string $session, array $compare): void
    {
        $cacheDir = mikhmon_cache_dir();
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        @file_put_contents(
            mikhmon_live_compare_cache_file($session),
            json_encode($compare, JSON_UNESCAPED_SLASHES)
        );
    }
}

if (!function_exists('mikhmon_clear_live_compare_cache')) {
    function mikhmon_clear_live_compare_cache(string $session): void
    {
        $file = mikhmon_live_compare_cache_file($session);
        if (is_file($file)) {
            @unlink($file);
        }
        $legacy = mikhmon_cache_dir() . '/live-compare-' . hash('sha256', $session) . '.json';
        if ($legacy !== $file && is_file($legacy)) {
            @unlink($legacy);
        }
    }
}

if (!function_exists('mikhmon_live_cache_read')) {
    /**
     * @return array<string,mixed>|null
     */
    function mikhmon_live_cache_read(string $bucket, string $key, int $ttlSeconds = 15): ?array
    {
        if ($ttlSeconds <= 0) {
            return null;
        }
        $safeBucket = preg_replace('/[^A-Za-z0-9_-]+/', '-', $bucket);
        $file = mikhmon_cache_dir() . '/' . $safeBucket . '-' . hash('sha256', $key) . '.json';
        if (!is_file($file)) {
            return null;
        }
        $mtime = @filemtime($file);
        if ($mtime === false || (time() - $mtime) > $ttlSeconds) {
            return null;
        }
        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}

if (!function_exists('mikhmon_live_cache_write')) {
    /**
     * @param array<string,mixed> $payload
     */
    function mikhmon_live_cache_write(string $bucket, string $key, array $payload): void
    {
        $cacheDir = mikhmon_cache_dir();
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        $safeBucket = preg_replace('/[^A-Za-z0-9_-]+/', '-', $bucket);
        $file = $cacheDir . '/' . $safeBucket . '-' . hash('sha256', $key) . '.json';
        $tmp = $file . '.tmp.' . getmypid();
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            return;
        }
        if (@file_put_contents($tmp, $json) !== false) {
            @rename($tmp, $file);
        } else {
            @unlink($tmp);
        }
    }
}

if (!function_exists('mikhmon_live_row_matches')) {
    /**
     * Match a parsed live sales row against SalesFilter criteria.
     *
     * @param array<string,mixed> $parsed
     * @param array<string,mixed> $filter
     */
    function mikhmon_live_row_matches(array $parsed, array $filter): bool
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
                . (string)($parsed['profile'] ?? '')
            );
            if (strpos($hay, $q) === false) {
                return false;
            }
        }
        return true;
    }
}

if (!function_exists('mikhmon_live_sales_rows')) {
    /**
     * Load live sales rows (from cache or router stream) and filter them for
     * CSV/print/resume fallback when SQLite sales_records is empty.
     *
     * @param array<string,mixed> $filter
     * @return array<int,array<string,mixed>>
     */
    function mikhmon_live_sales_rows(string $session, array $filter = array(), int $cacheTtl = 120): array
    {
        $all = array();
        $cached = mikhmon_live_cache_read('live-sales', $session, $cacheTtl);
        if (is_array($cached) && isset($cached['rows']) && is_array($cached['rows'])) {
            $all = $cached['rows'];
        } else {
            $client = mikhmon_safe_router_client($session, false);
            $client->connect();
            try {
                $invalid = 0;
                $res = $client->stream('/system/script/print', array('.proplist' => '.id,name,comment'), function (array $row) use (&$all, &$invalid) {
                    $name = isset($row['name']) ? (string)$row['name'] : '';
                    $comment = isset($row['comment']) ? (string)$row['comment'] : '';
                    if ($name === '' || !\App\Support\RecordParser::isSalesRecord($name, $comment)) {
                        return true;
                    }
                    $parsed = \App\Support\RecordParser::parse($name);
                    if ($parsed === null) {
                        $invalid++;
                        return true;
                    }
                    $parsed['name'] = $name;
                    $all[] = $parsed;
                    return true;
                }, 120.0);
                if ($res->ok) {
                    mikhmon_live_cache_write('live-sales', $session, array(
                        'rows' => $all,
                        'invalid' => $invalid,
                        'cached_at' => time(),
                    ));
                }
            } finally {
                $client->close();
            }
        }

        $out = array();
        foreach ($all as $entry) {
            if (!is_array($entry) || !mikhmon_live_row_matches($entry, $filter)) {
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
