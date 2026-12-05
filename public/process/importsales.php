<?php

declare(strict_types=1);

/*
 * Backwards-compatible shim for the old import modal (thin entry).
 *
 * New UI uses process/sales_sync.php with run ids and CSRF tokens. The
 * status/prepare/chunk actions are implemented by
 * App\Http\Controllers\Endpoints\MutationEndpointController::legacyImport().
 */
error_reporting(0);
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['mikhmon'])) {
    echo json_encode(array('ok' => false, 'error' => 'belum login'));
    exit;
}

try {
    require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
} catch (Throwable $e) {
    echo json_encode(array('ok' => false, 'error' => $e->getMessage()));
    exit;
}

echo (new \App\Http\Controllers\Endpoints\MutationEndpointController())->legacyImport(array(
    '_POST' => $_POST,
    '_GET' => $_GET,
));
