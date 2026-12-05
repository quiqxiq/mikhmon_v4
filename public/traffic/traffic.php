<?php

declare(strict_types=1);

/*
 * Traffic chart JSON endpoint (fetched by js/dashboard-traffic.js and
 * js/traffic-monitor.js). Rendering/echo is done by TrafficController::data().
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['mikhmon'])) {
    header('Location: ../admin.php?id=login');
    exit;
}

require_once __DIR__ . '/../../bootstrap/app.php';
require_once __DIR__ . '/../../bootstrap/legacy/router.php';

if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

echo (new \App\Http\Controllers\TrafficController())->data([
    'session' => isset($_GET['session']) && is_scalar($_GET['session']) ? (string)$_GET['session'] : '',
    'iface' => isset($_GET['iface']) && is_scalar($_GET['iface']) ? (string)$_GET['iface'] : '',
]);
