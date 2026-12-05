<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

use App\Support\Config;
use RouterosAPI;

/**
 * Data + POST handling for the hotspot "Generate User" page (hotspot-user=generate).
 *
 * The last generated voucher is persisted in voucher/temp.php exactly like the
 * legacy page, so the print buttons and the "Last Generate" card keep working
 * with the same file-based hand-off.
 */
final class HotspotGenerateService
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function page(array $ctx): array
    {
        $api = $this->api($ctx);
        $connected = $api instanceof RouterosAPI && $api->connected;
        $session = (string)($ctx['session'] ?? '');
        $currency = (string)($ctx['currency'] ?? 'Rp');
        $cekindo = isset($ctx['cekindo']) && is_array($ctx['cekindo']) ? $ctx['cekindo'] : [];
        $genprof = $this->query($ctx, 'genprof');
        $printers = new QuickPrintService();

        $redirect = '';
        $error = '';
        if ($this->isPost($ctx) && isset($ctx['post']['qty'])) {
            $result = $this->handleGenerate($api, $ctx, $printers);
            $redirect = $result['redirect'];
            $error = $result['error'];
        }

        $servers = $this->names($api, '/ip/hotspot/print');
        $profiles = $this->names($api, '/ip/hotspot/user/profile/print');

        $genprofPreview = '';
        if ($connected && $genprof !== '') {
            $genprofPreview = $this->profilePreview($api, $genprof, $printers, $currency, $cekindo);
        }

        $last = $this->lastGenerated($printers, $currency, $cekindo);
        $ubp = $this->sessionValue('ubp');
        $listProfile = $ubp !== '' ? $ubp : 'all';
        $sessionParam = rawurlencode($session);
        $urlprint = rawurlencode((string)($last['urlprint'] ?? ''));

        return [
            'session' => $session,
            'offline' => !$connected,
            'error' => $error,
            'redirect_html' => $redirect,
            'servers' => $servers,
            'profiles' => $profiles,
            'genprof' => $genprof,
            'genprof_preview' => $genprofPreview,
            'close_url' => $ubp !== ''
                ? './?hotspot=users&profile=' . rawurlencode($ubp) . '&session=' . $sessionParam
                : './?hotspot=users-by-profile&session=' . $sessionParam,
            'list_profile' => $listProfile,
            'user_list_url' => './?hotspot=users&profile=' . rawurlencode($listProfile) . '&session=' . $sessionParam,
            'print_links' => [
                'default' => './voucher/print.php?id=' . $urlprint . '&qr=no&server=all&session=' . $sessionParam,
                'qr' => './voucher/print.php?id=' . $urlprint . '&qr=yes&server=all&session=' . $sessionParam,
                'small' => './voucher/print.php?id=' . $urlprint . '&small=yes&server=all&session=' . $sessionParam,
                'new' => './voucher/print.php?id=' . $urlprint . '&tpl=new&server=all&session=' . $sessionParam,
            ],
            'last' => $last,
        ];
    }

    /**
     * Handle the generate form POST.
     *
     * @param array<string,mixed> $ctx
     * @return array{redirect:string,error:string}
     */
    private function handleGenerate(?RouterosAPI $api, array $ctx, QuickPrintService $printers): array
    {
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return ['redirect' => '', 'error' => 'Router tidak terhubung. Pengguna tidak dibuat.'];
        }
        $post = isset($ctx['post']) && is_array($ctx['post']) ? $ctx['post'] : [];
        $session = (string)($ctx['session'] ?? '');
        $generator = new HotspotUserGenerator();

        $qty = (int)($post['qty'] ?? 1);
        $mode = ((string)($post['user'] ?? 'up')) === 'vc' ? 'vc' : 'up';
        $timelimit = (string)($post['timelimit'] ?? '');
        $datalimit = (string)($post['datalimit'] ?? '');
        $timelimit = $timelimit === '' ? '0' : $timelimit;
        $datalimit = $datalimit === ''
            ? '0'
            : (string)(int)round((float)$datalimit * (float)($post['mbgb'] ?? 1048576));
        $profile = (string)($post['profile'] ?? '');
        $adcomment = (string)($post['adcomment'] ?? '');

        $profileRow = $this->firstRow($api->comm('/ip/hotspot/user/profile/print', ['?name' => $profile]));
        $meta = $printers->profileMeta($profileRow);

        $comment = $mode . '-' . random_int(100, 999) . '-' . date('m.d.y') . '-' . $adcomment;
        $gentemp = $comment . '|~' . $profile . '~' . $meta['validity'] . '~' . $meta['price']
            . '!' . $meta['selling_price'] . '~' . $timelimit . '~' . $datalimit . '~' . $meta['lock'];
        $this->writeVoucherTemp('<?php $genu="' . encrypt($gentemp) . '";?>');

        $result = $generator->generate($api, [
            'qty' => $qty,
            'mode' => $mode,
            'userlength' => (string)($post['userl'] ?? '4'),
            'prefix' => (string)($post['prefix'] ?? ''),
            'char' => (string)($post['char'] ?? 'lower'),
            'server' => (string)($post['server'] ?? 'all'),
            'profile' => $profile,
            'comment' => $comment,
            'timelimit' => $timelimit,
            'datalimit' => $datalimit,
        ]);
        $_SESSION['ubp'] = $profile;

        $first = (string)($result['usernames'][0] ?? '');
        $target = $qty < 2
            ? './?hotspot-user=' . rawurlencode($first) . '&session=' . rawurlencode($session)
            : './?hotspot-user=generate&session=' . rawurlencode($session);

        return [
            'redirect' => '<script>window.location=' . $this->jsString($target) . '</script>',
            'error' => '',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function lastGenerated(QuickPrintService $printers, string $currency, array $cekindo): array
    {
        $defaults = [
            'has_last' => false,
            'code' => '',
            'date' => '',
            'profile' => '',
            'validity' => '-',
            'timelimit' => '-',
            'datalimit' => '-',
            'price' => '-',
            'selling_price' => '-',
            'lock' => '',
            'urlprint' => '',
        ];
        $genu = $this->readVoucherTemp();
        if ($genu === '' || !function_exists('decrypt')) {
            return $defaults;
        }
        $decoded = (string)decrypt($genu);
        if ($decoded === '') {
            return $defaults;
        }
        $byDash = explode('-', $decoded);
        $byTilde = explode('~', $decoded);
        $prices = isset($byTilde[3]) ? explode('!', (string)$byTilde[3]) : [];
        $validity = (string)($byTilde[2] ?? '');
        $timeLimit = (string)($byTilde[4] ?? '0');
        $dataLimit = (string)($byTilde[5] ?? '0');

        return [
            'has_last' => true,
            'code' => (string)($byDash[1] ?? ''),
            'date' => (string)($byDash[2] ?? ''),
            'profile' => (string)($byTilde[1] ?? ''),
            'validity' => $validity === '' ? '-' : $validity,
            'timelimit' => $timeLimit === '0' || $timeLimit === '' ? '-' : $timeLimit,
            'datalimit' => $dataLimit === '0' || $dataLimit === '' ? '-' : $printers->bytes($dataLimit),
            'price' => $printers->money((string)($prices[0] ?? '0'), $currency, $cekindo),
            'selling_price' => $printers->money((string)($prices[1] ?? '0'), $currency, $cekindo),
            'lock' => (string)($byTilde[6] ?? ''),
            'urlprint' => (string)explode('|', $decoded)[0],
        ];
    }

    /**
     * @param array<string,mixed> $cekindo
     */
    private function profilePreview(
        RouterosAPI $api,
        string $profile,
        QuickPrintService $printers,
        string $currency,
        array $cekindo,
    ): string {
        $row = $this->firstRow($api->comm('/ip/hotspot/user/profile/print', ['?name' => $profile]));
        $meta = $printers->profileMeta($row);
        $price = (float)$meta['price'] !== 0.0 ? $printers->money($meta['price'], $currency, $cekindo) : '-';
        $lock = $meta['lock'] !== '' ? $meta['lock'] : 'Disable';
        return '<b id="getdata">'
            . $this->e(t('_validity')) . ' : ' . $this->e($meta['validity'])
            . ' | ' . $this->e(t('_price')) . ' : ' . $this->e($price)
            . ' | ' . $this->e(t('_lock_user')) . ' : ' . $this->e($lock)
            . '</b>';
    }

    private function readVoucherTemp(): string
    {
        $path = Config::baseDir() . '/resources/voucher/temp.php';
        if (!is_file($path)) {
            return '';
        }
        $genu = '';
        include $path;
        return (string)$genu;
    }

    private function writeVoucherTemp(string $contents): void
    {
        $path = Config::baseDir() . '/resources/voucher/temp.php';
        $dir = dirname($path);
        if (is_dir($dir) && is_writable($dir)) {
            @file_put_contents($path, $contents);
        }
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
     * @return array<int,string>
     */
    private function names(?RouterosAPI $api, string $command): array
    {
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return [];
        }
        $names = [];
        foreach ((array)$api->comm($command) as $row) {
            if (is_array($row) && (string)($row['name'] ?? '') !== '') {
                $names[] = (string)$row['name'];
            }
        }

        return $names;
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
    private function isPost(array $ctx): bool
    {
        if (isset($ctx['is_post'])) {
            return (bool)$ctx['is_post'];
        }
        return (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST');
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

    private function sessionValue(string $key): string
    {
        return isset($_SESSION[$key]) ? (string)$_SESSION[$key] : '';
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Encode a string for a literal JS expression.
     */
    private function jsString(string $value): string
    {
        return (string)json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
