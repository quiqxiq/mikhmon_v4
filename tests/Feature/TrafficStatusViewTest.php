<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\StatusController;
use App\Http\Controllers\TrafficController;
use PHPUnit\Framework\TestCase;
use RouterosAPI;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/routeros_api.class.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/formatbytesbites.php';

/**
 * Traffic monitor and standalone status pages (Phase 5 batch 5).
 *
 * Views are rendered with plain arrays and controllers with an in-memory fake
 * RouterosAPI so no shell, session or real router is required.
 */
final class TrafficStatusViewTest extends TestCase
{
    /**
     * @param callable(string,array<string,mixed>):mixed $handler
     */
    private function fakeApi(callable $handler): RouterosAPI
    {
        return new class ($handler) extends RouterosAPI {
            /** @var callable */
            private $handler;

            /**
             * @param callable(string,array<string,mixed>):mixed $handler
             */
            public function __construct(callable $handler)
            {
                $this->connected = true;
                $this->handler = $handler;
            }

            /**
             * @param string $com
             * @param array<string,mixed> $arr
             * @return mixed
             */
            public function comm($com, $arr = [])
            {
                return ($this->handler)($com, $arr);
            }
        };
    }

    /**
     * @return array<string,mixed>
     */
    private function monitorData(): array
    {
        return [
            'session' => 'demo',
            'interfaces' => ['ether1', 'wlan1'],
            'selected' => 'ether1',
            'auto_reload_ms' => 10000,
            'traffic_monitor_label' => 'Traffic Monitor',
            'interface_label' => 'Interface',
            'loading_interface_label' => 'Loading Interface',
            'select_interface_label' => 'Select Interface',
        ];
    }

    /**
     * @return array<string,string>
     */
    private function statusLabels(): array
    {
        return [
            'title' => 'Status Voucher',
            'code' => 'User/Kode Voucher',
            'profile' => 'Paket',
            'uptime' => 'Lama Terhubung',
            'usage' => 'Pemakaian Data',
            'remaining' => 'Sisa Data',
            'validity' => 'Masa Aktif',
            'start' => 'Dari',
            'end' => 'Sampai',
            'not_registered' => 'tidak terdaftar.',
            'expired' => 'sudah kadaluarsa.',
            'date' => 'Tanggal',
            'check' => 'Cek Status',
            'day' => ' Hari',
            'hour' => ' Jam',
            'active_status' => 'Aktif',
            'expired_status' => 'Expired',
        ];
    }

