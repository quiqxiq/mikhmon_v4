-- Database-backed queue (Phase 4).
-- jobs: pending/reserved work items.
-- failed_jobs: permanently failed jobs, kept for inspection and retry.

CREATE TABLE IF NOT EXISTS jobs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  queue TEXT NOT NULL DEFAULT 'default',
  job TEXT NOT NULL,
  payload TEXT NOT NULL DEFAULT '{}',
  attempts INTEGER NOT NULL DEFAULT 0,
  max_attempts INTEGER NOT NULL DEFAULT 3,
  available_at INTEGER NOT NULL,
  reserved_at INTEGER NULL,
  reserved_by TEXT NOT NULL DEFAULT '',
  created_at INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS jobs_queue_available
  ON jobs(queue, available_at, reserved_at);

CREATE INDEX IF NOT EXISTS jobs_reserved
  ON jobs(reserved_at);

CREATE TABLE IF NOT EXISTS failed_jobs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  connection TEXT NOT NULL DEFAULT 'database',
  queue TEXT NOT NULL DEFAULT 'default',
  job TEXT NOT NULL,
  payload TEXT NOT NULL DEFAULT '{}',
  exception TEXT NOT NULL DEFAULT '',
  failed_at INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS failed_jobs_failed_at
  ON failed_jobs(failed_at);
