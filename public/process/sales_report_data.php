<?php

declare(strict_types=1);

/*
 * JSON endpoint for the 10-second DB-first sales report auto-refresh (thin
 * shim). The payload is built by
 * App\Services\Endpoints\SalesReportDataService.
 */
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['mikhmon'])) {
    http_response_code(401);
    echo json_encode(array('ok' => false, 'error' => 'belum login'));
    exit;
}

try {
    require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
    require_once __DIR__ . '/../../bootstrap/legacy/ui.php';
    require_once __DIR__ . '/../../bootstrap/legacy/report_fallback.php';
    require_once __DIR__ . '/../../bootstrap/legacy/timezone.php';
    if (!empty($_SESSION['timezone'])) {
        @date_default_timezone_set(mikhmon_valid_timezone((string)$_SESSION['timezone']));
    }
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(array('ok' => false, 'db_error' => true, 'error' => $e->getMessage()), JSON_UNESCAPED_SLASHES);
    exit;
}

echo (new \App\Http\Controllers\Endpoints\DataEndpointController())->salesReportData(array(
    '_GET' => $_GET,
));
