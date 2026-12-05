<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Support\Config;

/**
 * Read-side data for the admin session list (settings/sessions.php) and the
 * per-router settings form (settings/settings.php).
 */
final class SessionSettingsService
{
    /** @var array<int,string> legacy box colours from settings/sessions.php */
    private const BOX_COLORS = [
        'bg-blue',
        'bg-indigo',
        'bg-purple',
        'bg-pink',
        'bg-red',
        'bg-yellow',
        'bg-green',
        'bg-teal',
        'bg-cyan',
        'bg-grey',
        'bg-light-blue',
    ];

    /**
     * Data for pages/settings/sessions.blade.php.
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function sessionsData(array $ctx): array
    {
        $sessions = [];
        foreach ($this->sessionNames() as $name) {
            $name = (string)$name;
            if ($name === '' || $name === 'mikhmon') {
                continue;
            }
            $row = $this->sessionGet($name);
            $hotspotName = is_array($row) ? (string)($row['hotspot_name'] ?? '') : '';
            $ipHost = is_array($row) ? trim((string)($row['ip_host'] ?? '')) : '';
            if ($this->isPlaceholder($name) && $ipHost === '') {
                continue;
            }
            $sessions[] = [
                'name' => $name,
                'hotspot_name' => $hotspotName,
                'ip_host' => $ipHost,
                'color' => self::BOX_COLORS[array_rand(self::BOX_COLORS)],
            ];
        }

        $passHost = $this->text($ctx, 'passadm');

        return [
            'sessions' => $sessions,
            'useradm' => $this->text($ctx, 'useradm'),
            'passadm' => $this->decryptValue($passHost),
            'qrbt' => $this->quickPrintSetting($ctx),
            'version' => isset($_SESSION['v']) && is_scalar($_SESSION['v']) ? (string)$_SESSION['v'] : '',
        ];
    }

    /**
     * Data for pages/settings/router.blade.php.
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function routerFormData(array $ctx): array
    {
        $session = $this->text($ctx, 'session');
        $liveReport = $this->text($ctx, 'livereport');
        $areload = $this->text($ctx, 'areload');

        return [
            'session' => $session,
            'sessname_value' => $this->isPlaceholder($session) ? '' : $session,
            'iphost' => $this->text($ctx, 'iphost'),
            'userhost' => $this->text($ctx, 'userhost'),
            'passwd' => $this->decryptValue($this->text($ctx, 'passwdhost')),
            'hotspotname' => $this->text($ctx, 'hotspotname'),
            'dnsname' => $this->text($ctx, 'dnsname'),
            'currency' => $this->text($ctx, 'currency'),
            'areload' => $areload !== '' ? $areload : '10',
            'iface' => $this->text($ctx, 'iface'),
            'idleto' => $this->text($ctx, 'idleto'),
            'livereport' => $liveReport,
            'show_livereport' => $liveReport !== '',
            'connect_html' => isset($_SESSION['connect']) && is_scalar($_SESSION['connect']) ? (string)$_SESSION['connect'] : '',
            'is_new_router' => $this->isPlaceholder($session),
        ];
    }

    /**
     * @return array<int,string>
     */
    private function sessionNames(): array
    {
        if (!function_exists('mikhmon_sessions_all')) {
            return [];
        }
        $names = mikhmon_sessions_all();

        return is_array($names) ? array_values($names) : [];
    }

    /**
     * @return array<string,mixed>|null
     */
    private function sessionGet(string $name): ?array
    {
        if (!function_exists('mikhmon_session_get')) {
            return null;
        }
        $row = mikhmon_session_get($name);

        return is_array($row) ? $row : null;
    }

    private function isPlaceholder(string $name): bool
    {
        return $name === 'new' || preg_match('/^new-[0-9]+$/', $name) === 1;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function text(array $ctx, string $key): string
    {
        return isset($ctx[$key]) && is_scalar($ctx[$key]) ? trim((string)$ctx[$key]) : '';
    }

    private function decryptValue(string $value): string
    {
        if ($value === '' || !function_exists('decrypt')) {
            return '';
        }
        try {
            $plain = decrypt($value);
        } catch (\Throwable $e) {
            return '';
        }

        return is_scalar($plain) ? (string)$plain : '';
    }

    /**
     * Quick-print QR toggle: prefer the already-included value, fall back to
     * parsing bootstrap/legacy/quickbt.php for pages rendered outside admin.php.
     *
     * @param array<string,mixed> $ctx
     */
    private function quickPrintSetting(array $ctx): string
    {
        $value = $this->text($ctx, 'qrbt');
        if ($value !== '') {
            return $value;
        }
        $file = Config::baseDir() . '/bootstrap/legacy/quickbt.php';
        if (!is_file($file)) {
            return '';
        }
        $content = (string)@file_get_contents($file);
        if (preg_match('/\$qrbt\s*=\s*"([^"]*)"/', $content, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }
}
