<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Support\Config;

/**
 * Theme/language switcher pages (settings/settheme.php, settings/setlang.php).
 *
 * Both legacy pages write one small config file, store the choice in the
 * session and print a standalone "loading" document with a redirect script.
 */
final class PreferencesService
{
    /** @var array<string,string> theme => theme-color (legacy order/value pair) */
    private const THEMES = [
        'dark' => '#3a4149',
        'light' => '#008BC9',
        'blue' => '#008BC9',
        'green' => '#4dbd74',
        'pink' => '#e83e8c',
    ];

    /**
     * Handle a `?set-theme=` request. Empty array means "not a switch request".
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function theme(array $ctx): array
    {
        $theme = $this->query($ctx, 'set-theme');
        if ($theme === '') {
            return [];
        }

        $themeColor = self::THEMES[$theme] ?? '#3a4149';
        if (array_key_exists($theme, self::THEMES)) {
            $path = Config::baseDir() . '/bootstrap/legacy/theme.php';
            @file_put_contents($path, '<?php $theme="' . $theme . '"; $themecolor="' . $themeColor . '";?>');
            $this->invalidate($path);
            $_SESSION['theme'] = $theme;
            $_SESSION['themecolor'] = $themeColor;
            $message = 'Load ' . $theme . ' theme...';
        } else {
            $message = $theme . ' theme not found...';
        }

        return $this->renderData($ctx, $message, $this->baseUrl($ctx, '&set-theme'), $theme, $themeColor);
    }

    /**
     * Handle a `?setlang=` request. Empty array means "not a switch request".
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function lang(array $ctx): array
    {
        $lang = $this->query($ctx, 'setlang');
        if ($lang === '') {
            return [];
        }

        $languages = $this->isocodelang($ctx);
        if (!empty($languages[$lang])) {
            $path = Config::baseDir() . '/bootstrap/legacy/lang.php';
            @file_put_contents($path, '<?php $langid="' . $lang . '";?>');
            $this->invalidate($path);
            $_SESSION['lang'] = $lang;
            $message = 'Load ' . $lang . ' lang...';
        } else {
            $message = $lang . ' lang not found...';
        }

        return $this->renderData(
            $ctx,
            $message,
            $this->baseUrl($ctx, '&setlang'),
            $this->text($ctx, 'theme'),
            $this->text($ctx, 'themecolor'),
        );
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    private function renderData(array $ctx, string $message, string $redirectUrl, string $theme, string $themeColor): array
    {
        return [
            'message' => $message,
            'redirect_url' => $redirectUrl,
            'redirect_json' => (string)json_encode($redirectUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES),
            'theme' => $theme !== '' ? $theme : 'dark',
            'themecolor' => $themeColor !== '' ? $themeColor : '#3a4149',
            'hotspotname' => $this->text($ctx, 'hotspotname'),
        ];
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function query(array $ctx, string $key): string
    {
        $query = isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : [];
        if (isset($query[$key]) && is_scalar($query[$key])) {
            return (string)$query[$key];
        }
        if (isset($_GET[$key]) && is_scalar($_GET[$key])) {
            return (string)$_GET[$key];
        }

        return '';
    }

    /**
     * Drop the `&set-theme`/`&setlang` suffix from the current request URL.
     *
     * @param array<string,mixed> $ctx
     */
    private function baseUrl(array $ctx, string $needle): string
    {
        $url = $this->text($ctx, 'url');
        if ($url === '' && isset($_SERVER['REQUEST_URI']) && is_scalar($_SERVER['REQUEST_URI'])) {
            $url = (string)$_SERVER['REQUEST_URI'];
        }
        $parts = explode($needle, $url);

        return (string)$parts[0];
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    private function isocodelang(array $ctx): array
    {
        if (isset($ctx['isocodelang']) && is_array($ctx['isocodelang'])) {
            return $ctx['isocodelang'];
        }
        $file = Config::baseDir() . '/resources/lang/isocodelang.php';
        $isocodelang = [];
        if (is_file($file)) {
            include $file;
        }

        return $isocodelang;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function text(array $ctx, string $key): string
    {
        return isset($ctx[$key]) && is_scalar($ctx[$key]) ? (string)$ctx[$key] : '';
    }

    private function invalidate(string $path): void
    {
        if (function_exists('mikhmon_cache_invalidate')) {
            mikhmon_cache_invalidate($path);
        }
    }
}
