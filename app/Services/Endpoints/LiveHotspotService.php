<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

use App\Database\Database;
use App\Services\Router\RouterClientFactory;
use App\Services\Router\RouterClientInterface;

/**
 * Read-only NDJSON lists for the hotspot hosts / cookies / ip-binding tables
 * (process/live_hotspot.php). No DB writes and no sync jobs.
 */
final class LiveHotspotService
{
    /** @var array<string,array{0:string,1:string}> */
    private const COMMANDS = [
        'hosts' => ['/ip/hotspot/host/print', '.id,mac-address,address,to-address,server,comment,authorized,dynamic,DHCP,bypassed'],
        'cookies' => ['/ip/hotspot/cookie/print', '.id,user,mac-address,domain,expires-in'],
        'ipbinding' => ['/ip/hotspot/ip-binding/print', '.id,comment,mac-address,address,to-address,server,bypassed,disabled'],
    ];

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
        $type = isset($get['type']) ? (string)$get['type'] : '';
        $session = isset($get['session']) ? (string)$get['session'] : '';
        $hostMode = isset($get['hotspot']) ? (string)$get['hotspot'] : '';
        $server = isset($get['server']) ? (string)$get['server'] : '';
        $fresh = isset($get['fresh']) && (string)$get['fresh'] === '1';

        if ($session === '' || !isset(self::COMMANDS[$type])) {
            $emit($this->line(['type' => 'error', 'error' => 'parameter tidak valid']));
            @flush();

            return;
        }
        $command = self::COMMANDS[$type][0];
        $fields = self::COMMANDS[$type][1];
        $count = 0;

        $matchesFilter = static function (array $item) use ($type, $hostMode, $server): bool {
            if ($type === 'hosts') {
                if ($hostMode === 'hostp' && (string)($item['raw_bypassed'] ?? '') !== 'true') {
                    return false;
                }
                if ($hostMode === 'hosta' && (string)($item['raw_authorized'] ?? '') !== 'true') {
                    return false;
                }
                if ($server !== '' && (string)($item['server'] ?? '') !== $server) {
                    return false;
                }
            } elseif ($type === 'ipbinding') {
                if ($server !== '' && (string)($item['server'] ?? '') !== $server) {
                    return false;
                }
            }

            return true;
        };

        try {
            $cacheKey = $session . '|' . $type;
            $cached = !$fresh ? mikhmon_live_cache_read('live-hotspot', $cacheKey, 10) : null;
            if (is_array($cached) && isset($cached['rows']) && is_array($cached['rows'])) {
                $emit($this->line(['type' => 'meta', 'source' => 'cache', 'list_type' => $type]));
                foreach ($cached['rows'] as $item) {
                    if (!is_array($item) || !$matchesFilter($item)) {
                        continue;
                    }
                    $count++;
                    $out = $item;
                    unset($out['raw_bypassed'], $out['raw_authorized']);
                    $emit($this->line(['type' => 'row', 'data' => $out]));
                }
                $emit($this->line(['type' => 'done', 'rows' => $count, 'complete' => true, 'error' => '']));
                @flush();

                return;
            }

            $allRows = [];
            $client = $this->client($ctx, $session);
            $client->connect();
            $emit($this->line(['type' => 'meta', 'source' => 'router', 'list_type' => $type]));
            $result = $client->stream(
                $command,
                ['.proplist' => $fields],
                function (array $row) use ($type, $matchesFilter, &$count, &$allRows, $emit): bool {
                    $data = $this->row($type, $row);
                    $allRows[] = $data;
                    if (!$matchesFilter($data)) {
                        return true;
                    }
                    $count++;
                    $out = $data;
                    unset($out['raw_bypassed'], $out['raw_authorized']);
                    $emit($this->line(['type' => 'row', 'data' => $out]));
                    if ($count % 100 === 0) {
                        $emit($this->line(['type' => 'progress', 'rows' => $count]));
                    }

                    return true;
                },
                120.0,
            );
            $client->close();
            if ($result->ok) {
                mikhmon_live_cache_write('live-hotspot', $cacheKey, [
                    'rows' => $allRows,
                    'cached_at' => time(),
                ]);
            }
            $emit($this->line([
                'type' => 'done',
                'rows' => $count,
                'complete' => $result->ok,
                'error' => $result->error,
            ]));
        } catch (\Throwable $e) {
            $emit($this->line(['type' => 'error', 'error' => $e->getMessage()]));
        }

        @flush();
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    private function row(string $type, array $row): array
    {
        if ($type === 'hosts') {
            $status = [];
            if (($row['authorized'] ?? '') === 'true' && ($row['DHCP'] ?? '') === 'true') {
                $status = ['A H', 'text-success', 'A - authorized, H - DHCP'];
            } elseif (($row['authorized'] ?? '') === 'true' && ($row['dynamic'] ?? '') === 'true') {
                $status = ['A D', 'text-success', 'A - authorized, D - dynamic'];
            } elseif (($row['authorized'] ?? '') === 'true') {
                $status = ['A', 'text-success', 'A - authorized'];
            } elseif (($row['DHCP'] ?? '') === 'true') {
                $status = ['H', 'text-success', 'H - DHCP'];
            } elseif (($row['dynamic'] ?? '') === 'true') {
                $status = ['D', 'text-success', 'D - dynamic'];
            } elseif (($row['bypassed'] ?? '') === 'true') {
                $status = ['P', 'text-primary', 'P - bypassed'];
            }

            return [
                'id' => (string)($row['.id'] ?? ''),
                'mac' => (string)($row['mac-address'] ?? ''),
                'address' => (string)($row['address'] ?? ''),
                'to_address' => (string)($row['to-address'] ?? ''),
                'server' => (string)($row['server'] ?? ''),
                'comment' => (string)($row['comment'] ?? ''),
                'status_text' => $status[0] ?? '',
                'status_class' => $status[1] ?? '',
                'status_title' => $status[2] ?? '',
                'raw_bypassed' => (string)($row['bypassed'] ?? ''),
                'raw_authorized' => (string)($row['authorized'] ?? ''),
            ];
        }
        if ($type === 'cookies') {
            return [
                'id' => (string)($row['.id'] ?? ''),
                'user' => (string)($row['user'] ?? ''),
                'mac' => (string)($row['mac-address'] ?? ''),
                'domain' => (string)($row['domain'] ?? ''),
                'expires' => function_exists('formatDTM')
                    ? formatDTM((string)($row['expires-in'] ?? ''))
                    : (string)($row['expires-in'] ?? ''),
            ];
        }

        return [
            'id' => (string)($row['.id'] ?? ''),
            'mac' => (string)($row['mac-address'] ?? ''),
            'address' => (string)($row['address'] ?? ''),
            'to_address' => (string)($row['to-address'] ?? ''),
            'server' => (string)($row['server'] ?? ''),
            'comment' => (string)($row['comment'] ?? ''),
            'bypassed' => (string)($row['bypassed'] ?? ''),
            'disabled' => (string)($row['disabled'] ?? ''),
        ];
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function client(array $ctx, string $session): RouterClientInterface
    {
        if ($this->client instanceof RouterClientInterface) {
            return $this->client;
        }

        $db = $this->db instanceof Database ? $this->db : EndpointContext::database($ctx, false);

        return (new RouterClientFactory($db))->forSession($session);
    }

    /**
     * @param array<string,mixed> $payload
     */
    private function line(array $payload): string
    {
        return (string)json_encode($payload, JSON_UNESCAPED_SLASHES);
    }
}
