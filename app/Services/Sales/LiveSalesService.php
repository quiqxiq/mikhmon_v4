<?php

declare(strict_types=1);

namespace App\Services\Sales;

use App\Database\Database;
use App\Repositories\SessionResolver;
use App\Services\Endpoints\EndpointContext;
use App\Services\Router\RouterClientInterface;
use App\Support\RecordParser;
use App\Support\SalesFilter;

/**
 * Read-only live sales stream used when sales_records is empty
 * (process/live_sales.php). It never writes to SQLite and never starts a
 * sync/background job.
 */
final class LiveSalesService
{
    /** @var Database|null */
    private $db;

    /** @var RouterClientInterface|null */
    private $client;

    public function __construct(?Database $db = null, ?RouterClientInterface $client = null)
    {
        $this->db = $db;
        $this->client = $client;
    }

    /**
     * @param array<string,mixed> $ctx
     * @param callable(string):void $emit
     */
    public function run(array $ctx, callable $emit): void
    {
        $get = EndpointContext::get($ctx);
        $session = isset($get['session']) ? (string)$get['session'] : '';
        if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
            $emit($this->line(['type' => 'error', 'error' => 'session required']));
            @flush();

            return;
        }
        $summaryMode = isset($get['summary']) && (string)$get['summary'] === '1';
        $streamSummary = $summaryMode && isset($get['stream']) && (string)$get['stream'] === '1';
        $compareMode = isset($get['compare']) && (string)$get['compare'] === '1';
        $fresh = isset($get['fresh']) && (string)$get['fresh'] === '1';
        $meta = SalesFilter::fromQuery($get);
        $filter = $meta['filter'];

        $today = date('Y-m-d');
        $month = date('Y-m');
        $summary = [
            'today_count' => 0,
            'today_sum' => 0.0,
            'month_count' => 0,
            'month_sum' => 0.0,
            'total_count' => 0,
            'total_sum' => 0.0,
        ];
        $count = 0;
        $started = microtime(true);
        $compareTotal = 0;
        $compareMatched = 0;
        $compareInvalid = 0;
        $compareSeen = [];
        $compareBuffer = [];
        $dbTotal = 0;
        $db = null;
        $dbAvailable = false;
        $dbError = '';
        $salesWhereSql = '';
        $salesWhereParams = [];

        try {
            $db = $this->db instanceof Database ? $this->db : EndpointContext::database($ctx, true);
            $dbAvailable = true;
            [$salesWhereSql, $salesWhereParams] = SessionResolver::where($db, $session);
            if ($compareMode) {
                $dbTotal = (int)$db->value(
                    'SELECT COUNT(*) FROM sales_records WHERE ' . $salesWhereSql,
                    $salesWhereParams,
                );
            }
        } catch (\Throwable $e) {
            $dbAvailable = false;
            $db = null;
            $dbError = $e->getMessage();
        }

        /** @var array<int,string> $compareBuffer */
        $flushCompareBuffer = static function () use (
            &$compareBuffer,
            &$compareMatched,
            $dbAvailable,
            $db,
            $salesWhereSql,
            $salesWhereParams
        ): void {
            if (!$dbAvailable || $db === null || $compareBuffer === [] || $salesWhereSql === '') {
                $compareBuffer = [];

                return;
            }
            $placeholders = implode(',', array_fill(0, count($compareBuffer), '?'));
            $params = array_merge($salesWhereParams, $compareBuffer);
            $rows = $db->fetchAll(
                'SELECT name FROM sales_records WHERE ' . $salesWhereSql
                . ' AND name IN (' . $placeholders . ')',
                $params,
            );
            $compareMatched += count($rows);
            $compareBuffer = [];
        };

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $emitRow = function (array $parsed, string $name) use (
            $filter,
            $summaryMode,
            $streamSummary,
            $compareMode,
            $dbAvailable,
            &$count,
            $today,
            $month,
            &$summary,
            &$compareTotal,
            &$compareSeen,
            &$compareBuffer,
            $flushCompareBuffer,
            $started,
            $emit
        ): void {
            if ($compareMode && !isset($compareSeen[$name])) {
                $compareSeen[$name] = true;
                $compareTotal++;
                if ($dbAvailable) {
                    $compareBuffer[] = $name;
                    if (count($compareBuffer) >= 500) {
                        $flushCompareBuffer();
                    }
                }
            }
            if (!mikhmon_live_row_matches($parsed, $filter)) {
                return;
            }
            $count++;
            $price = (float)($parsed['price'] ?? 0);
            $summary['total_count']++;
            $summary['total_sum'] += $price;
            if (($parsed['date_key'] ?? '') === $today) {
                $summary['today_count']++;
                $summary['today_sum'] += $price;
            }
            if (($parsed['month_key'] ?? '') === $month) {
                $summary['month_count']++;
                $summary['month_sum'] += $price;
            }
            if ($summaryMode) {
                if ($streamSummary && $count % 100 === 0) {
                    $emit($this->line([
                        'type' => 'progress',
                        'rows' => $count,
                        'today_count' => $summary['today_count'],
                        'month_count' => $summary['month_count'],
                    ]));
                    @flush();
                }

                return;
            }
            $emit($this->line([
                'type' => 'row',
                'data' => [
                    'date_key' => (string)($parsed['date_key'] ?? ''),
                    'time_key' => (string)($parsed['time_key'] ?? ''),
                    'server_name' => (string)($parsed['server_name'] ?? ''),
                    'username' => (string)($parsed['username'] ?? ''),
                    'profile' => (string)($parsed['profile'] ?? ''),
                    'sale_comment' => (string)($parsed['sale_comment'] ?? ''),
                    'price' => $price,
                    'name' => $name,
                ],
            ]));
            if ($count % 100 === 0) {
                $emit($this->line([
                    'type' => 'progress',
                    'rows' => $count,
                    'seconds' => round(microtime(true) - $started, 1),
                ]));
                @flush();
            }
        };

