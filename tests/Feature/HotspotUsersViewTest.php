<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Hotspot user list/edit/add/profile/export views (Phase 5 batch 5).
 */
final class HotspotUsersViewTest extends TestCase
{
    /**
     * @return array<string,mixed>
     */
    private function usersData(): array
    {
        return [
            'session' => 'demo',
            'currency' => 'Rp',
            'url' => '/?hotspot=users&profile=all&session=demo',
            'prof' => 'all',
            'comm' => '',
            'exp' => '',
            'progressive' => false,
            'users_error' => '',
            'profile_options' => [
                ['name' => '1day', 'url' => './?hotspot=users&profile=1day&session=demo', 'count' => '2', 'selected' => false],
            ],
            'profile_blank_selected' => false,
            'show_all_selected' => true,
            'show_all_url' => './?hotspot=users&profile=all&session=demo',
            'comment_options' => [
                ['value' => 'vc-05/12/2026', 'label' => 'vc-05/12/2026 1day [2]'],
            ],
            'comment_blank_visible' => true,
            'delete_by_comment_url' => './?remove-hotspot-user-by-comment=x&session=demo',
            'delete_expired_url' => './?remove-hotspot-user-expired=1&session=demo',
            'users' => [
                [
                    'id' => '*1',
                    'server' => 'all',
                    'name' => 'user1',
                    'profile' => '1day',
                    'mac' => 'AA:BB:CC:DD:EE:FF',
                    'uptime' => '1h 2m',
                    'bytes_in' => '1 MiB',
                    'bytes_out' => '2 MiB',
                    'comment' => 'vc-05/12/2026',
                    'data_limit' => ' 1 MB',
                    'time_limit' => ' 1h',
                    'is_default_trial' => false,
                    'filter_comment' => true,
                    'expired' => false,
                    'comment_url' => './?hotspot=users&comment=vc-05/12/2026&session=demo',
                    'disabled' => false,
                    'remove_url' => './?remove-hotspot-user=*1&session=demo',
                    'toggle_url' => './?disable-hotspot-user=*1&session=demo',
                    'edit_url' => './?hotspot-user=*1&session=demo',
                    'print_url' => "javascript:window.open('./voucher/print.php?user=vc-user1&qr=no&session=demo','_blank','width=320,height=550').print();",
                    'print_qr_url' => "javascript:window.open('./voucher/print.php?user=vc-user1&qr=yes&session=demo','_blank','width=320,height=550').print();",
                ],
            ],
            'counttuser' => 1,
            'total_users' => 1,
            'page' => 1,
            'per_page' => 50,
            'pages' => 1,
            'pager_html' => '<div class="mm-pagination-wrap">pager</div>',
            'add_url' => './?hotspot-user=add&session=demo',
            'generate_url' => './?hotspot-user=generate&session=demo',
            'export_script_url' => './?hotspot=export-users&profile=all&session=demo&export=script',
            'export_csv_url' => './?hotspot=export-users&profile=all&session=demo&export=csv',
            'print_alert' => 'Silakan pilih salah satu Comment terlebih dulu!',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function userData(): array
    {
        return [
            'session' => 'demo',
            'user' => [
                'id' => '*1',
                'name' => 'user1',
                'password' => 'pass1',
                'profile' => '1day',
                'server' => 'all',
                'mac' => 'AA:BB:CC:DD:EE:FF',
                'uptime' => '1h 2m',
                'bytes_in' => '1 MiB',
                'bytes_out' => '2 MiB',
                'show_bytes' => true,
                'disabled' => false,
                'time_limit' => '1h',
                'data_limit_value' => '1',
                'data_limit_unit' => 'MB',
                'comment' => 'vc-05/12/2026',
                'comment2' => '',
                'comment2_visible' => false,
                'comment_disabled' => false,
                'is_expired' => false,
            ],
            'profiles' => ['1day'],
            'servers' => ['all'],
            'close_url' => './?hotspot=users&profile=all&session=demo',
            'remove_url' => './?remove-hotspot-user=*1&session=demo',
            'reset_url' => '',
            'print_urls' => [
                'default' => "javascript:window.open('./voucher/print.php?user=vc-user1&qr=no&session=demo','_blank','width=310,height=450').print();",
                'qr' => "javascript:window.open('./voucher/print.php?user=vc-user1&qr=yes&session=demo','_blank','width=310,height=450').print();",
                'small' => "javascript:window.open('./voucher/print.php?user=vc-user1&small=yes&session=demo','_blank','width=310,height=450').print();",
                'new' => "javascript:window.open('./voucher/print.php?user=vc-user1&tpl=new&session=demo','_blank','width=310,height=450').print();",
            ],
            'share_wa' => '%0A---------%0A',
            'price' => [
                'price' => 'Rp 1.000',
                'selling' => 'Rp 2.000',
                'validity' => '30d',
            ],
            'bt' => [
                'hotspotname' => 'Wifi',
                'dnsname' => 'wifi.local',
                'uname' => 'user1',
                'upass' => 'pass1',
                'is_voucher' => false,
                'getvalid' => '30d',
                'validity' => '30Hari',
                'utimelimit' => '1h',
                'timelimit' => '1Jam',
                'udatalimit' => '1',
                'unit' => 'MB',
                'getprice' => '1000',
                'pricebt' => 'Rp 1.000',
                'printed_at' => '2026-12-05 05:00:00am',
            ],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function addData(): array
    {
        return [
            'session' => 'demo',
            'profiles' => ['1day'],
            'servers' => ['all'],
            'close_url' => './?hotspot=users&profile=all&session=demo',
            'redirect_html' => '',
            'disable_sci' => '',
            'show_disable_sci' => false,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function byProfileData(): array
    {
        return [
            'session' => 'demo',
            'profiles' => [
                [
                    'name' => '1day',
                    'count' => 2,
                    'count_label' => '2 Items',
                    'color' => 'bg-blue',
                    'users_url' => './?hotspot=users&profile=1day&session=demo',
                    'generate_url' => './?hotspot-user=generate&genprof=1day&session=demo',
                ],
            ],
            'total_users' => 2,
            'total_label' => '2 Items',
            'total_color' => 'bg-green',
            'all_url' => './?hotspot=users&profile=all&session=demo',
            'all_generate_url' => './?hotspot-user=generate&session=demo',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function exportData(): array
    {
        return [
            'session' => 'demo',
            'export_type' => 'csv',
            'rows' => [
                [
                    'name' => 'user1',
                    'password' => 'pass1',
                    'profile' => '1day',
                    'timelimit' => '1h',
                    'datalimit' => '1048576',
                    'comment' => 'vc-05/12/2026',
                    'script' => 'add name="user1" password="pass1" profile="1day" comment="vc-05/12/2026" limit-uptime="1h" limit-bytes-total="1048576"',
                ],
            ],
            'filename' => 'export-user-hotspot-mikhmon-2026-12-05.csv',
            'table_class' => 'table table-bordered',
        ];
    }

    public function testUsersViewRendersTableFiltersAndConfig(): void
    {
        $html = view('pages.hotspot.users', $this->usersData())->render();

        $this->assertStringContainsString('id="filterTable"', $html);
        $this->assertStringContainsString('id="dataTable"', $html);
        $this->assertStringContainsString('id="cuser"', $html);
        $this->assertStringContainsString('id="mmUsersBody"', $html);
        $this->assertStringContainsString('id="mmUsersPager"', $html);
        $this->assertStringContainsString('id="comment"', $html);
        $this->assertStringContainsString('name="comment"', $html);
        $this->assertStringContainsString("printV('qr','no')", $html);
        $this->assertStringContainsString("printV('small','yes')", $html);
        $this->assertStringContainsString("printV('tpl','new')", $html);
        $this->assertStringContainsString('window.mmHotspotUsersConfig', $html);
        $this->assertStringContainsString('./js/hotspot-users.js', $html);
        $this->assertStringContainsString('user1', $html);
        $this->assertStringContainsString('1day(2)', $html);
        $this->assertStringContainsString('vc-05/12/2026 1day [2]', $html);
    }

    public function testUsersViewEscapesRouterData(): void
    {
        $data = $this->usersData();
        $data['users'][0]['name'] = '<script>alert(1)</script>';
        $data['users'][0]['comment'] = '<img src=x onerror=alert(1)>';
        $data['profile_options'][0]['name'] = '<b>bad</b>';

        $html = view('pages.hotspot.users', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringNotContainsString('<b>bad</b>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
    }

    public function testUserViewRendersFormAndBluetoothConfig(): void
    {
        $html = view('pages.hotspot.user', $this->userData())->render();

        $this->assertStringContainsString('id="name"', $html);
        $this->assertStringContainsString('id="passUser"', $html);
        $this->assertStringContainsString('id="timelimit"', $html);
        $this->assertStringContainsString('id="datalimit"', $html);
        $this->assertStringContainsString('id="mbgb"', $html);
        $this->assertStringContainsString('id="comment"', $html);
        $this->assertStringContainsString('id="comment2"', $html);
        $this->assertStringContainsString('name="h_comment"', $html);
        $this->assertStringContainsString('id="shareWA"', $html);
        $this->assertStringContainsString('id="price"', $html);
        $this->assertStringContainsString('id="validity"', $html);
        $this->assertStringContainsString('window.mmHotspotUserConfig', $html);
        $this->assertStringContainsString('./js/hotspot-user.js', $html);
        $this->assertStringContainsString('sendToQuickPrinterChrome', $html);
        $this->assertStringContainsString('Rp 1.000', $html);
        $this->assertStringContainsString('30d', $html);
    }

    public function testUserViewEscapesRouterData(): void
    {
        $data = $this->userData();
        $data['user']['name'] = '<script>alert(1)</script>';
        $data['user']['comment'] = '<img src=x onerror=alert(1)>';

        $html = view('pages.hotspot.user', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testAddUserViewRendersForm(): void
    {
        $html = view('pages.hotspot.add-user', $this->addData())->render();

        $this->assertStringContainsString('id="uprof"', $html);
        $this->assertStringContainsString('id="passUser"', $html);
        $this->assertStringContainsString('id="comment"', $html);
        $this->assertStringContainsString('id="GetValidPrice"', $html);
        $this->assertStringContainsString('name="server"', $html);
        $this->assertStringContainsString('name="name"', $html);
        $this->assertStringContainsString('name="pass"', $html);
        $this->assertStringContainsString('name="profile"', $html);
        $this->assertStringContainsString('name="timelimit"', $html);
        $this->assertStringContainsString('name="datalimit"', $html);
        $this->assertStringContainsString('name="mbgb"', $html);
        $this->assertStringContainsString('function GetVP()', $html);
    }

    public function testAddUserViewEscapesSessionInInlineScript(): void
    {
        $data = $this->addData();
        $data['session'] = 'demo\'</script><script>alert(1)</script>';

        $html = view('pages.hotspot.add-user', $data)->render();

        $this->assertStringNotContainsString('</script><script>alert(1)</script>', $html);
        $this->assertStringContainsString('\\u003C', $html);
    }

    public function testUserByProfileViewRendersProfileCards(): void
    {
        $html = view('pages.hotspot.userbyprofile', $this->byProfileData())->render();

        $this->assertStringContainsString('Profile : all', $html);
        $this->assertStringContainsString('Profile : 1day', $html);
        $this->assertStringContainsString('2 Items', $html);
        $this->assertStringContainsString('box bmh-75 box-bordered bg-blue', $html);
        $decoded = html_entity_decode($html, ENT_QUOTES);
        $this->assertStringContainsString('./?hotspot=users&profile=1day', $decoded);
        $this->assertStringContainsString('genprof=1day', $decoded);
    }

    public function testUserByProfileViewEscapesProfileName(): void
    {
        $data = $this->byProfileData();
        $data['profiles'][0]['name'] = '<script>alert(1)</script>';

        $html = view('pages.hotspot.userbyprofile', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testExportViewRendersCsvTableAndDownloadScript(): void
    {
        $html = view('pages.hotspot.export-users', $this->exportData())->render();

        $this->assertStringContainsString('id="export"', $html);
        $this->assertStringContainsString('exportTableToCSV', $html);
        $this->assertStringContainsString('downloadCSV', $html);
        $this->assertStringContainsString('export-user-hotspot-mikhmon-2026-12-05.csv', $html);
        $this->assertStringContainsString('user1', $html);
        $this->assertStringContainsString('<th>Username</th>', $html);
    }

    public function testExportViewScriptModeRendersMikrotikScriptLines(): void
    {
        $data = $this->exportData();
        $data['export_type'] = 'script';
        $data['table_class'] = '';
        $data['filename'] = 'export-user-hotspot-mikhmon-2026-12-05.txt';

        $html = view('pages.hotspot.export-users', $data)->render();

        $this->assertStringContainsString('/ip hotspot user', $html);
        $this->assertStringContainsString('add name=&quot;user1&quot;', $html);
        $this->assertStringContainsString('limit-uptime=&quot;1h&quot;', $html);
    }

    public function testExportViewEscapesRouterData(): void
    {
        $data = $this->exportData();
        $data['rows'][0]['name'] = '<script>alert(1)</script>';
        $data['rows'][0]['comment'] = '<img src=x onerror=alert(1)>';

        $html = view('pages.hotspot.export-users', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(1)>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }
}
