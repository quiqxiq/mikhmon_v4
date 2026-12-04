<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use RouterosAPI;

/**
 * System tools pages (system=scheduler and the system/ landing redirect).
 */
final class SystemController extends Controller
{
    /**
     * system/index.php — legacy meta-refresh redirect back to the app root.
     *
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        return $this->render('pages.system.index');
    }

    public function scheduler(RouterosAPI $api, string $session): string
    {
        $raw = $api->comm('/system/scheduler/print');
        $rows = [];
        foreach ((array)$raw as $scheduler) {
            if (!is_array($scheduler)) {
                continue;
            }
            $interval = (string)($scheduler['interval'] ?? '');
            if (function_exists('formatInterval')) {
                $interval = (string)formatInterval($interval);
            }
            $rows[] = [
                'id' => (string)($scheduler['.id'] ?? ''),
                'name' => (string)($scheduler['name'] ?? ''),
                'start_date' => (string)($scheduler['start-date'] ?? ''),
                'start_time' => (string)($scheduler['start-time'] ?? ''),
                'interval' => $interval,
                'next_run' => (string)($scheduler['next-run'] ?? ''),
                'run_count' => (string)($scheduler['run-count'] ?? ''),
                'disabled' => (string)($scheduler['disabled'] ?? '') === 'true',
                'comment' => (string)($scheduler['comment'] ?? ''),
            ];
        }

        return $this->render('pages.system.scheduler', [
            'schedulers' => $rows,
            'count' => count($rows),
            'session' => $session,
        ]);
    }
}
