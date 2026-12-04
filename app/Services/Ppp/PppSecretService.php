<?php

declare(strict_types=1);

namespace App\Services\Ppp;

use App\Support\Pagination;
use RouterosAPI;

/**
 * Read-side data for the PPP secret pages (ppp/pppsecrets.php,
 * ppp/addsecret.php and ppp/secretbyname.php).
 */
final class PppSecretService
{
    /** @var array<int,string> */
    public const SERVICES = ['any', 'async', 'l2tp', 'ovpn', 'pppoe', 'pptp', 'sstp'];

    /**
     * Data for the secret list (ppp=secrets).
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function listData(array $ctx): array
    {
        $api = PppRouter::api($ctx);
        $connected = PppRouter::connected($api);
        $session = $this->value($ctx['session'] ?? '');
        $get = $this->get($ctx);
        $filter = isset($get['filter']) ? trim((string)$get['filter']) : '';
        $prof = isset($ctx['prof']) && is_scalar($ctx['prof'])
            ? (string)$ctx['prof']
            : (string)($get['profile'] ?? '');
        $comm = isset($ctx['comm']) && is_scalar($ctx['comm'])
            ? (string)$ctx['comm']
            : (string)($get['comment'] ?? '');
        $page = Pagination::page($ctx['page'] ?? ($get['page'] ?? 1));
        $perPage = Pagination::perPage($get['per_page'] ?? null, 25);
        $error = '';
        $profiles = [];
        $secrets = [];

        if ($connected) {
            $profiles = PppRouter::read($api, '/ppp/profile/print');
            $secrets = $this->fetchSecrets($api, $filter, $prof, $comm);
        } else {
            $error = 'Router tidak terhubung';
        }

        $total = count($secrets);
        $pages = Pagination::pages($total, $perPage);
        if ($page > $pages) {
            $page = $pages;
        }
        $rows = [];
        foreach (array_slice($secrets, ($page - 1) * $perPage, $perPage) as $secret) {
            $rows[] = $this->presentRow($secret, $session);
        }

        $profileOptions = [];
        foreach ($this->profileNames($profiles) as $name) {
            $profileOptions[] = [
                'name' => $name,
                'url' => './?ppp=secrets&profile=' . rawurlencode($name) . '&session=' . rawurlencode($session),
                'selected' => $prof === $name,
            ];
        }

        $baseUrl = $this->baseUrl($session, $filter, $prof, $comm);
        $pagerHtml = '';
        if (function_exists('mikhmon_pager')) {
            $pagerHtml = (string)mikhmon_pager($total, $page, $perPage, $baseUrl);
        }

        return [
            'session' => $session,
            'filter' => $filter,
            'prof' => $prof,
            'comm' => $comm,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'rows' => $rows,
            'profile_options' => $profileOptions,
            'show_all_selected' => $prof === 'all',
            'profile_blank_selected' => $prof === '',
            'show_all_url' => './?ppp=secrets&profile=all&session=' . rawurlencode($session),
            'add_url' => './?ppp=addsecret&session=' . rawurlencode($session),
            'users_error' => $error,
            'offline_filter' => $filter === 'offline',
            'pager_html' => $pagerHtml,
        ];
    }

    /**
     * Data for the "add secret" form (ppp=addsecret).
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function addData(array $ctx): array
    {
        $api = PppRouter::api($ctx);
        $session = $this->value($ctx['session'] ?? '');
        $profiles = PppRouter::connected($api) ? PppRouter::read($api, '/ppp/profile/print') : [];

        return [
            'session' => $session,
            'profiles' => $this->profileNames($profiles),
            'services' => self::SERVICES,
            'is_edit' => false,
            'secret' => $this->blankSecret(),
            'scheduler_id' => '',
            'interval' => '',
            'close_url' => './?ppp=secrets&session=' . rawurlencode($session),
            'load_error' => PppRouter::connected($api) ? '' : 'Router tidak terhubung',
            'form_error' => '',
        ];
    }

    /**
     * Data for the edit secret page (secret=<id|name>).
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function showData(array $ctx): array
    {
        $api = PppRouter::api($ctx);
        $session = $this->value($ctx['session'] ?? '');
        $data = [
            'session' => $session,
            'secret' => $this->blankSecret(),
            'profiles' => [],
            'services' => self::SERVICES,
            'is_edit' => true,
            'scheduler_id' => '',
            'interval' => '',
            'not_found' => false,
            'load_error' => '',
            'form_error' => '',
            'close_url' => './?ppp=secrets&session=' . rawurlencode($session),
        ];

        if (!PppRouter::connected($api)) {
            $data['load_error'] = 'Router tidak terhubung';

            return $data;
        }

        $profiles = PppRouter::read($api, '/ppp/profile/print');
        $data['profiles'] = $this->profileNames($profiles);

        $secretId = $this->resolveId($api, $this->requested($ctx));
        if ($secretId === '') {
            $data['not_found'] = true;

            return $data;
        }

        $rows = PppRouter::read($api, '/ppp/secret/print', ['?.id' => $secretId]);
        if ($rows === []) {
            $data['not_found'] = true;

            return $data;
        }

        $secret = $rows[0];
        $data['secret'] = $this->presentSecret($secret);
        $schedulerName = $this->schedulerName($ctx, (string)($secret['name'] ?? ''));
        $schedulers = PppRouter::read($api, '/system/scheduler/print', [
            '?name' => $schedulerName,
            '.proplist' => '.id,name,interval',
        ]);
        if ($schedulers !== []) {
            $data['scheduler_id'] = (string)($schedulers[0]['.id'] ?? '');
            $data['interval'] = (string)($schedulers[0]['interval'] ?? '');
        }

        return $data;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function fetchSecrets(?RouterosAPI $api, string $filter, string $prof, string $comm): array
    {
        if ($filter === 'offline') {
            $secrets = PppRouter::read($api, '/ppp/secret/print');
            $active = PppRouter::read($api, '/ppp/active/print', ['.proplist' => 'name']);
            $activeNames = [];
            foreach ($active as $activeRow) {
                $name = trim((string)($activeRow['name'] ?? ''));
                if ($name !== '') {
                    $activeNames[$name] = true;
                }
            }

            return array_values(array_filter($secrets, static function ($secret) use ($activeNames): bool {
                $name = trim((string)($secret['name'] ?? ''));

                return $name === '' || !isset($activeNames[$name]);
            }));
        }

        if ($comm !== '') {
            return PppRouter::read($api, '/ppp/secret/print', ['?comment' => $comm]);
        }
        if ($prof !== '' && $prof !== 'all') {
            return PppRouter::read($api, '/ppp/secret/print', ['?profile' => $prof]);
        }

        return PppRouter::read($api, '/ppp/secret/print');
    }

    /**
     * @param array<string,mixed> $secret
     * @return array<string,mixed>
     */
    private function presentRow(array $secret, string $session): array
    {
        $row = $this->presentSecret($secret);
        $id = $row['id'];
        $name = $row['name'];
        $disabled = $row['disabled'];
        $removeUrl = './?remove-pppsecret=' . rawurlencode($id)
            . '&rempname=' . rawurlencode($name)
            . '&session=' . rawurlencode($session);
        $toggleKey = $disabled ? 'enable-pppsecret' : 'disable-pppsecret';
        $toggleUrl = './?' . $toggleKey . '=' . rawurlencode($id)
            . '&secretsheduler=' . rawurlencode($name)
            . '&session=' . rawurlencode($session);

        return $row + [
            'remove_url' => $removeUrl,
            'remove_js' => 'if(confirm(' . (string)json_encode('Are you sure to delete secret (' . $name . ')?')
                . ')){loadpage(' . (string)json_encode($removeUrl) . ')}',
            'toggle_url' => $toggleUrl,
            'toggle_js' => 'loadpage(' . (string)json_encode($toggleUrl) . ')',
            'toggle_icon' => $disabled ? 'fa-lock' : 'fa-unlock',
            'toggle_class' => $disabled ? 'text-warning pointer' : 'pointer',
            'toggle_title' => ($disabled ? 'Enable User ' : 'Disable User ') . $name,
            'edit_url' => './?secret=' . rawurlencode($id)
                . '&schedulerbyname=' . rawurlencode($name)
                . '&session=' . rawurlencode($session),
            'profile_url' => './?ppp=profiles&profile=' . rawurlencode((string)$row['profile'])
                . '&session=' . rawurlencode($session),
        ];
    }

