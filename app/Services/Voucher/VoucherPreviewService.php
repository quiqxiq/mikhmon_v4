<?php

declare(strict_types=1);

namespace App\Services\Voucher;

use App\Support\Config;

/**
 * Data for `voucher/vpreview.php`, the sample voucher preview opened by the
 * voucher template editor (App\Services\Settings\VoucherEditorService).
 *
 * The preview never talks to the router: it renders one sample voucher with the
 * fixed values the legacy page used (mikhmon / 1234 / 6h / 1 GiB / Rp 5.000 for
 * Indonesian currencies, 10.00 otherwise) and honours the same query
 * parameters: `usermode`, `qr`, `small`, `user`, `id`, `session`.
 */
final class VoucherPreviewService
{
    private const SAMPLE_UPTIME = '6h';
    private const SAMPLE_DATA_LIMIT = '1073741824';
    private const SAMPLE_VALIDITY = '1d';
    private const SAMPLE_PROFILE = '6Jam';

    private VoucherTemplateRenderer $renderer;

    public function __construct(?VoucherTemplateRenderer $renderer = null)
    {
        $this->renderer = $renderer ?? new VoucherTemplateRenderer();
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function previewData(array $ctx): array
    {
        $get = isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : $_GET;
        $session = $this->text($ctx, 'session') !== '' ? $this->text($ctx, 'session') : $this->text($get, 'session');
        $id = $this->text($get, 'id');
        $qr = $this->text($get, 'qr');
        $small = $this->text($get, 'small');
        $userp = $this->text($get, 'user');
        $usermode = $this->text($get, 'usermode');

        $config = (new VoucherSessionConfig())->resolve($ctx);
        $currency = $config['currency'];
        $cekindo = $config['cekindo'];
        $hotspotname = $config['hotspotname'];
        $dnsname = $config['dnsname'];

        $username = 'mikhmon';
        $password = '1234';
        $validity = self::SAMPLE_VALIDITY;
        $profile = self::SAMPLE_PROFILE;
        $comment = 'test';
        $getprice = VoucherFormat::isIndo($currency, $cekindo) ? '5000' : '10';
        $price = VoucherFormat::money($getprice, $currency, $cekindo);
        $getdatalimit = self::SAMPLE_DATA_LIMIT;
        $urilogin = 'http://' . $dnsname . '/login?username=' . $username . '&password=' . $password;

        $vars = [
            'regtable' => [],
            'i' => 0,
            'uid' => 'qr',
            'idqr' => 'qr',
            'urilogin' => $urilogin,
            'qrcode' => VoucherTemplateRenderer::qrCodeHtml('qr', $urilogin),
            'num' => 1,
            'username' => $username,
            'password' => $password,
            'profile' => $profile,
            'server' => '',
            'timelimit' => self::SAMPLE_UPTIME,
            'getdatalimit' => $getdatalimit,
            'comment' => $comment,
            'datalimit' => VoucherFormat::dataLimit($getdatalimit),
            'TotalReg' => 1,
            'session' => $session,
            'id' => $id,
            'qr' => $qr,
            'small' => $small,
            'tpl' => '',
            'user' => $userp,
            'serverFilter' => '',
            'usermode' => $usermode,
            'logo' => $this->logo($session),
            'hotspotname' => $hotspotname,
            'dnsname' => $dnsname,
            'currency' => $currency,
            'cekindo' => $cekindo,
            'getuprofile' => '',
            'getsharedu' => '',
            'getprofile' => [],
            'ponlogin' => '',
            'ponparts' => [],
            'validity' => $validity,
            'getprice' => $getprice,
            'getsprice' => '0',
            'price' => $price,
        ];

        $variant = $this->renderer->previewVariant($userp, $small);
        $card = $this->renderer->render($variant, $vars);

        return [
            // Legacy title: "Voucher-<hotspotname>--<id>" (no profile in preview).
            'title' => 'Voucher-' . $hotspotname . '--' . $id,
            'vouchers' => $card === '' ? [] : [$card],
            'autoprint' => false,
        ];
    }

    /**
     * Preview logo: no cache-busting timestamp (legacy vpreview.php).
     */
    private function logo(string $session): string
    {
        if (is_file(Config::baseDir() . '/public/img/logo-' . $session . '.png')) {
            return '../img/logo-' . $session . '.png';
        }

        return '../img/logo.png';
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function text(array $ctx, string $key): string
    {
        return isset($ctx[$key]) && is_scalar($ctx[$key]) ? (string)$ctx[$key] : '';
    }
}
