<?php

declare(strict_types=1);

namespace App\Http\Controllers\Endpoints;

use App\Services\Endpoints\LiveCompareService;
use App\Services\Endpoints\LiveHotspotService;
use App\Services\Endpoints\LiveUsersService;
use App\Services\Sales\LiveSalesService;

/**
 * Read-only live data endpoints: process/live_sales.php,
 * process/live_users.php, process/live_hotspot.php and
 * process/live_compare.php. Payloads and NDJSON line shapes are unchanged.
 */
final class LiveEndpointController extends EndpointController
{
    /**
     * process/live_sales.php
     *
     * @param array<string,mixed> $ctx
     */
    public function sales(array $ctx): string
    {
        $this->ndjsonHeaders();
        $this->prepareStreaming($ctx);
        @set_time_limit(0);
        @ini_set('zlib.output_compression', '0');

        (new LiveSalesService(
            $this->injectedDatabase($ctx),
            $this->client($ctx),
        ))->run($ctx, $this->emitter($ctx));

        return '';
    }

    /**
     * process/live_users.php
     *
     * @param array<string,mixed> $ctx
     */
    public function users(array $ctx): string
    {
        $this->ndjsonHeaders();
        $this->prepareStreaming($ctx);
        @set_time_limit(0);

        (new LiveUsersService(
            $this->injectedDatabase($ctx),
            $this->client($ctx),
        ))->run($ctx, $this->emitter($ctx));

        return '';
    }

    /**
     * process/live_hotspot.php
     *
     * @param array<string,mixed> $ctx
     */
    public function hotspot(array $ctx): string
    {
        $this->ndjsonHeaders();
        $this->prepareStreaming($ctx);
        @set_time_limit(0);

        (new LiveHotspotService(
            $this->injectedDatabase($ctx),
            $this->client($ctx),
        ))->run($ctx, $this->emitter($ctx));

        return '';
    }

    /**
     * process/live_compare.php
     *
     * @param array<string,mixed> $ctx
     */
    public function compare(array $ctx): string
    {
        try {
            return $this->json((new LiveCompareService())->build($ctx));
        } catch (\App\Services\Endpoints\EndpointHttpError $e) {
            return $this->json($e->payload(), $e->status());
        }
    }
}
