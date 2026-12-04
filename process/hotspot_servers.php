<?php
/**
 * Lightweight endpoint returning hotspot server names from cached /ip/hotspot/print.
 * Used by report pages to populate the server dropdown when ResultCache missed on initial render.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!isset($_SESSION['mikhmon'])) {
    http_response_code(401);
    echo json_encode(array('ok' => false, 'error' => 'belum login'));
    exit;
}

$session = isset($_GET['session']) ? (string)$_GET['session'] : '';
if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
    http_response_code(400);
    echo json_encode(array('ok' => false, 'error' => 'session tidak valid'));
    exit;
}

session_write_close();

try {
    require_once __DIR__ . '/../include/bootstrap.php';
    require_once __DIR__ . '/../include/report_fallback.php';

    $row = mikhmon_safe_session_row($session);
    if (!is_array($row)) {
        http_response_code(404);
        echo json_encode(array('ok' => false, 'error' => 'session tidak ditemukan'));
        exit;
    }

    $res = \App\Services\Router\HotspotServerResolver::fetchAndCache($session);
    $dbServers = array();
    try {
        mikhmon_require_schema();
        $sales = new \App\Repositories\SalesRepository(mikhmon_database());
        $dbServers = $sales->serverNames($session);
    } catch (Throwable $ignored) {
    }

    $options = \App\Services\Router\HotspotServerResolver::filterOptions($res['names'], $dbServers);
    echo json_encode(array(
        'ok' => true,
        'session' => $session,
        'servers' => $res['names'],
        'options' => $options,
        'cached' => $res['cached'],
        'stale' => $res['stale'],
        'error' => $res['error'],
    ), JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(array('ok' => false, 'error' => $e->getMessage()), JSON_UNESCAPED_SLASHES);
}
