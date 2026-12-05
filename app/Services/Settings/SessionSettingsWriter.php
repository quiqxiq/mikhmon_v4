<?php

declare(strict_types=1);

namespace App\Services\Settings;

use App\Services\Router\RouterTarget;
use App\Support\Config;

/**
 * Write-side handlers for settings/sessions.php and settings/settings.php.
 *
 * Every handler returns the legacy redirect HTML string
 * (`<script>window.location=...</script>`) so routes can simply echo it.
 */
final class SessionSettingsWriter
{
    /**
     * Handle the admin-credentials POST from settings/sessions.php.
     *
     * @param array<string,mixed> $ctx
     */
    public function saveAdmin(array $ctx): string
    {
        $post = $this->post($ctx);
        $user = (string)($post['useradm'] ?? '');
        $plain = (string)($post['passadm'] ?? '');
        $password = function_exists('encrypt') ? (string)encrypt($plain) : $plain;

        if (function_exists('mikhmon_admin_set')) {
            mikhmon_admin_set($user, $password);
        }

        $qrbt = (string)preg_replace('/[^A-Za-z0-9_-]/', '', (string)($post['qrbt'] ?? ''));
        $quickBt = Config::baseDir() . '/bootstrap/legacy/quickbt.php';
        @file_put_contents($quickBt, '<?php $qrbt="' . $qrbt . '";?>');

        return "<script>window.location='./admin.php?id=sessions'</script>";
    }

    /**
     * Register a brand new router session before its settings form is shown.
     *
     * Returns '' when the request is not the "add router" flow.
     *
     * @param array<string,mixed> $ctx
     */
    public function registerNewRouter(array $ctx): string
    {
        $router = isset($ctx['router']) && is_scalar($ctx['router']) ? (string)$ctx['router'] : '';
        if ($router === '' || preg_match('/^new(-[0-9]+)?$/', $router) !== 1) {
            return '';
        }

        $newSession = (string)preg_replace('/[^A-Za-z0-9_-]/', '', $router);
        if ($newSession === '' || !$this->sessionStoreAvailable()) {
            return $this->settingsRedirect($newSession);
        }

        foreach ((array)mikhmon_sessions_all() as $name) {
            $name = (string)$name;
            if ($name === $newSession || preg_match('/^(new|new-[0-9]+)$/', $name) !== 1) {
                continue;
            }
            $draft = mikhmon_session_get($name);
            if ($draft === null || (is_array($draft) && (string)($draft['ip_host'] ?? '') === '')) {
                mikhmon_session_delete($name);
            }
        }
        if (mikhmon_session_get($newSession) === null) {
            mikhmon_session_upsert([
                'name' => $newSession,
                'ip_host' => '',
                'user_host' => '',
                'pass_host' => '',
                'hotspot_name' => '',
                'dns_name' => '',
                'currency' => 'Rp',
                'areload' => '10',
                'iface' => '1',
                'infolp' => '',
                'idleto' => '10',
                'live_report' => 'disable',
            ]);
        }

        return $this->settingsRedirect($newSession);
    }

    /**
     * Handle the per-router settings POST from settings/settings.php.
     *
     * @param array<string,mixed> $ctx
     */
    public function saveRouter(array $ctx): string
    {
        $post = $this->post($ctx);
        $session = isset($ctx['session']) && is_scalar($ctx['session']) ? (string)$ctx['session'] : '';
        $target = RouterTarget::fromString((string)($post['ipmik'] ?? ''));
        $plainPassword = (string)($post['passmik'] ?? '');
        $password = function_exists('encrypt') ? (string)encrypt($plainPassword) : $plainPassword;

        $areload = (int)($post['areload'] ?? 0);
        if ($areload < 10) {
            $areload = 10;
        }
        $sessionName = (string)preg_replace('/\s+/', '-', trim((string)($post['sessname'] ?? '')));

        $row = $this->sessionGet($session);
        if ($sessionName !== '' && $sessionName !== $session) {
            $conflict = $this->sessionGet($sessionName);
            if (is_array($conflict) && (!is_array($row) || (int)($conflict['id'] ?? 0) !== (int)($row['id'] ?? -1))) {
                return "<script>alert('Session name sudah dipakai oleh router lain.');window.location='./admin.php?id=settings&session="
                    . rawurlencode($session) . "'</script>";
            }
        }

        $payload = [
            'name' => $sessionName,
            'ip_host' => $target->host(),
            'port_host' => $target->port(),
            'user_host' => (string)($post['usermik'] ?? ''),
            'pass_host' => $password,
            'hotspot_name' => str_replace("'", '', (string)($post['hotspotname'] ?? '')),
            'dns_name' => (string)($post['dnsname'] ?? ''),
            'currency' => (string)($post['currency'] ?? ''),
            'areload' => (string)$areload,
            'iface' => (string)($post['iface'] ?? ''),
            'infolp' => $this->packInfoLp((string)($post['infolp'] ?? '')),
            'idleto' => (string)($post['idleto'] ?? ''),
            'live_report' => (string)($post['livereport'] ?? ''),
        ];
        if (is_array($row) && isset($row['id']) && (int)$row['id'] > 0) {
            $payload['id'] = (int)$row['id'];
        } elseif ($row !== null && $sessionName !== $session) {
            if (function_exists('mikhmon_session_delete')) {
                mikhmon_session_delete($session);
            }
        }
        if (function_exists('mikhmon_session_upsert')) {
            mikhmon_session_upsert($payload);
        }

        $_SESSION['connect'] = '';
        if (!empty($post['connect_after_save'])) {
            return "<script>window.location='./admin.php?id=connect&session=" . rawurlencode($sessionName) . "&c=settings'</script>";
        }

        return "<script>window.location='./admin.php?id=settings&session=" . rawurlencode($sessionName) . "'</script>";
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    private function post(array $ctx): array
    {
        return isset($ctx['post']) && is_array($ctx['post']) ? $ctx['post'] : [];
    }

    private function sessionStoreAvailable(): bool
    {
        foreach (['mikhmon_sessions_all', 'mikhmon_session_get', 'mikhmon_session_delete', 'mikhmon_session_upsert'] as $function) {
            if (!function_exists($function)) {
                return false;
            }
        }

        return true;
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

    /**
     * Legacy conversion: raw POST bytes are hex-encoded before storage.
     */
    private function packInfoLp(string $raw): string
    {
        if ($raw === '') {
            return '';
        }
        $unpacked = unpack('H*', $raw);

        return is_array($unpacked) ? implode('', $unpacked) : '';
    }

    private function settingsRedirect(string $session): string
    {
        return "<script>window.location='./admin.php?id=settings&session=" . rawurlencode($session) . "'</script>";
    }
}
