<?php

declare(strict_types=1);

/*
 * Printable selling report entry point (opened directly in a new tab).
 * Rendering lives in App\Http\Controllers\PrintReportController and
 * resources/views/pages/report/print.blade.php.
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

$session = isset($_GET['session']) ? (string)$_GET['session'] : '';

echo (new \App\Http\Controllers\PrintReportController())->show($session, $_GET);
