<?php

declare(strict_types=1);

/*
 * Voucher expiry popup (direct URL). Rendering lives in
 * App\Http\Controllers\StatusController::expiry().
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../bootstrap/app.php';
require_once __DIR__ . '/../../bootstrap/legacy/router.php';

echo (new \App\Http\Controllers\StatusController())->expiry([
    'session' => isset($_GET['session']) && is_scalar($_GET['session']) ? (string)$_GET['session'] : '',
    'name' => isset($_GET['name']) && is_scalar($_GET['name']) ? (string)$_GET['name'] : '',
]);
