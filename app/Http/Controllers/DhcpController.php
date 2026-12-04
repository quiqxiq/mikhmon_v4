<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use RouterosAPI;

/**
 * DHCP pages (hotspot=dhcp-leases).
 */
final class DhcpController extends Controller
{
    public function leases(RouterosAPI $api): string
    {
        $raw = $api->comm('/ip/dhcp-server/lease/print');
        $rows = [];
        foreach ((array)$raw as $lease) {
            if (!is_array($lease)) {
                continue;
            }
            $rows[] = [
                'dynamic' => (string)($lease['dynamic'] ?? '') === 'true',
                'address' => (string)($lease['address'] ?? ''),
                'mac' => (string)($lease['mac-address'] ?? ''),
                'server' => (string)($lease['server'] ?? ''),
                'active_address' => (string)($lease['active-address'] ?? ''),
                'active_mac' => (string)($lease['active-mac-address'] ?? ''),
                'host_name' => (string)($lease['host-name'] ?? ''),
                'status' => (string)($lease['status'] ?? ''),
            ];
        }

        return $this->render('pages.dhcp.leases', [
            'leases' => $rows,
            'count' => count($rows),
        ]);
    }
}
