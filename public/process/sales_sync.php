<?php

declare(strict_types=1);

/*
 * JSON endpoint for the sales sync UI (thin entry shim).
 *
 * The action set (status/start/pause/cancel/scan_month/import_chunk/verify/
 * probe/delete/prune_db) is implemented by
 * App\Http\Controllers\Endpoints\SyncEndpointController so the HTTP contract
 * (headers, status codes, CSRF and session-lock behaviour) stays in one place.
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

try {
    require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array('ok' => false, 'error' => $e->getMessage()));
    exit;
}

echo (new \App\Http\Controllers\Endpoints\SyncEndpointController())->handle(array(
    '_GET' => $_GET,
    '_POST' => $_POST,
));
