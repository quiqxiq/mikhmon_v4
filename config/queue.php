<?php

declare(strict_types=1);

/*
 * Queue configuration (database driver on SQLite, cPanel friendly).
 *
 * retry_after: seconds before a reserved job is considered lost and can be
 * claimed again (worker crashed). Keep it above the longest job timeout.
 */
return [
    'driver' => 'database',
    'table' => 'jobs',
    'failed_table' => 'failed_jobs',
    'retry_after' => 900,
    'max_attempts' => 3,
    'queues' => ['sync', 'default'],
    'sleep' => 1,
    'memory' => 256,
    'timeout' => 900,
];
