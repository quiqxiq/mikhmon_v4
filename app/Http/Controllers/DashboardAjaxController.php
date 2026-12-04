<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Dashboard\DashboardAjaxService;

/**
 * Async dashboard fragments used by the shell auto-refresh
 * (dashboard/aload.php?load=sysresource|hotspot|servers|ppp|logs).
 */
final class DashboardAjaxController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function handle(string $load, array $ctx): string
    {
        $session = isset($ctx['session']) && is_scalar($ctx['session']) ? (string)$ctx['session'] : '';
        $currency = isset($ctx['currency']) ? (string)$ctx['currency'] : 'Rp';
        $cekindo = isset($ctx['cekindo']) && is_array($ctx['cekindo']) ? $ctx['cekindo'] : [];
        $liveReport = isset($ctx['livereport']) ? (string)$ctx['livereport'] : '';
        $needsLoggingSetup = !empty($ctx['need_logging_setup']);
        $service = new DashboardAjaxService();

        switch ($load) {
            case 'sysresource':
                return $this->render('pages.dashboard.ajax.sysresource', $service->sysresource($session));
            case 'hotspot':
                return $this->render('pages.dashboard.ajax.hotspot', $service->hotspot($session) + ['session' => $session]);
            case 'servers':
                return $this->render('pages.dashboard.ajax.servers', $service->servers($session, $currency, $cekindo));
            case 'ppp':
                $data = $service->ppp($session);
                return $data === null ? '' : $this->render('pages.dashboard.ajax.ppp', $data);
            case 'logs':
                return $this->render('pages.dashboard.ajax.logs', $service->logs($session, $needsLoggingSetup, $liveReport));
            default:
                return '';
        }
    }
}
