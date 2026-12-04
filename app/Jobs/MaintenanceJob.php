<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Database\Database;
use App\Database\DatabaseTools;
use App\Queue\JobInterface;
use App\Support\Config;
use App\Support\Log;

/**
 * SQLite integrity check + lightweight optimisation (safe to run while the
 * site is serving thanks to WAL and busy_timeout).
 */
final class MaintenanceJob implements JobInterface
{
    public function handle(): void
    {
        $db = new Database(Config::dbPath());
        $report = DatabaseTools::check($db);
        if ((string)($report['integrity'] ?? '') !== 'ok') {
            throw new \RuntimeException('SQLite integrity check failed: ' . (string)($report['integrity'] ?? 'unknown'));
        }
        $db->optimize();
        $db->checkpoint();
        Log::info('scheduled database maintenance completed', [
            'sales' => $report['sales'] ?? 0,
            'snapshot' => $report['snapshot'] ?? 0,
        ]);
    }

    public function queue(): string
    {
        return 'default';
    }

    public function tries(): int
    {
        return 1;
    }

    public function timeout(): int
    {
        return 300;
    }

    public function backoff(): int
    {
        return 60;
    }

    public function payload(): array
    {
        return [];
    }

    public static function fromPayload(array $payload): self
    {
        return new self();
    }
}