    /**
     * @param array<string,mixed> $overrides
     * @return array<string,mixed>
     */
    private function statusData(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Status Voucher HS',
            'hotspotname' => 'HS',
            'theme' => 'light',
            'shared_version' => '1',
            'modern_version' => '2',
            'labels' => $this->statusLabels(),
            'today' => '05-12-2026',
            'requested' => 'vc1',
            'notice' => '',
            'rows' => [
                ['label' => 'User/Kode Voucher', 'value' => 'vc1'],
                ['label' => 'Paket', 'value' => '1d'],
            ],
        ], $overrides);
    }

    public function testTrafficMonitorViewRendersSelectorChartAndConfig(): void
    {
        $html = view('pages.traffic.monitor', $this->monitorData())->render();

        $this->assertStringContainsString('id="d_interface"', $html);
        $this->assertStringContainsString('id="trafficMonitor"', $html);
        $this->assertStringContainsString('window.mmTrafficMonitorConfig', $html);
        $this->assertStringContainsString('reloadMs: 10000', $html);
        $this->assertStringContainsString('js/traffic-monitor.js', $html);
        $this->assertStringContainsString('[1] ether1', $html);
        $this->assertStringContainsString('[2] wlan1', $html);
        $this->assertStringContainsString('value="ether1" selected', $html);
        $this->assertStringContainsString('Select Interface', $html);
        $this->assertStringContainsString('Loading Interface', $html);
    }

    public function testTrafficMonitorControllerSelectsConfiguredInterface(): void
    {
        $api = $this->fakeApi(static function (string $command): array {
            if ($command === '/interface/print') {
                return [['name' => 'ether1'], ['name' => 'wlan1']];
            }

            return [];
        });

        $html = (new TrafficController())->monitor([
            'API' => $api,
            'session' => 'demo',
            'iface' => '2',
            'areload' => '5',
        ]);

        $this->assertStringContainsString('value="wlan1" selected', $html);
        $this->assertStringContainsString('reloadMs: 5000', $html);
        $this->assertStringContainsString('session: "demo"', $html);
        $this->assertStringContainsString('id="trafficMonitor"', $html);
    }

    public function testTrafficMonitorViewEscapesInterfaceNames(): void
    {
        $data = $this->monitorData();
        $data['interfaces'] = ['<script>alert(1)</script>'];
        $data['selected'] = '<script>alert(1)</script>';

        $html = view('pages.traffic.monitor', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testTrafficDataEndpointReturnsLegacyJsonPayload(): void
    {
        $seen = [];
        $api = $this->fakeApi(static function (string $command, array $params) use (&$seen): array {
            $seen = ['command' => $command, 'params' => $params];
            if ($command === '/interface/monitor-traffic') {
                return [['tx-bits-per-second' => '1000', 'rx-bits-per-second' => '2000']];
            }

            return [];
        });

        $json = (new TrafficController())->data([
            'API' => $api,
            'session' => 'demo',
            'iface' => 'ether1',
        ]);
        $payload = json_decode($json, true);

        $this->assertSame('/interface/monitor-traffic', $seen['command']);
        $this->assertSame('ether1', $seen['params']['interface']);
        $this->assertSame([
            ['name' => 'Tx', 'data' => ['1000']],
            ['name' => 'Rx', 'data' => ['2000']],
        ], $payload);
    }

    public function testTrafficDataEndpointReturnsEmptyArrayWhenRouterOffline(): void
    {
        $json = (new TrafficController())->data([
            'API' => new RouterosAPI(),
            'session' => 'demo',
            'iface' => 'ether1',
        ]);

        $this->assertSame('[]', $json);
    }

    public function testStatusIndexViewRendersLookupFormAndDetails(): void
    {
        $html = view('pages.status.index', $this->statusData())->render();

        $this->assertStringContainsString('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('id="date1"', $html);
        $this->assertStringContainsString('Tanggal : 05-12-2026', $html);
        $this->assertStringContainsString('name="nama"', $html);
        $this->assertStringContainsString('action=""', $html);
        $this->assertStringContainsString('Cek Status', $html);
        $this->assertStringContainsString('class="login-box"', $html);
        $this->assertStringContainsString('mm-theme-light', $html);
        $this->assertStringContainsString('User Details', $html);
        $this->assertStringContainsString('vc1', $html);
        $this->assertStringContainsString('1d', $html);
    }

    public function testStatusIndexViewEscapesVoucherName(): void
    {
        $data = $this->statusData([
            'requested' => '<script>alert(1)</script>',
            'notice' => 'tidak terdaftar.',
        ]);

        $html = view('pages.status.index', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testStatusControllerIndexRendersExpiredVoucher(): void
    {
        $api = $this->fakeApi(static function (string $command): array {
            if ($command === '/ip/hotspot/user/print') {
                return [[
                    '.id' => '*1',
                    'name' => 'vc1',
                    'profile' => '1d',
                    'comment' => 'dec/31/2026',
                    'uptime' => '1h',
                    'bytes-in' => '100',
                    'bytes-out' => '200',
                    'limit-uptime' => '1s',
                    'limit-bytes-total' => '0',
                ]];
            }
            if ($command === '/ip/hotspot/user/profile/print') {
                return [['on-login' => 'a,b,c,1d,,x']];
            }

            return [];
        });

        $html = (new StatusController())->index([
            'session' => 'demo',
            'hotspotname' => 'HS',
            'currency' => 'Rp',
            'API' => $api,
            'post' => ['nama' => 'vc1'],
        ]);

        $this->assertStringContainsString('sudah kadaluarsa.', $html);
        $this->assertStringContainsString('Expired', $html);
        $this->assertStringContainsString('Status Voucher', $html);
        $this->assertStringContainsString('User Details', $html);
        $this->assertStringContainsString('1d', $html);
    }

    public function testStatusControllerIndexShowsNotRegisteredForUnknownVoucher(): void
    {
        $api = $this->fakeApi(static function (): array {
            return [];
        });

        $html = (new StatusController())->index([
            'session' => 'demo',
            'hotspotname' => 'HS',
            'currency' => 'Rp',
            'API' => $api,
            'post' => ['nama' => 'ghost'],
        ]);

        $this->assertStringContainsString('tidak terdaftar.', $html);
        $this->assertStringContainsString('ghost', $html);
        $this->assertStringNotContainsString('User Details', $html);
    }

    public function testStatusControllerIndexRendersActiveVoucher(): void
    {
        $api = $this->fakeApi(static function (string $command): array {
            if ($command === '/ip/hotspot/user/print') {
                return [[
                    'name' => 'vc2',
                    'profile' => '1d',
                    'comment' => 'dec/31/2026',
                    'uptime' => '1h',
                    'bytes-in' => '100',
                    'bytes-out' => '200',
                    'limit-uptime' => '1d',
                    'limit-bytes-total' => '1073741824',
                ]];
            }
            if ($command === '/ip/hotspot/user/profile/print') {
                return [['on-login' => 'a,b,c,7d,,x']];
            }

            return [];
        });

        $html = (new StatusController())->index([
            'session' => 'demo',
            'hotspotname' => 'HS',
            'currency' => 'Rp',
            'API' => $api,
            'post' => ['nama' => 'vc2'],
        ]);

        $this->assertStringContainsString('Sisa Data', $html);
        $this->assertStringContainsString('Masa Aktif', $html);
        $this->assertStringContainsString('Hari', $html);
        $this->assertStringContainsString('Sampai', $html);
        $this->assertStringContainsString('Aktif', $html);
        $this->assertStringNotContainsString('sudah kadaluarsa.', $html);
    }

    public function testStatusControllerIndexUsesEnglishLabelsForForeignCurrency(): void
    {
        $api = $this->fakeApi(static function (string $command): array {
            if ($command === '/ip/hotspot/user/print') {
                return [[
                    'name' => 'vc2',
                    'profile' => '1d',
                    'comment' => 'dec/31/2026',
                    'limit-uptime' => '1d',
                    'limit-bytes-total' => '',
                ]];
            }

            return [];
        });

        $html = (new StatusController())->index([
            'session' => 'demo',
            'hotspotname' => 'HS',
            'currency' => 'USD',
            'API' => $api,
            'post' => ['nama' => 'vc2'],
        ]);

        $this->assertStringContainsString('Data Remaining', $html);
        $this->assertStringContainsString('Active', $html);
        $this->assertStringContainsString('Unlimited', $html);
    }

    public function testPingViewRendersCardAndEscapesDetail(): void
    {
        $html = view('pages.status.ping', [
            'title' => 'Ping Test [192.168.88.1:8728]',
            'host' => '192.168.88.1',
            'port' => 8728,
            'tone' => 'text-warning',
            'headline' => 'Ping Timeout / Tidak Terhubung',
            'detail' => '<script>alert(1)</script>',
            'lines' => ['Pastikan IP/port benar, service API MikroTik aktif, dan jaringan/VPN terhubung.'],
            'ok_ms' => null,
        ])->render();

        $this->assertStringContainsString('id="pingX"', $html);
        $this->assertStringContainsString('class="card-title"', $html);
        $this->assertStringContainsString('Host : 192.168.88.1', $html);
        $this->assertStringContainsString('Port : 8728', $html);
        $this->assertStringContainsString('onclick="closeX()"', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testPingControllerReturnsEmptyResponseWithoutPingFlag(): void
    {
        $_SESSION['mikhmon'] = 'admin';

        try {
            $html = (new StatusController())->ping(['ping' => '', 'ip' => '192.168.88.1']);

            $this->assertSame('', $html);
        } finally {
            unset($_SESSION['mikhmon']);
        }
    }

    public function testPingControllerRejectsInvalidAddress(): void
    {
        $_SESSION['mikhmon'] = 'admin';

        try {
            $html = (new StatusController())->ping([
                'ping' => '1',
                'session' => '',
                'ip' => '[::1]:70000',
            ]);

            $this->assertStringContainsString('Format alamat tidak valid.', $html);
            $this->assertStringContainsString('id="pingX"', $html);
        } finally {
            unset($_SESSION['mikhmon']);
        }
    }

    public function testStatusControllerExpiryFallsBackToSchedulerNextRun(): void
    {
        $api = $this->fakeApi(static function (string $command): array {
            if ($command === '/ip/hotspot/user/print') {
                return [['name' => 'sch1', 'comment' => 'promo']];
            }
            if ($command === '/sys/sch/print') {
                return [['next-run' => 'dec/31/2026 23:59:59']];
            }

            return [];
        });

        $html = (new StatusController())->expiry([
            'session' => 'demo',
            'hotspotname' => 'HS',
            'name' => 'sch1',
            'API' => $api,
        ]);

        $this->assertStringContainsString('id="exp"', $html);
        $this->assertStringContainsString('dec/31/2026 23:59:59', $html);
        $this->assertStringContainsString('<title>Voucher-HS-sch1</title>', $html);
    }

    public function testExpiryViewEscapesExpiryComment(): void
    {
        $html = view('pages.status.expiry', [
            'title' => 'Voucher-HS-vc1',
            'hotspotname' => 'HS',
            'uname' => 'vc1',
            'expiry' => '<script>alert(1)</script>',
        ])->render();

        $this->assertStringContainsString('id="exp"', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }
}
