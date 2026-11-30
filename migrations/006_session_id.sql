-- Permanent router/session IDs and session_id foreign keys.
-- Table rebuilds and backfills run in Migrator::migrateV6() inside a transaction.

CREATE UNIQUE INDEX IF NOT EXISTS sales_sid_name_uq
  ON sales_records(session_id, name) WHERE session_id > 0;
CREATE UNIQUE INDEX IF NOT EXISTS sales_orphan_name_uq
  ON sales_records(session, name) WHERE session_id = 0;
CREATE INDEX IF NOT EXISTS sales_sid_date
  ON sales_records(session_id, date_key DESC, id DESC);
CREATE INDEX IF NOT EXISTS sales_sid_month
  ON sales_records(session_id, month_key, id DESC);
CREATE INDEX IF NOT EXISTS sales_sid_username
  ON sales_records(session_id, username COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS sales_sid_price
  ON sales_records(session_id, price);
CREATE INDEX IF NOT EXISTS sales_sid_date_time
  ON sales_records(session_id, date_key DESC, time_key DESC, id DESC);
CREATE INDEX IF NOT EXISTS sales_sid_server_date
  ON sales_records(session_id, server_name, date_key DESC, id DESC);
CREATE INDEX IF NOT EXISTS sales_orphan_session_idx
  ON sales_records(session) WHERE session_id = 0;

CREATE UNIQUE INDEX IF NOT EXISTS srr_sid_name_uq
  ON sales_router_records(session_id, name) WHERE session_id > 0;
CREATE UNIQUE INDEX IF NOT EXISTS srr_orphan_name_uq
  ON sales_router_records(session, name) WHERE session_id = 0;
CREATE INDEX IF NOT EXISTS srr_sid_state
  ON sales_router_records(session_id, state);
CREATE INDEX IF NOT EXISTS srr_sid_run
  ON sales_router_records(session_id, run_id);
CREATE INDEX IF NOT EXISTS srr_sid_server
  ON sales_router_records(session_id, server_name);
CREATE INDEX IF NOT EXISTS srr_sid_state_name
  ON sales_router_records(session_id, state, name);
CREATE INDEX IF NOT EXISTS srr_orphan_session_idx
  ON sales_router_records(session) WHERE session_id = 0;

CREATE INDEX IF NOT EXISTS ssr_sid_id
  ON sales_sync_runs(session_id, id DESC);
CREATE INDEX IF NOT EXISTS ssr_sid_delete_flag
  ON sales_sync_runs(session_id, delete_after_import);
