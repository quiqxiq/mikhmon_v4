<?php

declare(strict_types=1);

namespace App\Queue;

use App\Support\Config;
use App\Support\ConfigFile;

/**
 * Queue worker.
 *
 * One worker process at a time is enforced with a lock file
 * (storage/framework/locks/queue.lock), which also makes the cron-driven mode
 * safe on shared hosting.
 */
final class Worker
{
    private Queue $queue;

    /** @var callable(string,array<string,mixed>):void */
    private $logger;

    /** @var resource|null */
    private $lockHandle;

    public function __construct(Queue $queue, ?callable $logger = null)
    {
        $this->queue = $queue;
        $this->logger = $logger ?? static function (string $message, array $context = []): void {
            // Silent by default; commands pass a logger.
        };
    }

    /**
     * @param array{queues?:string,once?:bool,stop_when_empty?:bool,max_time?:int,memory?:int,sleep?:int,worker?:string} $options
     * @return array{processed:int,failed:int,locked:bool,stopped:string}
     */
    public function work(array $options = []): array
    {
        $queuesOption = $options['queues'] ?? ConfigFile::get('queue', 'queues', ['default']);
        $queues = $this->parseQueues($queuesOption);
        $once = !empty($options['once']);
        $stopWhenEmpty = !empty($options['stop_when_empty']);
        $maxTime = max(0, (int)($options['max_time'] ?? 0));
        $memoryLimit = max(0, (int)($options['memory'] ?? (int)ConfigFile::get('queue', 'memory', 256)));
        $sleep = max(1, (int)($options['sleep'] ?? (int)ConfigFile::get('queue', 'sleep', 1)));
        $workerId = (string)($options['worker'] ?? (gethostname() ?: 'worker') . '-' . getmypid());

        $stats = ['processed' => 0, 'failed' => 0, 'locked' => false, 'stopped' => 'empty'];
        if (!$this->acquireLock()) {
            $stats['stopped'] = 'locked';
            $stats['locked'] = true;
            return $stats;
        }

        $started = time();
        try {
            while (true) {
                if ($maxTime > 0 && (time() - $started) >= $maxTime) {
                    $stats['stopped'] = 'time';
                    break;
                }
                if ($memoryLimit > 0 && (memory_get_usage(true) / 1048576) > $memoryLimit) {
                    $stats['stopped'] = 'memory';
                    break;
                }

                $row = $this->queue->reserve($queues, $workerId);
                if ($row === null) {
                    if ($once || $stopWhenEmpty) {
                        $stats['stopped'] = 'empty';
                        break;
                    }
                    sleep($sleep);
                    continue;
                }

                if ($this->runJob($row)) {
                    $stats['processed']++;
                } else {
                    $stats['failed']++;
                }
                if ($once) {
                    $stats['stopped'] = 'once';
                    break;
                }
            }
        } finally {
            $this->releaseLock();
        }

        return $stats;
    }

    /**
     * @param array<string,mixed> $row
     */
    private function runJob(array $row): bool
    {
        $class = (string)($row['job'] ?? '');
        $this->log('reserved job #' . (string)($row['id'] ?? '?') . ' ' . $class);
        if (!class_exists($class) || !is_subclass_of($class, JobInterface::class)) {
            $this->queue->fail($row, 'Job class is not queueable: ' . $class);
            $this->log('failed job #' . (string)$row['id'] . ': unsupported class ' . $class);
            return false;
        }

        $payload = json_decode((string)($row['payload'] ?? '{}'), true);
        if (!is_array($payload)) {
            $payload = [];
        }

        try {
            /** @var JobInterface $job */
            $job = $class::fromPayload($payload);
            $previousLimit = (int)ini_get('max_execution_time');
            @set_time_limit(max(1, $job->timeout()));
            try {
                $job->handle();
            } finally {
                @set_time_limit($previousLimit);
            }
            $this->queue->delete((int)$row['id']);
            $this->log('processed job #' . (string)$row['id'] . ' ' . $class);
            return true;
        } catch (\Throwable $e) {
            $maxAttempts = max(1, (int)($row['max_attempts'] ?? $this->queue->defaultMaxAttempts()));
            $attempts = (int)($row['attempts'] ?? 1);
            if ($attempts >= $maxAttempts) {
                $this->queue->fail($row, get_class($e) . ': ' . $e->getMessage());
                $this->log('failed job #' . (string)$row['id'] . ' after ' . $attempts . ' attempt(s): ' . $e->getMessage());
                return false;
            }
            $delay = max(1, $job->backoff()) * $attempts;
            $this->queue->release((int)$row['id'], $delay);
            $this->log('released job #' . (string)$row['id'] . ' for retry in ' . $delay . 's: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * @param array<int,string>|string $value
     * @return array<int,string>
     */
    private function parseQueues($value): array
    {
        if (is_array($value)) {
            $queues = $value;
        } else {
            $queues = explode(',', (string)$value);
        }
        $queues = array_values(array_filter(array_map('trim', $queues), static function (string $queue): bool {
            return $queue !== '';
        }));
        return $queues === [] ? ['default'] : $queues;
    }

    private function acquireLock(): bool
    {
        $handle = @fopen(Config::lockDir() . '/queue.lock', 'c');
        if ($handle === false) {
            $this->log('queue lock could not be opened; continuing without lock');
            return true;
        }
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return false;
        }
        $this->lockHandle = $handle;
        return true;
    }

    private function releaseLock(): void
    {
        if (is_resource($this->lockHandle)) {
            flock($this->lockHandle, LOCK_UN);
            fclose($this->lockHandle);
        }
        $this->lockHandle = null;
    }

    /**
     * @param array<string,mixed> $context
     */
    private function log(string $message, array $context = []): void
    {
        ($this->logger)($message, $context);
    }
}
