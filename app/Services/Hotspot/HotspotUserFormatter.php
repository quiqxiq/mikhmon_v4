<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

/**
 * Display formatting rules shared by the hotspot user edit/add pages.
 *
 * These mirror the legacy inline PHP exactly (including the formatBytes2
 * MB/GB unit split and the "Hari/Jam/Menit" suffixes used for Rupiah).
 */
final class HotspotUserFormatter
{
    /**
     * @return array{value:string,unit:string}
     */
    public function dataLimit(string $raw): array
    {
        $value = $raw;
        $unit = '';
        if ($raw !== '' && function_exists('formatBytes2')) {
            $suffix = substr((string)formatBytes2($raw, 2), -2);
            if ($suffix === 'MB') {
                $value = (string)($raw / 1048576);
                $unit = 'MB';
            } elseif ($suffix === 'GB') {
                $value = (string)($raw / 1073741824);
                $unit = 'GB';
            }
        }

        return ['value' => $value, 'unit' => $unit];
    }

    public function btPrice(string $getprice, string $getsprice): string
    {
        if ($getsprice === '' && $getprice !== '') {
            return $getprice;
        }
        if ($getsprice !== '') {
            return $getsprice;
        }

        return '';
    }

    public function money(string $value, string $currency, bool $isIndo): string
    {
        $formatted = $isIndo
            ? number_format((float)$value, 0, ',', '.')
            : number_format((float)$value);

        return $currency . ' ' . $formatted;
    }

    public function formattedValidity(string $getvalid, bool $isIndo): string
    {
        if (!$isIndo) {
            return $getvalid;
        }
        $suffix = substr($getvalid, -1);
        if ($suffix === 'd') {
            return substr($getvalid, 0, -1) . 'Hari';
        }
        if ($suffix === 'h') {
            return substr($getvalid, 0, -1) . 'Jam';
        }
        if ($suffix === 'm') {
            return substr($getvalid, 0, -1) . 'Menit';
        }

        return '';
    }

    public function formattedTimeLimit(string $utimelimit, bool $isIndo): string
    {
        if (!$isIndo) {
            return $utimelimit;
        }
        $suffix = substr($utimelimit, -1);
        if ($suffix === 'd' && strlen($utimelimit) > 3) {
            return ((string)((int)substr($utimelimit, 0, -1) * 7 + (int)substr($utimelimit, 2, 1))) . 'Hari';
        }
        if ($suffix === 'd') {
            return substr($utimelimit, 0, -1) . 'Hari';
        }
        if ($suffix === 'h') {
            return substr($utimelimit, 0, -1) . 'Jam';
        }
        if ($suffix === 'w') {
            return ((string)((int)substr($utimelimit, 0, -1) * 7)) . 'Hari';
        }

        return '';
    }

    public function uptime(string $raw): string
    {
        if ($raw === '' || $raw == 0) {
            return '';
        }

        return function_exists('formatDTM') ? (string)formatDTM($raw) : $raw;
    }

    public function bytes(string $raw): string
    {
        return function_exists('formatBytes') ? (string)formatBytes($raw, 2) : $raw;
    }

    public function isEmptyNumber(string $raw): bool
    {
        return $raw === '' || (float)$raw == 0.0;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function isIndo(array $ctx): bool
    {
        $currency = (string)($ctx['currency'] ?? '');
        $cekindo = $ctx['cekindo'] ?? [];
        $indo = is_array($cekindo) && isset($cekindo['indo']) && is_array($cekindo['indo']) ? $cekindo['indo'] : [];

        return (bool)($currency == in_array($currency, $indo, true));
    }

    public function label(string $key): string
    {
        return function_exists('t') ? (string)t($key) : '';
    }
}
