<?php

declare(strict_types=1);

namespace App\Http\Controllers;

/**
 * Hotspot IP bindings (hotspot=ipbinding).
 *
 * The rows are streamed by js/progressive-hotspot.js through
 * process/live_hotspot.php, so this controller only renders the page shell.
 */
final class HotspotBindingController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        return $this->render('pages.hotspot.ipbinding', [
            'session' => isset($ctx['session']) && is_scalar($ctx['session']) ? (string)$ctx['session'] : '',
            'count' => 0,
            'is_indo' => $this->isIndonesianCurrency($ctx),
        ]);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function isIndonesianCurrency(array $ctx): bool
    {
        $currency = isset($ctx['currency']) && is_scalar($ctx['currency']) ? (string)$ctx['currency'] : '';
        $cekindo = isset($ctx['cekindo']) && is_array($ctx['cekindo']) ? $ctx['cekindo'] : [];
        $indo = isset($cekindo['indo']) && is_array($cekindo['indo']) ? $cekindo['indo'] : [];

        return $currency !== '' && in_array($currency, $indo, true);
    }
}
