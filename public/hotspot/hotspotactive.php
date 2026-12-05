<?php

declare(strict_types=1);

/*
 * Standalone hotspot-active fragment used by the dashboard auto-refresh
 * (`fetch('./hotspot/hotspotactive.php?...')`).
 *
 * The page itself is rendered by App\Http\Controllers\HotspotActiveController;
 * this file only provides the bootstrap/connection context for direct AJAX
 * requests (the normal UI route hotspot=active uses index.php directly).
 */
session_start();
error_reporting(0);
if (!isset($_SESSION['mikhmon'])) {
    header('Location:../admin.php?id=login');
    exit;
}

$session = isset($_GET['session']) ? (string)$_GET['session'] : '';
$serveractive = isset($_GET['server']) ? (string)$_GET['server'] : '';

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

$ctx = array(
    'API' => $API,
    'session' => $session,
    'serveractive' => $serveractive,
    'page' => isset($_GET['page']) ? $_GET['page'] : 1,
    'per_page' => isset($_GET['per_page']) ? $_GET['per_page'] : 50,
    'url' => isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '',
);

echo (new \App\Http\Controllers\HotspotActiveController())->index($ctx);
