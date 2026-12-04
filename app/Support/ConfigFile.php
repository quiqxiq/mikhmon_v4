<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Minimal reader for the PHP array files in config/ (dot-notation, cached).
 */
final class ConfigFile
{
    /** @var array<string,array<string,mixed>> */
    private static $cache = [];

    /**
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $file, string $key, $default = null)
    {
        $values = self::all($file);
        $segments = explode('.', $key);
        foreach ($segments as $segment) {
            if (!is_array($values) || !array_key_exists($segment, $values)) {
                return $default;
            }
            $values = $values[$segment];
        }
        return $values;
    }

    /**
     * @return array<string,mixed>
     */
    public static function all(string $file): array
    {
        $file = preg_replace('/[^A-Za-z0-9_.-]/', '', $file);
        if ($file === null || $file === '') {
            return [];
        }
        if (array_key_exists($file, self::$cache)) {
            return self::$cache[$file];
        }
        $path = Config::baseDir() . '/config/' . $file . '.php';
        if (!is_file($path)) {
            self::$cache[$file] = [];
            return [];
        }
        $values = require $path;
        self::$cache[$file] = is_array($values) ? $values : [];
        return self::$cache[$file];
    }

    public static function flush(): void
    {
        self::$cache = [];
    }
}
