<?php

declare(strict_types=1);

/*
 * Dashboard async fragment endpoint (sysresource|hotspot|servers|ppp|logs).
 * Rendering lives in App\Http\Controllers\DashboardAjaxController.
 */
session_start();
error_reporting(0);
if (!isset($_SESSION['mikhmon'])) {
    header('Location:../admin.php?id=login');
    exit;
}

$session = isset($_GET['session']) ? (string)$_GET['session'] : '';
$load = isset($_GET['load']) ? (string)$_GET['load'] : '';

include(__DIR__ . '/../../bootstrap/legacy/lang.php');
include(__DIR__ . '/../../resources/lang/' . $langid . '.php');
include(__DIR__ . '/../../bootstrap/legacy/config.php');
include(__DIR__ . '/../../bootstrap/legacy/readcfg.php');

$need_logging_setup = ($load === 'logs') && empty($_SESSION[$session . 'logging_disk']);
$session_timezone = isset($_SESSION['timezone']) ? (string)$_SESSION['timezone'] : '';
session_write_close();

require_once(__DIR__ . '/../../bootstrap/legacy/bootstrap.php');
include_once(__DIR__ . '/../../bootstrap/legacy/timezone.php');
if ($session_timezone !== '') {
    @date_default_timezone_set(mikhmon_valid_timezone($session_timezone));
}
include_once(__DIR__ . '/../../bootstrap/legacy/routeros_api.class.php');
include_once(__DIR__ . '/../../bootstrap/legacy/router.php');
include_once(__DIR__ . '/../../bootstrap/legacy/formatbytesbites.php');
include_once(__DIR__ . '/../../bootstrap/legacy/report_fallback.php');

$ctx = [
    'session' => $session,
    'load' => $load,
    'currency' => isset($currency) ? (string)$currency : 'Rp',
    'cekindo' => isset($cekindo) && is_array($cekindo) ? $cekindo : [],
    'livereport' => isset($livereport) ? (string)$livereport : '',
    'need_logging_setup' => $need_logging_setup,
];

echo (new \App\Http\Controllers\DashboardAjaxController())->handle($load, $ctx);
