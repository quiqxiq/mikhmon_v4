<?php

declare(strict_types=1);

/**
 * Structure gate: keeps the repository on the Phase 6 target layout.
 *
 * Enforced here (and by tests/Feature/StructureGateTest.php):
 *  - required target directories/files exist;
 *  - only `public/` exposes PHP entry points (no legacy page dirs at root);
 *  - `public/` entries are thin controller shims (index/admin shell excepted);
 *  - the legacy compatibility directories are an explicit, closed list;
 *  - unknown top-level directories or root PHP entry files fail the gate.
 *
 * Usage: php tools/check-structure.php
 */

if (!defined('MIKHMON_STRUCTURE_GATE')) {
    define('MIKHMON_STRUCTURE_GATE', true);
}

/**
 * @return array<int,string>
 */
function mikhmon_structure_errors(string $root): array
{
    $root = rtrim($root, '/');
    $errors = [];

    $requiredDirs = [
        'app',
        'app/Http/Controllers',
        'app/Services',
        'app/Repositories',
        'app/Queue',
        'app/Jobs',
        'app/Providers',
        'app/Support',
        'app/Database',
        'bootstrap',
        'bootstrap/legacy',
        'config',
        'database',
        'database/migrations',
        'docs',
        'public',
        'resources',
        'resources/views',
        'resources/views/layouts',
        'resources/lang',
        'resources/voucher',
        'routes',
        'storage',
        'storage/logs',
        'tests',
        'tests/Feature',
        'tests/Unit',
        'tools',
        'bin',
    ];
    foreach ($requiredDirs as $dir) {
        if (!is_dir($root . '/' . $dir)) {
            $errors[] = 'missing required directory: ' . $dir;
        }
    }

    $requiredFiles = [
        'bootstrap/app.php',
        'config/queue.php',
        'config/view.php',
        'bin/mikhmon',
        'public/index.php',
        'public/admin.php',
        'public/.htaccess',
        'public/css',
        'public/js',
        'public/img',
        'routes/web.php',
        'routes/admin.php',
        'resources/views/layouts/app.blade.php',
        'composer.json',
        'phpunit.xml',
    ];
    foreach ($requiredFiles as $file) {
        if (!file_exists($root . '/' . $file)) {
            $errors[] = 'missing required file: ' . $file;
        }
    }

    // Web entry points must live in public/ only.
    $forbiddenRootDirs = ['process', 'report', 'status', 'traffic', 'dashboard', 'hotspot', 'ppp', 'settings', 'system', 'dhcp', 'include', 'lib', 'lang', 'voucher'];
    foreach ($forbiddenRootDirs as $dir) {
        if (is_dir($root . '/' . $dir)) {
            $errors[] = 'legacy web directory must not exist at root: ' . $dir;
        }
    }
    foreach (glob($root . '/*.php') ?: [] as $rootPhp) {
        $errors[] = 'PHP entry point must live in public/: ' . basename($rootPhp);
    }

    // Closed list of top-level directories.
    $allowedTopDirs = [
        '.git',
        'app',
        'bin',
        'bootstrap',
        'bootstrap/legacy',
        'config',
        'data',
        'database',
        'docs',
        'public',
        'resources',
        'routes',
        'storage',
        'tests',
        'tools',
        'vendor',
    ];
    foreach (scandir($root) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        if ($entry !== '' && $entry[0] === '.') {
            continue;
        }
        if (is_dir($root . '/' . $entry) && !in_array($entry, $allowedTopDirs, true)) {
            $errors[] = 'unexpected top-level directory: ' . $entry;
        }
    }

    // public/ entries: thin shims, except the documented shell files.
    $shellAllowlist = ['index.php', 'admin.php'];
    $maxShellLines = 450;
    $maxShimLines = 100;
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root . '/public', FilesystemIterator::SKIP_DOTS),
    );
    foreach ($iterator as $file) {
        if (!$file instanceof SplFileInfo || !$file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root . '/public/')));
        $lines = count(file($file->getPathname()) ?: []);
        if (in_array($relative, $shellAllowlist, true)) {
            if ($lines > $maxShellLines) {
                $errors[] = sprintf('public/%s shell is %d lines (max %d)', $relative, $lines, $maxShellLines);
            }
            continue;
        }
        if ($lines > $maxShimLines) {
            $errors[] = sprintf('public/%s is %d lines; entries must stay thin shims (max %d)', $relative, $lines, $maxShimLines);
            continue;
        }
        if ($lines > 20) {
            $contents = (string)file_get_contents($file->getPathname());
            if (strpos($contents, 'App\\') === false && strpos($contents, 'App\\\\') === false) {
                $errors[] = 'public/' . $relative . ' is neither a redirect stub nor a controller shim';
            }
        }
    }

    return $errors;
}

/**
 * CLI entry point.
 *
 * @param array<int,string> $argv
 */
function mikhmon_structure_main(array $argv): int
{
    $root = dirname(__DIR__);
    $errors = mikhmon_structure_errors($root);
    if ($errors === []) {
        echo "Structure gate: OK (target layout, public-only entries, thin shims).\n";
        return 0;
    }
    echo "Structure gate: FAILED\n";
    foreach ($errors as $error) {
        echo '  - ' . $error . "\n";
    }
    return 1;
}

if (PHP_SAPI === 'cli' && !defined('MIKHMON_STRUCTURE_GATE_TEST')) {
    exit(mikhmon_structure_main($_SERVER['argv'] ?? []));
}
