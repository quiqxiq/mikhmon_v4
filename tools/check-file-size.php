#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * File-size gate for the refactored application.
 *
 * The goal is to keep the codebase readable: no single application file may
 * grow into a thousand-line monolith. Target directories have hard limits.
 * Legacy directories are still in the repository during the migration and are
 * reported as a "backlog" that shrinks phase by phase (Phase 5 removes them).
 *
 * Usage:
 *   php tools/check-file-size.php            # fail when a target file exceeds its limit
 *   php tools/check-file-size.php --report   # print the largest files and the backlog
 *
 * The checker is also used by tests/FileSizeGateTest.php so the gate is part
 * of the normal PHPUnit run.
 */

if (!defined('MIKHMON_FILE_SIZE_TOOL')) {
    define('MIKHMON_FILE_SIZE_TOOL', true);
}

/**
 * Directories that never contain application source we want to measure.
 */
const MIKHMON_FILE_SIZE_SKIP = [
    '.git/',
    'vendor/',
    'data/',
    'storage/',
    'node_modules/',
    'docs/',
    'tests/tmp/',
];

/**
 * Hard limits for the new architecture (checked from the most specific prefix
 * to the least specific one). A file matches the first prefix that it starts
 * with.
 *
 * @return array<string,int>
 */
function mikhmon_file_size_limits(): array
{
    return [
        'app/Http/Controllers/' => 300,
        'app/Http/Requests/' => 150,
        'app/Http/Middleware/' => 150,
        'app/Http/Responses/' => 120,
        'app/Http/Routing/' => 250,
        'app/Http/' => 200,
        'app/Queue/' => 300,
        'app/Jobs/' => 200,
        'app/Models/' => 200,
        'app/Repositories/' => 400,
        'app/Services/' => 400,
        'app/Console/Commands/' => 250,
        'app/Providers/' => 150,
        'app/' => 400,
        'bootstrap/' => 300,
        'config/' => 200,
        'routes/' => 200,
        'resources/views/' => 250,
        'database/migrations/' => 400,
        'tests/' => 600,
        'tools/' => 360,
        'bin/' => 200,
    ];
}

/**
 * Files that are third-party or generated and therefore exempt from the gate.
 *
 * @return array<int,string>
 */
function mikhmon_file_size_allowlist(): array
{
    return [
        'lib/routeros_api.class.php', // upstream RouterOS API client, kept as-is

        // Transitional: moved from src/ in Phase 1, split in Phase 4/5.
        'app/Services/Sync/SalesSyncService.php',
        'app/Repositories/SalesRepository.php',
        'app/Repositories/RouterRecordRepository.php',
        'app/Database/Migrator.php',
        'routes/web.php',
    ];
}

/**
 * Legacy paths that are migrated away during Phase 5. They are measured for
 * reporting but do not fail the build yet.
 *
 * @return array<int,string>
 */
function mikhmon_file_size_legacy_prefixes(): array
{
    return [
        'hotspot/',
        'ppp/',
        'process/',
        'report/',
        'dashboard/',
        'settings/',
        'system/',
        'traffic/',
        'dhcp/',
        'voucher/',
        'status/',
        'include/',
        'lib/',
        'lang/',
        'migrations/',
        'src/',
        'css/',
        'js/',
        'img/',
    ];
}

/**
 * @return array<int,string>
 */
function mikhmon_file_size_legacy_root_files(): array
{
    return ['index.php', 'admin.php'];
}

/**
 * Count lines without loading the whole file into memory.
 */
function mikhmon_file_size_line_count(string $path): int
{
    $handle = @fopen($path, 'rb');
    if ($handle === false) {
        return 0;
    }
    $lines = 0;
    while (fgets($handle) !== false) {
        $lines++;
    }
    fclose($handle);
    return $lines;
}

/**
 * Classify a repository-relative path.
 *
 * @return array{limit:?int,scope:string}
 */
function mikhmon_file_size_classify(string $relativePath): array
{
    foreach (mikhmon_file_size_allowlist() as $allowed) {
        if ($relativePath === $allowed) {
            return ['limit' => null, 'scope' => 'allowlist'];
        }
    }

    foreach (mikhmon_file_size_legacy_prefixes() as $prefix) {
        if (strpos($relativePath, $prefix) === 0) {
            return ['limit' => 400, 'scope' => 'legacy'];
        }
    }

    if (in_array($relativePath, mikhmon_file_size_legacy_root_files(), true)) {
        return ['limit' => 400, 'scope' => 'legacy'];
    }

    foreach (mikhmon_file_size_limits() as $prefix => $limit) {
        if (strpos($relativePath, $prefix) === 0) {
            return ['limit' => $limit, 'scope' => 'target'];
        }
    }

    return ['limit' => null, 'scope' => 'skip'];
}

