<?php

declare(strict_types=1);

/*
 * Read-only NDJSON lists for the hotspot tables (thin shim).
 *
 * The NDJSON scan lives in App\Services\Endpoints\LiveHotspotService; like the
 * legacy script it does not release the session lock.
 */
error_reporting(0);
header('Content-Type: application/x-ndjson; charset=utf-8');
header('Cache-Control: no-store');
header('X-Accel-Buffering: no');
@ini_set('zlib.output_compression', '0');
@set_time_limit(0);
while (ob_get_level() > 0) {
    @ob_end_flush();
}
@ob_implicit_flush(true);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['mikhmon'])) {
    echo json_encode(array('type' => 'error', 'error' => 'unauthorized')) . "\n";
    flush();
    exit;
}

require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
require_once __DIR__ . '/../../bootstrap/legacy/report_fallback.php';
require_once __DIR__ . '/../../bootstrap/legacy/router.php';
require_once __DIR__ . '/../../bootstrap/legacy/formatbytesbites.php';

echo (new \App\Http\Controllers\Endpoints\LiveEndpointController())->hotspot(array(
    '_GET' => $_GET,
    '_POST' => $_POST,
));
