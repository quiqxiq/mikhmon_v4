<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Settings\LogoService;

/**
 * Upload/remove logo page (settings/uplogo.php).
 */
final class LogoController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        return $this->render('pages.settings.uplogo', (new LogoService())->pageData($ctx));
    }

    /**
     * Legacy upload handler: writes the file and re-renders the page with an
     * alert (it deliberately does not redirect).
     *
     * @param array<string,mixed> $ctx
     */
    public function upload(array $ctx): string
    {
        return $this->render('pages.settings.uplogo', (new LogoService())->upload($ctx));
    }

    /**
     * Remove-logo handler (currently registered directly in routes/admin.php
     * under id=remove-logo).
     *
     * @param array<string,mixed> $ctx
     */
    public function remove(array $ctx): string
    {
        return (new LogoService())->remove($ctx);
    }
}
