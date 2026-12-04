<?php

declare(strict_types=1);

namespace App\Queue;

use App\Database\Database;
use App\Support\ConfigFile;

/**
 * Database-backed queue on SQLite.
 *
 * A single worker (enforced with a lock file) claims jobs atomically; the
 * worker also reclaims reservations older than retry_after so a crashed
 * process never blocks the queue forever.
 */
final class Queue
{
    private Database $db;

    private string $table;

    private string $failedTable;

    private int $defaultMaxAttempts;

    private int $retryAfter;

    /**
     * @param array<string,mixed> $options
     */
    public function __construct(Database $db, array $options = [])
    {
        $this->db = $db;
        $this->table = $this->identifier((string)($options['table'] ?? ConfigFile::get('queue', 'table', 'jobs')), 'jobs');
        $this->failedTable = $this->identifier(
            (string)($options['failed_table'] ?? ConfigFile::get('queue', 'failed_table', 'failed_jobs')),
            'failed_jobs',
        );
        $this->defaultMaxAttempts = max(1, (int)($options['max_attempts'] ?? ConfigFile::get('queue', 'max_attempts', 3)));
        $this->retryAfter = max(1, (int)($options['retry_after'] ?? ConfigFile::get('queue', 'retry_after', 900)));
    }

    public function push(JobInterface $job, int $delaySeconds = 0): int
    {
        $now = time();
        $this->db->execute(
            'INSERT INTO ' . $this->table
            . ' (queue, job, payload, attempts, max_attempts, available_at, reserved_at, reserved_by, created_at)'
            . ' VALUES (?, ?, ?, 0, ?, ?, NULL, ?, ?)',
            [
                $job->queue(),
                get_class($job),
                json_encode($job->payload(), JSON_UNESCAPED_SLASHES),
                max(1, $job->tries()),
                $now + max(0, $delaySeconds),
                '',
                $now,
            ],
        );
        return (int)$this->db->pdo()->lastInsertId();
    }

    public function later(int $delaySeconds, JobInterface $job): int
    {
        return $this->push($job, $delaySeconds);
    }

