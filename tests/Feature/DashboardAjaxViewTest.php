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
