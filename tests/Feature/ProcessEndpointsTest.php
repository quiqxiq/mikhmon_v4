<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Database;
use App\Database\Migrator;
use App\Http\Controllers\Endpoints\DataEndpointController;
use App\Http\Controllers\Endpoints\LiveEndpointController;
use App\Http\Controllers\Endpoints\MutationEndpointController;
use App\Http\Controllers\Endpoints\SyncEndpointController;
use App\Http\Controllers\Endpoints\WebhookEndpointController;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/routeros_api.class.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/report_fallback.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/ui.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/router.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/formatbytesbites.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/timezone.php';
require_once __DIR__ . '/ProcessEndpointFixtures.php';

/**
 * Legacy process/ endpoints converted in Phase 5 batch 8.
 *
 * Covers the JSON/NDJSON/CSV/redirect response shapes with a fake RouterosAPI,
 * a fake RouterClient and a throwaway SQLite database.
 */
final class ProcessEndpointsTest extends TestCase
{
    private Database $db;

    /** @var array<int,string> */
    private array $tempFiles = [];

    /** @var array<int,string> */
    private array $lines = [];

    protected function setUp(): void
    {
        $this->tempFiles = [];
        $this->lines = [];
        $this->db = $this->tempDatabase();
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        foreach ($this->tempFiles as $file) {
            @unlink($file);
            @unlink($file . '-wal');
            @unlink($file . '-shm');
        }
        $this->tempFiles = [];
    }

    public function testWebhookJsonResponseShapes(): void
    {
        $controller = new WebhookEndpointController();
        $this->assertSame(
            '{"ok":false,"error":"POST required"}',
            $controller->handle(['method' => 'GET', 'db' => $this->db]),
        );
        $this->assertSame(
            '{"ok":false,"error":"session tidak valid"}',
            $controller->handle([
                'method' => 'POST',
                'db' => $this->db,
                '_GET' => ['session' => 'bad session'],
            ]),
        );

        $row = ['id' => 0, 'name' => 'alpha', 'webhook_token' => 'tok-alpha'];
        $base = [
            'method' => 'POST',
            'db' => $this->db,
            'session_row' => $row,
            '_GET' => ['session' => 'alpha'],
        ];
        $this->assertSame(
            '{"ok":false,"error":"token tidak valid"}',
            $controller->handle($base + ['token' => 'wrong']),
        );
        $this->assertSame(
            '{"ok":false,"error":"record tidak dapat diparse"}',
            $controller->handle($base + ['token' => 'tok-alpha', 'raw_body' => 'not-a-sales-record']),
        );

        $record = $this->salesRecord('alpha-user');
        $inserted = json_decode((string)$controller->handle(
            $base + ['token' => 'tok-alpha', 'raw_body' => $record],
        ), true);
        $this->assertSame([
            'ok' => true,
            'inserted' => true,
            'session' => 'alpha',
            'session_id' => 0,
        ], $inserted);

        $duplicate = json_decode((string)$controller->handle(
            $base + ['token' => 'tok-alpha', 'raw_body' => $record],
        ), true);
        $this->assertTrue($duplicate['ok']);
        $this->assertFalse($duplicate['inserted']);
    }

    public function testSyncEndpointValidationAndStatusShape(): void
    {
        $controller = new SyncEndpointController();

        $this->assertSame(
            ['ok' => false, 'error' => 'session tidak valid'],
            json_decode($controller->handle([
                'db' => $this->db,
                '_POST' => ['action' => 'status', 'session' => 'bad session'],
            ]), true),
        );
        $this->assertSame(
            ['ok' => false, 'error' => 'csrf token tidak valid'],
            json_decode($controller->handle([
                'db' => $this->db,
                '_POST' => ['action' => 'start', 'session' => 'alpha', 'csrf' => 'nope'],
            ]), true),
        );

        $status = json_decode($controller->status([
            'db' => $this->db,
            '_POST' => ['session' => 'alpha'],
        ]), true);
        $this->assertTrue($status['ok']);
        $this->assertSame('alpha', $status['session']);
        $this->assertArrayHasKey('db', $status);
        $this->assertArrayHasKey('router', $status);
        $this->assertArrayHasKey('csrf', $status);
    }

    public function testSyncStreamEmitsErrorLines(): void
    {
        $controller = new SyncEndpointController();

        $controller->stream([
            'db' => $this->db,
            'emit' => [$this, 'captureLine'],
            '_POST' => ['session' => 'bad session', 'csrf' => 'x'],
        ]);
        $this->assertSame(
            [['type' => 'error', 'error' => 'session tidak valid']],
            $this->decodedLines(),
        );

        $this->lines = [];
        $controller->stream([
            'db' => $this->db,
            'emit' => [$this, 'captureLine'],
            '_POST' => ['session' => 'alpha', 'csrf' => 'nope'],
        ]);
        $this->assertSame(
            [['type' => 'error', 'error' => 'csrf token tidak valid']],
            $this->decodedLines(),
        );
    }

