<?php

declare(strict_types=1);

/*
 * Printable voucher sheet entry point (opened directly in a new tab).
 *
 * Rendering lives in App\Http\Controllers\VoucherPrintController and
 * App\Services\Voucher\VoucherPrintService. The legacy, user-editable templates
 * voucher/template*.php stay in this directory and are included by
 * App\Services\Voucher\VoucherTemplateRenderer, so the voucher editor keeps
 * working. URL parameters (session, id, user, qr, small, tpl, server) are
 * forwarded unchanged.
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
require_once __DIR__ . '/../../bootstrap/legacy/router.php';
require_once __DIR__ . '/../../bootstrap/legacy/timezone.php';
date_default_timezone_set(mikhmon_valid_timezone(isset($_SESSION['timezone']) ? (string)$_SESSION['timezone'] : ''));

$session = isset($_GET['session']) && is_scalar($_GET['session']) ? (string)$_GET['session'] : '';

echo (new \App\Http\Controllers\VoucherPrintController())->show([
    'session' => $session,
    '_GET' => $_GET,
]);
