<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Settings\SessionSettingsService;
use App\Services\Settings\SessionSettingsWriter;

/**
 * Admin session pages.
 *
 * Legacy entry points: settings/sessions.php (index, admin credentials and
 * router list) and settings/settings.php (router per-session settings form).
 * The route table still includes bootstrap/legacy/menu.php before echoing these pages.
 */
final class SessionSettingsController extends Controller
{
    /**
     * settings/sessions.php — router list plus admin credentials form.
     *
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        $writer = new SessionSettingsWriter();
        if ($this->isPost($ctx) && isset($ctx['post']['save'])) {
            return $writer->saveAdmin($ctx);
        }

        return $this->render('pages.settings.sessions', (new SessionSettingsService())->sessionsData($ctx));
    }

    /**
     * settings/settings.php — add-router flow and per-router settings form.
     *
     * @param array<string,mixed> $ctx
     */
    public function router(array $ctx): string
    {
        $service = new SessionSettingsService();
        $writer = new SessionSettingsWriter();

        $newRouterRedirect = $writer->registerNewRouter($ctx);
        if ($newRouterRedirect !== '') {
            return $newRouterRedirect;
        }

        if ($this->isPost($ctx) && isset($ctx['post']['save'])) {
            return $writer->saveRouter($ctx);
        }

        return $this->render('pages.settings.router', $service->routerFormData($ctx));
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function isPost(array $ctx): bool
    {
        return !empty($ctx['is_post']);
    }
}
