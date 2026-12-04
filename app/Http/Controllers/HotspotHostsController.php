<?php

declare(strict_types=1);

namespace App\Http\Controllers;

/**
 * Hotspot hosts (hotspot=hosts/hostp/hosta).
 *
 * The rows are streamed by js/progressive-hotspot.js through
 * process/live_hotspot.php, so this controller only renders the page shell.
 */
final class HotspotHostsController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        return $this->render('pages.hotspot.hosts', [
            'session' => isset($ctx['session']) && is_scalar($ctx['session']) ? (string)$ctx['session'] : '',
            'count' => 0,
        ]);
    }
}
