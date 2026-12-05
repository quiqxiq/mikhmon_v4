<?php

declare(strict_types=1);

/*
 * Composer/bootstrap for the new sales core.
 * Legacy pages may still include their own files; this bootstrap is used by
 * the report pages, sync endpoint and CLI.
 */

$mikhmon_base = dirname(__DIR__);
$mikhmon_autoload = $mikhmon_base . '/vendor/autoload.php';
if (!is_file($mikhmon_autoload)) {
    throw new RuntimeException('Dependencies are not installed. Run: composer install');
}
require_once $mikhmon_autoload;

if (PHP_SAPI !== 'cli') {
    @ini_set('display_errors', '0');
    @ini_set('log_errors', '1');
}
\App\Support\Config::load($mikhmon_base);
require_once $mikhmon_base . '/bootstrap/legacy/webhook.php';
\App\Support\Log::init();
@date_default_timezone_set(\App\Support\Config::timezone());
\App\Providers\ViewServiceProvider::boot();

if (!function_exists('mikhmon_database')) {
    function mikhmon_database(): \App\Database\Database
    {
        static $db = null;
        if ($db === null) {
            $db = new \App\Database\Database(\App\Support\Config::dbPath());
        }
        return $db;
    }
}

if (!function_exists('mikhmon_require_schema')) {
    /**
     * Fail with a clear message instead of showing an empty report when the
     * baseline migration has not been applied yet.
     */
    function mikhmon_require_schema(): void
    {
        $db = mikhmon_database();
        $migrator = new \App\Database\Migrator($db);
        if (!$migrator->isCurrent()) {
            throw new RuntimeException('Database schema is not migrated. Run: bin/mikhmon db:migrate --backup');
        }
    }
}

if (!function_exists('view')) {
    /**
     * Render a Blade view.
     *
     * @param array<string,mixed> $data
     */
    function view(string $view, array $data = []): \Illuminate\View\View
    {
        return \App\Providers\ViewServiceProvider::factory()->make($view, $data);
    }
}

if (!function_exists('t')) {
    /**
     * Translate a legacy language key (for example `t('_please_login')`).
     */
    function t(string $key, string $default = ''): string
    {
        $value = \App\Support\Translator::get($key, $default);
        return is_string($value) ? $value : (string)$value;
    }
}

require_once __DIR__ . '/compat.php';

if (isset($_GET['session']) && class_exists('\\App\\Support\\ResultCache')) {
    $mikhmon_mutation_keys = [
        'remove-hotspot-user', 'remove-hotspot-users', 'remove-hotspot-user-by-comment',
        'remove-hotspot-user-expired', 'remove-host', 'remove-cookie', 'remove-ip-binding',
        'remove-user-active', 'remove-user-profile', 'reset-hotspot-user',
        'enable-hotspot-user', 'disable-hotspot-user', 'remove-pactive', 'remove-pprofile',
        'remove-pppsecret', 'enable-pppsecret', 'disable-pppsecret',
        'remove-scheduler', 'enable-scheduler', 'disable-scheduler',
    ];
    $mikhmon_is_mutation = (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST');
    if (!$mikhmon_is_mutation) {
        foreach ($mikhmon_mutation_keys as $mikhmon_mutation_key) {
            if (isset($_GET[$mikhmon_mutation_key])) {
                $mikhmon_is_mutation = true;
                break;
            }
        }
    }
    if ($mikhmon_is_mutation) {
        \App\Support\ResultCache::flushSession((string)$_GET['session']);
    }
}
