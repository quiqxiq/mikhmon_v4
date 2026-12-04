<?php

declare(strict_types=1);

namespace App\Services\Ppp;

use App\Support\Pagination;
use App\Support\PppStatus;

/**
 * Read-side data for the PPP active/non-active pages (ppp/pppactive.php and
 * ppp/pppnonactive.php).
 */
final class PppActiveService
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function indexData(array $ctx): array
    {
        $api = PppRouter::api($ctx);
        $connected = PppRouter::connected($api);
        $session = $this->value($ctx['session'] ?? '');
        $get = $this->get($ctx);
        $server = isset($ctx['serveractive']) && is_scalar($ctx['serveractive'])
            ? (string)$ctx['serveractive']
            : (string)($get['server'] ?? '');
        $page = Pagination::page($ctx['page'] ?? ($get['page'] ?? 1));
        $perPage = Pagination::perPage($get['per_page'] ?? null, 25);
        $error = '';
        $activeRows = [];

        if ($connected) {
            $activeRows = PppRouter::read($api, '/ppp/active/print');
        } else {
            $error = 'Router tidak terhubung';
        }

        $total = count($activeRows);
        $pages = Pagination::pages($total, $perPage);
        if ($page > $pages) {
            $page = $pages;
        }
        $rows = [];
        foreach (array_slice($activeRows, ($page - 1) * $perPage, $perPage) as $active) {
            $rows[] = $this->presentActiveRow($active, $session);
        }

        $baseUrl = './?ppp=active&session=' . rawurlencode($session);
        if ($server !== '') {
            $baseUrl .= '&server=' . rawurlencode($server);
        }
        $pagerHtml = '';
        if (function_exists('mikhmon_pager')) {
            $pagerHtml = (string)mikhmon_pager($total, $page, $perPage, $baseUrl);
        }

        return [
            'session' => $session,
            'serveractive' => $server,
            'count' => $total,
            'rows' => $rows,
            'page' => $page,
            'per_page' => $perPage,
            'pager_html' => $pagerHtml,
            'active_ok' => $connected,
            'load_error' => $error,
        ];
    }

    /**
     * Standalone/AJAX-friendly data for ppp=nonactive (also fetched directly
     * by the live-refresh script). The view keeps `data-ppp-nonactive-ok`.
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function nonActiveData(array $ctx): array
    {
        $api = PppRouter::api($ctx);
        $connected = PppRouter::connected($api);
        $get = $this->get($ctx);
        $session = $this->value($ctx['session'] ?? '');
        if ($session === '') {
            $session = isset($get['session']) ? trim((string)$get['session']) : '';
        }
        $prof = isset($ctx['prof']) && is_scalar($ctx['prof']) ? trim((string)$ctx['prof']) : '';
        if ($prof === '') {
            $prof = isset($get['profile']) ? trim((string)$get['profile']) : '';
        }
        if ($prof === '') {
            $prof = 'all';
        }
        $status = isset($get['status']) ? strtolower(trim((string)$get['status'])) : 'all';
        if (!in_array($status, ['all', 'enabled', 'disabled'], true)) {
            $status = 'all';
        }

        $diff = ['active_count' => 0, 'secret_count' => 0, 'nonactive_count' => 0, 'nonactive_rows' => []];
        $profileRows = [];
        if ($connected) {
            $secrets = PppRouter::read($api, '/ppp/secret/print', [
                '.proplist' => '.id,name,password,service,caller-id,profile,local-address,remote-address,last-logged-out,disabled',
            ]);
            $active = PppRouter::read($api, '/ppp/active/print', ['.proplist' => '.id,name']);
            $profileRows = PppRouter::read($api, '/ppp/profile/print', ['.proplist' => '.id,name']);
            $diff = PppStatus::diffNonActive($secrets, $active);
        }

        $filtered = PppStatus::filterNonActive($diff['nonactive_rows'], $prof, $status);
        $totalFiltered = count($filtered);
        $page = Pagination::page($get['page'] ?? 1);
        $perPage = Pagination::perPage($get['per_page'] ?? null, 50);
        $pages = Pagination::pages($totalFiltered, $perPage);
        if ($page > $pages) {
            $page = $pages;
        }
        $rows = [];
        foreach (array_slice($filtered, ($page - 1) * $perPage, $perPage) as $secret) {
            $rows[] = $this->presentNonActiveRow($secret, $session);
        }

        $baseParams = ['ppp' => 'nonactive', 'session' => $session];
        if ($prof !== 'all') {
            $baseParams['profile'] = $prof;
        }
        if ($status !== 'all') {
            $baseParams['status'] = $status;
        }
        $baseUrl = './?' . http_build_query($baseParams);
        $pagerHtml = '';
        if (function_exists('mikhmon_pager')) {
            $pagerHtml = (string)mikhmon_pager($totalFiltered, $page, $perPage, $baseUrl);
        }

        return [
            'session' => $session,
            'ppp_ok' => $connected,
            'prof' => $prof,
            'status_filter' => $status,
            'diff' => $diff,
            'total_filtered' => $totalFiltered,
            'rows' => $rows,
            'page' => $page,
            'per_page' => $perPage,
            'profile_options' => $this->profileOptions($profileRows, $session, $prof, $status),
            'status_options' => $this->statusOptions($session, $prof, $status),
            'base_url' => $baseUrl,
            'pager_html' => $pagerHtml,
            'active_url' => './?ppp=active&session=' . rawurlencode($session),
            'secrets_url' => './?ppp=secrets&profile=all&session=' . rawurlencode($session),
        ];
    }

    /**
     * @param array<string,mixed> $active
     * @return array<string,mixed>
     */
    private function presentActiveRow(array $active, string $session): array
    {
        $id = (string)($active['.id'] ?? '');
        $name = (string)($active['name'] ?? '');
        $removeUrl = './?remove-pactive=' . rawurlencode($id) . '&session=' . rawurlencode($session);

        return [
            'id' => $id,
            'name' => $name,
            'service' => (string)($active['service'] ?? ''),
            'caller_id' => (string)($active['caller-id'] ?? ''),
            'encoding' => (string)($active['encoding'] ?? ''),
            'address' => (string)($active['address'] ?? ''),
            'uptime' => (string)($active['uptime'] ?? ''),
            'remove_url' => $removeUrl,
            'remove_js' => 'if(confirm(' . (string)json_encode('Are you sure to delete ppp active (' . $name . ')?')
                . ')){loadpage(' . (string)json_encode($removeUrl) . ')}',
        ];
    }

    /**
     * @param array<string,mixed> $secret
     * @return array<string,mixed>
     */
    private function presentNonActiveRow(array $secret, string $session): array
    {
        $id = (string)($secret['.id'] ?? '');
        $name = (string)($secret['name'] ?? '');
        $profile = (string)($secret['profile'] ?? '');
        $disabled = (string)($secret['disabled'] ?? '') === 'true';
        $removeUrl = './?remove-pppsecret=' . rawurlencode($id)
            . '&rempname=' . rawurlencode($name)
            . '&session=' . rawurlencode($session);
        $toggleKey = $disabled ? 'enable-pppsecret' : 'disable-pppsecret';
        $toggleUrl = './?' . $toggleKey . '=' . rawurlencode($id)
            . '&secretsheduler=' . rawurlencode($name)
            . '&session=' . rawurlencode($session);

        return [
            'id' => $id,
            'name' => $name,
            'disabled' => $disabled,
            'service' => (string)($secret['service'] ?? ''),
            'caller_id' => (string)($secret['caller-id'] ?? ''),
            'profile' => $profile,
            'local_address' => (string)($secret['local-address'] ?? ''),
            'remote_address' => (string)($secret['remote-address'] ?? ''),
            'last_logged_out' => (string)($secret['last-logged-out'] ?? ''),
            'remove_js' => 'if(confirm(' . (string)json_encode('Are you sure to delete secret (' . $name . ')?')
                . ')){loadpage(' . (string)json_encode($removeUrl) . ')}',
            'toggle_js' => 'loadpage(' . (string)json_encode($toggleUrl) . ')',
            'edit_url' => './?secret=' . rawurlencode($id)
                . '&schedulerbyname=' . rawurlencode($name)
                . '&session=' . rawurlencode($session),
            'profile_url' => './?ppp=profiles&profile=' . rawurlencode($profile)
                . '&session=' . rawurlencode($session),
        ];
    }

    /**
     * @param array<int,array<string,mixed>> $profileRows
     * @return array<int,array{value:string,label:string,selected:bool}>
     */
    private function profileOptions(array $profileRows, string $session, string $prof, string $status): array
    {
        $allParams = ['ppp' => 'nonactive', 'profile' => 'all', 'session' => $session];
        if ($status !== 'all') {
            $allParams['status'] = $status;
        }
        $options = [[
            'value' => './?' . http_build_query($allParams),
            'label' => 'Semua Profil',
            'selected' => $prof === 'all',
        ]];
        foreach ($profileRows as $row) {
            $name = (string)($row['name'] ?? '');
            if ($name === '') {
                continue;
            }
            $params = ['ppp' => 'nonactive', 'profile' => $name, 'session' => $session];
            if ($status !== 'all') {
                $params['status'] = $status;
            }
            $options[] = [
                'value' => './?' . http_build_query($params),
                'label' => $name,
                'selected' => $prof === $name,
            ];
        }

        return $options;
    }

    /**
     * @return array<int,array{value:string,label:string,selected:bool}>
     */
    private function statusOptions(string $session, string $prof, string $status): array
    {
        $labels = [
            'all' => 'Semua Status',
            'enabled' => 'Enabled (Offline)',
            'disabled' => 'Disabled',
        ];
        $options = [];
        foreach ($labels as $key => $label) {
            $params = ['ppp' => 'nonactive', 'session' => $session];
            if ($prof !== '' && $prof !== 'all') {
                $params['profile'] = $prof;
            }
            if ($key !== 'all') {
                $params['status'] = $key;
            }
            $options[] = [
                'value' => './?' . http_build_query($params),
                'label' => $label,
                'selected' => $status === $key,
            ];
        }

        return $options;
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    private function get(array $ctx): array
    {
        return isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : $_GET;
    }

    /**
     * @param mixed $value
     */
    private function value($value): string
    {
        return is_scalar($value) ? (string)$value : '';
    }
}
