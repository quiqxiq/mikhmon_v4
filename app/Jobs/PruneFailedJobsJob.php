<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Database\Database;
use App\Queue\JobInterface;
use App\Queue\Queue;
use App\Support\Config;
use App\Support\Log;

/**
 * Remove old failed_jobs rows so the SQLite database stays small.
 */
final class PruneFailedJobsJob implements JobInterface
{
    private int $days;

    public function __construct(int $days = 7)
    {
        $this->days = $days;
    }

    public function handle(): void
    {
        $queue = new Queue(new Database(Config::dbPath()));
        $deleted = $queue->pruneFailed($this->days);
        Log::info('pruned failed jobs', ['days' => $this->days, 'deleted' => $deleted]);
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
        return 120;
    }

    public function backoff(): int
    {
        return 60;
    }

    public function payload(): array
    {
        return ['days' => $this->days];
    }

    public static function fromPayload(array $payload): self
    {
        $days = (int)($payload['days'] ?? 7);
        return new self($days > 0 ? $days : 7);
    }
}
