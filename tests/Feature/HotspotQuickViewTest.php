<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Hotspot Quick Print views (Phase 5 batch 5): quick print grid, quick print
 * add/edit list, the one-click quick user page and the generate user page.
 *
 * The views are rendered with plain data arrays so no router/session is needed.
 */
final class HotspotQuickViewTest extends TestCase
{
    /**
     * @return array<string,mixed>
     */
    private function gridData(): array
    {
        return [
            'session' => 'demo',
            'offline' => false,
            'list_url' => './?hotspot=list-quick-print&session=demo',
            'packages' => [
                [
                    'name' => 'Quick_Print_1d',
                    'package' => '1d',
                    'server' => 'all',
                    'timelimit' => '1d',
                    'datalimit' => '1 GiB',
                    'validity' => '7d',
                    'price' => 'Rp 5.000',
                    'selling_price' => 'Rp 6.000',
                    'url' => './?hotspot=quick-user&quickprint=Quick_Print_1d&session=demo',
                    'color' => 'bg-blue',
                ],
                [
                    'name' => 'Quick_Print_7d',
                    'package' => '7d',
                    'server' => 'hs1',
                    'timelimit' => '1d',
                    'datalimit' => '2 GiB',
                    'validity' => '30d',
                    'price' => 'Rp 25.000',
                    'selling_price' => 'Rp 30.000',
                    'url' => './?hotspot=quick-user&quickprint=Quick_Print_7d&session=demo',
                    'color' => 'bg-green',
                ],
            ],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function listData(): array
    {
        return [
            'session' => 'demo',
            'offline' => false,
            'is_edit' => false,
            'edit' => [
                'package' => '',
                'server' => 'all',
                'usermode' => 'up',
                'usermode_label' => '',
                'userlength' => '4',
                'prefix' => '',
                'char' => 'lower',
                'char_label' => '',
                'profile' => '',
                'timelimit' => '',
                'datalimit' => '',
                'datalimit_unit' => 1048576,
                'datalimit_label' => 'MB',
                'comment' => '',
            ],
            'servers' => ['all', 'hs1'],
            'profiles' => ['1d', '7d'],
            'rows' => [
                [
                    'id' => '*1',
                    'package' => '1d',
                    'server' => 'all',
                    'usermode' => 'up',
                    'userlength' => '4',
                    'prefix' => '',
                    'profile' => '7d',
                    'timelimit' => '1d',
                    'datalimit' => '1 GiB',
                    'validity' => '7d',
                    'price' => 'Rp 5.000',
                    'selling_price' => 'Rp 6.000',
                    'lock' => '1',
                    'comment' => 'promo',
                    'edit_url' => './?hotspot=list-quick-print&qpid=*1&session=demo',
                    'remove_url' => './?hotspot=list-quick-print&remove&qpid=*1&session=demo',
                ],
            ],
            'title' => 'Tambah Cetak Cepat',
            'close_url' => './?hotspot=quick-print&session=demo',
            'csrf_field' => '<input type="hidden" name="csrf" value="token-123">',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function editData(): array
    {
        $data = $this->listData();
        $data['is_edit'] = true;
        $data['title'] = 'Edit Cetak Cepat';
        $data['close_url'] = './?hotspot=list-quick-print&session=demo';
        $data['edit'] = [
            'package' => '7d',
            'server' => 'hs1',
            'usermode' => 'vc',
            'usermode_label' => 'Username = Password',
            'userlength' => '8',
            'prefix' => 'v',
            'char' => 'num',
            'char_label' => ' 1234',
            'profile' => '7d',
            'timelimit' => '1d',
            'datalimit' => '2',
            'datalimit_unit' => 1073741824,
            'datalimit_label' => 'GB',
            'comment' => 'promo',
        ];

        return $data;
    }

    /**
     * @return array<string,mixed>
     */
    private function quickData(): array
    {
        return [
            'session' => 'demo',
            'preset' => 'Quick_Print_1d',
            'back_url' => './?hotspot=quick-print&session=demo',
            'offline' => false,
            'generated' => true,
            'error' => '',
            'mode' => 'up',
            'user' => 'abc123',
            'password' => '4721',
            'profile' => '7d',
            'user_param' => 'up-abc123',
            'qr' => '',
            'print_links' => [
                'default' => './voucher/print.php?user=up-abc123&qr=no&server=all&session=demo',
                'qr' => './voucher/print.php?user=up-abc123&qr=yes&server=all&session=demo',
                'small' => './voucher/print.php?user=up-abc123&small=yes&server=all&session=demo',
                'new' => './voucher/print.php?user=up-abc123&tpl=new&server=all&session=demo',
            ],
            'print_script' => '<script>function sendToQuickPrinterChrome(){ /* receipt */ }</script>',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function generateData(): array
    {
        return [
            'session' => 'demo',
            'offline' => false,
            'error' => '',
            'redirect_html' => '',
            'servers' => ['all', 'hs1'],
            'profiles' => ['1d', '7d'],
            'genprof' => '7d',
            'genprof_preview' => '<b id="getdata">Masa Berlaku : 7d | Harga : Rp 5.000 | Kunci Pengguna : 1</b>',
            'close_url' => './?hotspot=users-by-profile&session=demo',
            'list_profile' => 'all',
            'user_list_url' => './?hotspot=users&profile=all&session=demo',
            'print_links' => [
                'default' => './voucher/print.php?id=up-123-12.05.26-promo&qr=no&server=all&session=demo',
                'qr' => './voucher/print.php?id=up-123-12.05.26-promo&qr=yes&server=all&session=demo',
                'small' => './voucher/print.php?id=up-123-12.05.26-promo&small=yes&server=all&session=demo',
                'new' => './voucher/print.php?id=up-123-12.05.26-promo&tpl=new&server=all&session=demo',
            ],
            'last' => [
                'has_last' => true,
                'code' => '123',
                'date' => '12.05.26',
                'profile' => '7d',
                'validity' => '7d',
                'timelimit' => '1d',
                'datalimit' => '1 GiB',
                'price' => 'Rp 5.000',
                'selling_price' => 'Rp 6.000',
                'lock' => '1',
                'urlprint' => 'up-123-12.05.26-promo',
            ],
            'csrf_field' => '<input type="hidden" name="csrf" value="token-123">',
        ];
    }

    public function testQuickPrintGridRendersPresetTiles(): void
    {
        $html = view('pages.hotspot.quick-print', $this->gridData())->render();

        $this->assertStringContainsString('Cetak Cepat', $html);
        $this->assertStringContainsString('id="./?hotspot=quick-user&amp;quickprint=Quick_Print_1d&amp;session=demo"', $html);
        $this->assertStringContainsString('class="quick pointer box bmh-75 box-bordered bg-blue"', $html);
        $this->assertStringContainsString('loadpage(this.id)', $html);
        $this->assertStringContainsString('1 GiB', $html);
        $this->assertStringContainsString('Rp 25.000', $html);
        $this->assertStringContainsString('./?hotspot=list-quick-print&amp;session=demo', $html);
    }

    public function testQuickPrintGridEscapesPresetData(): void
    {
        $data = $this->gridData();
        $data['packages'][0]['package'] = '<script>alert(1)</script>';
        $data['packages'][0]['comment'] = '<script>alert(2)</script>';

        $html = view('pages.hotspot.quick-print', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testQuickPrintListAddFormHasLegacyFieldsAndIds(): void
    {
        $html = view('pages.hotspot.quick-print-list', $this->listData())->render();

        $this->assertStringContainsString('Tambah Cetak Cepat', $html);
        $this->assertStringContainsString('id="loader"', $html);
        $this->assertStringContainsString('id="user"', $html);
        $this->assertStringContainsString('id="userl"', $html);
        $this->assertStringContainsString('id="uprof"', $html);
        $this->assertStringContainsString('id="comment"', $html);
        $this->assertStringContainsString('id="GetValidPrice"', $html);
        foreach (['name', 'server', 'user', 'userl', 'prefix', 'char', 'profile', 'timelimit', 'datalimit', 'mbgb', 'adcomment'] as $field) {
            $this->assertStringContainsString('name="' . $field . '"', $html);
        }
        $this->assertStringContainsString('defUserl();', $html);
        $this->assertStringContainsString('GetVP();', $html);
        $this->assertStringContainsString('getvalidprice.php', $html);
        $this->assertStringContainsString('csrf', $html);
        $this->assertStringContainsString('promo', $html);
        $this->assertStringContainsString('Rp 5.000', $html);
        $this->assertStringContainsString('name="csrf" value="token-123"', $html);
    }

    public function testQuickPrintListEditFormPrefillsSavedPreset(): void
    {
        $html = view('pages.hotspot.quick-print-list', $this->editData())->render();

        $this->assertStringContainsString('Edit Cetak Cepat', $html);
        $this->assertStringContainsString('value="7d"', $html);
        $this->assertStringContainsString('name="prefix" value="v"', $html);
        $this->assertStringContainsString('<option value="vc">Username = Password</option>', $html);
        $this->assertStringContainsString('<option>8</option>', $html);
        $this->assertStringContainsString('value="1073741824"', $html);
        $this->assertStringContainsString('title="Edit', $html);
        $this->assertStringContainsString('&amp;qpid=*1&amp;session=demo', $html);
        $this->assertStringContainsString('Are you sure to delete (1d)?', $html);
    }

    public function testQuickPrintListEscapesPresetData(): void
    {
        $data = $this->listData();
        $data['rows'][0]['package'] = '<script>alert(1)</script>';
        $data['rows'][0]['comment'] = '<script>alert(2)</script>';
        $data['rows'][0]['profile'] = '"><script>alert(3)</script>';

        $html = view('pages.hotspot.quick-print-list', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<script>alert(2)</script>', $html);
        $this->assertStringNotContainsString('<script>alert(3)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testQuickUserViewRendersPrintButtonsAndAutoPrint(): void
    {
        $html = view('pages.hotspot.quick', $this->quickData())->render();

        $this->assertStringContainsString('sendToQuickPrinterChrome', $html);
        $this->assertStringContainsString('title="Print QR"', $html);
        $this->assertStringContainsString('voucher/print.php?user=up-abc123&amp;qr=yes', $html);
        $this->assertStringContainsString('voucher/print.php?user=up-abc123&amp;small=yes', $html);
        $this->assertStringContainsString('voucher/print.php?user=up-abc123&amp;tpl=new', $html);
        $this->assertStringContainsString('mmQuickUserConfig', $html);
        $this->assertStringContainsString('user: "up-abc123"', $html);
        $this->assertStringContainsString('session: "demo"', $html);
        $this->assertStringContainsString('_blank', $html);
    }

    public function testQuickUserViewShowsErrorWithoutPrintButtons(): void
    {
        $data = $this->quickData();
        $data['error'] = 'Quick Print "missing" tidak ditemukan.';
        $data['print_script'] = '';
        $data['print_links'] = [];

        $html = view('pages.hotspot.quick', $data)->render();

        $this->assertStringContainsString('tidak ditemukan', $html);
        $this->assertStringContainsString('./?hotspot=quick-print&amp;session=demo', $html);
        $this->assertStringNotContainsString('title="Print QR"', $html);
        $this->assertStringNotContainsString('mmQuickUserConfig', $html);
    }

    public function testQuickUserViewEscapesErrorMessage(): void
    {
        $data = $this->quickData();
        $data['error'] = '<script>alert(9)</script>';
        $data['print_script'] = '';
        $data['print_links'] = [];

        $html = view('pages.hotspot.quick', $data)->render();

        $this->assertStringNotContainsString('<script>alert(9)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(9)&lt;/script&gt;', $html);
    }

    public function testGenerateViewRendersLegacyFormIdsAndPreview(): void
    {
        $html = view('pages.hotspot.generate', $this->generateData())->render();

        $this->assertStringContainsString('Generate User', $html);
        $this->assertStringContainsString('id="loader"', $html);
        $this->assertStringContainsString('id="user"', $html);
        $this->assertStringContainsString('id="userl"', $html);
        $this->assertStringContainsString('id="uprof"', $html);
        $this->assertStringContainsString('id="comment"', $html);
        $this->assertStringContainsString('id="GetValidPrice"', $html);
        $this->assertStringContainsString('id="getdata"', $html);
        foreach (['qty', 'server', 'user', 'userl', 'prefix', 'char', 'profile', 'timelimit', 'datalimit', 'mbgb', 'adcomment'] as $field) {
            $this->assertStringContainsString('name="' . $field . '"', $html);
        }
        $this->assertStringContainsString('defUserl();', $html);
        $this->assertStringContainsString('GetVP();', $html);
        $this->assertStringContainsString('Terakhir Dihasilkan', $html);
        $this->assertStringContainsString('12.05.26', $html);
        $this->assertStringContainsString('Rp 6.000', $html);
        $this->assertStringContainsString('1 GiB', $html);
        $this->assertStringContainsString('voucher/print.php?id=up-123-12.05.26-promo&amp;qr=no', $html);
    }

    public function testGenerateViewEscapesRouterData(): void
    {
        $data = $this->generateData();
        $data['servers'] = ['<script>alert(1)</script>'];
        $data['profiles'] = ['<script>alert(2)</script>'];
        $data['last']['profile'] = '<script>alert(3)</script>';

        $html = view('pages.hotspot.generate', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<script>alert(2)</script>', $html);
        $this->assertStringNotContainsString('<script>alert(3)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(3)&lt;/script&gt;', $html);
    }
}
