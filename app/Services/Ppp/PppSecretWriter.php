<?php

declare(strict_types=1);

namespace App\Services\Ppp;

use RouterosAPI;

/**
 * RouterOS mutations behind the PPP secret pages (ppp/addsecret.php,
 * ppp/secretbyname.php and process/psecret.php).
 */
final class PppSecretWriter
{
    /**
     * Create a secret and its expiry scheduler from the "add secret" POST.
     *
     * @param array<string,mixed> $post
     * @return array{error:string,redirect:string}
     */
    public function create(?RouterosAPI $api, string $session, array $post): array
    {
        if (!PppRouter::connected($api)) {
            return ['error' => 'Router tidak terhubung', 'redirect' => ''];
        }

        $name = (string)preg_replace('/\s+/', '-', $this->post($post, 'name'));
        $interval = $this->post($post, 'interval');
        $onEvent = '/ppp secret set disabled=yes [/ppp secret find name=' . $name . ']'
            . " \r /system scheduler disable [find name=" . $name . ']';

        try {
            $api->comm('/ppp/secret/add', [
                'name' => $name,
                'password' => $this->post($post, 'password'),
                'service' => $this->post($post, 'service'),
                'caller-id' => $this->post($post, 'callerid'),
                'profile' => $this->post($post, 'profile'),
            ]);
            $api->comm('/system/scheduler/add', [
                'name' => $name,
                'start-date' => date('M/d/Y'),
                'start-time' => date('H:i:s'),
                'interval' => $interval,
                'on-event' => $onEvent,
            ]);
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage(), 'redirect' => ''];
        }

        return ['error' => '', 'redirect' => $this->redirect($session)];
    }

    /**
     * Update a secret (and its scheduler interval) from the edit form POST.
     *
     * @param array<string,mixed> $post
     * @return array{error:string,redirect:string}
     */
    public function update(?RouterosAPI $api, string $session, array $post, string $secretId, string $schedulerId): array
    {
        if (!PppRouter::connected($api)) {
            return ['error' => 'Router tidak terhubung', 'redirect' => ''];
        }
        if ($secretId === '') {
            return ['error' => 'Secrets not found', 'redirect' => ''];
        }

        $name = (string)preg_replace('/\s+/', '-', $this->post($post, 'name'));

        try {
            $api->comm('/ppp/secret/set', [
                '.id' => $secretId,
                'name' => $name,
                'password' => $this->post($post, 'password'),
                'service' => $this->post($post, 'service'),
                'caller-id' => $this->post($post, 'callerid'),
                'profile' => $this->post($post, 'profile'),
            ]);
            if ($schedulerId !== '') {
                $api->comm('/system/scheduler/set', [
                    '.id' => $schedulerId,
                    'interval' => $this->post($post, 'interval'),
                ]);
            }
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage(), 'redirect' => ''];
        }

        return ['error' => '', 'redirect' => $this->redirect($session)];
    }

    /**
     * Remove/enable/disable a secret (process/psecret.php) and return the
     * legacy redirect script.
     *
     * @param array<string,mixed> $ctx
     */
    public function mutate(?RouterosAPI $api, string $session, array $ctx): string
    {
        $get = isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : $_GET;
        $remove = $this->ctxValue($ctx, 'removesecr', $get);
        $enable = $this->ctxValue($ctx, 'enablesecr', $get);
        $disable = $this->ctxValue($ctx, 'disablesecr', $get);

        if (PppRouter::connected($api)) {
            try {
                if ($remove !== '') {
                    $api->comm('/ppp/secret/remove', ['.id' => $remove]);
                } elseif ($enable !== '') {
                    $api->comm('/ppp/secret/set', ['.id' => $enable, 'disabled' => 'no']);
                } elseif ($disable !== '') {
                    $api->comm('/ppp/secret/set', ['.id' => $disable, 'disabled' => 'yes']);
                }
            } catch (\Throwable $e) {
                // Legacy page suppressed router errors; the redirect still runs.
            }
        }

        return '<script>window.location=' . (string)json_encode($this->targetUrl($session)) . '</script>';
    }

    private function redirect(string $session): string
    {
        return '<script>window.location='
            . (string)json_encode('./?ppp=secrets&session=' . rawurlencode($session))
            . '</script>';
    }

    /**
     * Reproduce process/psecret.php: return to the non-active list when the
     * secret was opened from it, otherwise back to the filtered secret list.
     */
    private function targetUrl(string $session): string
    {
        $return = isset($_SESSION['ppp_return']) ? (string)$_SESSION['ppp_return'] : '';
        $profile = isset($_SESSION['ppp_profile']) ? (string)$_SESSION['ppp_profile'] : '';
        if ($return === 'nonactive') {
            return './?ppp=nonactive&session=' . rawurlencode($session);
        }
        if ($profile !== '') {
            return './?ppp=secrets&profile=' . rawurlencode($profile) . '&session=' . rawurlencode($session);
        }

        return './?ppp=secrets&profile=all&session=' . rawurlencode($session);
    }

    /**
     * @param array<string,mixed> $ctx
     * @param array<string,mixed> $get
     */
    private function ctxValue(array $ctx, string $key, array $get): string
    {
        if (isset($ctx[$key]) && is_scalar($ctx[$key]) && (string)$ctx[$key] !== '') {
            return (string)$ctx[$key];
        }

        return isset($get[$key]) && is_scalar($get[$key]) ? (string)$get[$key] : '';
    }

    /**
     * @param array<string,mixed> $post
     */
    private function post(array $post, string $key): string
    {
        return isset($post[$key]) && is_scalar($post[$key]) ? (string)$post[$key] : '';
    }
}
