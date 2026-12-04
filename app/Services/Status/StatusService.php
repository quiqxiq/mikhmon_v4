<?php

declare(strict_types=1);

namespace App\Services\Status;

use App\Support\Config;
use RouterosAPI;

/**
 * Data behind the standalone voucher status pages.
 *
 * Converted from status/index.php (the voucher status lookup page) and
 * status/status.php (the tiny expiry-date popup).
 *
 * Both legacy pages are opened as direct URLs with only a router session name;
 * the service therefore resolves the session settings itself and connects a
 * short-lived RouterosAPI instance when the caller does not pass one. Every
 * router read is guarded so an offline router still renders the page.
 */
final class StatusService
{
    /** Legacy `$cekindo['indo']` currency list. */
    private const INDO_CURRENCIES = [
        'RP', 'Rp', 'rp', 'IDR', 'idr', 'RP.', 'Rp.', 'rp.', 'IDR.', 'idr.',
    ];

    /**
     * View data for the voucher status page (legacy status/index.php).
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function index(array $ctx): array
    {
        $session = $this->stringValue($ctx['session'] ?? null);
        if ($session === '') {
            $session = $this->stringValue($_GET['session'] ?? null);
        }
        $stored = $this->sessionRow($session);

        $hotspotname = $this->stringValue($ctx['hotspotname'] ?? null);
        if ($hotspotname === '' && $stored !== null) {
            $hotspotname = $this->stringValue($stored['hotspot_name'] ?? null);
        }
        $currency = $this->stringValue($ctx['currency'] ?? null);
        if ($currency === '' && $stored !== null) {
            $currency = $this->stringValue($stored['currency'] ?? null);
        }
        $theme = $this->stringValue($ctx['theme'] ?? null);
        if ($theme === '') {
            $theme = 'light';
        }

        $labels = $this->labels($currency);
        $data = [
            'title' => $labels['title'] . ' ' . $hotspotname,
            'hotspotname' => $hotspotname,
            'theme' => $theme,
            'shared_version' => $this->assetVersion('css/mikhmon-ui.shared.css'),
            'modern_version' => $this->assetVersion('css/modern.css'),
            'labels' => $labels,
            'today' => date('d-m-Y'),
            'requested' => '',
            'notice' => '',
            'rows' => [],
        ];

        $post = $ctx['post'] ?? $_POST;
        $post = is_array($post) ? $post : [];
        $requested = trim($this->stringValue($post['nama'] ?? null));
        $data['requested'] = $requested;
        if ($requested === '') {
            return $data;
        }

        $api = $ctx['API'] ?? null;
        $ownApi = false;
        if (!$api instanceof RouterosAPI || !$api->connected) {
            $api = $this->connect($session);
            $ownApi = true;
        }
        if ($api === null) {
            // The legacy page leaves the user fields empty when the router is
            // unreachable, which renders the "not registered" message.
            $data['notice'] = $labels['not_registered'];

            return $data;
        }

        try {
            $info = $this->firstRow($api->comm('/ip/hotspot/user/print', ['?name' => $requested]));
            $name = $this->stringValue($info['name'] ?? null);
            $profile = $this->stringValue($info['profile'] ?? null);
            $expiry = $this->stringValue($info['comment'] ?? null);
            if ($name === '' || !$this->isExpiryComment($expiry)) {
                $data['notice'] = $labels['not_registered'];

                return $data;
            }

            $uptimeRaw = $this->stringValue($info['uptime'] ?? null);
            $uptime = function_exists('formatDTM') ? (string)formatDTM($uptimeRaw) : $uptimeRaw;
            $bytesIn = (float)$this->stringValue($info['bytes-in'] ?? null);
            $bytesOut = (float)$this->stringValue($info['bytes-out'] ?? null);
            $bytesTotal = $bytesIn + $bytesOut;
            $usage = function_exists('formatBytes') ? (string)formatBytes($bytesTotal, 2) : (string)$bytesTotal;

            $limitUptime = $this->stringValue($info['limit-uptime'] ?? null);
            $limitBytes = $this->stringValue($info['limit-bytes-total'] ?? null);
            $dataLeft = $this->dataLeft($limitBytes, $bytesTotal);

            $validity = '';
            if ($profile !== '') {
                $profileRow = $this->firstRow(
                    $api->comm('/ip/hotspot/user/profile/print', ['?name' => $profile]),
                );
                $validity = $this->validityLabel(
                    $this->stringValue($profileRow['on-login'] ?? null),
                    $labels,
                );
            }

            $bytesExpired = $limitBytes !== '' && $bytesOut == (float)$limitBytes;
            $expired = $limitUptime === '1s' || $uptime === $limitUptime || $bytesExpired;

            $rows = [
                ['label' => $labels['code'], 'value' => $name],
                ['label' => $labels['profile'], 'value' => $profile],
                ['label' => $labels['uptime'], 'value' => $uptime],
                ['label' => $labels['usage'], 'value' => $usage],
            ];
            if ($expired) {
                $rows[] = ['label' => 'Status', 'value' => $labels['expired_status']];
                $data['notice'] = $labels['expired'];
            } else {
                $rows[] = ['label' => $labels['remaining'], 'value' => $dataLeft];
                $rows[] = ['label' => $labels['validity'], 'value' => $validity];
                $rows[] = ['label' => $labels['end'], 'value' => $expiry];
                $rows[] = ['label' => 'Status', 'value' => $labels['active_status']];
            }
            $data['rows'] = $rows;

            return $data;
        } finally {
            if ($ownApi) {
                $api->disconnect();
            }
        }
    }

    /**
     * View data for the expiry-date popup (legacy status/status.php).
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function expiry(array $ctx): array
    {
        $session = $this->stringValue($ctx['session'] ?? null);
        if ($session === '') {
            $session = $this->stringValue($_GET['session'] ?? null);
        }
        $uname = $this->stringValue($ctx['name'] ?? null);
        if ($uname === '') {
            $uname = $this->stringValue($_GET['name'] ?? null);
        }
        $stored = $this->sessionRow($session);

        $hotspotname = $this->stringValue($ctx['hotspotname'] ?? null);
        if ($hotspotname === '' && $stored !== null) {
            $hotspotname = $this->stringValue($stored['hotspot_name'] ?? null);
        }

        $expiry = '';
        $api = $ctx['API'] ?? null;
        $ownApi = false;
        if (!$api instanceof RouterosAPI || !$api->connected) {
            $api = $this->connect($session);
            $ownApi = true;
        }
        if ($uname !== '' && $api !== null) {
            try {
                $info = $this->firstRow($api->comm('/ip/hotspot/user/print', ['?name' => $uname]));
                $expiry = $this->stringValue($info['comment'] ?? null);
                if (!$this->isExpiryComment($expiry)) {
                    $schedule = $this->firstRow($api->comm('/sys/sch/print', ['?name' => $uname]));
                    $expiry = $this->stringValue($schedule['next-run'] ?? null);
                }
            } finally {
                if ($ownApi) {
                    $api->disconnect();
                }
            }
        }

        return [
            'title' => 'Voucher-' . $hotspotname . '-' . $uname,
            'hotspotname' => $hotspotname,
            'uname' => $uname,
            'expiry' => $expiry,
        ];
    }

    /**
     * Legacy title/label arrays, keyed for the Blade views.
     *
     * The legacy condition was `$currency == in_array(...)`; a non-Indonesian
     * currency only selected the English block, an empty one fell through to
     * Indonesian. Keep that behaviour.
     *
     * @return array<string,string>
     */
    private function labels(string $currency): array
    {
        $indo = $currency === '' || in_array($currency, self::INDO_CURRENCIES, true);
        $titles = $indo
            ? [
                'Status Voucher', 'User/Kode Voucher', 'Paket', 'Lama Terhubung',
                'Pemakaian Data', 'Sisa Data', 'Masa Aktif', 'Dari', 'Sampai',
                'tidak terdaftar.', 'sudah kadaluarsa.', 'Tanggal', 'Cek Status',
                ' Hari', ' Jam', 'Aktif', 'Expired',
            ]
            : [
                'Voucher Status', 'User/Voucher Code', 'Profile', 'Uptime',
                'Data Usage', 'Data Remaining', 'Validity', 'Start', 'End',
                'not registered.', 'expired.', 'Date', 'Check Status', ' Day',
                ' Hour', 'Active', 'Expired',
            ];

        return [
            'title' => $titles[0],
            'code' => $titles[1],
            'profile' => $titles[2],
            'uptime' => $titles[3],
            'usage' => $titles[4],
            'remaining' => $titles[5],
            'validity' => $titles[6],
            'start' => $titles[7],
            'end' => $titles[8],
            'not_registered' => $titles[9],
            'expired' => $titles[10],
            'date' => $titles[11],
            'check' => $titles[12],
            'day' => $titles[13],
            'hour' => $titles[14],
            'active_status' => $titles[15],
            'expired_status' => $titles[16],
        ];
    }

