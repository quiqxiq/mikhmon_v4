<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Hotspot\HotspotQuickService;

/**
 * One-click Quick Print user action (hotspot/quickuser.php).
 */
final class HotspotQuickController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        return $this->render('pages.hotspot.quick', (new HotspotQuickService())->page($ctx));
    }
}
