<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Database;
use App\Database\Migrator;
use App\Repositories\SessionRepository;
use App\Services\Session\LegacyConfigImporter;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Legacy bootstrap/legacy/config.php import into the SQLite session store.
 */
final class LegacyConfigImporterTest extends TestCase
{
    /** @var string */
    private $dbPath;

    /** @var string */
    private $configPath;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/mikhmon-config-import-' . bin2hex(random_bytes(6)) . '.db';
        $this->configPath = sys_get_temp_dir() . '/mikhmon-config-' . bin2hex(random_bytes(6)) . '.php';
        $config = <<<'PHP'
<?php
if (substr($_SERVER["REQUEST_URI"], -10) == "config.php") { header("Location:./"); }
$data['mikhmon'] = array('1' => 'mikhmon<|<mikhmon', 'mikhmon>|>aWNlbA==');

$data['SB-RIZKI'] = array(
    '1' => 'SB-RIZKI!103.139.193.128:1021',
    'SB-RIZKI@|@sb-rizki',
    'SB-RIZKI#|#aWJkag==',
    'SB-RIZKI%SB-RIZKI',
    'SB-RIZKI^sb.rizki',
    'SB-RIZKI&Rp',
    'SB-RIZKI*10',
    'SB-RIZKI(5',
    'SB-RIZKI)',
    'SB-RIZKI=10',
    'SB-RIZKI@!@enable',
);
PHP;
        file_put_contents($this->configPath, $config);
    }

    protected function tearDown(): void
    {
        @unlink($this->dbPath);
        @unlink($this->dbPath . '-wal');
        @unlink($this->dbPath . '-shm');
        @unlink($this->configPath);
    }

    public function testParsesAdminAndRouterSessionsFromLegacyConfig(): void
    {
        $importer = new LegacyConfigImporter();
        $plan = $importer->parse($this->configPath);

        $this->assertIsArray($plan['admin']);
        $this->assertSame('mikhmon', $plan['admin']['user']);
        $this->assertSame('aWNlbA==', $plan['admin']['pass']);
        $this->assertCount(1, $plan['sessions']);

        $row = $plan['sessions'][0];
        $this->assertSame('SB-RIZKI', $row['name']);
        $this->assertSame('103.139.193.128', $row['ip_host']);
        $this->assertSame(1021, $row['port_host']);
        $this->assertSame('sb-rizki', $row['user_host']);
        $this->assertSame('aWJkag==', $row['pass_host']);
        $this->assertSame('SB-RIZKI', $row['hotspot_name']);
        $this->assertSame('sb.rizki', $row['dns_name']);
        $this->assertSame('Rp', $row['currency']);
        $this->assertSame('10', $row['areload']);
        $this->assertSame('5', $row['iface']);
        $this->assertSame('10', $row['idleto']);
        $this->assertSame('enable', $row['live_report']);
    }

    public function testImportsSessionsAndAdminIntoDatabase(): void
    {
        $db = new Database($this->dbPath);
        (new Migrator($db))->migrate();
        $repo = new SessionRepository($db);
        $importer = new LegacyConfigImporter($repo);

        $result = $importer->import($importer->parse($this->configPath), true);

        $this->assertSame(1, $result['inserted']);
        $this->assertSame(0, $result['skipped']);
        $this->assertTrue($result['admin_imported']);
        $this->assertSame('mikhmon', $repo->adminGet()['user']);
        $this->assertSame('aWNlbA==', $repo->adminGet()['pass']);

        $row = $repo->get('SB-RIZKI');
        $this->assertIsArray($row);
        $this->assertSame('103.139.193.128', $row['ip_host']);
        $this->assertSame(1021, (int)$row['port_host']);
        $this->assertSame('sb-rizki', $row['user_host']);
        $this->assertSame('aWJkag==', $row['pass_host']);
    }

    public function testExistingRowsAreSkippedWithoutOverwriteAndUpdatedWithIt(): void
    {
        $db = new Database($this->dbPath);
        (new Migrator($db))->migrate();
        $repo = new SessionRepository($db);
        $repo->upsert(['name' => 'SB-RIZKI', 'ip_host' => '10.0.0.1', 'user_host' => 'old']);
        $repo->adminSet('existing', 'existing-pass');
        $importer = new LegacyConfigImporter($repo);
        $plan = $importer->parse($this->configPath);

        $skipped = $importer->import($plan, false);
        $this->assertSame(1, $skipped['skipped']);
        $this->assertTrue($skipped['admin_skipped']);
        $this->assertSame('10.0.0.1', $repo->get('SB-RIZKI')['ip_host']);

        $updated = $importer->import($plan, true);
        $this->assertSame(1, $updated['updated']);
        $this->assertTrue($updated['admin_imported']);
        $this->assertSame('103.139.193.128', $repo->get('SB-RIZKI')['ip_host']);
        $this->assertSame('mikhmon', $repo->adminGet()['user']);
    }
}
