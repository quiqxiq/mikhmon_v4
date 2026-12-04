<?php

declare(strict_types=1);

namespace App\Services\Ppp;

use App\Support\Pagination;
use RouterosAPI;

/**
 * Read-side data for the PPP profile pages (ppp/pppprofile.php,
 * ppp/addpppprofile.php and ppp/profilebyname.php).
 */
final class PppProfileService
{
    /**
     * Data for the profile list (ppp=profiles).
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
        $page = Pagination::page($ctx['page'] ?? ($get['page'] ?? 1));
        $perPage = Pagination::perPage($get['per_page'] ?? null, 25);
        $error = '';
        $profiles = [];

        if ($connected) {
            $profiles = PppRouter::read($api, '/ppp/profile/print');
        } else {
            $error = 'Router tidak terhubung';
        }

        $total = count($profiles);
        $pages = Pagination::pages($total, $perPage);
        if ($page > $pages) {
            $page = $pages;
        }
        $rows = [];
        foreach (array_slice($profiles, ($page - 1) * $perPage, $perPage) as $profile) {
            $rows[] = $this->presentRow($profile, $session);
        }

        $pagerHtml = '';
        if (function_exists('mikhmon_pager')) {
            $pagerHtml = (string)mikhmon_pager(
                $total,
                $page,
                $perPage,
                './?ppp=profiles&session=' . rawurlencode($session),
            );
        }

        return [
            'session' => $session,
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pager_html' => $pagerHtml,
            'profiles_error' => $error,
            'profile' => $this->blankProfile(),
            'is_edit' => false,
            'add_url' => './?ppp=add-profile&session=' . rawurlencode($session),
        ];
    }

    /**
     * Data for the "add profile" form (ppp=add-profile).
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function addData(array $ctx): array
    {
        $api = PppRouter::api($ctx);
        $connected = PppRouter::connected($api);
        $session = $this->value($ctx['session'] ?? '');
        $data = $this->formData($session, false);
        if ($connected) {
            $data['profiles'] = $this->names(PppRouter::read($api, '/ppp/profile/print'));
            $data['bridges'] = $this->names(PppRouter::read($api, '/interface/bridge/print'));
            $data['pools'] = $this->names(PppRouter::read($api, '/ip/pool/print'));
        } else {
            $data['load_error'] = 'Router tidak terhubung';
        }

        return $data;
    }

    /**
     * Data for the edit profile page (ppp=edit-profile).
     *
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function showData(array $ctx): array
    {
        $api = PppRouter::api($ctx);
        $session = $this->value($ctx['session'] ?? '');
        $data = $this->formData($session, true);

        if (!PppRouter::connected($api)) {
            $data['load_error'] = 'Router tidak terhubung';

            return $data;
        }

        $data['profiles'] = $this->names(PppRouter::read($api, '/ppp/profile/print'));
        $data['bridges'] = $this->names(PppRouter::read($api, '/interface/bridge/print'));

        $profileId = $this->resolveId($api, $this->requested($ctx));
        if ($profileId === '') {
            $data['not_found'] = true;

            return $data;
        }
        $rows = PppRouter::read($api, '/ppp/profile/print', ['?.id' => $profileId]);
        if ($rows === []) {
            $data['not_found'] = true;

            return $data;
        }

        $data['profile'] = $this->presentProfile($rows[0]);

        return $data;
    }

    /**
     * @return array<string,mixed>
     */
    private function formData(string $session, bool $isEdit): array
    {
        return [
            'session' => $session,
            'profile' => $this->blankProfile(),
            'profiles' => [],
            'bridges' => [],
            'pools' => [],
            'is_edit' => $isEdit,
            'close_url' => './?ppp=profiles&session=' . rawurlencode($session),
            'form_error' => '',
            'load_error' => '',
            'not_found' => false,
        ];
    }

    /**
     * @param array<string,mixed> $profile
     * @return array<string,mixed>
     */
    private function presentRow(array $profile, string $session): array
    {
        $id = (string)($profile['.id'] ?? '');
        $name = (string)($profile['name'] ?? '');
        $removeUrl = './?remove-pprofile=' . rawurlencode($id)
            . '&pname=' . rawurlencode($name)
            . '&session=' . rawurlencode($session);

        return [
            'id' => $id,
            'name' => $name,
            'local_address' => (string)($profile['local-address'] ?? ''),
            'remote_address' => (string)($profile['remote-address'] ?? ''),
            'bridge' => (string)($profile['bridge'] ?? ''),
            'rate_limit' => (string)($profile['rate-limit'] ?? ''),
            'only_one' => (string)($profile['only-one'] ?? ''),
            'remove_url' => $removeUrl,
            'remove_js' => 'if(confirm(' . (string)json_encode('Are you sure to delete profile (' . $name . ')?')
                . ')){loadpage(' . (string)json_encode($removeUrl) . ')}',
            'edit_url' => './?ppp=edit-profile&profile=' . rawurlencode($id)
                . '&session=' . rawurlencode($session),
        ];
    }