    public function testLiveSalesSummaryAndRowShapes(): void
    {
        $client = new ProcessFakeRouterClient([
            ['.id' => '*1', 'name' => $this->salesRecord('user-1'), 'comment' => 'mikhmon'],
        ]);
        $controller = new LiveEndpointController();

        $controller->sales([
            'db' => $this->db,
            'client' => $client,
            'emit' => [$this, 'captureLine'],
            '_GET' => ['session' => 'alpha', 'summary' => '1', 'fresh' => '1'],
        ]);
        $summary = $this->decodedLines()[0];
        $this->assertTrue($summary['ok']);
        $this->assertSame('router', $summary['source']);
        $this->assertSame(1, $summary['count']);
        $this->assertSame(1, $summary['summary']['total_count']);
        $this->assertSame(5000.0, (float)$summary['summary']['total_sum']);

        $this->lines = [];
        $controller->sales([
            'db' => $this->db,
            'client' => $client,
            'emit' => [$this, 'captureLine'],
            '_GET' => ['session' => 'alpha', 'fresh' => '1'],
        ]);
        $decoded = $this->decodedLines();
        $this->assertSame(['meta', 'row', 'done'], array_column($decoded, 'type'));
        $row = $decoded[1]['data'];
        $this->assertSame('user-1', $row['username']);
        $this->assertSame(5000.0, (float)$row['price']);
        $this->assertArrayHasKey('name', $row);

        $this->lines = [];
        $controller->sales([
            'emit' => [$this, 'captureLine'],
            '_GET' => ['session' => 'bad session'],
        ]);
        $this->assertSame('{"type":"error","error":"session required"}', $this->lines[0]);
    }

    public function testLiveUsersAndHotspotRowShapes(): void
    {
        $controller = new LiveEndpointController();

        $controller->users([
            'db' => $this->db,
            'client' => new ProcessFakeRouterClient([[
                '.id' => '*1',
                'name' => 'vc-1',
                'password' => 'vc-1',
                'profile' => '1d',
                'mac-address' => 'AA:BB',
                'uptime' => '1h',
                'bytes-in' => 1024,
                'bytes-out' => 2048,
                'comment' => 'c1',
                'disabled' => 'false',
                'limit-uptime' => '1d',
                'limit-bytes-total' => 1048576,
            ]]),
            'emit' => [$this, 'captureLine'],
            '_GET' => ['session' => 'alpha', 'fresh' => '1'],
        ]);
        $decoded = $this->decodedLines();
        $this->assertSame(['meta', 'row', 'profiles', 'done'], array_column($decoded, 'type'));
        $this->assertSame('vc', $decoded[1]['data']['user_mode']);
        $this->assertArrayHasKey('bytes_in', $decoded[1]['data']);
        $this->assertArrayHasKey('limit_data', $decoded[1]['data']);
        $this->assertSame(1, $decoded[2]['data']['1d']);

        $this->lines = [];
        $controller->hotspot([
            'db' => $this->db,
            'client' => new ProcessFakeRouterClient([[
                '.id' => '*h1',
                'mac-address' => 'AA:BB',
                'address' => '10.0.0.2',
                'authorized' => 'true',
                'dynamic' => 'false',
                'DHCP' => 'true',
                'server' => 'srv',
                'comment' => 'c',
            ]]),
            'emit' => [$this, 'captureLine'],
            '_GET' => ['session' => 'alpha', 'fresh' => '1', 'type' => 'hosts'],
        ]);
        $decoded = $this->decodedLines();
        $this->assertSame(['meta', 'row', 'done'], array_column($decoded, 'type'));
        $this->assertSame('A H', $decoded[1]['data']['status_text']);
        $this->assertArrayNotHasKey('raw_authorized', $decoded[1]['data']);
    }

    public function testLiveCompareCacheShapes(): void
    {
        $controller = new LiveEndpointController();
        $this->assertSame(
            '{"ok":false,"error":"session tidak valid"}',
            $controller->compare(['_GET' => ['session' => 'bad session']]),
        );

        $missing = json_decode($controller->compare([
            'cache_file' => $this->tempPath() . '-missing.json',
            '_GET' => ['session' => 'alpha'],
        ]), true);
        $this->assertSame(['ok' => false, 'error' => 'belum ada data live'], $missing);

        $file = $this->tempPath() . '-compare.json';
        file_put_contents($file, json_encode(['router_total' => 10, 'matched' => 8]));
        $this->tempFiles[] = $file;
        $cached = json_decode($controller->compare([
            'cache_file' => $file,
            '_GET' => ['session' => 'alpha'],
        ]), true);
        $this->assertTrue($cached['ok']);
        $this->assertTrue($cached['cached']);
        $this->assertSame(10, $cached['router_total']);
    }