/**
 * Collect line counts for every PHP/Blade file below $root.
 *
 * @return array<string,int>
 */
function mikhmon_file_size_collect(string $root): array
{
    $root = rtrim($root, '/');
    $files = [];
    if (!is_dir($root)) {
        return $files;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
    );

    foreach ($iterator as $file) {
        if (!$file instanceof SplFileInfo || !$file->isFile()) {
            continue;
        }
        $absolute = $file->getPathname();
        $relative = ltrim(substr($absolute, strlen($root)), '/');
        foreach (MIKHMON_FILE_SIZE_SKIP as $skip) {
            if (strpos($relative, $skip) === 0) {
                continue 2;
            }
        }
        if (preg_match('/\.(php|blade\.php)$/', $relative) !== 1) {
            continue;
        }
        $files[$relative] = mikhmon_file_size_line_count($absolute);
    }

    ksort($files);
    return $files;
}

/**
 * Return violations for the hard gate (target scope only).
 *
 * @return array<int,array{file:string,lines:int,limit:int}>
 */
function mikhmon_file_size_violations(string $root): array
{
    $violations = [];
    foreach (mikhmon_file_size_collect($root) as $relative => $lines) {
        $class = mikhmon_file_size_classify($relative);
        if ($class['scope'] !== 'target' || $class['limit'] === null) {
            continue;
        }
        if ($lines > $class['limit']) {
            $violations[] = [
                'file' => $relative,
                'lines' => $lines,
                'limit' => $class['limit'],
            ];
        }
    }
    return $violations;
}

/**
 * Return the legacy backlog: files that are still over the readability target
 * and must lose lines in Phase 5.
 *
 * @return array<int,array{file:string,lines:int,limit:int}>
 */
function mikhmon_file_size_backlog(string $root): array
{
    $backlog = [];
    foreach (mikhmon_file_size_collect($root) as $relative => $lines) {
        $class = mikhmon_file_size_classify($relative);
        if ($class['scope'] !== 'legacy' || $class['limit'] === null) {
            continue;
        }
        if ($lines > $class['limit']) {
            $backlog[] = [
                'file' => $relative,
                'lines' => $lines,
                'limit' => $class['limit'],
            ];
        }
    }
    usort($backlog, static function (array $a, array $b): int {
        return $b['lines'] <=> $a['lines'];
    });
    return $backlog;
}

/**
 * CLI entry point.
 *
 * @param array<int,string> $argv
 */
function mikhmon_file_size_main(array $argv): int
{
    $root = dirname(__DIR__);
    $report = in_array('--report', $argv, true);
    $files = mikhmon_file_size_collect($root);
    $violations = mikhmon_file_size_violations($root);
    $backlog = mikhmon_file_size_backlog($root);

    if ($report) {
        arsort($files);
        echo "Largest PHP/Blade files (all scopes)\n";
        echo str_repeat('-', 68) . "\n";
        $count = 0;
        foreach ($files as $relative => $lines) {
            $class = mikhmon_file_size_classify($relative);
            printf("%6d  %-10s %s\n", $lines, $class['scope'], $relative);
            if (++$count >= 30) {
                break;
            }
        }
        echo "\n";
        printf("Scanned %d files. Legacy files over 400 lines: %d.\n", count($files), count($backlog));
        echo "Phase 5 backlog (top 15):\n";
        foreach (array_slice($backlog, 0, 15) as $item) {
            printf("  %5d  %s\n", $item['lines'], $item['file']);
        }
        echo "\nTarget violations: " . count($violations) . "\n";
        return $violations === [] ? 0 : 1;
    }

    if ($violations === []) {
        echo 'File-size gate: OK (' . count($files) . " files scanned, target limits respected).\n";
        if ($backlog !== []) {
            echo 'Legacy backlog: ' . count($backlog) . ' file(s) over 400 lines (removed in Phase 5). ';
            echo "Run with --report for details.\n";
        }
        return 0;
    }

    echo "File-size gate: FAILED\n";
    foreach ($violations as $violation) {
        printf(
            "  %s: %d lines (limit %d)\n",
            $violation['file'],
            $violation['lines'],
            $violation['limit'],
        );
    }
    echo "\nSplit the file into smaller classes/partials before merging.\n";
    return 1;
}

if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    exit(mikhmon_file_size_main($_SERVER['argv'] ?? []));
}