    /**
     * Legacy "Sisa Data" value: Unlimited, 0 Byte or the formatted remainder.
     */
    private function dataLeft(string $limitBytes, float $bytesTotal): string
    {
        if ($limitBytes === '') {
            return 'Unlimited';
        }
        if ((float)$limitBytes < $bytesTotal) {
            return '0 Byte';
        }

        return function_exists('formatBytes')
            ? (string)formatBytes((float)$limitBytes - $bytesTotal, 2)
            : (string)((float)$limitBytes - $bytesTotal);
    }

    /**
     * Legacy on-login validity conversion: the 4th comma part becomes "7 Hari"
     * or "12 Jam" for day/hour limits.
     *
     * @param array<string,string> $labels
     */
    private function validityLabel(string $onLogin, array $labels): string
    {
        $parts = explode(',', $onLogin);
        $validity = (string)($parts[3] ?? '');
        $unit = substr($validity, -1);
        if ($unit === 'd') {
            $validity = substr($validity, 0, -1) . ' ' . $labels['day'];
        } elseif ($unit === 'h') {
            $validity = substr($validity, 0, -1) . ' ' . $labels['hour'];
        }

        return $validity;
    }

    /**
     * Legacy expiry detection for the hotspot user comment.
     */
    private function isExpiryComment(string $comment): bool
    {
        return (substr($comment, 3, 1) === '/' && substr($comment, 6, 1) === '/')
            || (substr($comment, 4, 1) === '-' && substr($comment, 7, 1) === '-');
    }

