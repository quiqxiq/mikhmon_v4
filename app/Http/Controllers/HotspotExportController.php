<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Hotspot\HotspotExportService;

/**
 * Hotspot user export page (hotspot=export-users&export=csv|script).
 *
 * The legacy page is an HTML table downloaded client-side, so this controller
 * renders the same page through the app shell.
 */
final class HotspotExportController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function export(array $ctx): string
    {
        return $this->render('pages.hotspot.export-users', (new HotspotExportService())->build($ctx));
    }
}
