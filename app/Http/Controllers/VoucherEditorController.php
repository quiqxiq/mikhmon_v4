<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Settings\VoucherEditorService;

/**
 * Voucher template editor (settings/vouchereditor.php).
 *
 * GET ?template=<default|thermal|small|rdefault|rthermal|rsmall> selects the
 * template; POST save writes it back. The legacy page never redirects after
 * saving, it re-renders the editor with the saved contents.
 */
final class VoucherEditorController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        $service = new VoucherEditorService();
        $saveFailed = false;

        if (!empty($ctx['is_post']) && isset($ctx['post']['save'])) {
            $saveFailed = !$service->save($ctx);
        }

        return $this->render('pages.settings.vouchereditor', $service->pageData($ctx, $saveFailed));
    }
}
