<?php

declare(strict_types=1);

namespace App\Services\Voucher;

/**
 * Hotspot display settings for the voucher print pages (hotspot name, DNS name,
 * currency, Indonesian currency list).
 *
 * The vouchers entry shims pass a slim context, so these values are resolved
 * from SQLite here (`mikhmon_session_get()`, the same store the legacy
 * `bootstrap/legacy/readcfg.php` read first). A context that already carries values
 * (for example when a page is dispatched through index.php) always wins.
 */
final class VoucherSessionConfig
{
    /**
     * @param array<string,mixed> $ctx
     * @return array{hotspotname:string,dnsname:string,currency:string,cekindo:array<string,mixed>}
     */
    public function resolve(array $ctx): array
    {
        $config = [
            'hotspotname' => $this->text($ctx, 'hotspotname'),
            'dnsname' => $this->text($ctx, 'dnsname'),
            'currency' => $this->text($ctx, 'currency'),
            'cekindo' => isset($ctx['cekindo']) && is_array($ctx['cekindo']) ? $ctx['cekindo'] : [],
        ];

        $session = $this->text($ctx, 'session');
        if ($session === '' || !function_exists('mikhmon_session_get')) {
            return $config;
        }
        if ($config['hotspotname'] !== '' && $config['dnsname'] !== '' && $config['currency'] !== '') {
            return $config;
        }

        $row = mikhmon_session_get($session);
        if (!is_array($row)) {
            return $config;
        }
        if ($config['hotspotname'] === '') {
            $config['hotspotname'] = isset($row['hotspot_name']) ? (string)$row['hotspot_name'] : '';
        }
        if ($config['dnsname'] === '') {
            $config['dnsname'] = isset($row['dns_name']) ? (string)$row['dns_name'] : '';
        }
        if ($config['currency'] === '') {
            $config['currency'] = isset($row['currency']) ? (string)$row['currency'] : '';
        }

        return $config;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function text(array $ctx, string $key): string
    {
        return isset($ctx[$key]) && is_scalar($ctx[$key]) ? (string)$ctx[$key] : '';
    }
}
