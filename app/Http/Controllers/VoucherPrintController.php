<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Voucher\VoucherPreviewService;
use App\Services\Voucher\VoucherPrintButtonsService;
use App\Services\Voucher\VoucherPrintService;

/**
 * Voucher print pages, all opened directly in a new browser tab:
 *
 *   voucher/print.php    -> show()          full voucher sheet (window.print())
 *   voucher/vpreview.php -> preview()       one sample card for the voucher editor
 *   voucher/printbt.php  -> printButtons()  QuickPrinter JS fragment (included by
 *                                           App\Services\Hotspot\HotspotQuickService)
 *   voucher/index.php    -> redirectHome()  legacy meta-refresh redirect stub
 *
 * The controller only orchestrates: data comes from app/Services/Voucher and the
 * legacy `voucher/template*.php` files are included by VoucherTemplateRenderer.
 */
final class VoucherPrintController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function show(array $ctx): string
    {
        $data = (new VoucherPrintService())->printData($ctx);
        if (isset($data['error'])) {
            return (string)$data['error'];
        }

        $content = $this->render('pages.voucher.print', [
            'vouchers' => is_array($data['vouchers'] ?? null) ? $data['vouchers'] : [],
        ]);

        return $this->render('layouts.voucher', [
            'title' => (string)($data['title'] ?? 'Voucher'),
            'content' => $content,
            'autoprint' => (bool)($data['autoprint'] ?? true),
        ]);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function preview(array $ctx): string
    {
        $data = (new VoucherPreviewService())->previewData($ctx);

        $content = $this->render('pages.voucher.preview', [
            'vouchers' => is_array($data['vouchers'] ?? null) ? $data['vouchers'] : [],
        ]);

        return $this->render('layouts.voucher', [
            'title' => (string)($data['title'] ?? 'Voucher'),
            'content' => $content,
            'autoprint' => (bool)($data['autoprint'] ?? false),
        ]);
    }

    /**
     * Legacy voucher/printbt.php fragment. The shim passes the include scope
     * (uname, upass, labels, prices, qr URL, ...) as the context array.
     *
     * @param array<string,mixed> $ctx
     */
    public function printButtons(array $ctx): string
    {
        return (new VoucherPrintButtonsService())->render($ctx);
    }

    /**
     * Legacy voucher/index.php redirect stub (kept at the same URL).
     */
    public function redirectHome(): string
    {
        return '<meta http-equiv="refresh" content="0;url=../" />';
    }
}
