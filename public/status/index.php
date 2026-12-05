<?php

declare(strict_types=1);

/*
 * Voucher status dashboard (direct URL). Rendering lives in
 * App\Http\Controllers\StatusController.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../bootstrap/app.php';
require_once __DIR__ . '/../../bootstrap/legacy/router.php';
require_once __DIR__ . '/../../bootstrap/legacy/formatbytesbites.php';

echo (new \App\Http\Controllers\StatusController())->index([
    'session' => isset($_GET['session']) && is_scalar($_GET['session']) ? (string)$_GET['session'] : '',
]);
