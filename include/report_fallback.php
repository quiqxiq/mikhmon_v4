<?php

declare(strict_types=1);

/**
 * Compatibility shim for the live-report fallback helpers.
 *
 * The implementation lives in App\Services\Report\LiveFallbackService (router
 * client + live sales rows) and App\Services\Report\LiveFallbackCache (JSON
 * cache). Legacy process endpoints, report pages and converted services still
 * call the global functions below, so their names, signatures and output are
 * kept unchanged.
 */

if (!function_exists('mikhmon_cache_dir')) {
    function mikhmon_cache_dir(): string
    {
        return \App\Services\Report\LiveFallbackCache::cacheDir();
    }
}

if (!function_exists('mikhmon_safe_session_row')) {
    /**
     * @return array<string,mixed>|null
     */
    function mikhmon_safe_session_row(string $session): ?array
    {
        return \App\Services\Report\LiveFallbackService::sessionRow($session);
    }
}

if (!function_exists('mikhmon_safe_router_client')) {
    function mikhmon_safe_router_client(string $session, bool $fast = false): \App\Services\Router\RouterClientInterface
    {
        return \App\Services\Report\LiveFallbackService::routerClient($session, $fast);
    }
}

if (!function_exists('mikhmon_session_cache_scope')) {
    function mikhmon_session_cache_scope(string $session): string
    {
        return \App\Services\Report\LiveFallbackCache::sessionScope($session);
    }
}

if (!function_exists('mikhmon_live_compare_cache_file')) {
    function mikhmon_live_compare_cache_file(string $session): string
    {
        return \App\Services\Report\LiveFallbackCache::compareFile($session);
    }
}

if (!function_exists('mikhmon_write_live_compare_cache')) {
    /**
     * @param array<string,mixed> $compare
     */
    function mikhmon_write_live_compare_cache(string $session, array $compare): void
    {
        \App\Services\Report\LiveFallbackCache::writeCompare($session, $compare);
    }
}

if (!function_exists('mikhmon_clear_live_compare_cache')) {
    function mikhmon_clear_live_compare_cache(string $session): void
    {
        \App\Services\Report\LiveFallbackCache::clearCompare($session);
    }
}

if (!function_exists('mikhmon_live_cache_read')) {
    /**
     * @return array<string,mixed>|null
     */
    function mikhmon_live_cache_read(string $bucket, string $key, int $ttlSeconds = 15): ?array
    {
        return \App\Services\Report\LiveFallbackCache::read($bucket, $key, $ttlSeconds);
    }
}

if (!function_exists('mikhmon_live_cache_write')) {
    /**
     * @param array<string,mixed> $payload
     */
    function mikhmon_live_cache_write(string $bucket, string $key, array $payload): void
    {
        \App\Services\Report\LiveFallbackCache::write($bucket, $key, $payload);
    }
}

if (!function_exists('mikhmon_live_row_matches')) {
    /**
     * @param array<string,mixed> $parsed
     * @param array<string,mixed> $filter
     */
    function mikhmon_live_row_matches(array $parsed, array $filter): bool
    {
        return \App\Services\Report\LiveFallbackService::rowMatches($parsed, $filter);
    }
}

if (!function_exists('mikhmon_live_sales_rows')) {
    /**
     * @param array<string,mixed> $filter
     * @return array<int,array<string,mixed>>
     */
    function mikhmon_live_sales_rows(string $session, array $filter = array(), int $cacheTtl = 120): array
    {
        return \App\Services\Report\LiveFallbackService::salesRows($session, $filter, $cacheTtl);
    }
}