    /**
     * @param array<string,mixed> $profile
     * @return array<string,mixed>
     */
    private function presentProfile(array $profile): array
    {
        $data = $this->blankProfile();
        $data['id'] = (string)($profile['.id'] ?? '');
        $data['name'] = (string)($profile['name'] ?? '');
        $data['local_address'] = (string)($profile['local-address'] ?? '');
        $data['remote_address'] = (string)($profile['remote-address'] ?? '');
        $data['bridge'] = (string)($profile['bridge'] ?? '');
        $data['rate_limit'] = (string)($profile['rate-limit'] ?? '');
        $data['only_one'] = (string)($profile['only-one'] ?? '');
        $data['incoming_filter'] = (string)($profile['incoming-filter'] ?? '');
        $data['outgoing_filter'] = (string)($profile['outgoing-filter'] ?? '');
        $data['address_list'] = (string)($profile['address-list'] ?? '');
        $data['dns_server'] = (string)($profile['dns-server'] ?? '');
        $data['wins_server'] = (string)($profile['wins-server'] ?? '');
        $data['change_tcp'] = (string)($profile['change-tcp-mss'] ?? '');
        $data['use_upnp'] = (string)($profile['use-upnp'] ?? '');
        $data['profile_script'] = (string)($profile['on-up'] ?? '');
        if ($data['profile_script'] === '') {
            $data['profile_script'] = (string)($profile['script'] ?? '');
        }
        $isolir = $this->parseIsolir((string)($profile['comment'] ?? ''));
        $data['enable_isolir'] = $isolir['enabled'];
        $data['isolir_profile'] = $isolir['profile'];
        $data['isolir_interval'] = $isolir['interval'];

        return $data;
    }

    /**
     * @return array{enabled:bool,profile:string,interval:string}
     */
    private function parseIsolir(string $comment): array
    {
        if ($comment === '' || strpos($comment, 'ISOLIR:') !== 0) {
            return ['enabled' => false, 'profile' => '', 'interval' => ''];
        }
        $parts = explode(':', $comment);

        return [
            'enabled' => count($parts) >= 3,
            'profile' => (string)($parts[1] ?? ''),
            'interval' => (string)($parts[2] ?? ''),
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function blankProfile(): array
    {
        return [
            'id' => '',
            'name' => '',
            'local_address' => '',
            'remote_address' => '',
            'bridge' => '',
            'rate_limit' => '',
            'only_one' => 'default',
            'incoming_filter' => '',
            'outgoing_filter' => '',
            'address_list' => '',
            'dns_server' => '',
            'wins_server' => '',
            'change_tcp' => 'default',
            'use_upnp' => 'default',
            'enable_isolir' => false,
            'isolir_profile' => '',
            'isolir_interval' => '',
            'profile_script' => '',
        ];
    }

    /**
     * Resolve the edit-profile query parameter to a RouterOS `.id`.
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
        $rows = PppRouter::read($api, '/ppp/profile/print', ['?name' => $requested, '.proplist' => '.id']);

        return (string)($rows[0]['.id'] ?? '');
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function requested(array $ctx): string
    {
        $candidates = [];
        foreach (['prof', 'userprofile', 'ppp'] as $key) {
            if (isset($ctx[$key]) && is_scalar($ctx[$key])) {
                $candidates[] = (string)$ctx[$key];
            }
        }
        $get = $this->get($ctx);
        foreach (['profile', 'user-profile', 'ppp'] as $key) {
            if (isset($get[$key]) && is_scalar($get[$key])) {
                $candidates[] = (string)$get[$key];
            }
        }
        foreach ($candidates as $candidate) {
            $candidate = trim($candidate);
            if ($candidate === '') {
                continue;
            }
            // Legacy markup emitted ?ppp=edit-profile=<id>; accept both forms.
            if (strpos($candidate, 'edit-profile=') === 0) {
                $candidate = (string)substr($candidate, 13);
            }
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,string>
     */
    private function names(array $rows): array
    {
        $names = [];
        foreach ($rows as $row) {
            $name = (string)($row['name'] ?? '');
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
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