    /**
     * @param array<string,mixed> $secret
     * @return array<string,mixed>
     */
    private function presentSecret(array $secret): array
    {
        return [
            'id' => (string)($secret['.id'] ?? ''),
            'name' => (string)($secret['name'] ?? ''),
            'password' => (string)($secret['password'] ?? ''),
            'service' => (string)($secret['service'] ?? ''),
            'caller_id' => (string)($secret['caller-id'] ?? ''),
            'profile' => (string)($secret['profile'] ?? ''),
            'local_address' => (string)($secret['local-address'] ?? ''),
            'remote_address' => (string)($secret['remote-address'] ?? ''),
            'last_logged_out' => (string)($secret['last-logged-out'] ?? ''),
            'disabled' => (string)($secret['disabled'] ?? '') === 'true',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function blankSecret(): array
    {
        return [
            'id' => '',
            'name' => '',
            'password' => '',
            'service' => 'any',
            'caller_id' => '',
            'profile' => '',
            'local_address' => '',
            'remote_address' => '',
            'last_logged_out' => '',
            'disabled' => false,
        ];
    }

    /**
     * Resolve the `secret` query parameter to a RouterOS `.id`.
     */
    private function resolveId(?RouterosAPI $api, string $requested): string
    {
        $requested = trim($requested);
        if ($requested === '') {
            return '';
        }
        if (substr($requested, 0, 1) === '*') {
            return $requested;
        }

        $rows = PppRouter::read($api, '/ppp/secret/print', ['?name' => $requested, '.proplist' => '.id']);

        return (string)($rows[0]['.id'] ?? '');
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function requested(array $ctx): string
    {
        if (isset($ctx['secretbyname']) && is_scalar($ctx['secretbyname'])) {
            return (string)$ctx['secretbyname'];
        }
        $get = $this->get($ctx);

        return (string)($get['secret'] ?? '');
    }

    /**
     * The legacy pages looked the scheduler up by `schedulerbyname` (never set
     * by index.php); fall back to the secret name so the interval field works.
     *
     * @param array<string,mixed> $ctx
     */
    private function schedulerName(array $ctx, string $secretName): string
    {
        if (isset($ctx['schedulerbyname']) && is_scalar($ctx['schedulerbyname'])) {
            $name = trim((string)$ctx['schedulerbyname']);
            if ($name !== '') {
                return $name;
            }
        }

        return $secretName;
    }

    /**
     * @param array<int,array<string,mixed>> $profiles
     * @return array<int,string>
     */
    private function profileNames(array $profiles): array
    {
        $names = [];
        foreach ($profiles as $profile) {
            $name = (string)($profile['name'] ?? '');
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }

    private function baseUrl(string $session, string $filter, string $prof, string $comm): string
    {
        $params = ['ppp' => 'secrets'];
        if ($filter !== '') {
            $params['filter'] = $filter;
        }
        if ($prof !== '') {
            $params['profile'] = $prof;
        }
        if ($comm !== '') {
            $params['comment'] = $comm;
        }
        $params['session'] = $session;

        return './?' . http_build_query($params);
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
