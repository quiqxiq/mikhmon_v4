<?php

declare(strict_types=1);

/*
 * Remove hotspot users by comment (thin shim).
 *
 * The RouterOS cleanup and the profile filter redirect live in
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

echo (new \App\Http\Controllers\Endpoints\MutationEndpointController())->removeHotspotUserByComment(array(
    'API' => isset($API) && $API instanceof \RouterosAPI ? $API : null,
    'session' => isset($session) && is_scalar($session) ? (string)$session : (string)($_GET['session'] ?? ''),
    '_GET' => $_GET,
    '_POST' => $_POST,
));
