<?php

declare(strict_types=1);

namespace App\Http\Controllers\Endpoints;

use App\Services\Endpoints\WebhookService;

/**
 * On-login sales webhook (process/sales_webhook.php).
 */
final class WebhookEndpointController extends EndpointController
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function handle(array $ctx): string
    {
        $result = (new WebhookService())->handle($ctx);

        return $this->json($result['payload'], $result['status']);
    }
}
