<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Status\PingService;
use App\Services\Status\StatusService;

/**
 * Standalone voucher status pages (Phase 5 batch 5).
 *
 * Legacy direct URLs:
 * - status/index.php?session=<router>  -> index()
 * - status/status.php?session=&name=   -> expiry()
 * - status/ping-test.php (AJAX)        -> ping()
 *
 * These pages are opened outside the index.php shell, so the controllers render
 * complete minimal documents (or the settings-page card fragment for ping).
 */
final class StatusController extends Controller
{
    /**
     * Voucher status lookup page (status/index.php).
     *
     * Context keys: session, hotspotname, currency, theme, API, post (the form
     * posts `nama` back to the same URL; $_POST is used when no context post
     * array is supplied).
     *
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        return $this->render('pages.status.index', (new StatusService())->index($ctx));
    }

    /**
     * Expiry-date popup used for a single voucher/scheduler name
     * (status/status.php?session=&name=).
     *
     * @param array<string,mixed> $ctx
     */
    public function expiry(array $ctx): string
    {
        return $this->render('pages.status.expiry', (new StatusService())->expiry($ctx));
    }

    /**
     * Ping Test card for the router settings page (status/ping-test.php).
     *
     * The legacy endpoint requires the admin session, releases the PHP session
     * lock before the socket I/O and echoes an empty response when the `ping`
     * flag is missing. All of that is preserved here.
     *
     * Context keys: session, ping, ip; $_REQUEST is used as a fallback.
     *
     * @param array<string,mixed> $ctx
     */
    public function ping(array $ctx): string
    {
        if (!isset($_SESSION['mikhmon'])) {
            http_response_code(401);

            return $this->render('pages.status.ping', (new PingService())->unauthorized());
        }

        // Read-only endpoint: do not hold the session lock during network I/O.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $ping = $this->requestValue($ctx, 'ping');
        if ($ping === '') {
            return '';
        }

        return $this->render('pages.status.ping', (new PingService())->test(
            $this->requestValue($ctx, 'session'),
            $this->requestValue($ctx, 'ip'),
        ));
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function requestValue(array $ctx, string $key): string
    {
        $value = $ctx[$key] ?? ($_REQUEST[$key] ?? '');

        return is_scalar($value) ? (string)$value : '';
    }
}