        try {
            $liveCacheKey = mikhmon_session_cache_scope($session);
            $cached = !$fresh ? mikhmon_live_cache_read('live-sales', $liveCacheKey, 60) : null;
            if (is_array($cached) && isset($cached['rows']) && is_array($cached['rows'])) {
                $compareInvalid = isset($cached['invalid']) ? (int)$cached['invalid'] : 0;
                if (!$summaryMode) {
                    $emit($this->line([
                        'type' => 'meta',
                        'source' => 'cache',
                        'session' => $session,
                        'db_error' => $dbError,
                    ]));
                    @flush();
                }
                foreach ($cached['rows'] as $entry) {
                    if (!is_array($entry) || empty($entry['name'])) {
                        continue;
                    }
                    $emitRow($entry, (string)$entry['name']);
                }
                $flushCompareBuffer();
                $resultOk = true;
                $resultError = '';
                $sourceLabel = 'cache';
            } else {
                $cachedRows = [];
                $client = $this->routerClient($ctx, $session, $summaryMode);
                $client->connect();
                if (!$summaryMode) {
                    $emit($this->line([
                        'type' => 'meta',
                        'source' => 'router',
                        'session' => $session,
                        'db_error' => $dbError,
                    ]));
                    @flush();
                }
                $result = $client->stream(
                    '/system/script/print',
                    ['.proplist' => '.id,name,comment'],
                    function (array $row) use (
                        $emitRow,
                        &$compareInvalid,
                        &$compareSeen,
                        &$cachedRows
                    ): bool {
                        $name = isset($row['name']) ? (string)$row['name'] : '';
                        $comment = isset($row['comment']) ? (string)$row['comment'] : '';
                        if ($name === '' || !RecordParser::isSalesRecord($name, $comment)) {
                            return true;
                        }
                        $parsed = RecordParser::parse($name);
                        if ($parsed === null) {
                            if (!isset($compareSeen[$name])) {
                                $compareSeen[$name] = true;
                                $compareInvalid++;
                            }

                            return true;
                        }
                        $parsed['name'] = $name;
                        $cachedRows[] = $parsed;
                        $emitRow($parsed, $name);

                        return true;
                    },
                    $summaryMode ? 45.0 : 120.0,
                );
                $client->close();
                $flushCompareBuffer();
                $resultOk = (bool)$result->ok;
                $resultError = (string)$result->error;
                $sourceLabel = 'router';
                if ($resultOk) {
                    mikhmon_live_cache_write('live-sales', $liveCacheKey, [
                        'rows' => $cachedRows,
                        'invalid' => $compareInvalid,
                        'cached_at' => time(),
                    ]);
                }
            }

            $compare = null;
            if ($compareMode && $dbAvailable) {
                $compareMissing = max(0, $compareTotal - $compareMatched);
                $compare = [
                    'type' => 'compare',
                    'source' => 'live',
                    'router_total' => $compareTotal,
                    'db_total' => $dbTotal,
                    'matched' => $compareMatched,
                    'missing' => $compareMissing,
                    'invalid' => $compareInvalid,
                    'archive_extra' => max(0, $dbTotal - $compareMatched),
                    'synced_percent' => $compareTotal > 0
                        ? round($compareMatched / $compareTotal * 100, 1)
                        : null,
                    'unsynced_percent' => $compareTotal > 0
                        ? round($compareMissing / $compareTotal * 100, 1)
                        : null,
                    'verified' => false,
                    'complete' => $resultOk,
                    'checked_at' => date('Y-m-d H:i:s'),
                ];
                if ($resultOk) {
                    mikhmon_write_live_compare_cache($session, $compare);
                }
            }

            if ($summaryMode) {
                if ($streamSummary) {
                    if ($compare !== null) {
                        $emit($this->line($compare));
                    }
                    $emit($this->line([
                        'type' => 'summary',
                        'ok' => true,
                        'source' => $sourceLabel,
                        'count' => $count,
                        'summary' => $summary,
                        'compare' => $compare,
                        'db_error' => $dbError,
                    ]));
                    $emit($this->line([
                        'type' => 'done',
                        'rows' => $count,
                        'complete' => $resultOk,
                        'error' => $resultError,
                    ]));
                } else {
                    $emit($this->line([
                        'ok' => true,
                        'source' => $sourceLabel,
                        'count' => $count,
                        'summary' => $summary,
                        'compare' => $compare,
                        'db_error' => $dbError,
                    ]));
                }
            } else {
                if ($compare !== null) {
                    $emit($this->line($compare));
                }
                $emit($this->line([
                    'type' => 'done',
                    'rows' => $count,
                    'complete' => $resultOk,
                    'error' => $resultError,
                    'db_error' => $dbError,
                ]));
            }
        } catch (\Throwable $e) {
            if ($summaryMode) {
                $emit($this->line([
                    'ok' => false,
                    'error' => $e->getMessage(),
                    'db_error' => $dbError,
                ]));
            } else {
                $emit($this->line([
                    'type' => 'error',
                    'error' => $e->getMessage(),
                    'db_error' => $dbError,
                ]));
            }
        }

        @flush();
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function routerClient(array $ctx, string $session, bool $fast): RouterClientInterface
    {
        if ($this->client instanceof RouterClientInterface) {
            return $this->client;
        }

        return \mikhmon_safe_router_client($session, $fast);
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function line(array $payload): string
    {
        return (string)json_encode($payload, JSON_UNESCAPED_SLASHES);
    }
}
