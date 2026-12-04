<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Database\Database;
use App\Queue\JobInterface;
use App\Services\Sync\SalesSyncService;
use App\Support\Config;

/**
 * Run a queued sales sync (sales_sync_runs row created by
 * SalesSyncService::start()).
 */
final class SyncSalesJob implements JobInterface
{
    private int $runId;

    public function __construct(int $runId)
    {
        $this->runId = $runId;
    }

    public function handle(): void
    {
        if ($this->runId <= 0) {
            throw new \InvalidArgumentException('SyncSalesJob requires a run_id');
        }
        $service = new SalesSyncService(new Database(Config::dbPath()));
        $service->runWorker($this->runId);
    }

    public function queue(): string
    {
        return 'sync';
    }

    public function tries(): int
    {
        return 2;
    }

    public function timeout(): int
    {
        return 1800;
    }

    public function backoff(): int
    {
        return 30;
    }

    public function payload(): array
    {
        return ['run_id' => $this->runId];
    }

    public static function fromPayload(array $payload): self
    {
        return new self((int)($payload['run_id'] ?? 0));
    }
}
