<?php

declare(strict_types=1);

/*
 * QuickPrinter JS fragment (legacy voucher/printbt.php).
 *
 * App\Services\Hotspot\HotspotQuickService::printScript() extracts the legacy
 * variable bag and includes this file; the shim forwards that scope to
 * App\Http\Controllers\VoucherPrintController::printButtons(). The function
 * name (sendToQuickPrinterChrome), commandsToPrint payload and QuickPrinter
 * intent URL are unchanged.
 */
require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
require_once __DIR__ . '/../../bootstrap/legacy/timezone.php';
date_default_timezone_set(mikhmon_valid_timezone(isset($_SESSION['timezone']) ? (string)$_SESSION['timezone'] : ''));

echo (new \App\Http\Controllers\VoucherPrintController())->printButtons(get_defined_vars());
