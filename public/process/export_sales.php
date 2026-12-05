<?php

declare(strict_types=1);

/*
 * Stream the filtered selling report as CSV (thin shim).
 *
 * Filtering/streaming lives in App\Services\Sales\SalesExportService; the
 * response headers and the CSV shape are unchanged.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['mikhmon'])) {
    http_response_code(401);
    exit('belum login');
}

try {
    require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
} catch (Throwable $e) {
    http_response_code(500);
    exit($e->getMessage());
}

require_once __DIR__ . '/../../bootstrap/legacy/report_fallback.php';

echo (new \App\Http\Controllers\Endpoints\DataEndpointController())->exportSales(array(
    '_GET' => $_GET,
));
