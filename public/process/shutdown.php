<?php

declare(strict_types=1);

/*
 * Shutdown MikroTik confirmation page (thin shim).
 *
 * The confirmation card, /system/shutdown call and session destroy live in
 * App\Services\Endpoints\SystemPowerService.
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
if (!isset($iphost)) {
    include __DIR__ . '/../../bootstrap/legacy/config.php';
    include __DIR__ . '/../../bootstrap/legacy/readcfg.php';
}
if (!isset($_shutdown)) {
    include __DIR__ . '/../../bootstrap/legacy/lang.php';
    include __DIR__ . '/../../resources/lang/' . $langid . '.php';
}

echo (new \App\Http\Controllers\Endpoints\MutationEndpointController())->shutdown(array(
    'session' => isset($session) && is_scalar($session) ? (string)$session : (string)($_GET['session'] ?? ''),
    'router' => array(
        'ip' => isset($iphost) ? $iphost : '',
        'user' => isset($userhost) ? $userhost : '',
        'pass' => isset($passwdhost) ? $passwdhost : '',
    ),
    'labels' => array(
        'shutdown' => isset($_shutdown) ? $_shutdown : '',
        'yes' => isset($_yes) ? $_yes : '',
        'no' => isset($_no) ? $_no : '',
    ),
    'post' => $_POST,
    '_GET' => $_GET,
    '_POST' => $_POST,
));
