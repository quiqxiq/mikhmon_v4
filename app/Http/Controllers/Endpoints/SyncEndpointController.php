<?php

declare(strict_types=1);

namespace App\Http\Controllers\Endpoints;

use App\Http\Csrf;
use App\Repositories\SalesRepository;
use App\Services\Sync\SalesSyncService;

/**
 * Sync endpoints: process/sales_sync.php (JSON actions) and
 * process/sales_sync_stream.php (single-pass NDJSON stream).
 *
 * Legacy entry points:
 *   process/sales_sync.php         -> handle() / status() / start() / pause()
 *   process/sales_sync_stream.php  -> stream()
 */
final class SyncEndpointController extends EndpointController
{
    /**
     * process/sales_sync.php: status/start/pause/cancel/scan/import/verify/
     * probe/delete/prune action set.
     *
     * @param array<string,mixed> $ctx
     */
    public function handle(array $ctx): string
    {
        $post = $this->post($ctx);
        $action = $this->str($post, 'action');
        $session = $this->str($post, 'session');
        $runId = $this->int($post, 'run_id');
        $month = $this->str($post, 'month');
        $csrf = $this->str($post, 'csrf');

        // The legacy script verified the schema before reading/validating the
        // request, so a broken database reports 500 instead of 400/403.
        try {
            $db = $this->database($ctx);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }

        if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
            return $this->json(['ok' => false, 'error' => 'session tidak valid'], 400);
        }
        if ($action !== 'status' && !Csrf::check($csrf)) {
            return $this->json(['ok' => false, 'error' => 'csrf token tidak valid'], 403);
        }

        // The long-running endpoints do not need the PHP session lock.
        $csrfToken = Csrf::token();
        $this->releaseSessionLock();
        $this->unlimitedTime();

