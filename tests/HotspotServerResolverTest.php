<?php
declare(strict_types=1);
namespace Mikhmon\Tests;

use Mikhmon\Router\HotspotServerResolver;
use Mikhmon\Storage\Database;
use Mikhmon\Storage\Migrator;
use Mikhmon\Storage\SalesRepository;
use Mikhmon\Support\RecordParser;
use Mikhmon\Support\ResultCache;
use PHPUnit\Framework\TestCase;

final class HotspotServerResolverTest extends TestCase
{
    public function testExtractNamesExcludesEmptyAndAll(): void
    {
        $rows = array(
            array('name' => 'all'),
            array('name' => 'camPor'),
            array('name' => ' srLawas '),
            array('name' => ''),
            array('name' => 'ALL'),
            array('name' => 'camPor'),
            array('name' => 'ubaiDa'),
        );
        $this->assertSame(array('camPor', 'srLawas', 'ubaiDa'), HotspotServerResolver::extractNames($rows));
    }

    public function testFromCacheReadsSharedHotspotCacheKey(): void
    {
        $session = 'test_hotspot_cache_' . bin2hex(random_bytes(4));
        ResultCache::put($session, HotspotServerResolver::cacheKey(), array(
            array('name' => 'hotspot1'),
            array('name' => 'hs-ether2'),
            array('name' => 'all'),
        ), 60);

        try {
            $res = HotspotServerResolver::fromCache($session, true);
            $this->assertTrue($res['fresh']);
            $this->assertFalse($res['stale']);
            $this->assertSame(array('hotspot1', 'hs-ether2'), $res['names']);
        } finally {
            ResultCache::flushSession($session);
        }
    }

    public function testFilterOptionsIncludeAllAndPreserveActiveFilter(): void
    {
        $options = HotspotServerResolver::filterOptions(
            array('camPor', 'srLawas', 'ubaiDa'),
            array('', 'oldServer'),
            'customSrv'
        );
        $values = array_map(static function (array $o): string { return $o['value']; }, $options);
        $this->assertSame(array('camPor', 'srLawas', 'ubaiDa', 'all', 'oldServer', 'customSrv', '__none__'), $values);
    }

    public function testDailyRepositoryFiltersByServerAndNone(): void
    {
        $dbPath = sys_get_temp_dir() . '/mikhmon-daily-srv-' . bin2hex(random_bytes(4)) . '.db';
        $db = new Database($dbPath);
        (new Migrator($db))->migrate();
        $repo = new SalesRepository($db);

        try {
            $records = array(
                'nov/28/2026-|-10:00:00-|-u1-|-5000-|-1.1.1.1-|-AA:BB:CC:DD:EE:01-|-1d-|-p1-|-vc-1|#MMSRV1#|camPor',
                'nov/28/2026-|-10:01:00-|-u2-|-3000-|-1.1.1.2-|-AA:BB:CC:DD:EE:02-|-1d-|-p1-|-vc-2|#MMSRV1#|srLawas',
                'nov/28/2026-|-10:02:00-|-u3-|-2000-|-1.1.1.3-|-AA:BB:CC:DD:EE:03-|-1d-|-p1-|-vc-3',
            );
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
}
