<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

use RouterosAPI;

/**
 * RouterOS mutations behind the hotspot user-profile add/edit forms.
 */
final class HotspotProfileWriter
{
    /**
     * Create a profile from the "add profile" POST.
     *
     * @param array<string,mixed> $post
     * @return array{error:string,redirect:string}
     */
    public function create(?RouterosAPI $api, string $session, array $post): array
    {
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return ['error' => 'Router tidak terhubung', 'redirect' => ''];
        }

        $name = (string)preg_replace('/\s+/', '-', $this->postValue($post, 'name'));
        $sharedUsers = $this->postValue($post, 'sharedusers');
        $rateLimit = $this->postValue($post, 'ratelimit');
        $expMode = $this->postValue($post, 'expmode');
        $validity = $this->postValue($post, 'validity');
        $addressPool = $this->postValue($post, 'ppool');
        $parent = $this->postValue($post, 'parent');
        $getLock = $this->postValue($post, 'lockunlock');
        $price = $this->postValue($post, 'price');
        if ($price === '') {
            $price = '0';
        }
        $sellingPrice = $this->postValue($post, 'sprice');
        if ($sellingPrice === '') {
            $sellingPrice = '0';
        }
        $mode = $this->expiryScriptMode($expMode);
        $startTime = '0' . rand(1, 5) . ':' . rand(10, 59) . ':' . rand(10, 59);
        $interval = '00:02:' . rand(10, 59);