    /**
     * Short-lived connection for direct-URL pages.
     */
    private function connect(string $session): ?RouterosAPI
    {
        if ($session === '' || !function_exists('mikhmon_router_connect')) {
            return null;
        }

        $api = mikhmon_router_connect($session, [
            'attempts' => 1,
            'timeout' => 3,
            'read_timeout' => 8,
        ]);

        return $api instanceof RouterosAPI ? $api : null;
    }

    /**
     * Look up the stored router session (hotspot name, currency).
     *
     * @return array<string,mixed>|null
     */
    private function sessionRow(string $session): ?array
    {
        if ($session === '' || !function_exists('mikhmon_session_get')) {
            return null;
        }

        $row = mikhmon_session_get($session);

        return is_array($row) ? $row : null;
    }

    /**
     * @param mixed $rows
     * @return array<string,mixed>
     */
    private function firstRow($rows): array
    {
        $rows = (array)$rows;

        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : [];
    }

    /**
     * Asset cache-busting version (legacy used filemtime directly).
     */
    private function assetVersion(string $relativePath): string
    {
        $path = Config::baseDir() . '/' . ltrim($relativePath, '/');
        if (!is_file($path)) {
            return '1';
        }
        $mtime = @filemtime($path);

        return $mtime === false ? '1' : (string)$mtime;
    }

    /**
     * @param mixed $value
     */
    private function stringValue($value): string
    {
        return is_scalar($value) ? (string)$value : '';
    }
}
