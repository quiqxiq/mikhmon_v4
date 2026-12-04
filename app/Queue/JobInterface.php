<?php

declare(strict_types=1);

namespace App\Queue;

/**
 * Contract for queueable work.
 *
 * Jobs are plain classes with a JSON-serializable payload; the worker builds
 * them back with fromPayload(). Only application classes implementing this
 * interface are ever instantiated by the worker.
 */
interface JobInterface
{
    /**
     * Execute the job. Throw an exception to retry (until tries() is reached).
     */
    public function handle(): void;

    /**
     * Queue name (see config/queue.php: sync, default).
     */
    public function queue(): string;

    /**
     * Maximum attempts before the job is moved to failed_jobs.
     */
    public function tries(): int;

    /**
     * Wall-clock limit in seconds for a single attempt.
     */
    public function timeout(): int;

    /**
     * Delay in seconds before a retry (multiplied by the attempt number).
     */
    public function backoff(): int;

    /**
     * @return array<string,mixed>
     */
    public function payload(): array;

    /**
     * @param array<string,mixed> $payload
     */
    public static function fromPayload(array $payload): self;
}