    /**
     * Claim the next available job from one of the queues.
     *
     * @param array<int,string> $queues
     * @return array<string,mixed>|null
     */
    public function reserve(array $queues, string $workerId): ?array
    {
        $queues = array_values(array_filter(array_map(static function ($value): string {
            return (string)$value;
        }, $queues), static function (string $queue): bool {
            return $queue !== '';
        }));
        if ($queues === []) {
            $queues = ['default'];
        }
        $this->releaseStale();

        $placeholders = implode(',', array_fill(0, count($queues), '?'));
        $params = $queues;
        $params[] = time();

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $row = $this->db->fetchOne(
                'SELECT * FROM ' . $this->table
                . ' WHERE queue IN (' . $placeholders . ')'
                . ' AND reserved_at IS NULL AND available_at <= ?'
                . ' ORDER BY id LIMIT 1',
                $params,
            );
            if ($row === null) {
                return null;
            }
            $updated = $this->db->execute(
                'UPDATE ' . $this->table
                . ' SET reserved_at = ?, reserved_by = ?, attempts = attempts + 1'
                . ' WHERE id = ? AND reserved_at IS NULL',
                [time(), $workerId, $row['id']],
            );
            if ($updated === 1) {
                return $this->db->fetchOne('SELECT * FROM ' . $this->table . ' WHERE id = ?', [$row['id']]);
            }
        }
        return null;
    }

    public function delete(int $id): void
    {
        $this->db->execute('DELETE FROM ' . $this->table . ' WHERE id = ?', [$id]);
    }

    public function release(int $id, int $delaySeconds = 0): void
    {
        $this->db->execute(
            'UPDATE ' . $this->table
            . ' SET reserved_at = NULL, reserved_by = ?, available_at = ?'
            . ' WHERE id = ?',
            ['', time() + max(0, $delaySeconds), $id],
        );
    }

    /**
     * Move a job to failed_jobs after the final attempt.
     *
     * @param array<string,mixed> $row
     */
    public function fail(array $row, string $error): void
    {
        $this->db->transaction(function () use ($row, $error): void {
            $this->db->execute(
                'INSERT INTO ' . $this->failedTable
                . ' (connection, queue, job, payload, exception, failed_at)'
                . ' VALUES (?, ?, ?, ?, ?, ?)',
                [
                    'database',
                    (string)($row['queue'] ?? 'default'),
                    (string)($row['job'] ?? ''),
                    (string)($row['payload'] ?? '{}'),
                    $error,
                    time(),
                ],
            );
            $this->db->execute('DELETE FROM ' . $this->table . ' WHERE id = ?', [$row['id']]);
        });
    }

    /**
     * Release reservations older than retry_after (crashed worker).
     */
    public function releaseStale(?int $retryAfter = null): int
    {
        $retryAfter = $retryAfter ?? $this->retryAfter;
        return $this->db->execute(
            'UPDATE ' . $this->table
            . ' SET reserved_at = NULL, reserved_by = ?'
            . ' WHERE reserved_at IS NOT NULL AND reserved_at < ?',
            ['', time() - $retryAfter],
        );
    }

    /**
     * @return array{pending:int,reserved:int,failed:int}
     */
    public function counts(): array
    {
        $pending = (int)$this->db->value(
            'SELECT COUNT(*) FROM ' . $this->table . ' WHERE reserved_at IS NULL AND available_at <= ?',
            [time()],
        );
        $reserved = (int)$this->db->value(
            'SELECT COUNT(*) FROM ' . $this->table . ' WHERE reserved_at IS NOT NULL',
        );
        $failed = (int)$this->db->value('SELECT COUNT(*) FROM ' . $this->failedTable);
        return ['pending' => $pending, 'reserved' => $reserved, 'failed' => $failed];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function failed(int $limit = 20): array
    {
        $limit = max(1, min(500, $limit));
        return $this->db->fetchAll(
            'SELECT * FROM ' . $this->failedTable . ' ORDER BY id DESC LIMIT ' . $limit,
        );
    }

    /**
     * Requeue failed jobs (all, or one by id).
     */
    public function retryFailed(?int $id = null): int
    {
        $rows = $id !== null
            ? $this->db->fetchAll('SELECT * FROM ' . $this->failedTable . ' WHERE id = ?', [$id])
            : $this->db->fetchAll('SELECT * FROM ' . $this->failedTable . ' ORDER BY id');
        $count = 0;
        $this->db->transaction(function () use ($rows, &$count): void {
            foreach ($rows as $row) {
                $this->db->execute(
                    'INSERT INTO ' . $this->table
                    . ' (queue, job, payload, attempts, max_attempts, available_at, reserved_at, reserved_by, created_at)'
                    . ' VALUES (?, ?, ?, 0, ?, ?, NULL, ?, ?)',
                    [
                        (string)($row['queue'] ?? 'default'),
                        (string)($row['job'] ?? ''),
                        (string)($row['payload'] ?? '{}'),
                        $this->defaultMaxAttempts,
                        time(),
                        '',
                        time(),
                    ],
                );
                $this->db->execute('DELETE FROM ' . $this->failedTable . ' WHERE id = ?', [$row['id']]);
                $count++;
            }
        });
        return $count;
    }

    public function pruneFailed(int $days = 7): int
    {
        $days = max(1, $days);
        return $this->db->execute(
            'DELETE FROM ' . $this->failedTable . ' WHERE failed_at < ?',
            [time() - ($days * 86400)],
        );
    }

    public function defaultMaxAttempts(): int
    {
        return $this->defaultMaxAttempts;
    }

    private function identifier(string $value, string $fallback): string
    {
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value) !== 1) {
            return $fallback;
        }
        return $value;
    }
}