    public function testExportSalesCsvShapeAndTokenCheck(): void
    {
        $this->setCsrf('csv-token');
        $controller = new DataEndpointController();
        $out = fopen('php://temp', 'w+');
        $this->assertIsResource($out);
        $body = $controller->exportSales([
            'db' => $this->db,
            'out' => $out,
            '_GET' => ['token' => 'csv-token', 'session' => 'alpha', 'date_key' => '2026-12-04'],
        ]);
        $this->assertSame('', $body);
        rewind($out);
        $csv = (string)stream_get_contents($out);
        fclose($out);
        $lines = array_values(array_filter(explode("\n", $csv)));
        $this->assertSame(
            'date,time,server,username,profile,comment,address,mac,validity,price,name',
            $lines[0],
        );
        $this->assertStringContainsString('user-1', $lines[1]);
        $this->assertStringContainsString('5000', $lines[1]);

        $denied = $controller->exportSales([
            'db' => $this->db,
            'out' => fopen('php://temp', 'w+'),
            '_GET' => ['token' => 'wrong', 'session' => 'alpha'],
        ]);
        $this->assertSame('token tidak valid', $denied);
    }

    public function testDataEndpointValidationAndValidPriceFragment(): void
    {
        $controller = new DataEndpointController();
        $this->assertSame(
            '{"ok":false,"error":"session tidak valid"}',
            $controller->hotspotServers(['_GET' => ['session' => 'bad session']]),
        );
        $this->assertSame(
            '{"ok":false,"error":"session tidak valid"}',
            $controller->salesReportData(['_GET' => ['session' => 'bad session']]),
        );
        $this->assertSame(
            '{"ok":false,"error":"session tidak ditemukan"}',
            $controller->salesReportData(['db' => $this->db, '_GET' => ['session' => 'missing']]),
        );
        $this->assertSame(
            '{"ok":false,"error":"session required"}',
            $controller->profileSchedulers(['session' => '']),
        );

        $fragment = $controller->validPrice([
            'API' => new ProcessFakeRouterosApi([
                '/ip/hotspot/user/profile/print' => [[
                    '.id' => '*1',
                    'name' => 'profile-1d',
                    'on-login' => 'x,x,5000,1d,7000,y,2',
                ]],
            ]),
            'currency' => 'Rp',
            'validity_label' => 'Validity',
            'lock_label' => 'Lock',
            'price_label' => 'Price',
            'selling_price_label' => 'Selling Price',
            '_GET' => ['name' => 'profile-1d'],
        ]);
        $this->assertSame(
            '<b id="getdata">Validity : 1d | Price : Rp 5.000 | Selling Price : Rp 7.000'
            . ' | Lock : 2</b><span id="validity">1d</span> ',
            $fragment,
        );
    }

    public function testMutationRedirectFragments(): void
    {
        $_SESSION['ubp'] = 'profile-1d';
        $_SESSION['ubc'] = '';
        $_SESSION['report'] = '';
        $api = new ProcessFakeRouterosApi($this->mutationRouterRows());
        $controller = new MutationEndpointController();
        $base = ['API' => $api, 'session' => 'alpha'];

        $cases = [
            'removeHotspotUser' => [['remove-hotspot-user' => '*1'], 'hotspot=users&profile=profile-1d'],
            'enableHotspotUser' => [['enable-hotspot-user' => '*1'], 'hotspot=users&profile=profile-1d'],
            'disableHotspotUser' => [['disable-hotspot-user' => '*1'], 'hotspot=users&profile=profile-1d'],
            'removeHotspotUserByComment' => [['remove-hotspot-user-by-comment' => 'c1'], 'hotspot=users&profile=profile-1d'],
            'removeExpiredHotspotUser' => [['remove-hotspot-user-expired' => '1'], 'hotspot=users&profile=profile-1d'],
            'resetHotspotUser' => [['reset-hotspot-user' => '*9'], 'hotspot-user=*9'],
            'removeUserProfile' => [
                ['remove-user-profile' => '*p1', 'pname' => 'profile-1d'],
                'hotspot=user-profiles',
            ],
            'removeCookie' => [['remove-cookie' => '*k1'], 'hotspot=cookies'],
            'removeHost' => [['remove-host' => '*h1'], 'hotspot=hosts'],
            'removeUserActive' => [['remove-user-active' => '*a1'], 'hotspot=active'],
            'removePppActive' => [['remove-pactive' => '*x1'], 'ppp=active'],
            'ipBinding' => [
                ['remove-ip-binding' => '*b1', 'mac' => 'AA:BB', 'addr' => '10.0.0.2'],
                'hotspot=ipbinding',
            ],
            'scheduler' => [['remove-scheduler' => '*s1'], 'system=scheduler'],
        ];
        foreach ($cases as $method => [$query, $target]) {
            $this->assertSame(
                "<script>window.location='./?" . $target . "&session=alpha'</script>",
                $controller->{$method}(array_merge($base, ['_GET' => $query])),
                $method,
            );
        }

        $this->assertSame('', $controller->scheduler(array_merge($base, ['_GET' => []])));
        $this->assertSame(
            "<script>window.location='./?report=selling&session=alpha'</script>",
            $controller->removeReport(array_merge($base, ['_GET' => ['remove-report' => '*1~*2']])),
        );
    }

