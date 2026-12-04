<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

use RouterosAPI;

/**
 * Data and update operation behind hotspot/userbyname.php (edit user page).
 *
 * Router I/O stays here so the controller only resolves the context and
 * renders the Blade view.
 */
final class HotspotUserEditService
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function show(array $ctx): array
    {
        $api = $this->api($ctx);
        $session = (string)($ctx['session'] ?? '');
        $userRef = (string)($ctx['hotspotuser'] ?? '');
        if (session_status() === PHP_SESSION_ACTIVE && $userRef !== '') {
            $_SESSION['ubn'] = $userRef;
        }
        $user = $this->findUser($api, $userRef);
        $name = (string)($user['name'] ?? '');
        if ($name === '') {
            return [
                'redirect_html' => '<b>User not found redirect to user list...</b><script>window.location='
                    . json_encode('./?hotspot=users&profile=all&session=' . $session) . '</script>',
            ];
        }

        $uid = (string)($user['.id'] ?? '');
        $post = (array)($ctx['post'] ?? $_POST ?? []);
        if (isset($post['name'])) {
            $this->updateUser($api, $uid, $post);

            return [
                'redirect_html' => '<script>window.location='
                    . json_encode('./?hotspot-user=' . $uid . '&session=' . $session) . '</script>',
            ];
        }

        $formatter = new HotspotUserFormatter();
        [$profileNames, $profileRows] = $this->profilesAndServers($api);
        $userProfile = (string)($user['profile'] ?? '');
        $profileDetails = [];
        foreach ($profileRows as $profileRow) {
            if ((string)($profileRow['name'] ?? '') === $userProfile) {
                $profileDetails = $profileRow;
                break;
            }
        }

        $sessionEncoded = rawurlencode($session);
        $password = (string)($user['password'] ?? '');
        $usermode = $name === $password ? 'vc' : 'up';
        $printBase = './voucher/print.php?user=' . rawurlencode($usermode . '-' . $name);
        $printUrls = [
            'default' => "javascript:window.open('" . $printBase . '&qr=no&session=' . $sessionEncoded . "','_blank','width=310,height=450').print();",
            'qr' => "javascript:window.open('" . $printBase . '&qr=yes&session=' . $sessionEncoded . "','_blank','width=310,height=450').print();",
            'small' => "javascript:window.open('" . $printBase . '&small=yes&session=' . $sessionEncoded . "','_blank','width=310,height=450').print();",
            'new' => "javascript:window.open('" . $printBase . '&tpl=new&session=' . $sessionEncoded . "','_blank','width=310,height=450').print();",
        ];

        $commentRaw = (string)($user['comment'] ?? '');
        $commentHasDate = substr($commentRaw, 3, 1) === '/' && substr($commentRaw, 6, 1) === '/';
        $comment = $commentHasDate ? substr($commentRaw, 0, 20) : $commentRaw;
        $comment2 = $commentHasDate ? substr($commentRaw, 21) : '';
        $timeLimitRaw = (string)($user['limit-uptime'] ?? '');
        $expired = $timeLimitRaw === '1s';
        $dataLimit = $formatter->dataLimit((string)($user['limit-bytes-total'] ?? ''));

        [$getvalid, $getprice, $getsprice] = $this->profilePricing($profileDetails);
        $currency = (string)($ctx['currency'] ?? '');
        $isIndo = $formatter->isIndo($ctx);
        $btprice = $formatter->btPrice($getprice, $getsprice);
        $pricebt = $btprice === '' ? '' : $formatter->money($btprice, $currency, $isIndo);
        $validity = $formatter->formattedValidity($getvalid, $isIndo);
        $timelimit = $formatter->formattedTimeLimit($timeLimitRaw, $isIndo);
        $priceDisplay = $getprice == 0 ? '' : $formatter->money($getprice, $currency, $isIndo);
        $sellingDisplay = $getprice == 0 ? '' : $formatter->money($getsprice, $currency, $isIndo);

        $hotspotname = (string)($ctx['hotspotname'] ?? '');
        $dnsname = (string)($ctx['dnsname'] ?? '');
        $waValid = $getvalid !== '' ? $formatter->label('_validity') . ' : *' . $getvalid . '* %0A' : '';
        $waTime = $timeLimitRaw !== '' ? $formatter->label('_time_limit') . ' : *' . $timeLimitRaw . '* %0A' : '';
        $waData = $dataLimit['value'] !== ''
            ? $formatter->label('_data_limit') . ' : *' . $dataLimit['value'] . $dataLimit['unit'] . '* %0A'
            : '';
        $waPrice = $pricebt !== '' ? $formatter->label('_price') . ' : *' . $pricebt . '* %0A' : '';
        $shareBody = $name === $password
            ? 'Voucher : *' . $name . '* %0A'
            : 'Username : *' . $name . "* %0A\nPassword : *" . $password . '* %0A';
        $shareWa = "\n%0A---------%0A\n*" . $hotspotname . "*\n%0A%0A\n" . $shareBody
            . "\n" . $waValid . "\n" . $waTime . "\n" . $waData . "\n" . $waPrice
            . " %0A\nLogin : *http://" . $dnsname . "* %0A\n---------\n";

        return [
            'session' => $session,
            'user' => [
                'id' => $uid,
                'name' => $name,
                'password' => $password,
                'profile' => $userProfile,
                'server' => (string)($user['server'] ?? ''),
                'mac' => (string)($user['mac-address'] ?? ''),
                'uptime' => $formatter->uptime((string)($user['uptime'] ?? '')),
                'bytes_in' => $formatter->bytes((string)($user['bytes-in'] ?? '')),
                'bytes_out' => $formatter->bytes((string)($user['bytes-out'] ?? '')),
                'show_bytes' => !$formatter->isEmptyNumber((string)($user['bytes-out'] ?? '')),
                'disabled' => (string)($user['disabled'] ?? '') === 'true',
                'time_limit' => $expired ? '' : $timeLimitRaw,
                'data_limit_value' => $dataLimit['value'],
                'data_limit_unit' => $dataLimit['unit'],
                'comment' => $comment,
                'comment2' => $comment2,
                'comment2_visible' => $commentHasDate,
                'comment_disabled' => $commentHasDate,
                'is_expired' => $expired,
            ],
            'profiles' => $profileNames,
            'servers' => $this->serverNames($api),
            'close_url' => $this->closeUrl($session),
            'remove_url' => './?remove-hotspot-user=' . rawurlencode($uid) . '&session=' . $sessionEncoded,
            'reset_url' => $expired
                ? './?reset-hotspot-user=' . rawurlencode($uid) . '&session=' . $sessionEncoded
                : '',
            'print_urls' => $printUrls,
            'share_wa' => $shareWa,
            'price' => [
                'price' => $priceDisplay,
                'selling' => $sellingDisplay,
                'validity' => $getvalid,
            ],
            'bt' => [
                'hotspotname' => $hotspotname,
                'dnsname' => $dnsname,
                'uname' => $name,
                'upass' => $password,
                'is_voucher' => $name === $password,
                'getvalid' => $getvalid,
                'validity' => $validity,
                'utimelimit' => $timeLimitRaw,
                'timelimit' => $timelimit,
                'udatalimit' => $dataLimit['value'],
                'unit' => $dataLimit['unit'],
                'getprice' => $getprice,
                'pricebt' => $pricebt,
                'printed_at' => date('Y-m-d h:i:sa'),
            ],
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
     * @return array<string,mixed>
     */
    private function findUser(?RouterosAPI $api, string $userRef): array
    {
        if (!$api instanceof RouterosAPI || !$api->connected || $userRef === '') {
            return [];
        }
        $id = strncmp($userRef, '*', 1) === 0 ? $userRef : '';
        if ($id === '') {
            $byName = $api->comm('/ip/hotspot/user/print', ['?name' => $userRef]);
            $id = (string)($byName[0]['.id'] ?? '');
        }
        if ($id === '') {
            return [];
        }
        $raw = $api->comm('/ip/hotspot/user/print', ['?.id' => $id]);

        return isset($raw[0]) && is_array($raw[0]) ? $raw[0] : [];
    }

    /**
     * @return array{0:array<int,string>,1:array<int,array<string,mixed>>}
     */
    private function profilesAndServers(?RouterosAPI $api): array
    {
        $names = [];
        $rows = [];
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return [$names, $rows];
        }
        $profiles = $api->comm('/ip/hotspot/user/profile/print');
        foreach ((array)$profiles as $profile) {
            if (!is_array($profile)) {
                continue;
            }
            $rows[] = $profile;
            $name = (string)($profile['name'] ?? '');
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return [$names, $rows];
    }

    /**
     * @return array<int,string>
     */
    private function serverNames(?RouterosAPI $api): array
    {
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return [];
        }
        $names = [];
        $servers = $api->comm('/ip/hotspot/print');
        foreach ((array)$servers as $server) {
            if (is_array($server) && isset($server['name'])) {
                $names[] = (string)$server['name'];
            }
        }

        return $names;
    }

    /**
     * @param array<string,mixed> $post
     */
    private function updateUser(?RouterosAPI $api, string $uid, array $post): void
    {
        $timelimit = (string)($post['timelimit'] ?? '');
        if ($timelimit === '') {
            $timelimit = '0';
        }
        $datalimit = (string)($post['datalimit'] ?? '');
        $datalimit = $datalimit === '' ? '0' : (string)((float)$datalimit * (float)($post['mbgb'] ?? 1048576));
        $name = (string)($post['name'] ?? '');
        $password = (string)($post['pass'] ?? '');
        $usermode = $name === $password ? 'vc-' : 'up-';
        $comment = (string)($post['comment'] ?? '');
        $comment2 = (string)($post['comment2'] ?? '');
        $hcomment = (string)($post['h_comment'] ?? '');
        if (substr($hcomment, 3, 1) === '/' && substr($hcomment, 6, 1) === '/') {
            $comment = $hcomment . ' ' . $comment2;
        } elseif (substr($comment, 3, 1) === '/' && substr($comment, 6, 1) === '/') {
            $comment = $comment . ' ' . $comment2;
        } elseif (strncmp($comment, 'vc-', 3) !== 0 && strncmp($comment, 'up-', 3) !== 0) {
            $comment = $usermode . $comment;
        }

        if (!$api instanceof RouterosAPI || !$api->connected || $uid === '') {
            return;
        }
        $api->comm('/ip/hotspot/user/set', [
            '.id' => $uid,
            'server' => (string)($post['server'] ?? ''),
            'name' => $name,
            'password' => $password,
            'profile' => (string)($post['profile'] ?? ''),
            'disabled' => (string)($post['disabled'] ?? ''),
            'limit-uptime' => $timelimit,
            'limit-bytes-total' => $datalimit,
            'comment' => $comment,
        ]);
    }

    /**
     * @param array<string,mixed> $profile
     * @return array{0:string,1:string,2:string}
     */
    private function profilePricing(array $profile): array
    {
        $onLogin = (string)($profile['on-login'] ?? '');
        $parts = explode(',', $onLogin);

        return [
            isset($parts[3]) ? (string)$parts[3] : '',
            isset($parts[2]) ? (string)$parts[2] : '0',
            isset($parts[4]) ? (string)$parts[4] : '0',
        ];
    }

    private function closeUrl(string $session): string
    {
        $sessionEncoded = rawurlencode($session);
        $ubp = $this->sessionValue('ubp');
        $ubc = $this->sessionValue('ubc');
        $hua = $this->sessionValue('hua');
        $ubn = $this->sessionValue('ubn');
        if ($ubp !== '') {
            return './?hotspot=users&profile=' . rawurlencode($ubp) . '&session=' . $sessionEncoded;
        }
        if ($ubc !== '') {
            return './?hotspot=users&comment=' . rawurlencode($ubc) . '&session=' . $sessionEncoded;
        }
        if ($hua !== '') {
            $this->clearSessionValue('ubn');
            $this->clearSessionValue('hua');

            return './?hotspot=active&session=' . $sessionEncoded;
        }
        if ($ubn !== '') {
            $this->clearSessionValue('ubn');

            return './?hotspot=users&profile=all&session=' . $sessionEncoded;
        }

        return './?hotspot=users&profile=all&session=' . $sessionEncoded;
    }

    private function sessionValue(string $key): string
    {
        $session = isset($_SESSION) && is_array($_SESSION) ? $_SESSION : [];

        return (string)($session[$key] ?? '');
    }

    private function clearSessionValue(string $key): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION[$key] = '';
        }
    }
}
