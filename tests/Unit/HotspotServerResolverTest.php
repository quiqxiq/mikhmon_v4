<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Database;
use App\Database\Migrator;
use App\Repositories\SalesRepository;
use App\Services\Router\HotspotServerResolver;
use App\Support\RecordParser;
use App\Support\ResultCache;
use PHPUnit\Framework\TestCase;

final class HotspotServerResolverTest extends TestCase
{
    public function testExtractNamesExcludesEmptyAndAll(): void
    {
        $rows = [
            ['name' => 'all'],
            ['name' => 'camPor'],
            ['name' => ' srLawas '],
            ['name' => ''],
            ['name' => 'ALL'],
            ['name' => 'camPor'],
            ['name' => 'ubaiDa'],
        ];
        $this->assertSame(['camPor', 'srLawas', 'ubaiDa'], HotspotServerResolver::extractNames($rows));
    }

    public function testFromCacheReadsSharedHotspotCacheKey(): void
    {
        $session = 'test_hotspot_cache_' . bin2hex(random_bytes(4));
        ResultCache::put($session, HotspotServerResolver::cacheKey(), [
            ['name' => 'hotspot1'],
            ['name' => 'hs-ether2'],
            ['name' => 'all'],
        ], 60);

        try {
            $res = HotspotServerResolver::fromCache($session, true);
            $this->assertTrue($res['fresh']);
            $this->assertFalse($res['stale']);
            $this->assertSame(['hotspot1', 'hs-ether2'], $res['names']);
        } finally {
            ResultCache::flushSession($session);
        }
    }

    public function testFilterOptionsIncludeAllAndPreserveActiveFilter(): void
    {
        $options = HotspotServerResolver::filterOptions(
            ['camPor', 'srLawas', 'ubaiDa'],
            ['', 'oldServer'],
            'customSrv',
        );
        $values = array_map(static function (array $o): string {
            return $o['value'];
        }, $options);
        $this->assertSame(['camPor', 'srLawas', 'ubaiDa', 'all', 'oldServer', 'customSrv', '__none__'], $values);
    }

    public function testDailyRepositoryFiltersByServerAndNone(): void
    {
        $dbPath = sys_get_temp_dir() . '/mikhmon-daily-srv-' . bin2hex(random_bytes(4)) . '.db';
        $db = new Database($dbPath);
        (new Migrator($db))->migrate();
        $repo = new SalesRepository($db);

        try {
            $records = [
                'nov/28/2026-|-10:00:00-|-u1-|-5000-|-1.1.1.1-|-AA:BB:CC:DD:EE:01-|-1d-|-p1-|-vc-1|#MMSRV1#|camPor',
                'nov/28/2026-|-10:01:00-|-u2-|-3000-|-1.1.1.2-|-AA:BB:CC:DD:EE:02-|-1d-|-p1-|-vc-2|#MMSRV1#|srLawas',
                'nov/28/2026-|-10:02:00-|-u3-|-2000-|-1.1.1.3-|-AA:BB:CC:DD:EE:03-|-1d-|-p1-|-vc-3',
            ];
            foreach ($records as $name) {
                $parsed = RecordParser::parse($name);
                $this->assertNotNull($parsed);
                $repo->insertParsed('s1', $name, $parsed);
            }

            $all = $repo->daily('s1', '2026-11');
            $this->assertSame(3, $all[0]['count']);
            $this->assertEquals(10000.0, $all[0]['sum']);

            $camPor = $repo->daily('s1', '2026-11', 'camPor');
            $this->assertSame(1, $camPor[0]['count']);
            $this->assertEquals(5000.0, $camPor[0]['sum']);

            $none = $repo->daily('s1', '2026-11', '__none__');
            $this->assertSame(1, $none[0]['count']);
            $this->assertEquals(2000.0, $none[0]['sum']);
        } finally {
            @unlink($dbPath);
            @unlink($dbPath . '-wal');
            @unlink($dbPath . '-shm');
        }
    }

    public function testServerCardsComponentRendersOnlyTodayAndMonthFromDb(): void
    {
        $html = view('pages.dashboard.ajax.servers', [
            'rows' => [
                [
                    'name' => 'camPor',
                    'today_count' => 2,
                    'today_sum_fmt' => 'Rp 8.000',
                    'month_count' => 10,
                    'month_sum_fmt' => 'Rp 45.000',
                    'specific_users' => 3,
                    'all_users' => 2,
                    'total_users' => 5,
                    'active_users' => 1,
                ],
            ],
            'session' => 'parto',
            'error' => '',
        ])->render();

        $this->assertStringContainsString('Penjualan Voucher Per-Server', $html);
        $this->assertStringContainsString('camPor', $html);
        $this->assertStringContainsString('Today:', $html);
        $this->assertStringContainsString('Rp 8.000', $html);
        $this->assertStringContainsString('Month:', $html);
        $this->assertStringContainsString('Rp 45.000', $html);
        $this->assertStringContainsString('Total User:', $html);
        $this->assertStringContainsString('Active User:', $html);
    }

    public function testDashboardUsesDbOnlySalesWithoutLiveFallback(): void
    {
        $root = dirname(__DIR__, 2);
        $home = (string)file_get_contents($root . '/app/Services/Dashboard/DashboardService.php');
        $income = (string)file_get_contents($root . '/resources/views/pages/dashboard/partials/income.blade.php');
        $livereport = (string)file_get_contents($root . '/resources/views/pages/dashboard/partials/income-live.blade.php');
        $ajax = (string)file_get_contents($root . '/app/Services/Dashboard/DashboardAjaxService.php');

        $this->assertStringNotContainsString('live-income.js', $home);
        $this->assertStringNotContainsString('live-income.js', $livereport);
        $this->assertStringContainsString('Database kosong', $income);
        $this->assertStringContainsString('Database kosong', $livereport);

        $srvPos = strpos($ajax, 'public function servers(');
        $pppPos = strpos($ajax, 'public function ppp(');
        $this->assertNotFalse($srvPos);
        $this->assertNotFalse($pppPos);
        $serversSection = substr($ajax, $srvPos, $pppPos - $srvPos);
        $this->assertStringContainsString('HotspotServerResolver::fetchAndCache', $serversSection);
        $this->assertStringContainsString('serverStats', $serversSection);
        // The user/active scans are KPI counts only; sales still come from the DB.
        $this->assertStringContainsString('/ip/hotspot/user/print', $serversSection);
        $this->assertStringContainsString('/ip/hotspot/active/print', $serversSection);
        $this->assertStringNotContainsString('mikhmon_live_sales_rows', $serversSection);
        $this->assertStringNotContainsString('live-sales', $serversSection);
    }
}
