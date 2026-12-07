<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Legacy\RecordBuilder;
use App\Services\Legacy\UserLogBuilder;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/report_fallback.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/mikhmon_records.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/mikhmon_scripts.php';
require_once dirname(__DIR__, 2) . '/bootstrap/legacy/ui.php';

/**
 * Contract tests for the legacy include shims converted in Phase 5 batch 5.
 *
 * The implementations moved to App\Services\Legacy / App\Services\Report /
 * App\Support\Ui\Html; the global functions must keep their names, shapes and
 * byte-for-byte output because legacy pages and converted controllers still
 * call them.
 */
final class LegacyHelpersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // bootstrap/legacy/config.php reads REQUEST_URI; set it so the legacy fallback
        // path does not emit an undefined-index warning under PHPUnit.
        $_SERVER['REQUEST_URI'] = '/?report=userlog';
    }

    public function testReportFallbackShimDelegatesToLiveFallbackServices(): void
    {
        $this->assertTrue(is_dir(mikhmon_cache_dir()));

        $bucket = 'legacy-helpers-test';
        $key = 'session-' . bin2hex(random_bytes(4));
        $payload = ['rows' => [['name' => 'row-1']], 'cached_at' => 123];

        mikhmon_live_cache_write($bucket, $key, $payload);
        $this->assertSame($payload, mikhmon_live_cache_read($bucket, $key, 60));
        $this->assertNull(mikhmon_live_cache_read($bucket, $key, 0));
        $cacheFile = mikhmon_cache_dir() . '/' . $bucket . '-' . hash('sha256', $key) . '.json';
        $this->assertTrue(is_file($cacheFile));
        @unlink($cacheFile);

        $parsed = [
            'date_key' => '2026-11-19',
            'month_key' => '2026-11',
            'username' => 'UserOne',
            'sale_comment' => 'ok',
            'profile' => 'prof',
            'server_name' => 'srv',
        ];
        $this->assertTrue(mikhmon_live_row_matches($parsed, ['date_from' => '2026-11-19', 'date_to' => '2026-11-19']));
        $this->assertFalse(mikhmon_live_row_matches($parsed, ['date_from' => '2026-11-20']));
        $this->assertTrue(mikhmon_live_row_matches($parsed, ['month_key' => '2026-11']));
        $this->assertFalse(mikhmon_live_row_matches($parsed, ['server' => '__none__']));
        $this->assertTrue(mikhmon_live_row_matches(['date_key' => '2026-11-19', 'server_name' => ''], ['server' => '__none__']));
        $this->assertTrue(mikhmon_live_row_matches($parsed, ['q' => 'userone']));

        $this->assertStringEndsWith('.json', mikhmon_live_compare_cache_file('legacy-test-session'));
        mikhmon_write_live_compare_cache('legacy-test-session', ['ok' => true]);
        $this->assertTrue(is_file(mikhmon_live_compare_cache_file('legacy-test-session')));
        mikhmon_clear_live_compare_cache('legacy-test-session');
        $this->assertFalse(is_file(mikhmon_live_compare_cache_file('legacy-test-session')));

        $this->assertNull(mikhmon_safe_session_row('bad session!'));
    }

    public function testLiveSalesRowsReadsCacheAndKeepsSortOrder(): void
    {
        $session = 'legacy-live-' . bin2hex(random_bytes(4));
        mikhmon_live_cache_write('live-sales', $session, [
            'rows' => [
                ['date_key' => '2026-11-19', 'time_key' => '09:00:00', 'username' => 'old'],
                ['date_key' => '2026-11-20', 'time_key' => '10:00:00', 'username' => 'new'],
                ['date_key' => '2026-11-20', 'time_key' => '11:00:00', 'username' => 'newer'],
            ],
            'cached_at' => time(),
        ]);

        $rows = mikhmon_live_sales_rows($session, [], 120);
        $this->assertSame(['newer', 'new', 'old'], array_column($rows, 'username'));
        $filtered = mikhmon_live_sales_rows($session, ['date_from' => '2026-11-20'], 120);
        $this->assertSame(['newer', 'new'], array_column($filtered, 'username'));

        @unlink(mikhmon_cache_dir() . '/live-sales-' . hash('sha256', $session) . '.json');
    }

    public function testRecordBuilderShimPreservesLegacyShapes(): void
    {
        $name = 'nov/19/2026-|-10:00:00-|-user1-|-5000-|-addr-|-AA:BB-|-1d-|-prof-|-ok';
        $cols = mikhmon_script_parse($name);
        $this->assertCount(9, $cols);
        $this->assertSame('nov/19/2026', $cols[0]);
        $this->assertSame('10:00:00', $cols[1]);
        $this->assertSame('user1', $cols[2]);
        $this->assertSame('5000', $cols[3]);
        $this->assertSame('ok', $cols[8]);
        $this->assertSame(['', '', '', '', '', '', '', '', ''], array_values(mikhmon_script_parse('')));
        $this->assertCount(9, mikhmon_script_parse('2026-11-19-|-10:00:00-|-only-|-four'));

        $this->assertSame('nov2026', mikhmon_script_month($name));
        $this->assertSame('nov2026', mikhmon_script_month('2026-11-19-|-10:00:00-|-u-|-1'));
        $this->assertSame('', mikhmon_script_month('not-a-date'));

        $rows = [
            ['name' => $name],
            ['name' => 'nov/20/2026-|-11:00:00-|-user2-|-7500-|-a-|-b-|-c-|-d-|-e'],
            ['no-name' => 'skip'],
        ];
        $this->assertSame(2, mikhmon_count_rows([['name' => 'a'], ['name' => 'b']]));
        $this->assertSame(0, mikhmon_count_rows(['!trap' => 'x']));
        $this->assertSame(0, mikhmon_count_rows('not-an-array'));
        $this->assertCount(2, mikhmon_scripts_by_month($rows, 'nov2026'));
        $this->assertCount(1, mikhmon_scripts_by_source($rows, 'nov/20/2026'));
        $this->assertSame(12500.0, mikhmon_scripts_sum_price($rows));

        $stats = mikhmon_scripts_stats($rows);
        $this->assertSame(2, $stats['total_count']);
        $this->assertSame(12500.0, $stats['total_sum']);
        $this->assertSame(strtolower(date('M')) . date('Y'), $stats['month_bucket']);
        foreach (['month_count', 'month_sum', 'prev_sum', 'today_count', 'today_sum'] as $key) {
            $this->assertArrayHasKey($key, $stats);
        }

        $today = [
            ['name' => strtolower(date('M')) . '/' . date('d') . '/' . date('Y') . '-|-12:00:00-|-u-|-1000-|-a-|-b-|-c-|-d-|-e'],
        ];
        $todayStats = mikhmon_scripts_stats($today);
        $this->assertSame(1, $todayStats['today_count']);
        $this->assertSame(1000.0, $todayStats['today_sum']);

        // The class is the single implementation behind the shim.
        $this->assertSame($cols, RecordBuilder::parse($name));
    }

    public function testOnloginScriptShimPreservesGeneratedScripts(): void
    {
        $onlogin = mikhmon_v3_onlogin_script('remc', '2000', '12h', '2000', 'Disable', 'remove', 'RECORD', '');
        $this->assertStringContainsString('start-date=$date', $onlogin);
        $this->assertStringContainsString(':put (",remc,2000,12h,2000,,Disable,")', $onlogin);
        $this->assertStringContainsString('RECORD', $onlogin);
        $this->assertStringNotContainsString('start-date=$dt', $onlogin);

        $noExpiry = mikhmon_v3_onlogin_script('0', '5000', '1d', '', 'Disable', 'remove', '', '');
        $this->assertSame(':put (",,5000,,,noexp,Disable,")', $noExpiry);

        $compact = mikhmon_v3_compact_onlogin(
            '1000',
            '1d',
            'mikhmon-test6',
            ':local mmwhurl "http://example.test/hook"; ',
            '',
            'remove',
        );
        $this->assertStringContainsString('#MMSRV1#', $compact);
        $this->assertStringContainsString('mmwhurl', $compact);
        $this->assertStringContainsString('/system script add', $compact);
        $this->assertStringContainsString(':local c [/ip hotspot user get [find where name=$user] comment]', $compact);
        $this->assertStringContainsString('/ip hotspot user find where name="$user"', $compact);
        $this->assertStringContainsString('/ip hotspot active find where user="$user"', $compact);
        $this->assertStringContainsString('where interface="$mmif"', $compact);
        $this->assertStringContainsString(':put (",remc,1000,1d,,,Disable,");', $compact);

        $bg = mikhmon_v3_bgservice_script('profile-x', 'remove');
        $this->assertStringContainsString('profile-x', $bg);
        $this->assertStringContainsString('/ip hotspot user remove', $bg);

        $api = new class () {
            public function comm($command, $attributes = [])
            {
                return [['version' => '7.16.2']];
            }
        };
        $this->assertFalse(mikhmon_is_ros6($api));
    }

    public function testUiShimPreservesMarkupByteForByte(): void
    {
        $this->assertSame('&lt;b&gt;&amp;&quot;&#039;&lt;/b&gt;', mikhmon_e('<b>&"\'</b>'));
        $this->assertSame('Rp 1.234.567', mikhmon_money(1234567));
        $this->assertSame('IDR 2.500,00', mikhmon_money('2500', 'IDR', 2));
        $this->assertSame('./?a=1&b=2', mikhmon_url('./?a=1', ['b' => 2]));
        $this->assertSame('./?a=1', mikhmon_url('./?a=1&b=2', ['b' => null]));

        $this->assertSame(
            '<header class="mm-page-head"><div class="mm-page-title"><h1><i class="fa fa-x"></i> T</h1>'
            . '<p class="mm-page-sub">S</p></div><div class="mm-page-actions">A</div></header>',
            mikhmon_page_header('T', 'fa-x', 'A', 'S'),
        );
        $this->assertSame('<div class="mm-alert mm-alert-danger"><b>x</b></div>', mikhmon_alert('danger', '<b>x</b>'));
        $this->assertSame(
            '<div class="mm-empty"><i class="fa fa-database"></i><h3>No data</h3><p>none</p></div>',
            mikhmon_empty_state('No data', 'none'),
        );
        $this->assertStringContainsString('bg-green', mikhmon_source_badge(['in_sync' => true]));
        $this->assertStringContainsString('Belum ada data', mikhmon_source_badge(['empty' => true]));

        $this->assertSame('', mikhmon_pager(0, 1, 50, './?hotspot=hosts'));
        $pager = mikhmon_pager(120, 2, 50, './?hotspot=hosts&session=s1');
        $this->assertSame(1, substr_count($pager, 'mm-pagination-wrap'));
        $this->assertSame(1, substr_count($pager, 'mm-pagination-tools'));
        $this->assertSame(1, substr_count($pager, 'mm-per-page'));
        $this->assertStringContainsString('Menampilkan', $pager);
        $this->assertStringContainsString('per_page=25', $pager);
        $this->assertStringContainsString('aria-current="page"', $pager);

        @session_start();
        $_SESSION['mikhmon_csrf'] = 'legacy-helper-token';
        $this->assertSame(
            '<input type="hidden" name="csrf" value="legacy-helper-token">',
            mikhmon_csrf_field(),
        );
    }

    public function testUserLogBuilderRendersLegacyMarkup(): void
    {
        $api = new class () {
            public function connect($host, $user, $password)
            {
                return true;
            }

            public function write($command, $attribute = [])
            {
                return true;
            }

            public function read()
            {
                return [
                    ['name' => 'nov/19/2026-|-10:00:00-|-user1-|-5000-|-addr1-|-AA:BB-|-1d-|-prof-|-ok'],
                    ['name' => 'nov/19/2026-|-11:00:00-|-user2-|-7000-|-addr2-|-CC:DD-|-2d-|-prof-|-ok'],
                ];
            }

            public function disconnect()
            {
                return true;
            }
        };

        $data = UserLogBuilder::fetch($api, '192.0.2.10', 'admin', 'ZW5j', 'nov/19/2026', '');
        $this->assertSame('nov/19/2026', $data['filedownload']);
        $this->assertSame('hidden', $data['shf']);
        $this->assertSame('text', $data['shd']);
        $this->assertCount(2, $data['rows']);

        $html = UserLogBuilder::render('nov/19/2026', '', $data['filedownload'], $data['rows'], 'sess-1');
        $this->assertStringContainsString('User Log nov/19/2026', $html);
        $this->assertStringContainsString('<table id="dataTable"', $html);
        $this->assertStringContainsString('user-log-mikhmon-nov/19/2026.csv', $html);
        $this->assertStringContainsString('user1', $html);
        $this->assertStringContainsString('user2', $html);
        $this->assertStringContainsString('AA:BB', $html);

        $all = UserLogBuilder::fetch($api, '192.0.2.10', 'admin', 'ZW5j', '', '');
        $this->assertSame('all', $all['filedownload']);
        $month = UserLogBuilder::fetch($api, '192.0.2.10', 'admin', 'ZW5j', '', 'nov2026');
        $this->assertSame('nov2026', $month['filedownload']);
    }

    public function testShimsCanBeIncludedTwiceWithoutRedefiningFunctions(): void
    {
        $base = dirname(__DIR__, 2);
        include $base . '/bootstrap/legacy/report_fallback.php';
        include $base . '/bootstrap/legacy/mikhmon_records.php';
        include $base . '/bootstrap/legacy/mikhmon_scripts.php';
        include $base . '/bootstrap/legacy/ui.php';

        $this->assertTrue(function_exists('mikhmon_live_sales_rows'));
        $this->assertTrue(function_exists('mikhmon_script_parse'));
        $this->assertTrue(function_exists('mikhmon_v3_onlogin_script'));
        $this->assertTrue(function_exists('mikhmon_pager'));
    }
}
