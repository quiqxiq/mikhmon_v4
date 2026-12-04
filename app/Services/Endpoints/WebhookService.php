<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

use App\Repositories\SalesRepository;
use App\Support\RecordParser;

/**
 * On-login sales webhook (process/sales_webhook.php).
 *
 * RouterOS calls the endpoint after a voucher login and the session token is
 * sent in X-Mikhmon-Token. `sid` resolves a permanent session id so a renamed
 * session keeps receiving records. The insert is idempotent because
 * sales_records has UNIQUE(session, name).
 */
final class WebhookService
{
    /** @var int */
    private $maxBodyBytes = 16384;

    /**
     * @param array<string,mixed> $ctx
     * @return array{status:int,payload:array<string,mixed>}
     */
    public function handle(array $ctx): array
    {
        $method = isset($ctx['method'])
            ? (string)$ctx['method']
            : (string)($_SERVER['REQUEST_METHOD'] ?? '');
        if ($method !== 'POST') {
            return ['status' => 405, 'payload' => ['ok' => false, 'error' => 'POST required']];
        }

        try {
            $db = EndpointContext::database($ctx);
        } catch (\Throwable $e) {
            return ['status' => 500, 'payload' => ['ok' => false, 'error' => $e->getMessage()]];
        }

        $get = EndpointContext::get($ctx);
        $sid = isset($get['sid'])
            ? (int)$get['sid']
            : (isset($get['session_id']) ? (int)$get['session_id'] : 0);
        $session = isset($get['session']) ? (string)$get['session'] : '';

        try {
            $row = $this->sessionRow($ctx, $sid, $session);
        } catch (EndpointHttpError $e) {
            return ['status' => $e->status(), 'payload' => $e->payload()];
        }

        $resolvedName = isset($row['name']) && $row['name'] !== '' ? (string)$row['name'] : $session;
        $resolvedId = isset($row['id']) ? (int)$row['id'] : 0;
        $expected = isset($row['webhook_token']) ? (string)$row['webhook_token'] : '';
        $token = $this->headerToken($ctx);
        if ($expected === '' || $token === '' || !hash_equals($expected, $token)) {
            return ['status' => 403, 'payload' => ['ok' => false, 'error' => 'token tidak valid']];
        }

        $record = trim($this->rawBody($ctx));
        if ($record === '' || !RecordParser::isSalesRecord($record, 'mikhmon')) {
            return ['status' => 422, 'payload' => ['ok' => false, 'error' => 'record tidak valid']];
        }
        $parsed = RecordParser::parse($record);
        if ($parsed === null) {
            return ['status' => 422, 'payload' => ['ok' => false, 'error' => 'record tidak dapat diparse']];
        }

        try {
            $sales = new SalesRepository($db);
            $inserted = $sales->insertParsed(
                $resolvedName,
                $record,
                $parsed,
                'webhook',
                'mikhmon',
                $resolvedId,
            );

            return ['status' => 200, 'payload' => [
                'ok' => true,
                'inserted' => (bool)$inserted,
                'session' => $resolvedName,
                'session_id' => $resolvedId,
            ]];
        } catch (\Throwable $e) {
            return ['status' => 500, 'payload' => ['ok' => false, 'error' => $e->getMessage()]];
        }
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    private function sessionRow(array $ctx, int $sid, string $session): array
    {
        if (isset($ctx['session_row']) && is_array($ctx['session_row'])) {
            return $ctx['session_row'];
        }

        $row = null;
        if ($sid > 0) {
            if (function_exists('mikhmon_session_get_by_id')) {
                $row = mikhmon_session_get_by_id($sid);
            }
        } else {
            if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
                throw new EndpointHttpError(400, ['ok' => false, 'error' => 'session tidak valid']);
            }
            if (function_exists('mikhmon_session_get')) {
                $row = mikhmon_session_get($session);
            }
        }

        if (!is_array($row)) {
            throw new EndpointHttpError(404, ['ok' => false, 'error' => 'session tidak ditemukan']);
        }

        return $row;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function headerToken(array $ctx): string
    {
        if (isset($ctx['token']) && is_scalar($ctx['token'])) {
            return (string)$ctx['token'];
        }

        return isset($_SERVER['HTTP_X_MIKHMON_TOKEN'])
            ? (string)$_SERVER['HTTP_X_MIKHMON_TOKEN']
            : '';
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function rawBody(array $ctx): string
    {
        if (isset($ctx['raw_body']) && is_string($ctx['raw_body'])) {
            return $ctx['raw_body'];
        }

        $record = file_get_contents('php://input', false, null, 0, $this->maxBodyBytes);
        if (is_string($record) && $record !== '') {
            return $record;
        }

        $post = EndpointContext::post($ctx);

        return isset($post['record']) && is_scalar($post['record']) ? (string)$post['record'] : '';
    }
}
