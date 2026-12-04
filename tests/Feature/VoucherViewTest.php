<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\VoucherPrintController;
use App\Services\Voucher\VoucherPreviewService;
use App\Services\Voucher\VoucherPrintButtonsService;
use App\Services\Voucher\VoucherPrintService;
use App\Services\Voucher\VoucherTemplateRenderer;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Voucher print pages (Phase 5 batch 5): voucher/print.php, voucher/vpreview.php
 * and the voucher/printbt.php QuickPrinter fragment.
 *
 * Views/services are exercised with sample data; only the controllers that do
 * not need a router connection are called.
 */
final class VoucherViewTest extends TestCase
{
    /**
     * Variable bag used for one rendered voucher card.
     *
     * @param array<string,mixed> $overrides
     * @return array<string,mixed>
     */
    private function cardVars(array $overrides = []): array
    {
        return array_merge([
            'logo' => '../img/logo.png?t=2026-12-05_06:00:00',
            'hotspotname' => 'Demo Hotspot',
            'username' => 'vc-abc123',
            'password' => '1234',
            'validity' => '1d',
            'timelimit' => '6h',
            'datalimit' => '1 GiB',
            'price' => 'Rp 5.000',
            'dnsname' => 'hotspot.local',
            'qrcode' => VoucherTemplateRenderer::qrCodeHtml('KkE', 'http://hotspot.local/login?username=vc-abc123&password=1234'),
            'num' => 1,
            'usermode' => 'vc',
            'qr' => 'yes',
            'server' => 'srv-1',
            'profile' => '6Jam',
            'comment' => 'vc-123-12.05.26-promo',
        ], $overrides);
    }

    /**
     * @param array<string,mixed> $overrides
     * @return array<string,mixed>
     */
    private function previewContext(array $overrides = []): array
    {
        return array_merge([
            'session' => 'demo',
            'hotspotname' => 'Demo Hotspot',
            'dnsname' => 'hotspot.local',
            'currency' => 'Rp',
            'cekindo' => ['indo' => ['Rp', 'IDR']],
            '_GET' => ['usermode' => 'up', 'qr' => 'yes', 'session' => 'demo'],
        ], $overrides);
    }

