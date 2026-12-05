<?php

declare(strict_types=1);

/*
 * Read-only scheduler status for the hotspot profile list (thin shim).
 *
 * The router scan lives in App\Services\Endpoints\ProfileSchedulersService.
 */
error_reporting(0);
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['mikhmon'])) {
    http_response_code(401);
    echo json_encode(array('ok' => false, 'error' => 'unauthorized'));
    exit;
}

require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
require_once __DIR__ . '/../../bootstrap/legacy/router.php';
include __DIR__ . '/../../bootstrap/legacy/config.php';
include __DIR__ . '/../../bootstrap/legacy/readcfg.php';
$session = isset($_GET['session']) ? (string)$_GET['session'] : '';

echo (new \App\Http\Controllers\Endpoints\DataEndpointController())->profileSchedulers(array(
    'session' => $session,
    '_GET' => $_GET,
));
