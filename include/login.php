<?php

declare(strict_types=1);

/*
 * Login form.
 *
 * Rendered through Blade (resources/views/pages/login.blade.php). The legacy
 * include path and admin route stay unchanged until Phase 5.
 *
 * Note: admin.php deliberately does not close </body></html> for the login
 * screen; this file keeps that closing markup so the rendered page stays
 * identical.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(__DIR__) . '/include/bootstrap.php';

$errorHtml = isset($error) ? (string)$error : '';

echo view('pages.login', array(
    'pleaseLogin' => t('_please_login', 'Please login'),
    'errorHtml' => $errorHtml,
))->render();

echo "</body>\n</html>";
