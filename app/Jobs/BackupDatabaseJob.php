<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Database\Database;
use App\Database\DatabaseTools;
use App\Queue\JobInterface;
use App\Support\Config;
use App\Support\Log;

/**
 * Create a verified SQLite backup in storage/backups.
 */
final class BackupDatabaseJob implements JobInterface
{
    public function handle(): void
    {
        $db = new Database(Config::dbPath());
        $path = DatabaseTools::backup($db);
        Log::info('scheduled database backup created', ['path' => $path]);
    }

    public function queue(): string
    {
        return 'default';
    }

    public function tries(): int
    {
        return 2;
    }

    public function timeout(): int
    {
        return 600;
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