    public function testPrintLayoutWrapsCardsAndRequestsPrint(): void
    {
        $html = view('layouts.voucher', [
            'title' => 'Voucher-Demo Hotspot-6Jam-vc-123',
            'content' => '<div id="mm-voucher-list"><table class="voucher"><tbody><tr><td id="num"> [1]</td></tr></tbody></table></div>',
            'autoprint' => true,
        ])->render();

        $this->assertStringStartsWith('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('<title>Voucher-Demo Hotspot-6Jam-vc-123</title>', $html);
        $this->assertStringContainsString('js/qrious.min.js', $html);
        $this->assertStringContainsString('id="num"', $html);
        $this->assertStringContainsString('class="voucher"', $html);
        $this->assertStringContainsString('onload="window.print()"', $html);
        // Legacy print CSS/structure must stay.
        $this->assertStringContainsString('@media print', $html);
        $this->assertStringContainsString('margin-left: 7mm', $html);
        $this->assertStringContainsString('page-break-inside: avoid', $html);
        $this->assertStringEndsWith("</html>\n", $html);
    }

    public function testPreviewLayoutDoesNotAutoPrintAndEscapesTitle(): void
    {
        $html = view('layouts.voucher', [
            'title' => 'Voucher-<script>alert(1)</script>',
            'content' => '<div id="mm-voucher-list"></div>',
            'autoprint' => false,
        ])->render();

        $this->assertStringNotContainsString('window.print()', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testPrintViewRendersEveryCardInList(): void
    {
        $html = view('pages.voucher.print', [
            'vouchers' => [
                '<table class="voucher" id="card-1"><tbody><tr><td>first</td></tr></tbody></table>',
                '<table class="voucher" id="card-2"><tbody><tr><td>second</td></tr></tbody></table>',
            ],
        ])->render();

        $this->assertStringContainsString('id="mm-voucher-list"', $html);
        $this->assertStringContainsString('id="card-1"', $html);
        $this->assertStringContainsString('id="card-2"', $html);
        $this->assertStringContainsString('first', $html);
        $this->assertStringContainsString('second', $html);
    }

    public function testPreviewViewRendersSampleCard(): void
    {
        $html = view('pages.voucher.preview', [
            'vouchers' => ['<table class="voucher" id="preview-card"></table>'],
        ])->render();

        $this->assertStringContainsString('id="mm-voucher-list"', $html);
        $this->assertStringContainsString('id="preview-card"', $html);
    }

    public function testTemplateRendererUsesLegacyTemplateFilesInPlace(): void
    {
        $renderer = new VoucherTemplateRenderer();

        $this->assertStringEndsWith('/voucher/template.php', $renderer->file('default'));
        $this->assertStringEndsWith('/voucher/template-thermal.php', $renderer->file('thermal'));
        $this->assertStringEndsWith('/voucher/template-small.php', $renderer->file('small'));
        $this->assertStringEndsWith('/voucher/template-new.php', $renderer->file('new'));
        $this->assertFileExists($renderer->file('default'));
        $this->assertFileExists($renderer->file('thermal'));
        $this->assertFileExists($renderer->file('small'));
        $this->assertFileExists($renderer->file('new'));
    }

    public function testTemplateRendererRendersDefaultCardWithQr(): void
    {
        $html = (new VoucherTemplateRenderer())->render('default', $this->cardVars());

        $this->assertStringContainsString('class="voucher"', $html);
        $this->assertStringContainsString('id="num"', $html);
        $this->assertStringContainsString('Demo Hotspot', $html);
        $this->assertStringContainsString('vc-abc123', $html);
        $this->assertStringContainsString('Login: http://hotspot.local', $html);
        $this->assertStringContainsString('Rp 5.000', $html);
        $this->assertStringContainsString("id='KkE'", $html);
        $this->assertStringContainsString('new QRious', $html);
        $this->assertStringContainsString('<canvas class=\'qrcode\'', $html);
    }

    public function testTemplateRendererEscapesVoucherValues(): void
    {
        $html = (new VoucherTemplateRenderer())->render('default', $this->cardVars([
            'hotspotname' => '<script>alert("hotspot")</script>',
            'username' => '<img src=x onerror=alert(1)>',
            'password' => '"><svg onload=alert(1)>',
            'dnsname' => '"><script>alert(2)</script>',
            'price' => '<b>free</b>',
        ]));

        $this->assertStringNotContainsString('<script>alert("hotspot")</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringNotContainsString('<svg onload=alert(1)>', $html);
        $this->assertStringNotContainsString('<b>free</b>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(&quot;hotspot&quot;)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        $this->assertStringContainsString('&lt;b&gt;free&lt;/b&gt;', $html);
    }

    public function testTemplateRendererSelectsVariantsLikeLegacyPages(): void
    {
        $renderer = new VoucherTemplateRenderer();

        $this->assertSame('thermal', $renderer->printVariant('vc-user', 'yes', 'new'));
        $this->assertSame('small', $renderer->printVariant('', 'yes', 'new'));
        $this->assertSame('new', $renderer->printVariant('', '', 'new'));
        $this->assertSame('default', $renderer->printVariant('', '', ''));
        $this->assertSame('thermal', $renderer->previewVariant('m', 'yes'));
        $this->assertSame('small', $renderer->previewVariant('', 'yes'));
        $this->assertSame('default', $renderer->previewVariant('', ''));

        $small = $renderer->render('small', $this->cardVars(['usermode' => 'up', 'qr' => 'no']));
        $this->assertStringContainsString('Server: srv-1', $small);
        $this->assertStringNotContainsString('<img src="', $small);

        $new = $renderer->render('new', $this->cardVars(['usermode' => 'up', 'qr' => 'no']));
        $this->assertStringContainsString('srv-1', $new);
        $this->assertStringNotContainsString('Demo Hotspot', $new);

        $thermal = $renderer->render('thermal', $this->cardVars(['usermode' => 'vc']));
        $this->assertStringContainsString('<img src="../img/logo.png?t=2026-12-05_06:00:00"', $thermal);
        $this->assertStringContainsString('Kode Voucher', $thermal);
    }

    public function testPreviewServiceBuildsEscapedSampleVoucher(): void
    {
        $data = (new VoucherPreviewService())->previewData($this->previewContext([
            'hotspotname' => '<b>Demo</b>',
        ]));

        $this->assertSame('Voucher-<b>Demo</b>--', $data['title']);
        $this->assertFalse($data['autoprint']);
        $this->assertCount(1, $data['vouchers']);
        $card = $data['vouchers'][0];
        $this->assertStringContainsString('mikhmon', $card);
        $this->assertStringContainsString('Login: http://hotspot.local', $card);
        $this->assertStringContainsString('Rp 5.000', $card);
        $this->assertStringContainsString('1 GiB', $card);
        $this->assertStringContainsString("id='qr'", $card);
        $this->assertStringContainsString('&lt;b&gt;Demo&lt;/b&gt;', $card);
        $this->assertStringNotContainsString('<b>Demo</b>', $card);
    }

    public function testPrintServiceWithoutUserReturnsEmptySheet(): void
    {
        $data = (new VoucherPrintService())->printData([
            'session' => 'demo',
            'hotspotname' => 'Demo Hotspot',
            'dnsname' => 'hotspot.local',
            'currency' => 'Rp',
            'cekindo' => ['indo' => ['Rp']],
            '_GET' => [],
        ]);

        $this->assertArrayNotHasKey('error', $data);
        $this->assertSame('Voucher-Demo Hotspot--', $data['title']);
        $this->assertTrue($data['autoprint']);
        $this->assertSame([], $data['vouchers']);
    }

    public function testPrintServiceReportsOfflineRouterForSingleVoucher(): void
    {
        $data = (new VoucherPrintService())->printData([
            'session' => '',
            'hotspotname' => 'Demo Hotspot',
            'dnsname' => 'hotspot.local',
            'currency' => 'Rp',
            'cekindo' => ['indo' => ['Rp']],
            '_GET' => ['user' => 'vc-abc123', 'qr' => 'no'],
        ]);

        $this->assertArrayHasKey('error', $data);
        $this->assertStringContainsString('Router tidak terhubung', (string)$data['error']);
    }

    public function testControllerPreviewRendersFullDocument(): void
    {
        $html = (new VoucherPrintController())->preview($this->previewContext());

        $this->assertStringStartsWith('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('<title>Voucher-Demo Hotspot--</title>', $html);
        $this->assertStringContainsString('id="mm-voucher-list"', $html);
        $this->assertStringContainsString('class="voucher"', $html);
        $this->assertStringContainsString('Login: http://hotspot.local', $html);
        $this->assertStringNotContainsString('window.print()', $html);
    }

    public function testControllerShowWithoutUserRendersEmptySheet(): void
    {
        $html = (new VoucherPrintController())->show([
            'session' => 'demo',
            'hotspotname' => 'Demo <b>Hotspot</b>',
            'dnsname' => 'hotspot.local',
            'currency' => 'Rp',
            'cekindo' => ['indo' => ['Rp']],
            '_GET' => [],
        ]);

        $this->assertStringStartsWith('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('id="mm-voucher-list"', $html);
        $this->assertStringContainsString('onload="window.print()"', $html);
        $this->assertStringContainsString('&lt;b&gt;', $html);
    }

    public function testPrintButtonsFragmentKeepsQuickPrinterContract(): void
    {
        $js = (new VoucherPrintButtonsService())->render([
            'hotspotname' => 'Demo Hotspot',
            'uname' => 'abcd',
            'upass' => '1234',
            'getvalid' => '1d',
            'validity' => '1Hari',
            'utimelimit' => '6h',
            'timelimit' => '6Jam',
            'udatalimit' => '1',
            'MG' => 'GB',
            'getprice' => '5000',
            'pricebt' => 'Rp 5.000',
            'dnsname' => 'hotspot.local',
            'qrbt' => 'enable',
            'qrcode' => 'https://chart.googleapis.com/chart?cht=qr&chl=login',
            '_voucher_code' => 'Kode Voucher',
            '_user_name' => 'Username',
            '_password' => 'Password',
            '_validity' => 'Masa Berlaku',
            '_time_limit' => 'Batas Waktu',
            '_data_limit' => 'Batas Kuota',
            '_price' => 'Harga',
        ]);

        $this->assertStringContainsString('function sendToQuickPrinterChrome()', $js);
        $this->assertStringContainsString('var commandsToPrint', $js);
        $this->assertStringContainsString('encodeURI(commandsToPrint)', $js);
        $this->assertStringContainsString('intent://', $js);
        $this->assertStringContainsString('scheme=quickprinter', $js);
        $this->assertStringContainsString('package=pe.diegoveloper.printerserverapp', $js);
        $this->assertStringContainsString('Demo Hotspot', $js);
        $this->assertStringContainsString('Username :;; abcd', $js);
        $this->assertStringContainsString('Password :;; 1234', $js);
        $this->assertStringContainsString('Masa Berlaku :;; 1Hari', $js);
        $this->assertStringContainsString('Batas Waktu :;; 6Jam', $js);
        $this->assertStringContainsString('Batas Kuota :;; 1GB', $js);
        $this->assertStringContainsString('Harga :;; Rp 5.000', $js);
        $this->assertStringContainsString('Login : http://hotspot.local', $js);
        // Markup inside the JS string literals is \u003C-escaped (runtime identical).
        $this->assertStringContainsString('\u003Ccut\u003E', $js);
        $this->assertStringContainsString('\u003Cimage\u003Ehttps://chart.googleapis.com', $js);
    }

    public function testPrintButtonsFragmentPrintsVoucherCodeOnceForVcMode(): void
    {
        $js = (new VoucherPrintButtonsService())->render([
            'hotspotname' => 'Demo',
            'uname' => 'abcd',
            'upass' => 'abcd',
            'dnsname' => 'hotspot.local',
            'qrbt' => 'disable',
            'getvalid' => '',
            'utimelimit' => '',
            'udatalimit' => '',
            'getprice' => '0',
            'pricebt' => '',
            '_voucher_code' => 'Kode Voucher',
        ]);

        $this->assertSame(1, substr_count($js, 'abcd'));
        $this->assertStringContainsString('Kode Voucher :;; abcd', $js);
        $this->assertStringNotContainsString('Username :;;', $js);
        $this->assertStringNotContainsString('Harga :;;', $js);
    }

    public function testRedirectHomeKeepsLegacyMetaRefresh(): void
    {
        $html = (new VoucherPrintController())->redirectHome();

        $this->assertStringContainsString('http-equiv="refresh"', $html);
        $this->assertStringContainsString('content="0;url=../"', $html);
    }
}
