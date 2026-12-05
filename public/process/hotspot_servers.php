<?php

declare(strict_types=1);

/*
 * Hotspot server names for the report server dropdown (thin shim).
 *
 * The cache read/filter lives in
 * App\Services\Endpoints\HotspotServersService.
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
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

try {
    require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
    require_once __DIR__ . '/../../bootstrap/legacy/report_fallback.php';
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array('ok' => false, 'error' => $e->getMessage()), JSON_UNESCAPED_SLASHES);
    exit;
}

echo (new \App\Http\Controllers\Endpoints\DataEndpointController())->hotspotServers(array(
    '_GET' => $_GET,
));
