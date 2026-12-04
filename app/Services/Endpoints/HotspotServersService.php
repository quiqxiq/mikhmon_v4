<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

use App\Repositories\SalesRepository;
use App\Services\Router\HotspotServerResolver;

/**
 * Hotspot server names for the report server dropdown
 * (process/hotspot_servers.php).
 */
final class HotspotServersService
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function build(array $ctx): array
    {
        $session = EndpointContext::sessionName($ctx);
        if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
            throw new EndpointHttpError(400, ['ok' => false, 'error' => 'session tidak valid']);
        }

        $row = mikhmon_safe_session_row($session);
        if (!is_array($row)) {
            throw new EndpointHttpError(404, ['ok' => false, 'error' => 'session tidak ditemukan']);
        }

        $res = HotspotServerResolver::fetchAndCache($session);
        $dbServers = [];
        try {
            $db = EndpointContext::database($ctx);
            $sales = new SalesRepository($db);
            $dbServers = $sales->serverNames($session);
        } catch (\Throwable $ignored) {
            // The dropdown still renders router servers when SQLite is down.
        }

        $options = HotspotServerResolver::filterOptions($res['names'], $dbServers);

        return [
            'ok' => true,
            'session' => $session,
            'servers' => $res['names'],
            'options' => $options,
            'cached' => $res['cached'],
            'stale' => $res['stale'],
            'error' => $res['error'],
        ];
    }
}
