<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

use App\Support\Pagination;
use RouterosAPI;

/**
 * Data behind the hotspot user list (hotspot/users.php).
 *
 * Router I/O stays here so the controller only resolves the context and
 * renders the Blade view. Legacy helpers (mikhmon_router_cached, formatDTM,
 * formatBytes, mikhmon_pager) are loaded by index.php when this service runs.
 */
final class HotspotUsersService
{
    private const PROFILE_TTL = 60;
    private const USERS_TTL = 30;

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function index(array $ctx): array
    {
        $api = $this->api($ctx);
        $connected = $api instanceof RouterosAPI && $api->connected;
        $session = (string)($ctx['session'] ?? '');
        $prof = (string)($ctx['prof'] ?? '');
        $comm = (string)($ctx['comm'] ?? '');
        $get = (array)($ctx['_GET'] ?? $_GET ?? []);
        $exp = isset($get['exp']) ? (string)$get['exp'] : '';
        $url = (string)($ctx['url'] ?? ($_SERVER['REQUEST_URI'] ?? ''));
        if ($url === '') {
            $url = './?hotspot=users&profile=all&session=' . rawurlencode($session);
        }

        // The default "all users" view must send its shell immediately; profile
        // names/counts and rows arrive through the streaming endpoint.
        $progressive = $prof === 'all' && $comm === '' && $exp === ''
            && !isset($get['page']) && !isset($get['per_page']);

        $this->syncSessionFilters($prof, $comm);
        if (session_status() === PHP_SESSION_ACTIVE) {
            // Release the lock before the router I/O (legacy users.php did the same).
            session_write_close();
        }

        $usersError = '';
        $getprofile = [];
        $allusersRaw = [];
        $allusers = [];
        $profileCounts = [];

        if (!$progressive) {
            if (!$connected) {
                $usersError = 'not connected';
            } else {
                try {
                    $getprofile = $this->read($api, $session, '/ip/hotspot/user/profile/print', [], self::PROFILE_TTL);
                } catch (\Throwable $e) {
                    $usersError = $e->getMessage();
                }

                $allusersRaw = $this->fetchUsers($api, $session, $prof, $comm, $exp, $usersError);
                $allusers = $this->filterUsers($allusersRaw, $prof, $comm, $exp);
                $this->countProfiles($api, $session, $prof, $comm, $exp, $allusersRaw, $profileCounts);
            }
        }

        foreach ($getprofile as $profileRow) {
            $name = (string)($profileRow['name'] ?? '');
            if ($name !== '' && !isset($profileCounts[$name])) {
                $profileCounts[$name] = 0;
            }
        }

        $profileOptions = $this->profileOptions($getprofile, $profileCounts, $prof, $session);
        $commentOptions = $this->commentOptions($allusers);

        $totalUsers = count($allusers);
        $page = Pagination::page($get['page'] ?? 1);
        $perPage = Pagination::perPage($get['per_page'] ?? 50);
        $pages = Pagination::pages($totalUsers, $perPage);
        if ($page > $pages) {
            $page = $pages;
        }
        $pageUsers = array_slice($allusers, ($page - 1) * $perPage, $perPage);

        $rows = [];
        $formatter = new HotspotUserRowFormatter();
        foreach ($pageUsers as $userRow) {
            if (is_array($userRow)) {
                $rows[] = $formatter->row($userRow, $session);
            }
        }

        $pagerHtml = '';
        if (function_exists('mikhmon_pager')) {
            $pagerHtml = (string)mikhmon_pager($totalUsers, $page, $perPage, $url);
        }

        $sessionEncoded = rawurlencode($session);
        $exportBase = str_replace('=users', '=export-users', $url);

        return [
            'session' => $session,
            'currency' => (string)($ctx['currency'] ?? ''),
            'url' => $url,
            'prof' => $prof,
            'comm' => $comm,
            'exp' => $exp,
            'progressive' => $progressive,
            'users_error' => $usersError,
            'profile_options' => $profileOptions,
            'profile_blank_selected' => $prof === '',
            'show_all_selected' => $prof === 'all',
            'show_all_url' => './?hotspot=users&profile=all&session=' . $sessionEncoded,
            'comment_options' => $commentOptions,
            'comment_blank_visible' => $comm === '',
            'delete_by_comment_url' => './?remove-hotspot-user-by-comment=' . rawurlencode($comm) . '&session=' . $sessionEncoded,
            'delete_expired_url' => './?remove-hotspot-user-expired=1&session=' . $sessionEncoded,
            'users' => $rows,
            'counttuser' => $progressive ? 0 : $totalUsers,
            'total_users' => $totalUsers,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => $pages,
            'pager_html' => $pagerHtml,
            'add_url' => './?hotspot-user=add&session=' . $sessionEncoded,
            'generate_url' => './?hotspot-user=generate&session=' . $sessionEncoded,
            'export_script_url' => $exportBase . '&export=script',
            'export_csv_url' => $exportBase . '&export=csv',
            'print_alert' => $this->isIndo($ctx)
                ? 'Silakan pilih salah satu Comment terlebih dulu!'
                : 'Please choose one of the Comments first!',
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
     * @param array<string,mixed> $ctx
     */
    private function isIndo(array $ctx): bool
    {
        $currency = (string)($ctx['currency'] ?? '');
        $cekindo = $ctx['cekindo'] ?? [];
        $indo = is_array($cekindo) && isset($cekindo['indo']) && is_array($cekindo['indo']) ? $cekindo['indo'] : [];

        return (bool)($currency == in_array($currency, $indo, true));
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

    /**
     * @param array<int,array<string,mixed>> $users
     * @return array<int,array<string,mixed>>
     */
    private function fetchUsers(RouterosAPI $api, string $session, string $prof, string $comm, string $exp, string &$usersError): array
    {
        $fields = '.id,server,name,password,profile,mac-address,uptime,bytes-in,bytes-out,comment,disabled,limit-uptime,limit-bytes-total';
        $params = ['.proplist' => $fields];
        if ($prof !== '' && $prof !== 'all') {
            $params['?profile'] = $prof;
        }
        if ($comm !== '') {
            $params['?comment'] = $comm;
        }
        if ($exp !== '') {
            $params['?limit-uptime'] = '1s';
        }

        try {
            return $this->read($api, $session, '/ip/hotspot/user/print', $params, self::USERS_TTL);
        } catch (\Throwable $e) {
            if ($usersError === '') {
                $usersError = $e->getMessage();
            }

            return [];
        }
    }

    /**
     * Re-apply the filters client-side exactly like the legacy page (some
     * RouterOS versions ignore the query parameters).
     *
     * @param array<int,array<string,mixed>> $users
     * @return array<int,array<string,mixed>>
     */
    private function filterUsers(array $users, string $prof, string $comm, string $exp): array
    {
        if ($prof !== '' && $prof !== 'all') {
            $users = array_values(array_filter($users, static function ($row) use ($prof): bool {
                return isset($row['profile']) && (string)$row['profile'] === $prof;
            }));
        }
        if ($comm !== '') {
            $users = array_values(array_filter($users, static function ($row) use ($comm): bool {
                return isset($row['comment']) && (string)$row['comment'] === $comm;
            }));
        }
        if ($exp !== '') {
            $users = array_values(array_filter($users, static function ($row): bool {
                return isset($row['limit-uptime']) && (string)$row['limit-uptime'] === '1s';
            }));
        }

        return $users;
    }

    /**
     * @param array<int,array<string,mixed>> $allusersRaw
     * @param array<string,int> $profileCounts
     */
    private function countProfiles(
        RouterosAPI $api,
        string $session,
        string $prof,
        string $comm,
        string $exp,
        array $allusersRaw,
        array &$profileCounts,
    ): void {
        $filtered = $prof !== '' || $comm !== '' || $exp !== '';
        $live = function_exists('mikhmon_live_cache_read')
            ? mikhmon_live_cache_read('live-users', $session, 60)
            : null;
        if ($filtered && is_array($live) && isset($live['profiles']) && is_array($live['profiles'])) {
            foreach ($live['profiles'] as $name => $count) {
                $name = (string)$name;
                if ($name !== '') {
                    $profileCounts[$name] = (int)$count;
                }
            }

            return;
        }

        $source = $allusersRaw;
        if ($filtered) {
            try {
                $source = $this->read($api, $session, '/ip/hotspot/user/print', ['.proplist' => 'profile'], self::PROFILE_TTL);
            } catch (\Throwable $e) {
                $source = $allusersRaw;
            }
        }
        foreach ($source as $userRow) {
            $name = (string)($userRow['profile'] ?? '');
            if ($name !== '') {
                $profileCounts[$name] = ($profileCounts[$name] ?? 0) + 1;
            }
        }
    }

    /**
     * @param array<int,array<string,mixed>> $getprofile
     * @param array<string,int> $profileCounts
     * @return array<int,array<string,mixed>>
     */
    private function profileOptions(array $getprofile, array $profileCounts, string $prof, string $session): array
    {
        $options = [];
        foreach ($getprofile as $profileRow) {
            $name = (string)($profileRow['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $count = (int)($profileCounts[$name] ?? 0);
            $options[] = [
                'name' => $name,
                'url' => './?hotspot=users&profile=' . rawurlencode($name) . '&session=' . rawurlencode($session),
                'count' => number_format($count, 0, ',', '.'),
                'selected' => $prof === $name,
            ];
        }

        return $options;
    }

    /**
     * Reproduces the legacy comment dropdown (only "vc-"/"up-" style comments
     * whose 4th-6th characters are numeric).
     *
     * @param array<int,array<string,mixed>> $allusers
     * @return array<int,array{value:string,label:string}>
     */
    private function commentOptions(array $allusers): array
    {
        $keys = [];
        foreach ($allusers as $userRow) {
            $keys[] = (string)($userRow['comment'] ?? '') . '#' . (string)($userRow['profile'] ?? '');
        }
        $options = [];
        foreach (array_count_values($keys) as $key => $count) {
            $key = (string)$key;
            if (!is_numeric(substr($key, 3, 3))) {
                continue;
            }
            $parts = explode('#', $key);
            $options[] = [
                'value' => (string)($parts[0] ?? ''),
                'label' => (string)($parts[0] ?? '') . ' ' . (string)($parts[1] ?? '') . ' [' . $count . ']',
            ];
        }

        return $options;
    }

    private function syncSessionFilters(string $prof, string $comm): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        if ($prof === 'all') {
            $_SESSION['ubp'] = '';
            $_SESSION['hua'] = '';
            $_SESSION['ubc'] = '';
            $_SESSION['vcr'] = '';
        } elseif ($prof !== '') {
            $_SESSION['ubp'] = $prof;
            $_SESSION['hua'] = '';
            $_SESSION['ubc'] = '';
            $_SESSION['vcr'] = '';
        } elseif ($comm !== '') {
            $_SESSION['ubc'] = $comm;
            $_SESSION['hua'] = '';
            $_SESSION['ubp'] = '';
            $_SESSION['vcr'] = '';
        }
    }
}
