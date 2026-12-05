<?php

declare(strict_types=1);

/*
 * Dashboard income card fragment, loaded by the dashboard shell through
 * $("#r_4").load("./report/livereport.php?..."). Rendering lives in
 * App\Http\Controllers\IncomePanelController.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['mikhmon'])) {
    header('Location:../admin.php?id=login');
    exit;
}

require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
require_once __DIR__ . '/../../bootstrap/legacy/ui.php';
require_once __DIR__ . '/../../bootstrap/legacy/report_fallback.php';
require_once __DIR__ . '/../../bootstrap/legacy/timezone.php';
if (!empty($_SESSION['timezone'])) {
    @date_default_timezone_set(mikhmon_valid_timezone((string)$_SESSION['timezone']));
}
include __DIR__ . '/../../bootstrap/legacy/lang.php';
include __DIR__ . '/../../resources/lang/' . $langid . '.php';

$session = isset($_GET['session']) ? (string)$_GET['session'] : '';

echo (new \App\Http\Controllers\IncomePanelController())->show($session);
