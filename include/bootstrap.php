<?php

declare(strict_types=1);

/*
 * Deprecated compatibility shim.
 *
 * Legacy pages still include include/bootstrap.php. It now delegates to the
 * application bootstrap (bootstrap/app.php). Remove this file once Phase 5 has
 * converted the legacy pages to controllers.
 */
require_once dirname(__DIR__) . '/bootstrap/app.php';
