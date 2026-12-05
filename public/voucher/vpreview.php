<?php

declare(strict_types=1);

/*
 * Sample voucher preview opened by the voucher template editor
 * (settings/vouchereditor.php -> App\Services\Settings\VoucherEditorService).
 *
 * Rendering lives in App\Http\Controllers\VoucherPrintController::preview() and
 * App\Services\Voucher\VoucherPreviewService; the legacy, user-editable template
 * files voucher/template*.php stay in this directory and are included by
 * App\Services\Voucher\VoucherTemplateRenderer. Query parameters (usermode, qr,
 * small, user, id, session) are forwarded unchanged.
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

echo (new \App\Http\Controllers\VoucherPrintController())->preview([
    'session' => $session,
    '_GET' => $_GET,
]);
