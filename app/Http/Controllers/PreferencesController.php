<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Settings\PreferencesService;

/**
 * Theme/language switcher pages (settings/settheme.php, settings/setlang.php).
 *
 * Both methods return '' when the request is not a switch request. When they
 * do render, the output is a standalone document (head + spinner + redirect),
 * matching bootstrap/legacy/headhtml.php from the legacy pages; the route must echo it
 * and skip the surrounding layout.
 */
final class PreferencesController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function theme(array $ctx): string
    {
        $data = (new PreferencesService())->theme($ctx);
        if ($data === []) {
            return '';
        }

        return $this->render('pages.settings.preferences', $data);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function lang(array $ctx): string
    {
        $data = (new PreferencesService())->lang($ctx);
        if ($data === []) {
            return '';
        }

        return $this->render('pages.settings.preferences', $data);
    }
}
