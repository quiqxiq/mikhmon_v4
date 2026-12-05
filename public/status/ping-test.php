<?php

declare(strict_types=1);

/*
 * Ping test AJAX fragment. Rendering lives in
 * App\Http\Controllers\StatusController::ping().
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../bootstrap/app.php';
require_once __DIR__ . '/../../bootstrap/legacy/router.php';

echo (new \App\Http\Controllers\StatusController())->ping([]);
