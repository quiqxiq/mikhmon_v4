<?php

declare(strict_types=1);

namespace Tests\Unit\Fixtures;

use App\Queue\JobInterface;

/**
 * Test double: always throws so the worker moves it to failed_jobs.
 */
final class FailingJob implements JobInterface
{
    /** @var int */
    public static $attempts = 0;

    public function handle(): void
    {
        self::$attempts++;
        throw new \RuntimeException('boom');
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
        return 10;
    }

    public function backoff(): int
    {
        return 1;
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
