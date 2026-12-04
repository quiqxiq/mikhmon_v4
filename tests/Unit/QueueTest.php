<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\Database;
use App\Database\Migrator;
use App\Queue\Queue;
use App\Queue\Worker;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Fixtures\FailingJob;
use Tests\Unit\Fixtures\RecordingJob;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Covers the database queue: push/reserve, worker execution, retries,
 * failed_jobs, stale reservation recovery and the 007 migration.
 */
final class QueueTest extends TestCase
{
    private string $dbPath = '';

    private Database $db;

    private Queue $queue;

    protected function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/mikhmon-queue-' . bin2hex(random_bytes(6)) . '.db';
        $this->db = new Database($this->dbPath);
        $sql = (string)file_get_contents(dirname(__DIR__, 2) . '/database/migrations/007_jobs.sql');
        $this->db->pdo()->exec($sql);
        $this->queue = new Queue($this->db, [
            'table' => 'jobs',
            'failed_table' => 'failed_jobs',
            'max_attempts' => 3,
            'retry_after' => 60,
        ]);
        RecordingJob::$handled = [];
        FailingJob::$attempts = 0;
    }

    protected function tearDown(): void
    {
        unset($this->queue, $this->db);
        foreach (['', '-wal', '-shm'] as $suffix) {
            @unlink($this->dbPath . $suffix);
        }
    }

    public function testPushAndReserveClaimsTheJob(): void
    {
        $id = $this->queue->push(new RecordingJob('alpha'));
        $this->assertGreaterThan(0, $id);
        $this->assertSame(1, $this->queue->counts()['pending']);

        $row = $this->queue->reserve(['default'], 'worker-1');
        $this->assertIsArray($row);
        $this->assertSame(RecordingJob::class, $row['job']);
        $this->assertSame(1, (int)$row['attempts']);
        $this->assertSame('worker-1', $row['reserved_by']);
        $this->assertSame(0, $this->queue->counts()['pending']);

        $this->queue->delete((int)$row['id']);
        $this->assertSame(['pending' => 0, 'reserved' => 0, 'failed' => 0], $this->queue->counts());
    }

    public function testReserveReturnsNullWhenQueueIsEmpty(): void
    {
        $this->assertNull($this->queue->reserve(['default'], 'worker-1'));
    }

    public function testWorkerProcessesAJob(): void
    {
        $this->queue->push(new RecordingJob('beta'));
        $worker = new Worker($this->queue);
        $stats = $worker->work(['once' => true]);

        $this->assertSame(1, $stats['processed']);
        $this->assertSame(0, $stats['failed']);
        $this->assertSame(['beta'], RecordingJob::$handled);
        $this->assertSame(0, $this->queue->counts()['pending']);
    }

    public function testWorkerMovesAFailingJobToFailedJobs(): void
    {
        $this->queue->push(new FailingJob());
        $worker = new Worker($this->queue);
        $stats = $worker->work(['once' => true, 'queues' => 'default']);

        $this->assertSame(1, $stats['failed']);
        $this->assertSame(1, $this->queue->counts()['failed']);
        $failed = $this->queue->failed();
        $this->assertNotEmpty($failed);
        $this->assertStringContainsString('boom', (string)$failed[0]['exception']);
    }

    public function testRetryFailedRequeuesJobs(): void
    {
        $this->queue->push(new FailingJob());
        (new Worker($this->queue))->work(['once' => true, 'queues' => 'default']);
        $this->assertSame(1, $this->queue->counts()['failed']);

        $this->assertSame(1, $this->queue->retryFailed());
        $this->assertSame(0, $this->queue->counts()['failed']);
        $this->assertSame(1, $this->queue->counts()['pending']);
    }

    public function testReleaseStaleReclaimsCrashedReservations(): void
    {
        $this->queue->push(new RecordingJob('stale'));
        $row = $this->queue->reserve(['default'], 'worker-1');
        $this->assertIsArray($row);
        $this->db->execute('UPDATE jobs SET reserved_at = ? WHERE id = ?', [time() - 300, $row['id']]);

        $this->assertSame(1, $this->queue->releaseStale(60));
        $this->assertSame(1, $this->queue->counts()['pending']);
    }

    public function testPruneFailedRemovesOldRows(): void
    {
        $this->queue->push(new FailingJob());
        (new Worker($this->queue))->work(['once' => true, 'queues' => 'default']);
        $this->db->execute('UPDATE failed_jobs SET failed_at = ?', [time() - (30 * 86400)]);

        $this->assertSame(1, $this->queue->pruneFailed(7));
        $this->assertSame(0, $this->queue->counts()['failed']);
    }

    public function testMigrationCreatesQueueTablesAtVersionSeven(): void
    {
        $path = sys_get_temp_dir() . '/mikhmon-migrate-' . bin2hex(random_bytes(6)) . '.db';
        $db = new Database($path);
        $migrator = new Migrator($db);
        $notes = $migrator->migrate();

        $this->assertSame(Migrator::VERSION, $migrator->currentVersion());
        $this->assertSame(7, Migrator::VERSION);
        $this->assertContains('applied 007_jobs.sql', $notes);
        $this->assertSame('jobs', $db->value("SELECT name FROM sqlite_master WHERE type='table' AND name='jobs'"));
        $this->assertSame('failed_jobs', $db->value("SELECT name FROM sqlite_master WHERE type='table' AND name='failed_jobs'"));
        unset($db);
        foreach (['', '-wal', '-shm'] as $suffix) {
            @unlink($path . $suffix);
        }
    }
}
