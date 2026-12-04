<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ppp\PppActiveService;

/**
 * PPP active/non-active sessions.
 *
 * Legacy entry points: ppp/pppactive.php (index) and ppp/pppnonactive.php
 * (nonActive; the fragment is also fetched by the live-refresh script).
 */
final class PppActiveController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        return $this->render('pages.ppp.active', (new PppActiveService())->indexData($ctx));
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function nonActive(array $ctx): string
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['ppp_return'] = 'nonactive';
        }

        return $this->render('pages.ppp.nonactive', (new PppActiveService())->nonActiveData($ctx));
    }
}
