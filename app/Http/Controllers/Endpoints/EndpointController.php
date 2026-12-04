<?php

declare(strict_types=1);

namespace App\Http\Controllers\Endpoints;

use App\Database\Database;
use App\Http\Controllers\Controller;
use App\Services\Endpoints\EndpointContext;
use App\Services\Router\RouterClientInterface;

/**
 * Shared response plumbing for the legacy process/ endpoints.
 *
 * The legacy scripts emitted headers and JSON/NDJSON bodies directly, so the
 * converted controllers reproduce the same header/status combinations instead
 * of returning a Response object (the shell still echoes the return value).
 */
abstract class EndpointController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    protected function get(array $ctx): array
    {
        return EndpointContext::get($ctx);
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    protected function post(array $ctx): array
    {
        return EndpointContext::post($ctx);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    protected function sessionName(array $ctx): string
    {
        return EndpointContext::sessionName($ctx);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    protected function param(array $ctx, string $ctxKey, string $getKey): string
    {
        return EndpointContext::param($ctx, $ctxKey, $getKey);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    protected function sessionValue(array $ctx, string $key): string
    {
        return EndpointContext::sessionValue($ctx, $key);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    protected function database(array $ctx, bool $requireSchema = true): Database
    {
        return EndpointContext::database($ctx, $requireSchema);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    protected function client(array $ctx): ?RouterClientInterface
    {
        return EndpointContext::client($ctx);
    }

    /**
     * Database injected by a test; null means "resolve the application DB".
     *
     * @param array<string,mixed> $ctx
     */
    protected function injectedDatabase(array $ctx): ?Database
    {
        return isset($ctx['db']) && $ctx['db'] instanceof Database ? $ctx['db'] : null;
    }

    /**
     * JSON response with the legacy application/json + no-store headers.
     *
     * @param array<string,mixed> $payload
     */
    protected function json(array $payload, int $status = 200, int $flags = JSON_UNESCAPED_SLASHES): string
    {
        $this->setStatus($status);
        $this->jsonHeaders();

        return (string)json_encode($payload, $flags);
    }

    /**
     * Set the HTTP status unless output already started (CLI/tests): legacy
     * endpoints always had a clean output buffer, so web requests keep the
     * exact status codes while test runs do not emit header warnings.
     */
    protected function setStatus(int $status): void
    {
        if (!headers_sent()) {
            http_response_code($status);
        }
    }

    protected function addHeader(string $header): void
    {
        if (!headers_sent()) {
            header($header);
        }
    }

    protected function jsonHeaders(): void
    {
        $this->addHeader('Content-Type: application/json; charset=utf-8');
        $this->addHeader('Cache-Control: no-store');
    }

    /**
     * JSON response for endpoints whose legacy script only set the JSON
     * content type (no cache-control header, no unescaped slashes).
     *
     * @param array<string,mixed> $payload
     */
    protected function jsonBasic(array $payload, int $status = 200, int $flags = 0): string
    {
        $this->setStatus($status);
        $this->addHeader('Content-Type: application/json; charset=utf-8');

        return (string)json_encode($payload, $flags);
    }

    /**
     * NDJSON streaming headers (live_ and sales_sync_stream legacy contract).
     */
    protected function ndjsonHeaders(): void
    {
        $this->addHeader('Content-Type: application/x-ndjson; charset=utf-8');
        $this->addHeader('Cache-Control: no-store');
        $this->addHeader('X-Accel-Buffering: no');
        @ini_set('zlib.output_compression', '0');
    }

    /**
     * Release any output buffering the shell opened and stop implicit gzip so
     * streamed rows reach the browser immediately.
     */
    /**
     * @param array<string,mixed> $ctx
     */
    protected function prepareStreaming(array $ctx = []): void
    {
        // Tests inject emission hooks and must keep PHPUnit's own buffers.
        if (isset($ctx['emit']) || isset($ctx['out'])) {
            return;
        }
        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        @ob_implicit_flush(true);
    }

    /**
     * Legacy long-running endpoints disabled the PHP time limit.
     */
    protected function unlimitedTime(int $memoryLimitMb = 256): void
    {
        set_time_limit(0);
        @ini_set('memory_limit', $memoryLimitMb . 'M');
    }

    /**
     * Release the PHP session lock the way the legacy scripts did.
     */
    protected function releaseSessionLock(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }

    /**
     * NDJSON line writer. Tests pass an `emit` callable in the context.
     *
     * @param array<string,mixed> $ctx
     * @return callable(string):void
     */
    protected function emitter(array $ctx): callable
    {
        if (isset($ctx['emit']) && is_callable($ctx['emit'])) {
            /** @var callable(string):void $emit */
            $emit = $ctx['emit'];

            return $emit;
        }

        return static function (string $line): void {
            echo $line . "\n";
            @flush();
        };
    }

    /**
     * Output stream for endpoints that stream a body (CSV). Tests pass an
     * `out` stream resource in the context.
     *
     * @param array<string,mixed> $ctx
     * @return resource
     */
    protected function outputStream(array $ctx)
    {
        if (isset($ctx['out']) && is_resource($ctx['out'])) {
            return $ctx['out'];
        }
        $out = fopen('php://output', 'w');
        if ($out === false) {
            throw new \RuntimeException('cannot open output stream');
        }

        return $out;
    }
}
