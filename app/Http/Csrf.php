<?php

declare(strict_types=1);

namespace App\Http;

final class Csrf
{
    public static function token(): string
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (empty($_SESSION['mikhmon_csrf']) || !is_string($_SESSION['mikhmon_csrf'])) {
            $_SESSION['mikhmon_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['mikhmon_csrf'];
    }

    /**
     * Hidden CSRF input for Blade forms (`@csrf`).
     */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf" value="'
            . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function check(?string $token): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $expected = isset($_SESSION['mikhmon_csrf']) ? (string)$_SESSION['mikhmon_csrf'] : '';
        return $expected !== '' && is_string($token) && hash_equals($expected, $token);
    }
}
