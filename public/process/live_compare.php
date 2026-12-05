<?php

declare(strict_types=1);

/*
 * Cached live-vs-database comparison produced by process/live_sales.php
 * (thin shim).
 */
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

require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
require_once __DIR__ . '/../../bootstrap/legacy/report_fallback.php';
mikhmon_require_schema();

echo (new \App\Http\Controllers\Endpoints\LiveEndpointController())->compare(array(
    '_GET' => $_GET,
));
