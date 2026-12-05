<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Bridge between the legacy `lang/*.php` files and Blade views.
 *
 * The legacy files assign one global variable per phrase (for example
 * `$_please_login`). The Translator loads the same files in an isolated scope
 * so old pages keep working while new Blade views call `t('_please_login')`
 * (or `$t('please_login')`).
 */
final class Translator
{
    /** @var array<string,string> */
    private static $strings = [];

    /** @var bool */
    private static $loaded = false;

    public static function load(): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        $base = Config::baseDir();
        $loader = static function (string $base): array {
            $langid = 'id';
            if (is_file($base . '/bootstrap/legacy/lang.php')) {
                include $base . '/bootstrap/legacy/lang.php';
            }
            // Deterministic language override (tests/dev); production keeps the
            // language persisted by the settings switcher.
            $envLang = getenv('MIKHMON_LANG');
            if (is_string($envLang) && $envLang !== '') {
                $langid = $envLang;
            }
            $langFile = $base . '/resources/lang/' . (string)$langid . '.php';
            if (is_file($langFile)) {
                include $langFile;
            }
            return get_defined_vars();
        };

        try {
            $variables = $loader($base);
        } catch (\Throwable $e) {
            Log::warning('translator load failed: ' . $e->getMessage());
            return;
        }

        foreach ($variables as $key => $value) {
            if (is_string($value) && (strpos($key, '_') === 0 || $key === 'langid')) {
                self::$strings[$key] = $value;
            }
        }
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        self::load();
        if (array_key_exists($key, self::$strings)) {
            return self::$strings[$key];
        }
        $prefixed = '_' . ltrim($key, '_');
        if (array_key_exists($prefixed, self::$strings)) {
            return self::$strings[$prefixed];
        }
        return $default !== null ? $default : $key;
    }

    public static function has(string $key): bool
    {
        self::load();
        return array_key_exists($key, self::$strings) || array_key_exists('_' . ltrim($key, '_'), self::$strings);
    }

    /**
     * @return array<string,string>
     */
    public static function all(): array
    {
        self::load();
        return self::$strings;
    }
}
