<?php

declare(strict_types=1);

/*
 * Remove/enable/disable a hotspot IP binding (thin shim).
 *
 * The binding + queue/scheduler/ARP/lease cleanup lives in
 * App\Services\Endpoints\IpBindingMutationService.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['mikhmon'])) {
    echo "<script>window.location='./admin.php?id=login'</script>";
    exit;
}

require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
require_once __DIR__ . '/../../bootstrap/legacy/routeros_api.class.php';

echo (new \App\Http\Controllers\Endpoints\MutationEndpointController())->ipBinding(array(
    'API' => isset($API) && $API instanceof \RouterosAPI ? $API : null,
    'session' => isset($session) && is_scalar($session) ? (string)$session : (string)($_GET['session'] ?? ''),
    '_GET' => $_GET,
    '_POST' => $_POST,
));
