<?php

declare(strict_types=1);

namespace App\Services\Report;

use App\Repositories\SessionResolver;
use App\Support\Config;

/**
 * JSON file cache used by the live (router stream) report fallback.
 *
 * Extracted from bootstrap/legacy/report_fallback.php. The include file keeps only the
 * global wrapper functions so legacy process endpoints, report pages and the
 * dashboard income panel keep working unchanged.
 */
final class LiveFallbackCache
{
    /**
     * Cache directory: storage/framework/cache when the application bootstrapped,
     * with a safe fallback for isolated includes (tests, cron scripts).
     */
    public static function cacheDir(): string
    {
        if (class_exists(Config::class)) {
            return Config::cacheDir();
        }
        $dir = dirname(__DIR__, 3) . '/storage/framework/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /**
     * Cache scope of a router session: the permanent session id when known,
     * otherwise the session name. Keeps caches stable across renames.
     */
    public static function sessionScope(string $session): string
    {
        try {
            if (function_exists('mikhmon_database')) {
                return SessionResolver::cacheScope(mikhmon_database(), $session);
            }
        } catch (\Throwable $e) {
            // Fall back to the session name string.
        }

        return $session;
    }

    /**
     * File holding the live-vs-database comparison for a session.
     */
    public static function compareFile(string $session): string
    {
        return self::cacheDir() . '/live-compare-' . hash('sha256', self::sessionScope($session)) . '.json';
    }

    /**
     * @param array<string,mixed> $compare
     */
    public static function writeCompare(string $session, array $compare): void
    {
        $cacheDir = self::cacheDir();
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        @file_put_contents(
            self::compareFile($session),
            (string)json_encode($compare, JSON_UNESCAPED_SLASHES),
        );
    }

    public static function clearCompare(string $session): void
    {
        $file = self::compareFile($session);
        if (is_file($file)) {
            @unlink($file);
        }
        // Remove the pre-scope cache file as well (legacy read path).
        $legacy = self::cacheDir() . '/live-compare-' . hash('sha256', $session) . '.json';
        if ($legacy !== $file && is_file($legacy)) {
            @unlink($legacy);
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function read(string $bucket, string $key, int $ttlSeconds = 15): ?array
    {
        if ($ttlSeconds <= 0) {
            return null;
        }
        $safeBucket = (string)preg_replace('/[^A-Za-z0-9_-]+/', '-', $bucket);
        $file = self::cacheDir() . '/' . $safeBucket . '-' . hash('sha256', $key) . '.json';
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

    /**
     * @param array<string,mixed> $payload
     */
    public static function write(string $bucket, string $key, array $payload): void
    {
        $cacheDir = self::cacheDir();
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        $safeBucket = (string)preg_replace('/[^A-Za-z0-9_-]+/', '-', $bucket);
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
