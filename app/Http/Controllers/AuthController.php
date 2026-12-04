<?php

declare(strict_types=1);

namespace App\Http\Controllers;

/**
 * Login screen (admin id=login).
 */
final class AuthController extends Controller
{
    public function showLogin(string $errorHtml = ''): string
    {
        return $this->render('pages.login', [
            'pleaseLogin' => t('_please_login', 'Please login'),
            'errorHtml' => $errorHtml,
        ]);
    }
}
