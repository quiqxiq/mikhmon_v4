<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Selling report page (Phase 5 batch 4c): DB table and live-fallback variants.
 */
final class SellingViewTest extends TestCase
{
    /**
     * @return array<string,mixed>
     */
    private function data(bool $live): array
    {
        return [
            'session' => 'demo',
            'currency' => 'Rp',
            'decimals' => 0,
            'csrf' => 'csrf-token',
            'period_label' => 'Semua data',
            'notice_html' => '',
            'page_header' => '<section class="mm-page-head"><h1>Laporan Penjualan</h1></section>',
            'filter_total' => 2,
            'filter_sum_fmt' => 'Rp 30.000',
            'stats_month_fmt' => 'Rp 100.000',
            'stats_today_fmt' => 'Rp 10.000',
            'stats_total_sum_fmt' => 'Rp 200.000',
            'stats_today_count' => 1,
            'stats_total_count' => 20,
            'delta' => 5000.0,
            'delta_pct' => 5.5,
            'delta_abs_fmt' => 'Rp 5.000',
            'month_options' => [1 => 'Januari', 12 => 'Desember'],
            'year_options' => ['2026'],
            'server_options' => [['value' => 'srv-1', 'label' => 'srv-1']],
            'cached_hotspot_fresh' => true,
            'sync_servers' => false,
            'use_live_fallback' => $live,
            'status' => ['empty' => false, 'in_sync' => true, 'db' => ['total' => 2, 'missing' => 0], 'router' => ['records' => 2, 'complete' => true]],
            'rows' => [[
                'date_key' => '2026-12-05',
                'time_key' => '02:00:00',
                'server_name' => 'srv-1',
                'username' => 'user-1',
                'profile' => '1 Hari',
                'sale_comment' => '<script>alert(1)</script>',
                'price_fmt' => 'Rp 10.000',
            ]],
            'total' => 2,
            'page' => 1,
            'per_page' => 50,
            'pager_html' => '<nav class="mm-pager">pages</nav>',
            'base_url' => './?report=selling&session=demo',
            'csrf_field' => '<input type="hidden" name="csrf" value="csrf-token">',
            'source_badge' => '<span class="mm-badge">in sync</span>',
            'month_key' => null,
            'month_name' => '',
            'date_from' => null,
            'date_to' => null,
            'year' => '',
            'q' => '',
            'server_filter' => '',
            'auto_reload_ms' => 10000,
            'sales_sync_ver' => '1',
        ];
    }

    public function testSellingViewRendersDbTableVariant(): void
    {
        $html = view('pages.report.selling', $this->data(false))->render();

        $this->assertStringContainsString('Laporan Penjualan', $html);
        $this->assertStringContainsString('id="mmKpiMonthValue"', $html);
        $this->assertStringContainsString('id="mmDbBody"', $html);
        $this->assertStringContainsString('user-1', $html);
        $this->assertStringContainsString('js/selling-db.js', $html);
        $this->assertStringContainsString('js/sales-sync.js', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testSellingViewRendersLiveFallbackVariant(): void
    {
        $html = view('pages.report.selling', $this->data(true))->render();

        $this->assertStringContainsString('id="mmLiveSales"', $html);
        $this->assertStringContainsString('js/selling-live.js', $html);
        $this->assertStringNotContainsString('id="mmDbBody"', $html);
        $this->assertStringContainsString('window.mmSellingConfig', $html);
    }
}