        try {
            $service = new SalesSyncService($db);
            switch ($action) {
                case 'status':
                    return $this->json($this->statusResult($service, $session, $csrfToken));
                case 'start':
                    $deleteAfterImport = isset($post['delete_after_import'])
                        && (string)$post['delete_after_import'] === '1';

                    return $this->json($service->start($session, [
                        'month' => $month,
                        'delete_after_import' => $deleteAfterImport,
                    ]));
                case 'pause':
                case 'cancel':
                    return $this->json($service->cancel($session, $runId));
                case 'scan_full':
                    if ($runId <= 0) {
                        throw new \RuntimeException('run_id wajib');
                    }

                    return $this->json($service->scanFullWeb($session, $runId));
                case 'scan_month':
                    if ($runId <= 0 || $month === '') {
                        throw new \RuntimeException('run_id dan month wajib');
                    }

                    return $this->json($service->scanMonth($session, $runId, $month));
                case 'import_chunk':
                    if ($runId <= 0) {
                        throw new \RuntimeException('run_id wajib');
                    }

                    return $this->json($service->importChunk($session, $runId));
                case 'verify':
                    if ($runId <= 0) {
                        throw new \RuntimeException('run_id wajib');
                    }

                    return $this->json($service->verify($session, $runId));
                case 'probe':
                    return $this->json($service->probe($session));
                case 'delete_invalid':
                    $res = $service->deleteInvalidScripts($session);
                    $status = $service->status($session);
                    $status['deleted_invalid'] = (int)$res['deleted'];
                    $status['delete_errors'] = $res['errors'];

                    return $this->json($status);
                case 'delete':
                    $deleteDb = isset($post['delete_db']) && $post['delete_db'] === '1';
                    $deleteRouter = isset($post['delete_router']) && $post['delete_router'] === '1';
                    if (!$deleteDb && !$deleteRouter) {
                        throw new \RuntimeException('pilih database dan/atau MikroTik');
                    }
                    $filter = [
                        'date_from' => isset($post['date_key']) ? (string)$post['date_key'] : null,
                        'date_to' => isset($post['date_key']) ? (string)$post['date_key'] : null,
                        'month_key' => isset($post['month_key']) ? (string)$post['month_key'] : null,
                        'q' => isset($post['q']) ? (string)$post['q'] : null,
                    ];
                    $deleted = $service->deleteData($session, $filter, $deleteDb, $deleteRouter);
                    $status = $service->status($session);
                    $status['deleted'] = $deleted;

                    return $this->json($status);
                case 'prune_db':
                    $sales = new SalesRepository($db);
                    $count = $sales->pruneNotInSnapshot($session);
                    $status = $service->status($session);
                    $status['pruned'] = $count;

                    return $this->json($status);
                default:
                    return $this->json(['ok' => false, 'error' => 'aksi tidak dikenal'], 400);
            }
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function status(array $ctx): string
    {
        return $this->handle($this->withAction($ctx, 'status'));
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function start(array $ctx): string
    {
        return $this->handle($this->withAction($ctx, 'start'));
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function pause(array $ctx): string
    {
        return $this->handle($this->withAction($ctx, 'pause'));
    }

    /**
     * process/sales_sync_stream.php: stream /system/script/print once, import
     * valid sales records in SQLite batches and emit one NDJSON line per phase.
     *
     * @param array<string,mixed> $ctx
     */
    public function stream(array $ctx): string
    {
        $this->ndjsonHeaders();
        $this->prepareStreaming($ctx);
        $this->unlimitedTime();
        $emit = $this->emitter($ctx);

        try {
            $db = $this->database($ctx);
        } catch (\Throwable $e) {
            $this->setStatus(500);
            $emit((string)json_encode(['type' => 'error', 'error' => $e->getMessage()], JSON_UNESCAPED_SLASHES));

            return '';
        }

        $post = $this->post($ctx);
        $get = $this->get($ctx);
        $session = isset($post['session'])
            ? (string)$post['session']
            : (isset($get['session']) ? (string)$get['session'] : '');
        $csrf = isset($post['csrf']) ? (string)$post['csrf'] : '';
        $deleteAfter = isset($post['delete_after_import'])
            && (string)$post['delete_after_import'] === '1';

        if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
            $this->setStatus(400);
            $emit((string)json_encode(['type' => 'error', 'error' => 'session tidak valid'], JSON_UNESCAPED_SLASHES));

            return '';
        }
        if (!Csrf::check($csrf)) {
            $this->setStatus(403);
            $emit((string)json_encode(['type' => 'error', 'error' => 'csrf token tidak valid'], JSON_UNESCAPED_SLASHES));

            return '';
        }

        // Release the PHP session lock immediately before talking to MikroTik.
        $this->releaseSessionLock();

        try {
            $service = new SalesSyncService($db);
            $service->streamSync(
                $session,
                ['delete_after_import' => $deleteAfter],
                static function (string $type, array $payload) use ($emit): void {
                    $emit((string)json_encode(
                        array_merge(['type' => $type], $payload),
                        JSON_UNESCAPED_SLASHES,
                    ));
                },
            );
        } catch (\Throwable $e) {
            $emit((string)json_encode(['type' => 'error', 'error' => $e->getMessage()], JSON_UNESCAPED_SLASHES));
        }

        return '';
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function str(array $payload, string $key): string
    {
        return isset($payload[$key]) && is_scalar($payload[$key]) ? (string)$payload[$key] : '';
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function int(array $payload, string $key): int
    {
        return isset($payload[$key]) ? (int)$payload[$key] : 0;
    }

    /**
     * @return array<string,mixed>
     */
    private function statusResult(SalesSyncService $service, string $session, string $csrfToken): array
    {
        $result = $service->status($session);
        $result['csrf'] = $csrfToken;

        return $result;
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    private function withAction(array $ctx, string $action): array
    {
        $ctx['_POST'] = array_merge($this->post($ctx), ['action' => $action]);

        return $ctx;
    }
}
