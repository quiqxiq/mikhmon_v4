<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Router\RouterClientInterface;
use App\Services\Sync\ScanResult;
use RouterosAPI;

/**
 * Fakes for Tests\Feature\ProcessEndpointsTest: a RouterosAPI that answers
 * comm() from a canned response map and a RouterClientInterface that streams
 * canned rows without touching a router.
 */
final class ProcessFakeRouterosApi extends RouterosAPI
{
    /** @var array<string,array<int,array<string,string>>> */
    public $responses;

    /** @var array<int,array<int,string>> */
    public $calls = [];

    /**
     * @param array<string,array<int,array<string,string>>> $responses
     */
    public function __construct(array $responses)
    {
        $this->connected = true;
        $this->responses = $responses;
    }

    /**
     * @param string $com
     * @param array<string,mixed> $arr
     * @return array<int,array<string,mixed>>
     */
    public function comm($com, $arr = [])
    {
        $this->calls[] = [$com, $arr];

        return isset($this->responses[$com]) ? $this->responses[$com] : [];
    }

    public function write($command, $param2 = true)
    {
        $this->calls[] = ['write', $command];

        return true;
    }

    public function read($parse = true)
    {
        return [];
    }
}

final class ProcessFakeRouterClient implements RouterClientInterface
{
    /** @var array<int,array<string,mixed>> */
    public $rows;

    /**
     * @param array<int,array<string,mixed>> $rows
     */
    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function connect(): void
    {
    }

    public function count(string $command, array $queries = []): int
    {
        return count($this->rows);
    }

    public function stream(string $command, array $attributes, callable $onRow, ?float $timeout = null): ScanResult
    {
        $result = new ScanResult();
        foreach ($this->rows as $row) {
            $result->seen++;
            $onRow($row);
        }
        // ok=false keeps the services from writing the shared live-sales cache
        // during the test run while still exercising the row emission.
        $result->ok = false;
        $result->complete = false;
        $result->error = 'fake';

        return $result;
    }

    public function command(string $command, array $attributes = []): array
    {
        return [];
    }

    public function close(): void
    {
    }

    public function isConnected(): bool
    {
        return true;
    }

    public function lastError(): string
    {
        return '';
    }
}