    public function testRebootAndShutdownPages(): void
    {
        $controller = new MutationEndpointController();
        $labels = ['reboot' => 'Reboot', 'shutdown' => 'Shutdown', 'yes' => 'Yes', 'no' => 'No'];

        $form = $controller->reboot(['session' => 'alpha', 'labels' => $labels, '_POST' => []]);
        $this->assertStringContainsString('<i class="fa fa-power-off"></i> Reboot MikroTik', $form);
        $this->assertStringContainsString('<h3>Reboot alpha?</h3>', $form);
        $this->assertStringContainsString('name="submit"', $form);
        $this->assertStringContainsString('./?hotspot=dashboard&session=alpha', $form);

        $shutdownForm = $controller->shutdown(['session' => 'alpha', 'labels' => $labels, '_POST' => []]);
        $this->assertStringContainsString('Shutdown MikroTik', $shutdownForm);
        $this->assertStringContainsString('<h3>Shutdown alpha?</h3>', $shutdownForm);

        $api = new ProcessFakeRouterosApi([]);
        $this->assertSame(
            "<script>window.location='./admin.php?id=login'</script>",
            $controller->shutdown(['API' => $api, 'session' => 'alpha', '_POST' => ['submit' => '1']]),
        );
        $this->assertContains(['write', '/system/shutdown'], $api->calls);
    }

    public function captureLine(string $line): void
    {
        $this->lines[] = $line;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function decodedLines(): array
    {
        return array_map(static function (string $line): array {
            return (array)json_decode($line, true);
        }, $this->lines);
    }

    private function setCsrf(string $token): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['mikhmon_csrf'] = $token;
    }

    /**
     * @return array<string,array<int,array<string,string>>>
     */
    private function mutationRouterRows(): array
    {
        return [
            '/ip/hotspot/user/print' => [['.id' => '*1', 'name' => 'user-1', 'profile' => 'profile-1d']],
            '/system/script/print' => [['.id' => '*s1', 'name' => 'user-1']],
            '/system/scheduler/print' => [['.id' => '*c1', 'name' => 'user-1']],
            '/ip/hotspot/active/print' => [['.id' => '*a1', 'user' => 'user-1']],
            '/ip/hotspot/cookie/print' => [['.id' => '*k1', 'user' => 'user-1']],
            '/queue/simple/print' => [['.id' => '*q1']],
            '/ip/arp/print' => [['.id' => '*r1']],
            '/ip/dhcp-server/lease/print' => [['.id' => '*l1']],
        ];
    }

    private function salesRecord(string $username): string
    {
        return '2026-12-04-|-10:00:00-|-'
            . $username
            . '-|-5000-|-10.0.0.2-|-AA:BB:CC:DD:EE:FF-|-1d-|-profile-1d-|-c1';
    }

    private function tempPath(): string
    {
        return sys_get_temp_dir() . '/mikhmon-process-' . bin2hex(random_bytes(6));
    }

    private function tempDatabase(): Database
    {
        $path = $this->tempPath() . '.db';
        $this->tempFiles[] = $path;
        $db = new Database($path);
        (new Migrator($db))->migrate();
        $db->execute(
            'INSERT INTO mikhmon_sessions (name, ip_host, port_host, user_host, pass_host, currency) '
            . "VALUES ('alpha', '10.0.0.1', 8728, 'admin', '', 'Rp')",
        );
        $sessionId = (int)$db->value("SELECT id FROM mikhmon_sessions WHERE name = 'alpha'");
        $db->execute(
            'INSERT INTO sales_records '
            . '(session, session_id, name, date_key, month_key, time_key, server_name, username, profile, '
            . 'sale_comment, address, mac, validity, price) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                'alpha', $sessionId, 'user-1', '2026-12-04', '2026-12', '10:00:00', 'srv',
                'user-1', 'profile-1d', 'c1', '10.0.0.2', 'AA:BB:CC:DD:EE:FF', '1d', 5000,
            ],
        );

        return $db;
    }
}
