<?php

declare(strict_types=1);

namespace App\Database;

/**
 * One-time upgrade from the legacy `data/` directory to the v5 layout:
 *
 *   data/mikhmon.db      -> database/mikhmon.db
 *   data/backups/*       -> storage/backups/
 *   data/logs/*          -> storage/logs/
 *   data/cache/*         -> storage/framework/cache/
 *   data/locks/*         -> storage/framework/locks/
 *
 * The source files are never deleted, so rolling back is simply keeping (or
 * restoring) `MIKHMON_DB_PATH=data/mikhmon.db`. Running the upgrade twice is
 * safe: existing targets are skipped unless --force is used.
 */
final class StorageUpgrade
{
    /** @var array<int,string> */
    private $steps = [];

    /** @var array<int,string> */
    private $skipped = [];

    /** @var array<int,string> */
    private $errors = [];

    /** @var string */
    private $root = '';

    /**
     * @return array{steps:array<int,string>,skipped:array<int,string>,errors:array<int,string>,dry_run:bool}
     */
    public function run(string $root, bool $dryRun = false, bool $force = false): array
    {
        $root = rtrim($root, '/');
        $this->root = $root;
        $this->steps = [];
        $this->skipped = [];
        $this->errors = [];

        $this->migrateDatabase($root, $dryRun, $force);
        $this->copyDirectory($root . '/data/backups', $root . '/storage/backups', $dryRun, $force);
        $this->copyDirectory($root . '/data/logs', $root . '/storage/logs', $dryRun, $force);
        $this->copyDirectory($root . '/data/cache', $root . '/storage/framework/cache', $dryRun, $force);
        $this->copyDirectory($root . '/data/locks', $root . '/storage/framework/locks', $dryRun, $force);

        return [
            'steps' => $this->steps,
            'skipped' => $this->skipped,
            'errors' => $this->errors,
            'dry_run' => $dryRun,
        ];
    }

    private function migrateDatabase(string $root, bool $dryRun, bool $force): void
    {
        $source = $root . '/data/mikhmon.db';
        $target = $root . '/database/mikhmon.db';
        if (!is_file($source)) {
            $this->skipped[] = 'no legacy database at data/mikhmon.db';
            return;
        }
        if (is_file($target) && !$force) {
            $this->skipped[] = 'database/mikhmon.db already exists (use --force to replace)';
            return;
        }
        if ($dryRun) {
            $this->steps[] = 'would copy data/mikhmon.db -> database/mikhmon.db (with backup)';
            return;
        }

        try {
            $this->ensureDirectory(dirname($target));
            $backupDir = $root . '/storage/backups';
            $this->ensureDirectory($backupDir);
            $backup = $backupDir . '/mikhmon-pre-upgrade-' . date('Ymd-His') . '.db';

            $sourcePdo = new \PDO('sqlite:' . $source);
            $sourcePdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $sourcePdo->exec('VACUUM INTO ' . $sourcePdo->quote($backup));
            $this->steps[] = 'backed up legacy database to storage/backups/' . basename($backup);

            if ($force && is_file($target)) {
                @unlink($target);
            }
            $sourcePdo->exec('VACUUM INTO ' . $sourcePdo->quote($target));
            $sourcePdo = null;

            $targetPdo = new \PDO('sqlite:' . $target);
            $targetPdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $integrity = (string)$targetPdo->query('PRAGMA integrity_check')->fetchColumn();
            $sales = 0;
            $table = $targetPdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='sales_records'")->fetchColumn();
            if ($table !== false && $table !== null) {
                $sales = (int)$targetPdo->query('SELECT COUNT(*) FROM sales_records')->fetchColumn();
            }
            $targetPdo = null;

            if ($integrity !== 'ok') {
                $this->errors[] = 'target database failed integrity check: ' . $integrity;
                return;
            }
            $this->steps[] = sprintf(
                'copied database to database/mikhmon.db (integrity ok, %d sales records)',
                $sales,
            );
        } catch (\Throwable $e) {
            $this->errors[] = 'database upgrade failed: ' . $e->getMessage();
        }
    }

    private function copyDirectory(string $source, string $target, bool $dryRun, bool $force): void
    {
        if (!is_dir($source)) {
            return;
        }
        $copied = 0;
        $skipped = 0;
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
        );
        foreach ($iterator as $file) {
            if (!$file instanceof \SplFileInfo || !$file->isFile()) {
                continue;
            }
            $relative = ltrim(substr($file->getPathname(), strlen($source)), '/');
            $destination = $target . '/' . $relative;
            if (is_file($destination) && !$force) {
                $skipped++;
                continue;
            }
            if ($dryRun) {
                $copied++;
                continue;
            }
            try {
                $this->ensureDirectory(dirname($destination));
                if (!@copy($file->getPathname(), $destination)) {
                    throw new \RuntimeException('copy failed');
                }
                $copied++;
            } catch (\Throwable $e) {
                $this->errors[] = 'copy failed for ' . $relative . ': ' . $e->getMessage();
            }
        }
        if ($copied === 0 && $skipped === 0) {
            return;
        }
        $label = str_replace($this->root(), '', $source) . ' -> ' . str_replace($this->root(), '', $target);
        if ($dryRun) {
            if ($copied > 0) {
                $this->steps[] = sprintf('would copy %d file(s) %s', $copied, $label);
            }
            return;
        }
        if ($copied > 0) {
            $this->steps[] = sprintf('copied %d file(s) %s', $copied, $label);
        }
        if ($skipped > 0) {
            $this->skipped[] = sprintf('%d file(s) already existed in %s', $skipped, $target);
        }
    }

    private function root(): string
    {
        return $this->root;
    }

    private function ensureDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }
}
