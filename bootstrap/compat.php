<?php

declare(strict_types=1);

/*
 * Legacy helper compatibility layer (Phase 5/6).
 *
 * The converted controllers and public entry shims call the historical global
 * functions (`mikhmon_safe_session_row`, `mikhmon_live_sales_rows`,
 * `mikhmon_v3_onlogin_script`, `mikhmon_router_cached`, ...). Loading the shims
 * once here makes them available to every entry point that requires
 * bootstrap/app.php, instead of each page/endpoint loading a different subset.
 *
 * Nothing in this file runs queries or RouterOS I/O; the shims only register
 * function definitions (all guarded with function_exists()) and the RouterOS
 * client class.
 */

$compatDir = __DIR__ . '/legacy';

require_once $compatDir . '/routeros_api.class.php';
require_once $compatDir . '/formatbytesbites.php';
require_once $compatDir . '/timezone.php';
require_once $compatDir . '/mikhmon_db.php';
require_once $compatDir . '/sessions_store.php';
require_once $compatDir . '/ui.php';
require_once $compatDir . '/report_fallback.php';
require_once $compatDir . '/mikhmon_records.php';
require_once $compatDir . '/mikhmon_scripts.php';
require_once $compatDir . '/router.php';
