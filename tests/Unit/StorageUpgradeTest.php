<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\StorageUpgrade;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Covers the one-time legacy data/ -> database/ + storage/ migration.
 */
final class StorageUpgradeTest extends TestCase
{
    private string $root = '';

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/mikhmon-storage-upgrade-' . bin2hex(random_bytes(6));
        mkdir($this->root, 0775, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->root);
    }

    public function testUpgradesLegacyDatabaseAndRuntimeDirectories(): void
    {
        $this->createLegacyFiles();

        $service = new StorageUpgrade();
        $result = $service->run($this->root);

        $this->assertSame([], $result['errors']);
        $this->assertNotSame([], $result['steps']);

        $target = $this->root . '/database/mikhmon.db';
        $this->assertFileExists($target);

        $pdo = new PDO('sqlite:' . $target);
        $this->assertSame('ok', (string)$pdo->query('PRAGMA integrity_check')->fetchColumn());
        $this->assertSame(2, (int)$pdo->query('SELECT COUNT(*) FROM sales_records')->fetchColumn());
        $pdo = null;

        $backups = glob($this->root . '/storage/backups/mikhmon-pre-upgrade-*.db');
        $this->assertNotFalse($backups);
        $this->assertNotEmpty($backups);
        $this->assertFileExists($backups[0]);

        $this->assertFileExists($this->root . '/storage/framework/cache/live-compare.json');
        $this->assertFileExists($this->root . '/storage/logs/sync.log');
        $this->assertFileExists($this->root . '/storage/backups/old-backup.db');
        $this->assertFileExists($this->root . '/storage/framework/locks/sync.lock');
    }

    public function testDryRunDoesNotWriteAnything(): void
    {
        $this->createLegacyFiles();

        $service = new StorageUpgrade();
        $result = $service->run($this->root, true);

        $this->assertSame([], $result['errors']);
        $this->assertTrue($result['dry_run']);
        $this->assertFileDoesNotExist($this->root . '/database/mikhmon.db');
        $this->assertDirectoryDoesNotExist($this->root . '/storage/backups');
    }

    public function testSecondRunIsIdempotent(): void
    {
        $this->createLegacyFiles();

        $service = new StorageUpgrade();
        $first = $service->run($this->root);
        $this->assertSame([], $first['errors']);

        $second = $service->run($this->root);
        $this->assertSame([], $second['errors']);
        $this->assertSame([], $second['steps']);
        $this->assertNotSame([], $second['skipped']);
    }

    private function createLegacyFiles(): void
    {
        mkdir($this->root . '/data/cache', 0775, true);
        mkdir($this->root . '/data/logs', 0775, true);
        mkdir($this->root . '/data/backups', 0775, true);
        mkdir($this->root . '/data/locks', 0775, true);

        $pdo = new PDO('sqlite:' . $this->root . '/data/mikhmon.db');
        $pdo->exec('CREATE TABLE sales_records (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)');
        $pdo->exec("INSERT INTO sales_records (name) VALUES ('voucher-1')");
        $pdo->exec("INSERT INTO sales_records (name) VALUES ('voucher-2')");
        $pdo = null;

        file_put_contents($this->root . '/data/cache/live-compare.json', '{}');
        file_put_contents($this->root . '/data/logs/sync.log', 'log');
        file_put_contents($this->root . '/data/backups/old-backup.db', 'backup');
        file_put_contents($this->root . '/data/locks/sync.lock', 'lock');
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($directory);
    }
}
