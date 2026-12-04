<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

/**
 * A legacy endpoint returned early with http_response_code() + a JSON body.
 *
 * Services throw this exception so the endpoint controller can reproduce the
 * status code and payload without leaking exit() into the service layer.
 */
final class EndpointHttpError extends \RuntimeException
{
    /** @var int */
    private $status;

    /** @var array<string,mixed> */
    private $payload;

    /**
     * @param array<string,mixed> $payload
     */
    public function __construct(int $status, array $payload)
    {
        parent::__construct(isset($payload['error']) ? (string)$payload['error'] : 'endpoint error');
        $this->status = $status;
        $this->payload = $payload;
    }

    public function status(): int
    {
        return $this->status;
    }

    /**
     * @return array<string,mixed>
     */
    public function payload(): array
    {
        return $this->payload;
    }
}
