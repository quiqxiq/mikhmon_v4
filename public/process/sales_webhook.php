<?php

declare(strict_types=1);

/*
 * On-login sales webhook (thin entry shim).
 *
 * RouterOS POSTs the raw sales record name, with the per-session token in the
 * X-Mikhmon-Token header. The token/permanent-session validation and the
 * idempotent insert live in App\Services\Endpoints\WebhookService.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(array('ok' => false, 'error' => 'POST required'));
    exit;
}

try {
    require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
    require_once __DIR__ . '/../../bootstrap/legacy/router.php';
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array('ok' => false, 'error' => $e->getMessage()));
    exit;
}

echo (new \App\Http\Controllers\Endpoints\WebhookEndpointController())->handle(array(
    '_GET' => $_GET,
    '_POST' => $_POST,
    'method' => (string)($_SERVER['REQUEST_METHOD'] ?? ''),
));
