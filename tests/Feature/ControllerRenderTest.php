<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DhcpController;
use App\Http\Controllers\HotspotController;
use App\Http\Controllers\SystemController;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/routeros_api.class.php';

/**
 * Controllers converted in Phase 5 batch 1: about, login and system scheduler.
 */
final class ControllerRenderTest extends TestCase
{
    public function testAboutControllerRendersVersionInformation(): void
    {
        $html = (new AboutController())->show();

        $this->assertStringContainsString('About MIKHMON', $html);
        $this->assertStringContainsString('GHAIB.NET Edition', $html);
    }

    public function testAuthControllerRendersLoginFormWithServerError(): void
    {
        $html = (new AuthController())->showLogin('<div class="bg-danger">Invalid username or password.</div>');

        $this->assertStringContainsString('name="user"', $html);
        $this->assertStringContainsString('<div class="bg-danger">Invalid username or password.</div>', $html);
    }

    public function testSystemControllerRendersSchedulerRows(): void
    {
        $api = new class () extends \RouterosAPI {
            /**
             * @param string $com
             * @param array<string,mixed> $arr
             * @return array<int,array<string,string>>
             */
            public function comm($com, $arr = [])
            {
                return [
                    [
                        '.id' => '*1',
                        'name' => 'daily-backup',
                        'start-date' => 'dec/04/2026',
                        'start-time' => '02:00:00',
                        'interval' => '1d',
                        'next-run' => 'dec/05/2026 02:00:00',
                        'run-count' => '3',
                        'comment' => 'nightly backup',
                        'disabled' => 'false',
                    ],
                ];
            }
        };

        $html = (new SystemController())->scheduler($api, 'demo');

        $this->assertStringContainsString('daily-backup', $html);
        $this->assertStringContainsString('System Scheduler 1 item', $html);
        $this->assertStringContainsString('nightly backup', $html);
    }

    public function testSystemControllerEscapesSchedulerNames(): void
    {
        $api = new class () extends \RouterosAPI {
            /**
             * @param string $com
             * @param array<string,mixed> $arr
             * @return array<int,array<string,string>>
             */
            public function comm($com, $arr = [])
            {
                return [
                    [
                        '.id' => '*1',
                        'name' => '<script>alert(1)</script>',
                        'start-date' => '',
                        'start-time' => '',
                        'interval' => '',
                        'next-run' => '',
                        'run-count' => '0',
                        'comment' => '',
                        'disabled' => 'false',
                    ],
                ];
            }
        };

        $html = (new SystemController())->scheduler($api, 'demo');

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testHotspotControllerRendersLogRows(): void
    {
        $api = new class () extends \RouterosAPI {
            /**
             * @param string $com
             * @param array<string,mixed> $arr
             * @return array<int,array<string,string>>
             */
            public function comm($com, $arr = [])
            {
                return [
                    ['time' => '10:00:00', 'message' => '->:user (1.2.3.4): logged in'],
                ];
            }
        };

        $html = (new HotspotController())->log($api);

        $this->assertStringContainsString('10:00:00', $html);
        $this->assertStringContainsString('user (1.2.3.4)', $html);
        $this->assertStringContainsString('logged in', $html);
    }

    public function testDhcpControllerRendersLeases(): void
    {
        $api = new class () extends \RouterosAPI {
            /**
             * @param string $com
             * @param array<string,mixed> $arr
             * @return array<int,array<string,string>>
             */
            public function comm($com, $arr = [])
            {
                return [
                    [
                        '.id' => '*1',
                        'address' => '192.168.88.10',
                        'mac-address' => 'AA:BB:CC:DD:EE:FF',
                        'server' => 'dhcp-hotspot',
                        'active-address' => '192.168.88.10',
                        'active-mac-address' => 'AA:BB:CC:DD:EE:FF',
                        'host-name' => 'android-1',
                        'status' => 'bound',
                        'dynamic' => 'true',
                    ],
                ];
            }
        };

        $html = (new DhcpController())->leases($api);

        $this->assertStringContainsString('192.168.88.10', $html);
        $this->assertStringContainsString('AA:BB:CC:DD:EE:FF', $html);
        $this->assertStringContainsString('DHCP Leases 1 item', $html);
    }
}
