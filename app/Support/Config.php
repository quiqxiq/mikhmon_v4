<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Environment-backed configuration with safe defaults.
 * PHP 7.4 compatible.
 */
final class Config
{
    /** @var string */
    private static $baseDir = '';

    /** @var bool */
    private static $loaded = false;

    /** @var array<string,mixed> */
    private static $defaults = [
        'MIKHMON_PUBLIC_URL' => '',
        'MIKHMON_ROUTER_TRANSPORT' => 'native',
        'MIKHMON_SYNC_WORKER' => 'auto',
        'MIKHMON_SYNC_BATCH' => '500',
        'MIKHMON_SYNC_RANGE_ROWS' => '2000',
        'MIKHMON_SYNC_LOOKBACK_MONTHS' => '36',
        'MIKHMON_LOG_LEVEL' => 'info',
        'MIKHMON_AUTO_MIGRATE' => '0',
        'MIKHMON_TIMEZONE' => 'Asia/Jakarta',
        'MIKHMON_PHP_CLI' => '',
    ];

    public static function load(string $baseDir): void
    {
        if (self::$loaded) {
            return;
        }
        self::$baseDir = rtrim($baseDir, '/');
        if (class_exists('Dotenv\\Dotenv') && is_file(self::$baseDir . '/.env')) {
            try {
                $dotenv = \Dotenv\Dotenv::createImmutable(self::$baseDir);
                $dotenv->safeLoad();
            } catch (\Throwable $e) {
                // Configuration must not take the whole site down.
                error_log('mikhmon dotenv: ' . $e->getMessage());
            }
        }
        self::$loaded = true;
    }

    public static function baseDir(): string
    {
        if (self::$baseDir === '') {
            self::load(dirname(__DIR__, 2));
        }
        return self::$baseDir;
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            // vlucas/phpdotenv's immutable repository writes to $_ENV and
            // $_SERVER, not necessarily to the process environment. Read both
            // so values in .env (for example MIKHMON_PUBLIC_URL) behave the
            // same under PHP-FPM, CLI and cron.
            foreach ([$_ENV, $_SERVER] as $source) {
                if (is_array($source) && array_key_exists($key, $source)) {
                    $value = $source[$key];
                    break;
                }
            }
        }
        if ($value === false || $value === null || $value === '') {
            if (array_key_exists($key, self::$defaults)) {
                return self::$defaults[$key];
            }
            return $default;
        }
        return $value;
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key, $default);
        return is_numeric($value) ? (int)$value : $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key, $default ? '1' : '0');
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower((string)$value), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * SQLite database path.
     *
     * MIKHMON_DB_PATH always wins (existing deployments keep their path).
     * Otherwise the new location is database/mikhmon.db; deployments upgraded
     * from v4.x that still have data/mikhmon.db keep using it until
     * `bin/mikhmon storage:upgrade` is run.
     */
    /**
     * Web document root (Phase 6): only this directory is exposed.
     */
    public static function publicDir(): string
    {
        return self::baseDir() . '/public';
    }

    public static function dbPath(): string
    {
        $configured = trim((string)self::get('MIKHMON_DB_PATH', ''));
        if ($configured !== '') {
            $path = $configured;
        } else {
            $path = 'database/mikhmon.db';
            if (!is_file(self::baseDir() . '/database/mikhmon.db')
                && is_file(self::baseDir() . '/data/mikhmon.db')
            ) {
                $path = 'data/mikhmon.db';
            }
        }
        if (preg_match('#^(/|[A-Za-z]:[\\\\/])#', $path) !== 1) {
            $path = self::baseDir() . '/' . ltrim($path, '/');
        }
        self::ensureDirectory(dirname($path));
        return $path;
    }

    public static function storageDir(): string
    {
        return self::ensureDirectory(self::baseDir() . '/storage');
    }

    public static function cacheDir(): string
    {
        return self::ensureDirectory(self::storageDir() . '/framework/cache');
    }

    public static function lockDir(): string
    {
        return self::ensureDirectory(self::storageDir() . '/framework/locks');
    }

    public static function viewsDir(): string
    {
        return self::ensureDirectory(self::storageDir() . '/framework/views');
    }

    public static function backupDir(): string
    {
        return self::ensureDirectory(self::storageDir() . '/backups');
    }

    public static function logDir(): string
    {
        return self::ensureDirectory(self::storageDir() . '/logs');
    }

    private static function ensureDirectory(string $dir): string
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    public static function autoMigrate(): bool
    {
        return self::bool('MIKHMON_AUTO_MIGRATE', false);
    }

    public static function timezone(): string
    {
        return (string)self::get('MIKHMON_TIMEZONE', 'Asia/Jakarta');
    }
}
