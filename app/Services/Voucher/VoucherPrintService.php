<?php

declare(strict_types=1);

namespace App\Services\Voucher;

use App\Support\Config;
use RouterosAPI;

/**
 * Data for `voucher/print.php` (the printable voucher sheet).
 *
 * Keeps the legacy query contract: `session`, `id`, `user`, `qr`, `small`,
 * `tpl`, `server`. When `user` is present the page prints that single Quick
 * Print voucher (thermal template); otherwise `id` is the hotspot user comment
 * (for example `vc-123-12.05.26-promo`) and every generated user with that
 * comment and no uptime is printed.
 *
 * Voucher cards are rendered by VoucherTemplateRenderer from the user-editable
 * `voucher/template*.php` files (never moved or edited here), so the voucher
 * editor keeps controlling the print layout.
 */
final class VoucherPrintService
{
    private const CONNECT_OPTIONS = [
        'attempts' => 1,
        'delay' => 0,
        'timeout' => 2,
        'read_timeout' => 60,
    ];

    private VoucherTemplateRenderer $renderer;

    public function __construct(?VoucherTemplateRenderer $renderer = null)
    {
        $this->renderer = $renderer ?? new VoucherTemplateRenderer();
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed> `['error' => string]` or the iframe page data.
     */
    public function printData(array $ctx): array
    {
        $get = $this->queryArray($ctx);
        $session = $this->text($ctx, 'session') !== '' ? $this->text($ctx, 'session') : $this->text($get, 'session');
        $id = $this->text($get, 'id');
        $qr = $this->text($get, 'qr');
        $small = $this->text($get, 'small');
        $tpl = $this->text($get, 'tpl');
        $userp = $this->text($get, 'user');
        $serverFilter = $this->text($get, 'server');

        $config = (new VoucherSessionConfig())->resolve($ctx);
        $currency = $config['currency'];
        $cekindo = $config['cekindo'];
        $hotspotname = $config['hotspotname'];
        $dnsname = $config['dnsname'];

        $api = null;
        if ($userp !== '' || $id !== '') {
            $api = $this->api($ctx);
            if (!$api instanceof RouterosAPI || !$api->connected) {
                return ['error' => 'Router tidak terhubung. Voucher tidak dapat dicetak.'];
            }
        }

        $usermode = '';
        $getuser = [];
        if ($userp !== '') {
            $query = $this->userQuery($userp);
            $usermode = $query['usermode'];
            $getuser = $this->printUsers($api, ['?name' => $query['name']]);
        } elseif ($id !== '') {
            $usermode = explode('-', $id)[0];
            $printQuery = ['?comment' => $id, '?uptime' => '0s'];
            if ($serverFilter !== '' && $serverFilter !== 'all') {
                $printQuery['?server'] = $serverFilter;
            }
            $getuser = $this->printUsers($api, $printQuery);
        }

        $total = count($getuser);
        $firstRow = isset($getuser[0]) && is_array($getuser[0]) ? $getuser[0] : [];
        $getuprofile = isset($firstRow['profile']) ? (string)$firstRow['profile'] : '';
        $profileRows = $this->profileRows($api, $getuprofile);
        $profileRow = isset($profileRows[0]) && is_array($profileRows[0]) ? $profileRows[0] : [];
        $getsharedu = isset($profileRow['shared-users']) ? (string)$profileRow['shared-users'] : '';
        $ponlogin = isset($profileRow['on-login']) ? (string)$profileRow['on-login'] : '';
        $ponparts = explode(',', $ponlogin);
        $validity = isset($ponparts[3]) ? (string)$ponparts[3] : '';
        $getprice = isset($ponparts[2]) ? (string)$ponparts[2] : '0';
        $getsprice = isset($ponparts[4]) ? (string)$ponparts[4] : '0';
        $price = $this->price($getprice, $getsprice, $currency, $cekindo);

        $page = [
            'session' => $session,
            'id' => $id,
            'qr' => $qr,
            'small' => $small,
            'tpl' => $tpl,
            'user' => $userp,
            'serverFilter' => $serverFilter,
            'usermode' => $usermode,
            'total' => $total,
            'currency' => $currency,
            'cekindo' => $cekindo,
            'hotspotname' => $hotspotname,
            'dnsname' => $dnsname,
            'logo' => $this->logo($session),
            'validity' => $validity,
            'getprice' => $getprice,
            'getsprice' => $getsprice,
            'price' => $price,
            'getuprofile' => $getuprofile,
            'getsharedu' => $getsharedu,
            'getprofile' => $profileRows,
            'ponlogin' => $ponlogin,
            'ponparts' => $ponparts,
        ];

        $variant = $this->renderer->printVariant($userp, $small, $tpl);
        $vouchers = [];
        for ($i = 0; $i < $total; $i++) {
            $row = isset($getuser[$i]) && is_array($getuser[$i]) ? $getuser[$i] : [];
            $vouchers[] = $this->card($row, $i, $page, $variant);
        }

        return [
            'title' => 'Voucher-' . $hotspotname . '-' . $getuprofile . '-' . $id,
            'vouchers' => $vouchers,
            'autoprint' => true,
        ];
    }

    /**
     * Legacy `$userp` parsing: "vc-abcd" / "up-abcd" / "prefix-name".
     *
     * @return array{usermode:string,name:string}
     */
    private function userQuery(string $userp): array
    {
        $parts = explode('-', $userp);
        $count = count($parts);
        $usermode = (string)$parts[0];
        if ($count >= 2) {
            $prefix = (string)$parts[$count - 2];
            $name = (string)$parts[$count - 1];
            if ($count === 3) {
                $name = $prefix . '-' . $name;
            }

            return ['usermode' => $usermode, 'name' => $name];
        }

        return ['usermode' => $usermode, 'name' => (string)$parts[0]];
    }

    /**
     * @param array<string,mixed> $page
     */
    private function card(array $row, int $index, array $page, string $variant): string
    {
        $username = (string)($row['name'] ?? '');
        $password = (string)($row['password'] ?? '');
        $objectId = (string)($row['.id'] ?? '');
        $uid = str_replace('=', '', base64_encode($objectId));
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $uid) !== 1) {
            // The legacy page used the base64 id as a JS variable name; fall
            // back to a positional id when it is empty or not identifier-safe.
            $uid = 'qr' . ($index + 1);
        }
        $idqr = str_replace('=', '', base64_encode($objectId . 'qr'));
        $getdatalimit = (string)($row['limit-bytes-total'] ?? '');
        $urilogin = 'http://' . (string)$page['dnsname']
            . '/login?username=' . $username . '&password=' . $password;

