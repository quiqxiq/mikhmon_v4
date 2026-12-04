<?php

declare(strict_types=1);

namespace App\Services\Status;

/**
 * Data behind the settings-page "Ping Test" card.
 *
 * Converted from status/ping-test.php. The legacy endpoint is a read-only AJAX
 * fragment: it strips the pasted address down to host[:port] and opens a raw
 * TCP socket to the RouterOS API port. The card HTML lives in
 * resources/views/pages/status/ping.blade.php.
 */
final class PingService
{
    /**
     * Card data when the admin session is gone (legacy HTTP 401 branch).
     *
     * @return array<string,mixed>
     */
    public function unauthorized(): array
    {
        return $this->card([
            'tone' => 'text-red',
            'headline' => 'Sesi login berakhir.',
            'lines' => ['Silakan login ulang lalu coba lagi.'],
        ]);
    }

    /**
     * Probe one router address. Returns the data for the ping card view.
     *
     * @return array<string,mixed>
     */
    public function test(string $session, string $ip): array
    {
        $input = $this->normalize($ip);
        if ($input === '' && $session !== '') {
            $stored = $this->sessionRow($session);
            $input = $this->normalize($stored !== null ? (string)($stored['ip_host'] ?? '') : '');
        }

        if ($input === '') {
            return $this->card([
                'tone' => 'text-warning',
                'headline' => 'IP MikroTik belum diisi.',
                'lines' => ['Isi kolom IP MikroTik terlebih dahulu, lalu klik Ping.'],
            ]);
        }

        $target = $this->parse($input);
        if ($target['host'] === '' || $target['port'] < 1 || $target['port'] > 65535) {
            return $this->card([
                'title' => 'Ping Test [' . $input . ']',
                'tone' => 'text-warning',
                'headline' => 'Format alamat tidak valid.',
                'lines' => ['Gunakan format IP atau IP:port, contoh 192.168.88.1:8728.'],
            ]);
        }

        $start = microtime(true);
        $errno = 0;
        $errstr = '';
        $socket = @fsockopen($target['host'], $target['port'], $errno, $errstr, 5);
        $elapsed = (int)round((microtime(true) - $start) * 1000);
        $title = 'Ping Test [' . $target['host'] . ':' . $target['port'] . ']';

        if (!is_resource($socket)) {
            $detail = trim($errstr);
            if ($detail === '') {
                $detail = 'Tidak dapat membuka koneksi TCP.';
            }

            return $this->card([
                'title' => $title,
                'host' => $target['host'],
                'port' => $target['port'],
                'tone' => 'text-warning',
                'headline' => 'Ping Timeout / Tidak Terhubung',
                'detail' => $detail,
                'lines' => ['Pastikan IP/port benar, service API MikroTik aktif, dan jaringan/VPN terhubung.'],
            ]);
        }

        fclose($socket);

        return $this->card([
            'title' => $title,
            'host' => $target['host'],
            'port' => $target['port'],
            'tone' => 'text-green',
            'headline' => 'Ping OK',
            'ok_ms' => $elapsed,
        ]);
    }

    /**
     * Legacy input cleanup: drop whitespace, a pasted scheme and a path.
     */
    private function normalize(string $input): string
    {
        $input = trim($input);
        $input = (string)preg_replace('/\s+/', '', $input);
        $input = (string)preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $input);

        return (string)preg_replace('#/.*$#', '', $input);
    }

    /**
     * Accept "host", "host:port", "[ipv6]" and "[ipv6]:port".
     *
     * @return array{host:string,port:int}
     */
    private function parse(string $input): array
    {
        $host = $input;
        $port = 8728;

        if (preg_match('/^\[([^\]]+)\](?::([0-9]+))?$/', $input, $matches) === 1) {
            $host = (string)$matches[1];
            if (isset($matches[2])) {
                $port = (int)$matches[2];
            }
        } elseif (substr_count($input, ':') === 1) {
            [$candidateHost, $candidatePort] = explode(':', $input, 2);
            if ($candidateHost !== '' && $candidatePort !== '' && ctype_digit($candidatePort)) {
                $host = $candidateHost;
                $port = (int)$candidatePort;
            }
        }

        return ['host' => $host, 'port' => $port];
    }

    /**
     * @return array<string,mixed>|null
     */
    private function sessionRow(string $session): ?array
    {
        if (!function_exists('mikhmon_session_get')) {
            return null;
        }

        $row = mikhmon_session_get($session);

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    private function card(array $data): array
    {
        return array_merge([
            'title' => 'Ping Test',
            'host' => '',
            'port' => 0,
            'tone' => 'text-warning',
            'headline' => '',
            'detail' => '',
            'lines' => [],
            'ok_ms' => null,
        ], $data);
    }
}
