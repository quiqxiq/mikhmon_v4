<?php

declare(strict_types=1);

/*
 * PPP non-active fragment, also fetched directly by js/ppp-nonactive.js for the
 * live refresh. Rendering lives in
 * App\Http\Controllers\PppActiveController::nonActive().
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);
if (!isset($_SESSION['mikhmon'])) {
    http_response_code(401);
    exit;
}

$session = isset($_GET['session']) ? (string)$_GET['session'] : '';

require_once __DIR__ . '/../../bootstrap/legacy/config.php';
require_once __DIR__ . '/../../bootstrap/legacy/readcfg.php';
require_once __DIR__ . '/../../bootstrap/legacy/lang.php';
require_once __DIR__ . '/../../resources/lang/' . $langid . '.php';
require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
require_once __DIR__ . '/../../bootstrap/legacy/ui.php';
require_once __DIR__ . '/../../bootstrap/legacy/routeros_api.class.php';
require_once __DIR__ . '/../../bootstrap/legacy/formatbytesbites.php';

$API = new RouterosAPI();
$API->debug = false;
if (isset($iphost, $userhost)) {
    $API->connect($iphost, $userhost, decrypt($passwdhost));
}

$ctx = [
    'API' => $API,
    'session' => $session,
    'profile' => isset($_GET['profile']) ? (string)$_GET['profile'] : 'all',
    'page' => isset($_GET['page']) ? $_GET['page'] : 1,
    'per_page' => isset($_GET['per_page']) ? $_GET['per_page'] : 50,
    'url' => isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '',
    '_GET' => $_GET,
];

echo (new \App\Http\Controllers\PppActiveController())->nonActive($ctx);