        $vars = [
            // Variables the legacy include had in scope (templates are user-editable).
            'regtable' => $row,
            'i' => $index,
            'uid' => $uid,
            'idqr' => $idqr,
            'urilogin' => $urilogin,
            'qrcode' => VoucherTemplateRenderer::qrCodeHtml($uid, $urilogin),
            'num' => $index + 1,
            'username' => $username,
            'password' => $password,
            'profile' => (string)($row['profile'] ?? ''),
            'server' => (string)($row['server'] ?? ''),
            'timelimit' => (string)($row['limit-uptime'] ?? ''),
            'getdatalimit' => $getdatalimit,
            'comment' => (string)($row['comment'] ?? ''),
            'datalimit' => VoucherFormat::dataLimit($getdatalimit),
            'TotalReg' => (int)$page['total'],
            'session' => (string)$page['session'],
            'id' => (string)$page['id'],
            'qr' => (string)$page['qr'],
            'small' => (string)$page['small'],
            'tpl' => (string)$page['tpl'],
            'user' => (string)$page['user'],
            'serverFilter' => (string)$page['serverFilter'],
            'usermode' => (string)$page['usermode'],
            'logo' => (string)$page['logo'],
            'hotspotname' => (string)$page['hotspotname'],
            'dnsname' => (string)$page['dnsname'],
            'currency' => (string)$page['currency'],
            'cekindo' => is_array($page['cekindo']) ? $page['cekindo'] : [],
            'getuprofile' => (string)$page['getuprofile'],
            'getsharedu' => (string)$page['getsharedu'],
            'getprofile' => is_array($page['getprofile']) ? $page['getprofile'] : [],
            'ponlogin' => (string)$page['ponlogin'],
            'ponparts' => is_array($page['ponparts']) ? $page['ponparts'] : [],
            'validity' => (string)$page['validity'],
            'getprice' => (string)$page['getprice'],
            'getsprice' => (string)$page['getsprice'],
            'price' => (string)$page['price'],
        ];

