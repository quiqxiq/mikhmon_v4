<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Report\ResumeReportService;
use App\Services\Report\UserLogService;

/**
 * Report pages (Phase 5 batch 4a: user log + resume report).
 */
final class ReportController extends Controller
{
    /**
     * @param array<string,mixed> $query
     */
    public function userlog(string $session, array $query = []): string
    {
        $service = new UserLogService();
        $data = $service->build($session, $query);
        if (!empty($data['redirect'])) {
            return "<script>window.location='./admin.php?id=sessions'</script>";
        }

        $pageData = $data['data'];
        $data['rows'] = $pageData['rows'];
        $data['total'] = (int)$pageData['total'];
        $data['page'] = (int)$pageData['page'];
        $data['per_page'] = (int)$pageData['perPage'];
        unset($data['data']);

        if (function_exists('mikhmon_page_header')) {
            $data['page_header'] = mikhmon_page_header(
                'User Log',
                'fa-users',
                '<a class="btn bg-primary" href="' . mikhmon_e((string)$data['csv_url']) . '"><i class="fa fa-download"></i> CSV</a>',
                'Periode: <b>' . mikhmon_e((string)$data['period_label']) . '</b>',
            );
        }
        if (function_exists('mikhmon_pager')) {
            $data['pager_html'] = mikhmon_pager($data['total'], $data['page'], $data['per_page'], (string)$data['base_url']);
        }
        if (function_exists('mikhmon_empty_state')) {
            $data['empty_html'] = mikhmon_empty_state(
                'Belum ada data',
                'Belum ada record penjualan yang tersimpan untuk filter ini. Jalankan sinkronisasi dari halaman Laporan Penjualan.',
            );
        }

        return $this->render('pages.report.userlog', $data);
    }

    /**
     * @param array<string,mixed> $query
     */
    public function resume(string $session, array $query = []): string
    {
        $service = new ResumeReportService();
        $data = $service->build($session, $query);
        $data['theme'] = (string)($query['theme'] ?? 'dark');
        $series = [];
        foreach ((array)$data['series'] as $point) {
            $series[] = [$point['label'], $point['value']];
        }
        $data['chart_series'] = $series;

        return $this->render('pages.report.resume', $data);
    }
}
