<?php
/*
 * Single-pass NDJSON streaming sync endpoint for the sales report UI.
 * Streams /system/script/print once, imports valid sales records in SQLite
 * batches, isolates unparseable/invalid records, and optionally cleans up
 * imported router scripts without blocking UI polling.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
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

if (!isset($_SESSION['mikhmon'])) {
    http_response_code(401);
    $emitLine(array('type' => 'error', 'error' => 'belum login'));
    exit;
}

try {
    require_once __DIR__ . '/../include/bootstrap.php';
    mikhmon_require_schema();
} catch (Throwable $e) {
    http_response_code(500);
    $emitLine(array('type' => 'error', 'error' => $e->getMessage()));
    exit;
}

$session = isset($_POST['session']) ? (string)$_POST['session'] : (isset($_GET['session']) ? (string)$_GET['session'] : '');
$csrf = isset($_POST['csrf']) ? (string)$_POST['csrf'] : '';
$deleteAfter = isset($_POST['delete_after_import']) && (string)$_POST['delete_after_import'] === '1';

if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
    http_response_code(400);
    $emitLine(array('type' => 'error', 'error' => 'session tidak valid'));
    exit;
}

if (!\App\Http\Csrf::check($csrf)) {
    http_response_code(403);
    $emitLine(array('type' => 'error', 'error' => 'csrf token tidak valid'));
    exit;
}

// Release the PHP session lock immediately before talking to MikroTik.
session_write_close();

try {
    $service = new \App\Services\Sync\SalesSyncService(mikhmon_database());
    $service->streamSync(
        $session,
        array('delete_after_import' => $deleteAfter),
        static function (string $type, array $payload) use ($emitLine): void {
            $emitLine(array_merge(array('type' => $type), $payload));
        }
    );
} catch (Throwable $e) {
    $emitLine(array('type' => 'error', 'error' => $e->getMessage()));
}
