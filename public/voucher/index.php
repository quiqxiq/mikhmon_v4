<?php

declare(strict_types=1);

/*
 * Legacy voucher directory redirect stub (kept at the same URL).
 * Rendering lives in App\Http\Controllers\VoucherPrintController::redirectHome().
 */
require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';

echo (new \App\Http\Controllers\VoucherPrintController())->redirectHome();
