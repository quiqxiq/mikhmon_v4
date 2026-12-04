<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

use App\Support\Config;
use RouterosAPI;

/**
 * Data for the one-click "Quick Print" user action (hotspot/quickuser.php).
 *
 * The legacy page generates a single voucher from a Quick Print preset, reads
 * it back from the router, renders the bluetooth/thermal receipt script from
 * voucher/printbt.php and lets the browser open the voucher print window.
 */
final class HotspotQuickService
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function page(array $ctx): array
    {
        $api = $this->api($ctx);
        $session = (string)($ctx['session'] ?? '');
        $presetName = $this->query($ctx, 'quickprint');
        $printers = new QuickPrintService();
        $page = [
            'session' => $session,
            'preset' => $presetName,
            'back_url' => './?hotspot=quick-print&session=' . rawurlencode($session),
            'offline' => false,
            'generated' => false,
            'error' => '',
            'mode' => '',
            'user' => '',
            'password' => '',
            'profile' => '',
            'user_param' => '',
            'qr' => '',
            'print_links' => [],
            'print_script' => '',
        ];

        if (!$api instanceof RouterosAPI || !$api->connected) {
            $page['offline'] = true;
            $page['error'] = 'Router tidak terhubung. Voucher tidak dapat dibuat.';
            return $page;
        }
        if ($presetName === '') {
            $page['error'] = 'Quick Print tidak dipilih.';
            return $page;
        }
        $preset = $printers->findByName($api, $presetName);
        if ($preset === []) {
            $page['error'] = 'Quick Print "' . $presetName . '" tidak ditemukan.';
            return $page;
        }

        $currency = (string)($ctx['currency'] ?? 'Rp');
        $cekindo = isset($ctx['cekindo']) && is_array($ctx['cekindo']) ? $ctx['cekindo'] : [];
        $indo = $printers->isIndo($currency, $cekindo);
        $mode = (string)$preset['usermode'];
        $comment = $mode . '-' . random_int(100, 999) . '-' . date('m.d.y') . '-' . (string)$preset['comment'];

        $generator = new HotspotUserGenerator();
        $result = $generator->generate($api, [
            'qty' => 1,
            'mode' => $mode,
            'userlength' => (int)$preset['userlength'],
            'prefix' => (string)$preset['prefix'],
            'char' => (string)$preset['char'],
            'server' => (string)$preset['server'],
            'profile' => (string)$preset['profile'],
            'comment' => $comment,
            'timelimit' => (string)$preset['timelimit'],
            'datalimit' => (string)$preset['datalimit'],
        ]);
        $uname = (string)($result['usernames'][0] ?? '');
        if ($uname === '') {
            $page['error'] = 'Voucher tidak dapat dibuat. Periksa server/profile hotspot.';
            return $page;
        }

        $userRow = $this->firstRow($api->comm('/ip/hotspot/user/print', ['?name' => $uname]));
        $upass = (string)($userRow['password'] ?? $uname);
        $uprofile = (string)($userRow['profile'] ?? $preset['profile']);
        $utimelimit = (string)($userRow['limit-uptime'] ?? '');
        $udatalimit = (string)($userRow['limit-bytes-total'] ?? '');
        $_SESSION['sss'] = $uname;

        $getvalid = (string)$preset['validity'];
        $getprice = (string)$preset['price'];
        $getsprice = (string)$preset['selling_price'];
        $price = $getsprice !== '' ? $getsprice : $getprice;
        $validity = $this->validityLabel($getvalid, $indo);
        $timelimit = $this->timeLimitLabel($utimelimit, $indo);
        $datalimitForm = $printers->datalimitForm($udatalimit);
        $dataLimitPrint = (string)$datalimitForm['value'];
        $unit = (string)$datalimitForm['label'];

        $userParam = $mode . '-' . $uname;
        $serverParam = rawurlencode((string)$preset['server']);
        $sessionParam = rawurlencode($session);
        $printLinks = [
            'default' => './voucher/print.php?user=' . rawurlencode($userParam) . '&qr=no&server=' . $serverParam . '&session=' . $sessionParam,
            'qr' => './voucher/print.php?user=' . rawurlencode($userParam) . '&qr=yes&server=' . $serverParam . '&session=' . $sessionParam,
            'small' => './voucher/print.php?user=' . rawurlencode($userParam) . '&small=yes&server=' . $serverParam . '&session=' . $sessionParam,
            'new' => './voucher/print.php?user=' . rawurlencode($userParam) . '&tpl=new&server=' . $serverParam . '&session=' . $sessionParam,
        ];

        $qrboot = (string)($ctx['qrbt'] ?? 'disable');
        $qr = $qrboot === 'enable' ? 'yes' : '';
        $dnsname = (string)($ctx['dnsname'] ?? '');
        $qrcode = '';
        if ($dnsname !== '') {
            $chl = urlencode('http://' . $dnsname . '/login?username=' . $uname . '&password=' . $upass);
            $qrcode = 'https://chart.googleapis.com/chart?cht=qr&chs=100x100&chld=L|0&chl=' . $chl . '&choe=utf-8';
        }

        $page['generated'] = true;
        $page['mode'] = $mode;
        $page['user'] = $uname;
        $page['password'] = $upass;
        $page['profile'] = $uprofile;
        $page['user_param'] = $userParam;
        $page['qr'] = $qr;
        $page['print_links'] = $printLinks;
        $page['print_script'] = $this->printScript([
            'hotspotname' => (string)($ctx['hotspotname'] ?? ''),
            'uname' => $uname,
            'upass' => $upass,
            'getvalid' => $getvalid,
            'validity' => $validity,
            'utimelimit' => $utimelimit,
            'timelimit' => $timelimit,
            'udatalimit' => $dataLimitPrint,
            'MG' => $unit,
            'getprice' => $getprice,
            'pricebt' => $printers->money($price, $currency, $cekindo),
            'dnsname' => $dnsname,
            'qrbt' => $qrboot,
            'qrcode' => $qrcode,
            '_voucher_code' => t('_voucher_code'),
            '_user_name' => t('_user_name'),
            '_password' => t('_password'),
            '_validity' => t('_validity'),
            '_time_limit' => t('_time_limit'),
            '_data_limit' => t('_data_limit'),
            '_price' => t('_price'),
        ]);

        return $page;
    }

    private function validityLabel(string $validity, bool $indo): string
    {
        if (!$indo || $validity === '') {
            return $validity;
        }
        $value = (string)substr($validity, 0, -1);
        $suffix = (string)substr($validity, -1);
        if ($suffix === 'd') {
            return $value . 'Hari';
        }
        if ($suffix === 'h') {
            return $value . 'Jam';
        }
        return $validity;
    }

    private function timeLimitLabel(string $uptime, bool $indo): string
    {
        if (!$indo || $uptime === '') {
            return $uptime;
        }
        $suffix = (string)substr($uptime, -1);
        if ($suffix === 'd' && strlen($uptime) > 3) {
            $days = (int)substr($uptime, 0, -1) * 7 + (int)substr($uptime, 2, 1);
            return $days . 'Hari';
        }
        if ($suffix === 'd') {
            return (string)substr($uptime, 0, -1) . 'Hari';
        }
        if ($suffix === 'h') {
            return (string)substr($uptime, 0, -1) . 'Jam';
        }
        if ($suffix === 'w') {
            return (string)((int)substr($uptime, 0, -1) * 7) . 'Hari';
        }
        return $uptime;
    }

    /**
     * Render the legacy bluetooth/thermal receipt helper from voucher/printbt.php.
     *
     * @param array<string,mixed> $variables
     */
    private function printScript(array $variables): string
    {
        $path = Config::baseDir() . '/public/voucher/printbt.php';
        if (!is_file($path)) {
            return '';
        }
        extract($variables, EXTR_SKIP);
        ob_start();
        include $path;
        $html = ob_get_clean();
        return is_string($html) ? $html : '';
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
     * @param mixed $rows
     * @return array<string,mixed>
     */
    private function firstRow($rows): array
    {
        if (!is_array($rows)) {
            return [];
        }
        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : [];
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function query(array $ctx, string $key): string
    {
        if (isset($ctx[$key]) && is_scalar($ctx[$key])) {
            return (string)$ctx[$key];
        }
        $get = isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : $_GET;
        return isset($get[$key]) && is_scalar($get[$key]) ? (string)$get[$key] : '';
    }
}
