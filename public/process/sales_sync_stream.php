<?php

declare(strict_types=1);

/*
 * Single-pass NDJSON streaming sync endpoint (thin entry shim).
 *
 * The stream (/system/script/print once, SQLite batch import, invalid-record
 * isolation) is implemented by
 * App\Http\Controllers\Endpoints\SyncEndpointController::stream().
 */
error_reporting(0);
header('Content-Type: application/x-ndjson; charset=utf-8');
header('Cache-Control: no-store');
header('X-Accel-Buffering: no');
@ini_set('zlib.output_compression', '0');
@set_time_limit(0);
@ini_set('memory_limit', '256M');
while (ob_get_level() > 0) {
    @ob_end_flush();
}
@ob_implicit_flush(true);

$emitLine = static function (array $payload): void {
    echo json_encode($payload, JSON_UNESCAPED_SLASHES) . "\n";
    @flush();
};

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['mikhmon'])) {
    http_response_code(401);
    $emitLine(array('type' => 'error', 'error' => 'belum login'));
    exit;
}

try {
    require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
} catch (Throwable $e) {
    http_response_code(500);
    $emitLine(array('type' => 'error', 'error' => $e->getMessage()));
    exit;
}

echo (new \App\Http\Controllers\Endpoints\SyncEndpointController())->stream(array(
    '_GET' => $_GET,
    '_POST' => $_POST,
));
