<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

use RouterosAPI;

/**
 * Data and create operation behind hotspot/adduser.php (add user form).
 */
final class HotspotUserAddService
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function add(array $ctx): array
    {
        $api = $this->api($ctx);
        $session = (string)($ctx['session'] ?? '');
        $profiles = $this->names($api, '/ip/hotspot/user/profile/print');
        $servers = $this->names($api, '/ip/hotspot/print');
        $post = (array)($ctx['post'] ?? $_POST ?? []);
        $redirect = '';

        if (isset($post['name'])) {
            $name = (string)($post['name'] ?? '');
            $password = (string)($post['pass'] ?? '');
            $timelimit = (string)($post['timelimit'] ?? '');
            if ($timelimit === '') {
                $timelimit = '0';
            }
            $datalimit = (string)($post['datalimit'] ?? '');
            $datalimit = $datalimit === ''
                ? '0'
                : (string)((float)$datalimit * (float)($post['mbgb'] ?? 1048576));
            $usermode = $name === $password ? 'vc-' : 'up-';
            $userData = [
                'server' => (string)($post['server'] ?? ''),
                'name' => $name,
                'password' => $password,
                'profile' => (string)($post['profile'] ?? ''),
                'disabled' => 'no',
                'comment' => $usermode . (string)($post['comment'] ?? ''),
            ];
            if ($timelimit !== '' && $timelimit !== '0') {
                $userData['limit-uptime'] = $timelimit;
            }
            if ($datalimit !== '' && $datalimit !== '0') {
                $userData['limit-bytes-total'] = $datalimit;
            }
            $uid = '';
            if ($api instanceof RouterosAPI && $api->connected) {
                $api->comm('/ip/hotspot/user/add', $userData);
                $created = $api->comm('/ip/hotspot/user/print', ['?name' => $name]);
                $uid = (string)($created[0]['.id'] ?? '');
            }
            $target = $uid !== ''
                ? './?hotspot-user=' . rawurlencode($uid) . '&session=' . $session
                : './?hotspot=users&profile=all&session=' . $session;
            $redirect = '<script>window.location=' . json_encode($target) . '</script>';
        }

        $sessionEncoded = rawurlencode($session);
        $ubp = $this->sessionValue('ubp');
        $closeUrl = './?hotspot=users&profile=all&session=' . $sessionEncoded;
        if ($ubp !== '') {
            $closeUrl = './?hotspot=users&profile=' . rawurlencode($ubp) . '&session=' . $sessionEncoded;
        }

        return [
            'session' => $session,
            'profiles' => $profiles,
            'servers' => $servers,
            'close_url' => $closeUrl,
            'redirect_html' => $redirect,
            'disable_sci' => (string)($ctx['disable_sci'] ?? ''),
            'show_disable_sci' => (string)($ctx['hotspotuser'] ?? '') === 'add',
        ];
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function api(array $ctx): ?RouterosAPI
    {
        $api = $ctx['API'] ?? null;

        return $api instanceof RouterosAPI ? $api : null;
    }

    /**
     * @return array<int,string>
     */
    private function names(?RouterosAPI $api, string $command): array
    {
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return [];
        }
        $names = [];
        foreach ((array)$api->comm($command) as $row) {
            if (is_array($row) && isset($row['name']) && (string)$row['name'] !== '') {
                $names[] = (string)$row['name'];
            }
        }

        return $names;
    }

    private function sessionValue(string $key): string
    {
        $session = isset($_SESSION) && is_array($_SESSION) ? $_SESSION : [];

        return (string)($session[$key] ?? '');
    }
}
