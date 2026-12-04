<?php

declare(strict_types=1);

namespace Tests\Unit\Fixtures;

use App\Queue\JobInterface;

/**
 * Test double: records every payload it handles.
 */
final class RecordingJob implements JobInterface
{
    /** @var array<int,string> */
    public static array $handled = [];

    private string $token;

    public function __construct(string $token)
    {
        $this->token = $token;
    }

    public function handle(): void
    {
        self::$handled[] = $this->token;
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
        return ['token' => $this->token];
    }

    public static function fromPayload(array $payload): self
    {
        return new self((string)($payload['token'] ?? ''));
    }
}