        return $this->renderer->render($variant, $vars);
    }

    /**
     * Legacy price selection from the profile on-login tuple
     * (validity, price, selling price, ...). Loose comparisons are intentional.
     */
    private function price(string $getprice, string $getsprice, string $currency, array $cekindo): string
    {
        if ($getsprice == '0' && $getprice != '0') {
            return VoucherFormat::money($getprice, $currency, $cekindo);
        }
        if ($getsprice != '0') {
            return VoucherFormat::money($getsprice, $currency, $cekindo);
        }

        return '';
    }

    /**
     * Legacy logo URL with a cache-busting timestamp.
     */
    private function logo(string $session): string
    {
        $cacheBuster = '?t=' . str_replace(' ', '_', date('Y-m-d H:i:s'));
        if (is_file(Config::baseDir() . '/public/img/logo-' . $session . '.png')) {
            return '../img/logo-' . $session . '.png' . $cacheBuster;
        }

        return '../img/logo.png' . $cacheBuster;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function api(array $ctx): ?RouterosAPI
    {
        $api = $ctx['API'] ?? null;
        if ($api instanceof RouterosAPI && $api->connected) {
            return $api;
        }

        $session = $this->text($ctx, 'session');
        if ($session !== '' && function_exists('mikhmon_router_connect')) {
            $connected = mikhmon_router_connect($session, self::CONNECT_OPTIONS);
            if ($connected instanceof RouterosAPI) {
                return $connected;
            }
        }

        // Fallback for installs whose router still only lives in bootstrap/legacy/config.php
        // (readcfg.php hands the credentials to the shim as $iphost/$userhost/$passwdhost).
        $legacy = $this->legacyApi($ctx);
        if ($legacy instanceof RouterosAPI) {
            return $legacy;
        }

        return $api instanceof RouterosAPI ? $api : null;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function legacyApi(array $ctx): ?RouterosAPI
    {
        if (function_exists('mikhmon_session_get') && mikhmon_session_get($this->text($ctx, 'session')) !== null) {
            // Session is in SQLite; the modern helper already tried the same row.
            return null;
        }
        $iphost = $this->text($ctx, 'iphost');
        $userhost = $this->text($ctx, 'userhost');
        if ($iphost === '' || $userhost === '' || !class_exists('RouterosAPI') || !function_exists('decrypt')) {
            return null;
        }
        $api = new RouterosAPI();
        $api->debug = false;
        $api->connect($iphost, $userhost, decrypt($this->text($ctx, 'passwdhost')));

        return $api->connected ? $api : null;
    }

    /**
     * @param array<string,mixed> $query
     * @return array<int,array<string,mixed>>
     */
    private function printUsers(?RouterosAPI $api, array $query): array
    {
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return [];
        }
        $rows = $api->comm('/ip/hotspot/user/print', $query);
        if (!is_array($rows)) {
            return [];
        }
        $users = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $users[] = $row;
            }
        }

        return $users;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function profileRows(?RouterosAPI $api, string $profile): array
    {
        // Legacy: `!empty($getuprofile)` decides whether the profile query runs.
        if (empty($profile) || !$api instanceof RouterosAPI || !$api->connected) {
            return [];
        }
        $rows = $api->comm('/ip/hotspot/user/profile/print', ['?name' => $profile]);
        if (!is_array($rows)) {
            return [];
        }
        $profiles = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $profiles[] = $row;
            }
        }

        return $profiles;
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    private function queryArray(array $ctx): array
    {
        return isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : $_GET;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function text(array $ctx, string $key): string
    {
        return isset($ctx[$key]) && is_scalar($ctx[$key]) ? (string)$ctx[$key] : '';
    }
}
