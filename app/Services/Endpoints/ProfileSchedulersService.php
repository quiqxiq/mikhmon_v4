<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

use RouterosAPI;

/**
 * Read-only scheduler status per hotspot profile
 * (process/profile_schedulers.php).
 *
 * The profile list uses it to show whether the expiry scheduler of each
 * voucher profile is enabled; the payload is only the scheduler name and
 * disabled flag per profile.
 */
final class ProfileSchedulersService
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function build(array $ctx, string $session): array
    {
        if ($session === '') {
            throw new EndpointHttpError(400, ['ok' => false, 'error' => 'session required']);
        }

        $api = EndpointContext::api($ctx);
        $injectedApi = $api instanceof RouterosAPI;
        if ($api === null) {
            if (!function_exists('mikhmon_router_connect')) {
                throw new \RuntimeException('router connection failed');
            }
            $api = mikhmon_router_connect($session, [
                'attempts' => 1,
                'delay' => 0,
                'timeout' => 3,
                'read_timeout' => 30,
            ]);
        }
        if (!$api instanceof RouterosAPI) {
            throw new \RuntimeException('router connection failed');
        }

        if ($injectedApi) {
            $profiles = LegacyRouterApi::rows($api, '/ip/hotspot/user/profile/print', ['.proplist' => 'name']);
            $schedulers = LegacyRouterApi::rows($api, '/system/scheduler/print', ['.proplist' => '.id,name,disabled']);
            $cached = false;
        } else {
            $profilesRead = mikhmon_router_cached(
                $api,
                $session,
                '/ip/hotspot/user/profile/print',
                ['.proplist' => 'name'],
                60,
            );
            $schedulersRead = mikhmon_router_cached(
                $api,
                $session,
                '/system/scheduler/print',
                ['.proplist' => '.id,name,disabled'],
                60,
            );
            $profiles = is_array($profilesRead['data']) ? $profilesRead['data'] : [];
            $schedulers = is_array($schedulersRead['data']) ? $schedulersRead['data'] : [];
            $cached = !empty($profilesRead['cached']) && !empty($schedulersRead['cached']);
        }

        $schedulerByName = [];
        foreach ($schedulers as $schedulerRow) {
            if (!is_array($schedulerRow)) {
                continue;
            }
            $name = isset($schedulerRow['name']) ? (string)$schedulerRow['name'] : '';
            if ($name !== '' && !isset($schedulerByName[$name])) {
                $schedulerByName[$name] = $schedulerRow;
            }
        }

        $result = [];
        foreach ($profiles as $profileRow) {
            if (!is_array($profileRow)) {
                continue;
            }
            $profileName = isset($profileRow['name']) ? (string)$profileRow['name'] : '';
            if ($profileName === '') {
                continue;
            }
            $scheduler = isset($schedulerByName[$profileName]) ? $schedulerByName[$profileName] : [];
            $result[$profileName] = [
                'name' => isset($scheduler['name']) ? (string)$scheduler['name'] : '',
                'disabled' => isset($scheduler['disabled']) ? (string)$scheduler['disabled'] : '',
            ];
        }

        return ['ok' => true, 'data' => $result, 'cached' => $cached];
    }
}
