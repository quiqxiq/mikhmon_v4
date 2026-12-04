<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

use App\Database\Database;
use App\Services\Router\RouterClientFactory;
use App\Services\Router\RouterClientInterface;

/**
 * Read-only progressive hotspot user list (process/live_users.php).
 *
 * No database writes and no sync job: rows are streamed from the cached
 * router scan (or the router itself), NDJSON line by line.
 */
final class LiveUsersService
{
    private const FIELDS = '.id,server,name,password,profile,mac-address,uptime,bytes-in,bytes-out,comment,disabled,limit-uptime,limit-bytes-total';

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
        if ($session === '') {
            $emit($this->line(['type' => 'error', 'error' => 'session required']));

            return;
        }
        $prof = isset($get['profile']) ? (string)$get['profile'] : '';
        $comm = isset($get['comment']) ? (string)$get['comment'] : '';
        $exp = isset($get['exp']) ? (string)$get['exp'] : '';
        $fresh = isset($get['fresh']) && (string)$get['fresh'] === '1';

        $count = 0;
        $profiles = [];
        $matchesFilter = static function (array $item) use ($prof, $comm, $exp): bool {
            $p = (string)($item['profile'] ?? '');
            $c = (string)($item['comment'] ?? '');
            $rawLimit = (string)($item['raw_limit_uptime'] ?? '');
            if ($prof !== '' && $prof !== 'all' && $p !== $prof) {
                return false;
            }
            if ($comm !== '' && $c !== $comm) {
                return false;
            }
            if ($exp !== '' && $rawLimit !== '1s') {
                return false;
            }

            return true;
        };

        try {
            $cached = !$fresh ? mikhmon_live_cache_read('live-users', $session, 60) : null;
            if (is_array($cached) && isset($cached['rows']) && is_array($cached['rows'])) {
                $emit($this->line(['type' => 'meta', 'source' => 'cache', 'session' => $session]));
                foreach ($cached['rows'] as $item) {
                    if (!is_array($item) || !$matchesFilter($item)) {
                        continue;
                    }
                    $p = (string)($item['profile'] ?? '');
                    $profiles[$p] = isset($profiles[$p]) ? $profiles[$p] + 1 : 1;
                    $count++;
                    $out = $item;
                    unset($out['raw_limit_uptime']);
                    $emit($this->line(['type' => 'row', 'data' => $out]));
                }
                $emit($this->line([
                    'type' => 'profiles',
                    'data' => isset($cached['profiles']) && is_array($cached['profiles'])
                        ? $cached['profiles']
                        : $profiles,
                ]));
                $emit($this->line(['type' => 'done', 'rows' => $count, 'complete' => true, 'error' => '']));
                @flush();

                return;
            }

            $allRows = [];
            $allProfiles = [];
            $client = $this->client($ctx, $session);
            $client->connect();
            $emit($this->line(['type' => 'meta', 'source' => 'router', 'session' => $session]));
            $result = $client->stream(
                '/ip/hotspot/user/print',
                ['.proplist' => self::FIELDS],
                function (array $row) use ($matchesFilter, &$count, &$profiles, &$allRows, &$allProfiles, $emit): bool {
                    $p = isset($row['profile']) ? (string)$row['profile'] : '';
                    $c = isset($row['comment']) ? (string)$row['comment'] : '';
                    $limit = isset($row['limit-uptime']) ? (string)$row['limit-uptime'] : '';
                    $name = isset($row['name']) ? (string)$row['name'] : '';
                    $pass = isset($row['password']) ? (string)$row['password'] : '';
                    $bytesIn = isset($row['bytes-in']) ? (int)$row['bytes-in'] : 0;
                    $bytesOut = isset($row['bytes-out']) ? (int)$row['bytes-out'] : 0;
                    $dataLimit = isset($row['limit-bytes-total']) ? (int)$row['limit-bytes-total'] : 0;
                    $allProfiles[$p] = isset($allProfiles[$p]) ? $allProfiles[$p] + 1 : 1;
                    $item = [
                        'id' => isset($row['.id']) ? (string)$row['.id'] : '',
                        'server' => isset($row['server']) ? (string)$row['server'] : '',
                        'name' => $name,
                        'profile' => $p,
                        'mac' => isset($row['mac-address']) ? (string)$row['mac-address'] : '',
                        'uptime' => function_exists('formatDTM')
                            ? formatDTM(isset($row['uptime']) ? (string)$row['uptime'] : '')
                            : (isset($row['uptime']) ? (string)$row['uptime'] : ''),
                        'bytes_in' => function_exists('formatBytes')
                            ? formatBytes($bytesIn, 2)
                            : (string)$bytesIn,
                        'bytes_out' => function_exists('formatBytes')
                            ? formatBytes($bytesOut, 2)
                            : (string)$bytesOut,
                        'comment' => $c,
                        'disabled' => isset($row['disabled']) ? (string)$row['disabled'] : '',
                        'user_mode' => ($name !== '' && $name === $pass) ? 'vc' : 'up',
                        'limit_uptime' => $limit === '1s' ? ' expired' : (' ' . $limit),
                        'limit_data' => $dataLimit > 0 ? (' ' . formatBytes($dataLimit, 2)) : '',
                        'raw_limit_uptime' => $limit,
                    ];
                    $allRows[] = $item;
                    if (!$matchesFilter($item)) {
                        return true;
                    }
                    $profiles[$p] = isset($profiles[$p]) ? $profiles[$p] + 1 : 1;
                    $count++;
                    $out = $item;
                    unset($out['raw_limit_uptime']);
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
                mikhmon_live_cache_write('live-users', $session, [
                    'rows' => $allRows,
                    'profiles' => $allProfiles,
                    'cached_at' => time(),
                ]);
            }
            $emit($this->line([
                'type' => 'profiles',
                'data' => $allProfiles !== [] ? $allProfiles : $profiles,
            ]));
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
