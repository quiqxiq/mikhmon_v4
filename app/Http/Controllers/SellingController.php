<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Report\SellingReportService;

/**
 * Selling report page (report=selling) — the largest legacy page.
 */
final class SellingController extends Controller
{
    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed> $post
     * @param array<string,mixed> $context
     */
    public function show(string $session, array $query = [], array $post = [], array $context = []): string
    {
        $service = new SellingReportService();
        $data = $service->build($session, $query, $post, $context);
        if (isset($data['redirect'])) {
            return (string)$data['redirect'];
        }

        $data['notice_html'] = $service->noticeHtml($data);
        $data['actions_html'] = $this->actions($data);
        if (function_exists('mikhmon_page_header')) {
            $data['page_header'] = mikhmon_page_header(
                'Laporan Penjualan',
                'fa-money',
                (string)$data['actions_html'],
                'Periode: <b id="mmPeriodLabel">' . mikhmon_e((string)$data['period_label'])
                . '</b> &nbsp;|&nbsp; <span id="mmHeaderSummary"><b>' . number_format((int)$data['filter_total'], 0, ',', '.')
                . '</b> transaksi · <b>' . mikhmon_e((string)$data['filter_sum_fmt'])
                . '</b></span> &nbsp;|&nbsp; <span id="mmPageSourceWrap">' . mikhmon_source_badge((array)$data['status']) . '</span>',
            );
        }
        if (function_exists('mikhmon_pager')) {
            $data['pager_html'] = mikhmon_pager((int)$data['total'], (int)$data['page'], (int)$data['per_page'], (string)$data['base_url']);
        }
        if (function_exists('mikhmon_csrf_field')) {
            $data['csrf_field'] = mikhmon_csrf_field();
        } else {
            $data['csrf_field'] = '';
        }
        $data['source_badge'] = function_exists('mikhmon_source_badge') ? mikhmon_source_badge((array)$data['status']) : '';
        $data['sync_servers'] = empty($data['cached_hotspot_fresh']);
        $salesSync = dirname(__DIR__, 3) . '/public/js/sales-sync.js';
        $data['sales_sync_ver'] = is_file($salesSync) ? (string)filemtime($salesSync) : '1';

        return $this->render('pages.report.selling', $data);
    }

    /**
     * @param array<string,mixed> $data
     */
    private function actions(array $data): string
    {
        $e = static function ($value): string {
            return function_exists('mikhmon_e') ? mikhmon_e($value) : htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        };
        return '<a class="btn bg-primary" href="#mmSyncModal"><i class="fa fa-refresh"></i> Sinkronisasi</a>'
            . ' <a class="btn bg-primary" id="mmBtnCsv" href="' . $e($data['csv_url']) . '"><i class="fa fa-download"></i> CSV</a>'
            . ' <a class="btn bg-primary" id="mmBtnPrint" target="_blank" rel="noopener" href="' . $e($data['print_url']) . '"><i class="fa fa-print"></i> Print</a>'
            . ' <a class="btn bg-danger" href="#deleteModal"><i class="fa fa-trash"></i> Hapus</a>';
    }
}