        try {
            $onLogin = $this->buildOnLogin(
                $api,
                $session,
                $name,
                $price,
                $sellingPrice,
                $validity,
                $getLock,
                $mode,
                $expMode,
            );
            $bgService = $this->buildBgService($name, $mode);

            $created = $api->comm('/ip/hotspot/user/profile/add', $this->profileProperties(
                $name,
                $onLogin,
                $addressPool,
                $rateLimit,
                $sharedUsers,
                $parent,
            ));
            $trap = $this->trapMessage($created);
            if ($trap !== '') {
                throw new \RuntimeException('Gagal membuat profile: ' . $trap);
            }

            if ($expMode !== '0') {
                $schedulerResult = $api->comm('/system/scheduler/add', [
                    'name' => $name,
                    'start-time' => $startTime,
                    'interval' => $interval,
                    'on-event' => $bgService,
                    'disabled' => 'no',
                    'comment' => 'Monitor Profile ' . $name,
                ]);
                $schedulerTrap = $this->trapMessage($schedulerResult);
                if ($schedulerTrap !== '') {
                    throw new \RuntimeException('Gagal membuat scheduler profile: ' . $schedulerTrap);
                }
            }

            $this->flushSession($session);

            $read = $api->comm('/ip/hotspot/user/profile/print', ['?name' => $name]);
            $profileId = '';
            if (is_array($read) && isset($read[0]) && is_array($read[0])) {
                $profileId = (string)($read[0]['.id'] ?? '');
            }

            return [
                'error' => '',
                'redirect' => $profileId !== '' ? $this->redirect($profileId, $session) : '',
            ];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage(), 'redirect' => ''];
        }
    }

    /**
     * Update the profile currently being edited from its POST.
     *
     * @param array<string,mixed> $post
     * @param array<string,mixed> $detail result of detailData()
     * @return array{error:string,redirect:string}
     */
    public function update(?RouterosAPI $api, string $session, array $post, array $detail): array
    {
        $current = isset($detail['profile']) && is_array($detail['profile']) ? $detail['profile'] : [];
        $profileId = (string)($current['id'] ?? '');
        $schedulerId = (string)($detail['scheduler_id'] ?? '');
        if ($profileId === '') {
            return ['error' => 'User Profile not found', 'redirect' => ''];
        }
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return ['error' => 'Router tidak terhubung', 'redirect' => ''];
        }

        $name = (string)preg_replace('/\s+/', '-', $this->postValue($post, 'name'));
        $sharedUsers = $this->postValue($post, 'sharedusers');
        $rateLimit = $this->postValue($post, 'ratelimit');
        $expMode = $this->postValue($post, 'expmode');
        $validity = $this->postValue($post, 'validity');
        $addressPool = $this->postValue($post, 'ppool');
        $parent = $this->postValue($post, 'parent');
        $getLock = $this->postValue($post, 'lockunlock');
        $price = $this->postValue($post, 'price');
        if ($price === '') {
            $price = '0';
        }
        $sellingPrice = $this->postValue($post, 'sprice');
        if ($sellingPrice === '') {
            $sellingPrice = '0';
        }
        $mode = $this->expiryScriptMode($expMode);
        $startTime = '0' . rand(1, 5) . ':' . rand(10, 59) . ':' . rand(10, 59);
        $interval = '00:02:' . rand(10, 59);

        try {
            $onLogin = $this->buildOnLogin(
                $api,
                $session,
                $name,
                $price,
                $sellingPrice,
                $validity,
                $getLock,
                $mode,
                $expMode,
            );
            $bgService = $this->buildBgService($name, $mode);

            $updated = $api->comm('/ip/hotspot/user/profile/set', $this->profileProperties(
                $name,
                $onLogin,
                $addressPool,
                $rateLimit,
                $sharedUsers,
                $parent,
                $profileId,
            ));
            $trap = $this->trapMessage($updated);
            if ($trap !== '') {
                throw new \RuntimeException('Gagal menyimpan profile: ' . $trap);
            }

            if ($expMode !== '0') {
                $scheduler = [
                    'name' => $name,
                    'start-time' => $startTime,
                    'interval' => $interval,
                    'on-event' => $bgService,
                    'disabled' => 'no',
                    'comment' => 'Monitor Profile ' . $name,
                ];
                if ($schedulerId === '') {
                    $schedulerResult = $api->comm('/system/scheduler/add', $scheduler);
                } else {
                    $schedulerResult = $api->comm('/system/scheduler/set', ['.id' => $schedulerId] + $scheduler);
                }
                $schedulerTrap = $this->trapMessage($schedulerResult);
                if ($schedulerTrap !== '') {
                    throw new \RuntimeException('Gagal menyimpan scheduler profile: ' . $schedulerTrap);
                }
            } elseif ($schedulerId !== '') {
                $api->comm('/system/scheduler/remove', ['.id' => $schedulerId]);
            }

            $this->flushSession($session);

            return ['error' => '', 'redirect' => $this->redirect($profileId, $session)];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage(), 'redirect' => ''];
        }
    }

    /**
     * Build the RouterOS on-login script for the current router generation.
     */
    /**
     * RouterOS rejects empty optional profile properties ("ambiguous value"),
     * so only include the ones that are actually set.
     *
     * @return array<string,string>
     */
    private function profileProperties(
        string $name,
        string $onLogin,
        string $addressPool,
        string $rateLimit,
        string $sharedUsers,
        string $parent,
        string $profileId = '',
    ): array {
        $data = [];
        if ($profileId !== '') {
            $data['.id'] = $profileId;
        }
        $data['name'] = $name;
        $data['on-login'] = $onLogin;
        $data['status-autorefresh'] = '1m';
        if ($addressPool !== '') {
            $data['address-pool'] = $addressPool;
        }
        if ($rateLimit !== '') {
            $data['rate-limit'] = $rateLimit;
        }
        if ($sharedUsers !== '') {
            $data['shared-users'] = $sharedUsers;
        }
        if ($parent !== '') {
            $data['parent-queue'] = $parent;
        }

        return $data;
    }

    /**
     * @param mixed $result
     */
    private function trapMessage($result): string
    {
        if (!is_array($result)) {
            return '';
        }
        $trap = null;
        if (isset($result['!trap'])) {
            $trap = $result['!trap'];
        } else {
            foreach ($result as $row) {
                if (is_array($row) && isset($row['!trap'])) {
                    $trap = $row['!trap'];
                    break;
                }
            }
        }
        if (!is_array($trap)) {
            return $trap === null ? '' : 'RouterOS error';
        }
        if (isset($trap[0]['message'])) {
            return (string)$trap[0]['message'];
        }
        return isset($trap['message']) ? (string)$trap['message'] : 'RouterOS error';
    }

    private function buildOnLogin(
        RouterosAPI $api,
        string $session,
        string $name,
        string $price,
        string $sellingPrice,
        string $validity,
        string $getLock,
        string $mode,
        string $expMode,
    ): string {
        $scripts = dirname(__DIR__, 3) . '/bootstrap/legacy/mikhmon_scripts.php';
        if (is_file($scripts)) {
            require_once $scripts;
        }
        $webhookFile = dirname(__DIR__, 3) . '/bootstrap/legacy/webhook.php';
        if (!function_exists('mikhmon_webhook_snippet') && is_file($webhookFile)) {
            require_once $webhookFile;
        }

        $lock = $getLock === 'Enable'
            ? '; [:local mac $"mac-address"; /ip hotspot user set mac-address=$mac [find where name=$user]]'
            : '';
        $webhookPart = '';
        if (function_exists('mikhmon_webhook_snippet')) {
            $webhookPart = (string)mikhmon_webhook_snippet($session);
        }

        $onLogin = '';
        if (function_exists('mikhmon_v3_compact_onlogin')) {
            $onLogin = (string)mikhmon_v3_compact_onlogin(
                $price,
                $validity,
                $name,
                $webhookPart,
                $lock,
                $mode,
                $expMode,
                $sellingPrice,
                $getLock,
            );
        }

        return $onLogin;
    }

    private function buildBgService(string $name, string $mode): string
    {
        $scripts = dirname(__DIR__, 3) . '/bootstrap/legacy/mikhmon_scripts.php';
        if (is_file($scripts)) {
            require_once $scripts;
        }
        $script = '';
        if (function_exists('mikhmon_v3_bgservice_script')) {
            $script = (string)mikhmon_v3_bgservice_script($name, $mode);
        }

        return $script;
    }

    private function expiryScriptMode(string $expMode): string
    {
        if ($expMode === 'ntf' || $expMode === 'ntfc') {
            return 'set limit-uptime=1s';
        }
        if ($expMode === 'rem' || $expMode === 'remc') {
            return 'remove';
        }

        return '';
    }

    private function flushSession(string $session): void
    {
        if (function_exists('mikhmon_cache_flush_session')) {
            mikhmon_cache_flush_session($session);
        }
    }

    private function redirect(string $profileId, string $session): string
    {
        $url = './?user-profile=' . rawurlencode($profileId) . '&session=' . rawurlencode($session);

        return '<script>window.location=' . (string)json_encode($url) . ';</script>';
    }

    /**
     * @param array<string,mixed> $post
     */
    private function postValue(array $post, string $key): string
    {
        return isset($post[$key]) && is_scalar($post[$key]) ? (string)$post[$key] : '';
    }
}
