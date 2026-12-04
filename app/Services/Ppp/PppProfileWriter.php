<?php

declare(strict_types=1);

namespace App\Services\Ppp;

use RouterosAPI;

/**
 * RouterOS mutations behind the PPP profile pages (ppp/addpppprofile.php,
 * ppp/profilebyname.php and process/removepprofile.php).
 */
final class PppProfileWriter
{
    /**
     * Create a profile from the "add profile" POST (isolir settings included).
     *
     * @param array<string,mixed> $post
     * @return array{error:string,redirect:string}
     */
    public function create(?RouterosAPI $api, string $session, array $post): array
    {
        if (!PppRouter::connected($api)) {
            return ['error' => 'Router tidak terhubung', 'redirect' => ''];
        }

        $params = $this->baseFields($post, 'retelimit');
        $isolir = $this->isolir($post);
        if ($isolir['comment'] !== '') {
            $params['comment'] = $isolir['comment'];
        }
        if ($isolir['script'] !== '') {
            $params['on-up'] = $isolir['script'];
        }

        try {
            $api->comm('/ppp/profile/add', $params);
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage(), 'redirect' => ''];
        }

        return ['error' => '', 'redirect' => $this->redirect($session)];
    }

    /**
     * Update the profile currently being edited from its POST.
     *
     * @param array<string,mixed> $post
     * @return array{error:string,redirect:string}
     */
    public function update(?RouterosAPI $api, string $session, array $post, string $profileId): array
    {
        if (!PppRouter::connected($api)) {
            return ['error' => 'Router tidak terhubung', 'redirect' => ''];
        }
        if ($profileId === '') {
            return ['error' => 'User Profile not found', 'redirect' => ''];
        }

        $params = ['.id' => $profileId] + $this->baseFields($post, 'ratelimit');
        $isolir = $this->isolir($post);
        // The edit page clears the isolir comment/script when disabled.
        $params['comment'] = $isolir['comment'];
        $params['on-up'] = $isolir['script'];

        try {
            $api->comm('/ppp/profile/set', $params);
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage(), 'redirect' => ''];
        }

        return ['error' => '', 'redirect' => $this->redirect($session)];
    }

    /**
     * Remove a profile (process/removepprofile.php) and return the redirect.
     */
    public function remove(?RouterosAPI $api, string $session, string $profileId): string
    {
        if (PppRouter::connected($api) && $profileId !== '') {
            try {
                $api->comm('/ppp/profile/remove', ['.id' => $profileId]);
            } catch (\Throwable $e) {
                // Legacy page suppressed router errors; the redirect still runs.
            }
        }

        return '<script>window.location='
            . (string)json_encode('./?ppp=profiles&session=' . rawurlencode($session))
            . '</script>';
    }

    /**
     * @param array<string,mixed> $post
     * @return array<string,mixed>
     */
    private function baseFields(array $post, string $rateKey): array
    {
        return [
            'name' => (string)preg_replace('/\s+/', '-', $this->post($post, 'name')),
            'local-address' => $this->post($post, 'localaddress'),
            'remote-address' => $this->post($post, 'remoteaddress'),
            'bridge' => $this->post($post, 'bridge'),
            'rate-limit' => $this->post($post, $rateKey),
            'only-one' => $this->post($post, 'onlyone'),
            'incoming-filter' => $this->post($post, 'incomingfilter'),
            'outgoing-filter' => $this->post($post, 'outgoingfilter'),
            'address-list' => $this->post($post, 'addresslist'),
            'dns-server' => $this->post($post, 'dnsserver'),
            'wins-server' => $this->post($post, 'winsserver'),
            'change-tcp-mss' => $this->post($post, 'changetcp'),
            'use-upnp' => $this->post($post, 'useupnp'),
        ];
    }

    /**
     * Reproduce the legacy Auto-Isolir handling: the profile comment stores
     * `ISOLIR:<profile>:<interval>` and the on-up script is auto-generated
     * when it is left empty.
     *
     * @param array<string,mixed> $post
     * @return array{comment:string,script:string}
     */
    private function isolir(array $post): array
    {
        $enabled = isset($post['enable_isolir']);
        $profile = trim($this->post($post, 'isolir_profile'));
        $interval = trim($this->post($post, 'isolir_interval'));
        $script = trim($this->post($post, 'profile_script'));
        if (!$enabled || $profile === '' || $interval === '') {
            return ['comment' => '', 'script' => $script];
        }
        if ($script === '') {
            $script = $this->generatedScript($profile, $interval);
        }

        return ['comment' => 'ISOLIR:' . $profile . ':' . $interval, 'script' => $script];
    }

    /**
     * The exact RouterOS on-up script the legacy add/edit pages generated.
     */
    public function generatedScript(string $isolirProfile, string $isolirInterval): string
    {
        $escaped = str_replace('\\', '\\\\', $isolirProfile);
        $escaped = str_replace('"', '\\"', $escaped);

        return ':local pengguna $"user"; :local date [/system clock get date]; :local time [/system clock get time]; :log info "User PPPoE $pengguna login pada $time tanggal $date"; { :if ([/system scheduler find name="exp-$pengguna"]="") do={ /system scheduler add name="exp-$pengguna" interval=' . $isolirInterval . ' on-event="/ppp secret set profile=\"' . $escaped . '\" [find name=\\$pengguna]; /ppp active remove [find name=\\$pengguna]; :log warning \"User \\$pengguna expired dan dipindah ke profile ' . $escaped . '\"; /system scheduler remove [find name=\"exp-\\$pengguna\"]"; :log info "Scheduler auto expiry dibuat untuk user $pengguna (' . $isolirInterval . ')"; } }';
    }

    private function redirect(string $session): string
    {
        return '<script>window.location='
            . (string)json_encode('./?ppp=profiles&session=' . rawurlencode($session))
            . '</script>';
    }

    /**
     * @param array<string,mixed> $post
     */
    private function post(array $post, string $key): string
    {
        return isset($post[$key]) && is_scalar($post[$key]) ? (string)$post[$key] : '';
    }
}
