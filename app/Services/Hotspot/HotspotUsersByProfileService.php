<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

use RouterosAPI;

/**
 * Data for the profile card overview (hotspot=users-by-profile).
 *
 * One cached user read supplies every profile count, so the page never issues
 * one RouterOS call per card.
 */
final class HotspotUsersByProfileService
{
    private const PROFILE_TTL = 60;
    private const USERS_TTL = 30;

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function build(array $ctx): array
    {
        $api = $ctx['API'] ?? null;
        $api = $api instanceof RouterosAPI ? $api : null;
        $session = (string)($ctx['session'] ?? '');
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['ubp'] = '';
            $_SESSION['hua'] = '';
            $_SESSION['ubc'] = '';
            $_SESSION['vcr'] = 'active';
            session_write_close();
        }
        $sessionEncoded = rawurlencode($session);
        $profileCounts = [];
        $totalUsers = 0;
        $profilesRaw = [];

        if ($api instanceof RouterosAPI && $api->connected) {
            try {
                $userRows = $this->read($api, $session, '/ip/hotspot/user/print', ['.proplist' => 'profile'], self::USERS_TTL);
                foreach ($userRows as $userRow) {
                    $profileName = (string)($userRow['profile'] ?? '');
                    if ($profileName !== '') {
                        $profileCounts[$profileName] = ($profileCounts[$profileName] ?? 0) + 1;
                        $totalUsers++;
                    }
                }
            } catch (\Throwable $e) {
                $profileCounts = [];
            }
            try {
                $profilesRaw = $this->read($api, $session, '/ip/hotspot/user/profile/print', ['.proplist' => 'name'], self::PROFILE_TTL);
            } catch (\Throwable $e) {
                $profilesRaw = [];
            }
        }

        $colors = [
            'bg-blue', 'bg-indigo', 'bg-purple', 'bg-pink', 'bg-red', 'bg-yellow',
            'bg-green', 'bg-teal', 'bg-cyan', 'bg-grey', 'bg-light-blue',
        ];
        $profiles = [];
        foreach ($profilesRaw as $profileRow) {
            $name = (string)($profileRow['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $count = (int)($profileCounts[$name] ?? 0);
            $profiles[] = [
                'name' => $name,
                'count' => $count,
                'count_label' => $this->countLabel($count),
                'color' => $colors[array_rand($colors)],
                'users_url' => './?hotspot=users&profile=' . rawurlencode($name) . '&session=' . $sessionEncoded,
                'generate_url' => './?hotspot-user=generate&genprof=' . rawurlencode($name) . '&session=' . $sessionEncoded,
            ];
        }

        return [
            'session' => $session,
            'profiles' => $profiles,
            'total_users' => $totalUsers,
            'total_label' => $this->countLabel($totalUsers),
            'total_color' => $colors[array_rand($colors)],
            'all_url' => './?hotspot=users&profile=all&session=' . $sessionEncoded,
            'all_generate_url' => './?hotspot-user=generate&session=' . $sessionEncoded,
        ];
    }

    /**
     * @param array<string,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    private function read(RouterosAPI $api, string $session, string $command, array $params, int $ttl): array
    {
        if (function_exists('mikhmon_router_cached')) {
            $result = mikhmon_router_cached($api, $session, $command, $params, $ttl);
            $data = isset($result['data']) && is_array($result['data']) ? $result['data'] : [];
        } else {
            $data = $api->comm($command, $params);
            $data = is_array($data) ? $data : [];
        }

        return array_values(array_filter($data, 'is_array'));
    }

    private function countLabel(int $count): string
    {
        return $count < 2 ? $count . ' Item' : $count . ' Items';
    }
}
