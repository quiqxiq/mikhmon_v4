<?php

declare(strict_types=1);

/*
 * Remove hotspot user(s) (thin shim).
 *
 * The RouterOS script/scheduler/user cleanup lives in
 * App\Services\Endpoints\HotspotUserMutationService.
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

echo (new \App\Http\Controllers\Endpoints\MutationEndpointController())->removeHotspotUser(array(
    'API' => isset($API) && $API instanceof \RouterosAPI ? $API : null,
    'session' => isset($session) && is_scalar($session) ? (string)$session : (string)($_GET['session'] ?? ''),
    '_GET' => $_GET,
    '_POST' => $_POST,
));
