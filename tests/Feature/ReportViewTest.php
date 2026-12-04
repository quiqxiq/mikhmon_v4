<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Report views converted in Phase 5 batch 4a (user log + resume report).
 */
final class ReportViewTest extends TestCase
{
    public function testUserLogViewRendersRowsAndEscapes(): void
    {
        $html = view('pages.report.userlog', [
            'session' => 'demo',
            'date_key' => null,
            'month_key' => null,
            'q' => '',
            'server_filter' => '',
            'server_options' => [['value' => 'all', 'label' => 'Semua']],
            'cached_hotspot_fresh' => true,
            'rows' => [[
                'date_key' => '2026-12-05',
                'time_key' => '02:00:00',
                'server_name' => 'demo-server',
                'username' => 'user-1',
                'profile' => '1 Hari',
                'address' => '192.168.88.10',
                'mac' => 'AA:BB:CC:DD:EE:FF',
                'validity' => '1d',
                'sale_comment' => '<script>alert(1)</script>',
            ]],
            'total' => 1,
            'page' => 1,
            'per_page' => 50,
            'base_url' => './?report=userlog&session=demo',
            'period_label' => 'Semua data',
            'csv_url' => './process/export_sales.php?report=userlog&session=demo&token=x',
            'page_header' => '',
            'pager_html' => '',
            'empty_html' => '',
        ])->render();

        $this->assertStringContainsString('Riwayat Penjualan', $html);
        $this->assertStringContainsString('user-1', $html);
        $this->assertStringContainsString('demo-server', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testResumeReportViewRendersChartConfig(): void
    {
        $html = view('pages.report.resume', [
            'title' => 'Selling Report Nov 2026',
            'subtitle' => 'Total 10 vcr : Rp 100.000',
            'chart_series' => [['01 Nov 3vcr', 30000.0], ['02 Nov 7vcr', 70000.0]],
            'theme' => 'dark',
            'db_error' => '',
        ])->render();

        $this->assertStringContainsString('Resume Report', $html);
        $this->assertStringContainsString('Selling Report Nov 2026', $html);
        $this->assertStringContainsString('01 Nov 3vcr', $html);
        $this->assertStringContainsString('hc.dark.js', $html);
    }
}
