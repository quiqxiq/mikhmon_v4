<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Database;
use App\Database\Migrator;
use App\Repositories\SessionRepository;
use App\Services\Session\SessionStore;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * SessionRepository CRUD and the legacy bootstrap/legacy/sessions_store.php wrappers.
 *
 * Each test gets its own migrated SQLite file so rows never leak between tests
 * (and never touch the application database).
 */
final class SessionRepositoryTest extends TestCase
{
    /** @var string */
    private $path;

    /** @var Database */
    private $db;

    /** @var SessionRepository */
    private $repository;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir() . '/mikhmon-session-repo-' . bin2hex(random_bytes(6)) . '.db';
        $this->db = new Database($this->path);
        (new Migrator($this->db))->migrate();
        $this->repository = new SessionRepository($this->db);
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
        @unlink($this->path . '-wal');
        @unlink($this->path . '-shm');
    }

    public function testUpsertInsertsReadsAndListsSessions(): void
    {
        $this->assertTrue($this->repository->upsert([
            'name' => 'router-one',
            'ip_host' => '10.0.0.1',
            'port_host' => 8728,
            'user_host' => 'admin',
            'pass_host' => 'secret',
            'hotspot_name' => 'hotspot',
            'webhook_token' => 'tok-one',
        ]));

        $row = $this->repository->get('router-one');
        $this->assertIsArray($row);
        $this->assertSame('router-one', $row['name']);
        $this->assertSame('10.0.0.1', $row['ip_host']);
        $this->assertSame(8728, (int)$row['port_host']);
        $this->assertSame('secret', $row['pass_host']);
        $this->assertSame('tok-one', $row['webhook_token']);

        $byId = $this->repository->getById((int)$row['id']);
        $this->assertIsArray($byId);
        $this->assertSame('router-one', $byId['name']);

        $this->assertSame(['router-one'], $this->repository->all());
    }

    public function testUpsertKeepsColumnsThatAreNotPassed(): void
    {
        $this->assertTrue($this->repository->upsert([
            'name' => 'router-two',
            'ip_host' => '10.0.0.2',
            'user_host' => 'admin',
            'webhook_token' => 'tok-stable',
        ]));

        $this->assertTrue($this->repository->upsert([
            'name' => 'router-two',
            'ip_host' => '10.0.0.22',
        ]));

        $row = $this->repository->get('router-two');
        $this->assertIsArray($row);
        $this->assertSame('10.0.0.22', $row['ip_host']);
        $this->assertSame('admin', $row['user_host']);
        $this->assertSame('tok-stable', $row['webhook_token']);
    }

    public function testPermanentIdSurvivesRename(): void
    {
        $this->assertTrue($this->repository->upsert([
            'name' => 'router-old',
            'ip_host' => '10.0.0.3',
            'webhook_token' => 'tok-id',
        ]));
        $original = $this->repository->get('router-old');
        $this->assertIsArray($original);
        $id = (int)$original['id'];
        $this->assertGreaterThan(0, $id);

        $this->assertTrue($this->repository->upsert([
            'id' => $id,
            'name' => 'router-new',
            'ip_host' => '10.0.0.33',
        ]));

        $renamed = $this->repository->getById($id);
        $this->assertIsArray($renamed);
        $this->assertSame('router-new', $renamed['name']);
        $this->assertSame('10.0.0.33', $renamed['ip_host']);
        $this->assertSame('tok-id', $renamed['webhook_token']);
        $this->assertNull($this->repository->get('router-old'));
    }

    public function testUpsertFallsBackToNameWhenTheIdIsUnknown(): void
    {
        $this->assertTrue($this->repository->upsert(['name' => 'router-fallback', 'ip_host' => '10.0.0.4']));

        $this->assertTrue($this->repository->upsert([
            'id' => 999999,
            'name' => 'router-fallback',
            'ip_host' => '10.0.0.44',
        ]));

        $this->assertSame(['router-fallback'], $this->repository->all());
        $row = $this->repository->get('router-fallback');
        $this->assertIsArray($row);
        $this->assertSame('10.0.0.44', $row['ip_host']);
    }

    public function testListIsOrderedAndDeleteReportsLegacySemantics(): void
    {
        $this->assertTrue($this->repository->upsert(['name' => 'router-b', 'ip_host' => '']));
        $this->assertTrue($this->repository->upsert(['name' => 'router-a', 'ip_host' => '']));

        $this->assertSame(['router-a', 'router-b'], $this->repository->all());
        $this->assertTrue($this->repository->delete('router-a'));
        $this->assertNull($this->repository->get('router-a'));
        $this->assertSame(['router-b'], $this->repository->all());

        // The legacy helper returned PDOStatement::execute(), which is true
        // even when no row matched.
        $this->assertTrue($this->repository->delete('router-missing'));
    }

    public function testEdgeCasesReturnGracefulFallbacks(): void
    {
        $this->assertFalse($this->repository->upsert([]));
        $this->assertFalse($this->repository->upsert(['name' => '']));
        $this->assertNull($this->repository->get('missing-router'));
        $this->assertNull($this->repository->getById(0));
        $this->assertNull($this->repository->getById(-3));
        $this->assertNull($this->repository->getById(123456));

        $this->assertTrue($this->repository->upsert(['id' => 5, 'name' => 'router-ghost', 'ip_host' => '10.0.0.5']));
        $ghost = $this->repository->get('router-ghost');
        $this->assertIsArray($ghost);
        $this->assertGreaterThan(0, (int)$ghost['id']);
    }

    public function testAdminCredentialsRoundTrip(): void
    {
        $this->assertSame([], $this->repository->adminGet());

        $this->assertTrue($this->repository->adminSet('admin', 'hash-one'));
        $this->assertSame(['user' => 'admin', 'pass' => 'hash-one'], $this->repository->adminGet());

        $this->assertTrue($this->repository->adminSet('admin2', 'hash-two'));
        $this->assertSame(['user' => 'admin2', 'pass' => 'hash-two'], $this->repository->adminGet());
    }

    public function testLegacyRowParserHandlesAdminAndSessionEntries(): void
    {
        $admin = SessionStore::rowFromLegacyData('mikhmon', [
            1 => 'mikhmon<|<mikhmon',
            2 => 'mikhmon>|>aWNlbA==',
        ]);
        $this->assertSame('mikhmon', $admin['user_host']);
        $this->assertSame('aWNlbA==', $admin['pass_host']);

        $dataRow = [
            0 => 'row',
            1 => 'router-x!10.1.1.1',
            2 => 'router-x@|@admin',
            3 => 'router-x#|#pw',
            4 => 'router-x%hotspot',
            5 => 'router-x^dns',
            6 => 'router-x&Rp',
            7 => 'router-x*bogus',
            8 => 'router-x(eth1',
            9 => 'router-x)info',
            10 => 'router-x=7',
            11 => 'router-x@!@enable',
        ];
        $row = SessionStore::rowFromLegacyData('router-x', $dataRow);
        $this->assertSame('router-x', $row['name']);
        $this->assertSame('10.1.1.1', $row['ip_host']);
        $this->assertSame(8728, $row['port_host']);
        $this->assertSame('admin', $row['user_host']);
        $this->assertSame('hotspot', $row['hotspot_name']);
        $this->assertSame('Rp', $row['currency']);
        $this->assertSame('10', $row['areload']);
        $this->assertSame('eth1', $row['iface']);
        $this->assertSame('enable', $row['live_report']);
        $this->assertSame(serialize($dataRow), $row['raw']);
    }

    /**
     * The global wrappers resolve their connection lazily through
     * mikhmon_database()/Config, so run this test in its own process and point
     * MIKHMON_DB_PATH at the temp database (keeps the suite's process-level
     * connection cache untouched).
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testGlobalWrappersDelegateToTheRepositoryDatabase(): void
    {
        putenv('MIKHMON_DB_PATH=' . $this->path);
        try {
            require_once dirname(__DIR__, 2) . '/bootstrap/legacy/sessions_store.php';

            $this->assertTrue(\function_exists('mikhmon_session_upsert'));
            $this->assertTrue(\mikhmon_session_upsert([
                'name' => 'shim-router',
                'ip_host' => '10.9.0.1',
                'port_host' => 8728,
                'user_host' => 'admin',
                'pass_host' => '',
                'webhook_token' => 'tok-shim',
            ]));

            $row = \mikhmon_session_get('shim-router');
            $this->assertIsArray($row);
            $this->assertSame('10.9.0.1', $row['ip_host']);
            $this->assertSame('tok-shim', $row['webhook_token']);
            $this->assertSame(['shim-router'], \mikhmon_sessions_all());

            // A direct repository write is visible through the wrapper: both
            // resolve the same temp database.
            $this->repository->upsert(['name' => 'shim-direct', 'ip_host' => '10.9.0.2']);
            $direct = \mikhmon_session_get('shim-direct');
            $this->assertIsArray($direct);
            $this->assertSame('10.9.0.2', $direct['ip_host']);

            $this->assertTrue(\mikhmon_session_delete('shim-router'));
            $this->assertNull(\mikhmon_session_get('shim-router'));
            $this->assertSame(['shim-direct'], \mikhmon_sessions_all());

            // The legacy sales adapter degrades gracefully on the migrated schema.
            $this->assertSame(0, \mikhmon_sales_count('shim-direct'));
            $this->assertSame([], \mikhmon_sales_find('shim-direct'));
        } finally {
            putenv('MIKHMON_DB_PATH');
        }
    }
}
