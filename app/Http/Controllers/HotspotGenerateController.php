<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Hotspot\HotspotGenerateService;

/**
 * Hotspot "Generate User" page (?hotspot-user=generate).
 */
final class HotspotGenerateController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        $data = (new HotspotGenerateService())->page($ctx);
        if (isset($data['redirect_html']) && (string)$data['redirect_html'] !== '') {
            return (string)$data['redirect_html'];
        }
        $data['csrf_field'] = function_exists('mikhmon_csrf_field') ? mikhmon_csrf_field() : '';

        return $this->render('pages.hotspot.generate', $data);
    }
}
