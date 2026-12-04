<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Print report + dashboard income fragment (Phase 5 batch 4b).
 */
final class PrintReportViewTest extends TestCase
{
    public function testPrintPageRendersRowsAndTotals(): void
    {
        $html = view('pages.report.print', [
            'hotspot_name' => 'demo-router',
            'currency' => 'Rp',
            'total' => 2,
            'sum' => 30000.0,
            'sum_fmt' => 'Rp 30.000',
            'rows' => [
                [
                    'date_key' => '2026-12-05',
                    'time_key' => '02:00:00',
                    'server_name' => 'srv-1',
                    'username' => 'user-1',
                    'profile' => '1 Hari',
                    'sale_comment' => '<script>alert(1)</script>',
                    'price_fmt' => 'Rp 10.000',
                ],
                [
                    'date_key' => '2026-12-05',
                    'time_key' => '03:00:00',
                    'server_name' => 'srv-1',
                    'username' => 'user-2',
                    'profile' => '1 Hari',
                    'sale_comment' => '',
                    'price_fmt' => 'Rp 20.000',
                ],
            ],
            'cap' => 20000,
            'period_label' => 'Semua data',
            'csv_url' => './process/export_sales.php?report=selling&session=demo&token=x',
            'back_url' => './?report=selling&session=demo',
        ])->render();

        $this->assertStringContainsString('demo-router — Laporan Penjualan', $html);
        $this->assertStringContainsString('user-1', $html);
        $this->assertStringContainsString('Rp 30.000', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testPrintLayoutWrapsContent(): void
    {
        $html = view('layouts.print', [
            'title' => 'Laporan Penjualan - demo',
            'content' => '<table id="print-table"></table>',
        ])->render();

        $this->assertStringContainsString('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('<title>Laporan Penjualan - demo</title>', $html);
        $this->assertStringContainsString('<table id="print-table"></table>', $html);
        $this->assertStringContainsString('@media print', $html);
    }

    public function testIncomePanelEnabledAndDisabled(): void
    {
        $enabled = view('pages.dashboard.partials.income-live', [
            'session' => 'demo',
            'currency' => 'Rp',
            'disabled' => false,
            'today' => '10.000',
            'month' => '100.000',
            'today_count' => '1',
            'month_count' => '10',
            'empty' => false,
            'db_error' => '',
        ])->render();
        $this->assertStringContainsString('id="r_4"', $enabled);
        $this->assertStringContainsString('Rp 10.000', $enabled);
        $this->assertStringContainsString('10 voucher', $enabled);

        $disabled = view('pages.dashboard.partials.income-live', [
            'session' => 'demo',
            'currency' => 'Rp',
            'disabled' => true,
            'today' => '0',
            'month' => '0',
            'today_count' => '0',
            'month_count' => '0',
            'empty' => true,
            'db_error' => '',
        ])->render();
        $this->assertStringContainsString('Live report dinonaktifkan', $disabled);
    }
}
