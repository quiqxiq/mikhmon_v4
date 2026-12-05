<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Dashboard async fragment views (dashboard/aload.php?load=...).
 */
final class DashboardAjaxViewTest extends TestCase
{
    public function testServersFragmentRendersRowsAndErrors(): void
    {
        $html = view('pages.dashboard.ajax.servers', [
            'rows' => [[
                'name' => 'srv-1',
                'today_count' => 2,
                'today_sum_fmt' => 'Rp 8.000',
                'month_count' => 10,
                'month_sum_fmt' => 'Rp 45.000',
                'specific_users' => 3,
                'all_users' => 2,
                'total_users' => 5,
                'active_users' => 1,
            ]],
            'session' => 'demo',
            'error' => '',
        ])->render();
        $this->assertStringContainsString('id="mmServerCards"', $html);
        $this->assertStringContainsString('srv-1', $html);
        $this->assertStringContainsString('Rp 8.000', $html);
        $this->assertStringContainsString('Today:', $html);
        $this->assertStringContainsString('Total User:', $html);
        $this->assertStringContainsString('Active User:', $html);
        $this->assertStringContainsString('5', $html);
        $this->assertStringContainsString('1', $html);

        $error = view('pages.dashboard.ajax.servers', [
            'rows' => [],
            'session' => 'demo',
            'error' => '<script>alert(1)</script>',
        ])->render();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $error);
        $this->assertStringContainsString('Data server gagal dimuat', $error);
    }

    public function testHotspotSysresourceAndLogsFragmentsRender(): void
    {
        $hotspot = view('pages.dashboard.ajax.hotspot', [
            'users' => ['count' => 10, 'unit' => 'items'],
            'active' => ['count' => 2, 'unit' => 'items'],
            'session' => 'demo',
        ])->render();
        $this->assertStringContainsString('id="r_2"', $hotspot);
        $this->assertStringContainsString('10', $hotspot);

        $sys = view('pages.dashboard.ajax.sysresource', [
            'clock' => ['date' => 'dec/05/2026', 'time' => '02:00:00', 'uptime' => '1d'],
            'resource' => ['board_name' => 'RB', 'model' => 'RB750', 'version' => '7.16', 'cpu_load' => '3', 'free_memory' => '100 MB', 'free_hdd' => '1 GB'],
        ])->render();
        $this->assertStringContainsString('id="r_1"', $sys);
        $this->assertStringContainsString('RB750', $sys);

        $logs = view('pages.dashboard.ajax.logs', [
            'rows' => [['time' => '02:00', 'user' => 'user-1', 'message' => 'logged in']],
            'log_height' => '350px',
            'session' => 'demo',
        ])->render();
        $this->assertStringContainsString('id="r_3"', $logs);
        $this->assertStringContainsString('user-1', $logs);
    }
}
