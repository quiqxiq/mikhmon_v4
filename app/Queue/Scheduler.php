<?php

declare(strict_types=1);

namespace App\Queue;

use App\Jobs\BackupDatabaseJob;
use App\Jobs\MaintenanceJob;
use App\Jobs\PruneFailedJobsJob;
use App\Support\Config;

/**
 * Tiny cron scheduler.
 *
 * `bin/mikhmon cron:run` (one cPanel cron line per minute) calls runDue() and
 * then drains the queue. Last-run dates are stored in
 * storage/framework/schedule.json so a missed minute does not double-run a
 * daily task.
 */
final class Scheduler
{
    private Queue $queue;

    public function __construct(Queue $queue)
    {
        $this->queue = $queue;
    }

    /**
     * @return array<int,string> names of dispatched scheduled jobs
     */
    public function runDue(?int $now = null): array
    {
        $now = $now ?? time();
        $stateFile = Config::storageDir() . '/framework/schedule.json';
        $lock = @fopen(Config::lockDir() . '/schedule.lock', 'c');
        if ($lock === false) {
            return [];
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return [];
        }

        try {
            $state = $this->readState($stateFile);
            $today = date('Y-m-d', $now);
            $timeNow = date('H:i', $now);
            $weekday = (int)date('w', $now);
            $dispatched = [];

            foreach ($this->entries() as $name => $entry) {
                if ((string)($state[$name]['date'] ?? '') === $today) {
                    continue;
                }
                if ($timeNow < (string)$entry['at']) {
                    continue;
                }
                if (($entry['type'] ?? 'daily') === 'weekly' && $weekday !== (int)$entry['day']) {
                    continue;
                }
                $class = (string)$entry['job'];
                /** @var JobInterface $job */
                $job = $class::fromPayload((array)($entry['payload'] ?? []));
                $this->queue->push($job);
                $state[$name] = ['date' => $today, 'ts' => $now];
                $dispatched[] = $name;
            }

            if ($dispatched !== []) {
                $this->writeState($stateFile, $state);
            }
            return $dispatched;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private function entries(): array
    {
        return [
            'maintenance' => [
                'type' => 'daily',
                'at' => '02:00',
                'job' => MaintenanceJob::class,
                'payload' => [],
            ],
            'backup' => [
                'type' => 'weekly',
                'day' => 0, // Sunday
                'at' => '03:00',
                'job' => BackupDatabaseJob::class,
                'payload' => [],
            ],
            'queue-prune' => [
                'type' => 'daily',
                'at' => '04:00',
                'job' => PruneFailedJobsJob::class,
                'payload' => ['days' => 7],
            ],
        ];
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    private function readState(string $file): array
    {
        if (!is_file($file)) {
            return [];
        }
        $data = json_decode((string)@file_get_contents($file), true);
        return is_array($data) ? $data : [];
    }

    /**
     * @param array<string,array<string,mixed>> $state
     */
    private function writeState(string $file, array $state): void
    {
        $directory = dirname($file);
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }
        $json = json_encode($state, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (is_string($json)) {
            @file_put_contents($file, $json . PHP_EOL, LOCK_EX);
        }
    }
}
