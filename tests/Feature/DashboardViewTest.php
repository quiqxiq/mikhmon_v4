<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Dashboard home view (Phase 5 batch 3).
 */
final class DashboardViewTest extends TestCase
{
    /**
     * @return array<string,mixed>
     */
    private function data(): array
    {
        return [
            'session' => 'demo',
            'clock' => ['date' => 'dec/05/2026', 'time' => '02:00:00', 'uptime' => '1d 02:00:00'],
            'resource' => [
                'board_name' => 'RB750Gr3',
                'model' => 'RB750Gr3',
                'version' => '7.16.2',
                'cpu_load' => '5',
                'free_memory' => '100 MB',
                'free_hdd' => '1 GB',
            ],
            'users' => ['count' => 10, 'unit' => 'items'],
            'active' => ['count' => 2, 'unit' => 'items'],
            'ppp' => [
                'profiles' => 3, 'profiles_unit' => 'items',
                'secrets' => 4, 'secrets_unit' => 'items',
                'active' => 1, 'active_unit' => 'item',
                'nonactive' => 2, 'nonactive_unit' => 'items',
            ],
            'income' => [
                'visible' => true,
                'currency' => 'Rp',
                'today' => '1.000',
                'month' => '10.000',
                'today_count' => 2,
                'month_count' => 20,
                'empty' => false,
            ],
            'interface' => 'ether1',
            'interfaces' => ['ether1', 'ether2'],
            'auto_reload_ms' => 10000,
            'log_height' => '350px',
            'refresh' => false,
        ];
    }

    public function testDashboardViewRendersAllCardsAndConfig(): void
    {
        $html = view('pages.dashboard.home', $this->data())->render();

        $this->assertStringContainsString('id="r_1"', $html);
        $this->assertStringContainsString('id="r_2"', $html);
        $this->assertStringContainsString('id="r_ppp"', $html);
        $this->assertStringContainsString('id="mmServerCards"', $html);
        $this->assertStringContainsString('id="trafficMonitor"', $html);
        $this->assertStringContainsString('id="d_interface"', $html);
        $this->assertStringContainsString('ether2', $html);
        $this->assertStringContainsString('mmTrafficConfig', $html);
        $this->assertStringContainsString('mmServerCardsConfig', $html);
        $this->assertStringContainsString('RB750Gr3', $html);
        $this->assertStringContainsString('10.000', $html);
        $this->assertStringContainsString('ether1', $html);
    }

    public function testDashboardViewEscapesRouterData(): void
    {
        $data = $this->data();
        $data['resource']['board_name'] = '<script>alert(1)</script>';

        $html = view('pages.dashboard.home', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }
    public function testDashboardGridKeepsCardsInTheirColumns(): void
    {
        $html = view('pages.dashboard.home', $this->data())->render();

        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?><body>' . $html . '</body>');
        $xpath = new \DOMXPath($dom);

        $count = static function (string $query) use ($xpath): int {
            return $xpath->query($query)->length;
        };

        // Left column: hotspot KPI, per-server cards, PPP, traffic chart.
        $this->assertSame(1, $count('//div[contains(@class,"col-8")]//div[@id="r_2"]'));
        $this->assertSame(1, $count('//div[contains(@class,"col-8")]//div[@id="mmServerCards"]'));
        $this->assertSame(1, $count('//div[contains(@class,"col-8")]//div[@id="r_ppp"]'));
        $this->assertSame(1, $count('//div[contains(@class,"col-8")]//div[@id="trafficMonitor"]'));
        // Right column: income today card and hotspot log.
        $this->assertSame(1, $count('//div[contains(@class,"col-4")]//div[@id="r_4"]'));
        $this->assertSame(1, $count('//div[contains(@class,"col-4")]//div[@id="r_3"]'));
    }

    public function testDashboardInterfaceListKeepsOnlyEthernet(): void
    {
        $names = \App\Services\Dashboard\DashboardService::ethernetInterfaceNames([
            ['name' => 'ether1', 'type' => 'ether'],
            ['name' => 'wlan1', 'type' => 'wlan'],
            ['name' => 'bridge-local', 'type' => 'bridge'],
            ['name' => 'vlan10', 'type' => 'vlan'],
            ['name' => 'ether2'],
            ['name' => 'ether1', 'type' => 'ether'],
        ]);

        $this->assertSame(['ether1', 'ether2'], $names);
    }
}
