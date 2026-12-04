<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Hotspot profile/hosts/binding/cookie pages (Phase 5 batch 5).
 *
 * Views are rendered directly with sample data: controllers only gather this
 * data from the router API, which is unavailable in the unit test run.
 */
final class HotspotProfileViewTest extends TestCase
{
    /**
     * @return array<string,mixed>
     */
    private function profilesData(): array
    {
        return [
            'session' => 'demo',
            'count' => 1,
            'rows' => [[
                'id' => '*1',
                'name' => '1d',
                'shared_users' => '2',
                'rate_limit' => '1M/1M',
                'expiry_mode' => 'Remove',
                'validity' => '1d',
                'price' => '10.000',
                'selling_price' => '12.000',
                'lock_user' => 'Disable',
            ]],
            'pager_html' => '<div id="mmTestPager" class="mm-pagination-wrap"></div>',
            'profile_error' => '',
            'currency' => 'Rp',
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
            'shared_users' => '1',
            'rate_limit' => '',
            'exp_mode' => '',
            'exp_mode_label' => '',
            'validity' => '',
            'price' => '',
            'selling_price' => '',
            'lock_user' => 'Disable',
            'pool' => 'none',
            'parent' => 'none',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function addProfileData(): array
    {
        return [
            'session' => 'demo',
            'pools' => ['pool-a'],
            'queues' => ['queue-a'],
            'currency' => 'Rp',
            'is_edit' => false,
            'profile' => $this->blankProfile(),
            'mon_color' => 'text-muted',
            'load_error' => '',
            'form_error' => '',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function editProfileData(): array
    {
        return [
            'session' => 'demo',
            'currency' => 'Rp',
            'is_edit' => true,
            'not_found' => false,
            'load_error' => '',
            'pools' => ['pool-a'],
            'queues' => ['queue-a'],
            'mon_color' => 'text-green',
            'scheduler_id' => '*2',
            'form_error' => '',
            'profile' => [
                'id' => '*1',
                'name' => '1d',
                'shared_users' => '2',
                'rate_limit' => '1M/1M',
                'exp_mode' => 'rem',
                'exp_mode_label' => 'Remove',
                'validity' => '1d',
                'price' => '10.000',
                'selling_price' => '12.000',
                'lock_user' => 'Disable',
                'pool' => 'pool-a',
                'parent' => 'queue-a',
            ],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function activeData(): array
    {
        return [
            'session' => 'demo',
            'serveractive' => '',
            'count' => 1,
            'page' => 1,
            'per_page' => 50,
            'pager_html' => '<div id="mmTestPager" class="mm-pagination-wrap"></div>',
            'active_ok' => true,
            'load_error' => '',
            'rows' => [[
                'id' => '*9',
                'server' => 'hotspot1',
                'user' => 'user1',
                'address' => '10.0.0.2',
                'mac' => 'AA:BB:CC:DD:EE:FF',
                'uptime' => '01:00:00',
                'bytes_in' => '1 MiB',
                'bytes_out' => '2 MiB',
                'time_left' => '00:10:00',
                'login_by' => 'cookie',
                'comment' => 'voucher',
            ]],
        ];
    }

    public function testProfilesViewRendersTableAddLinkAndSchedulerHook(): void
    {
        $html = view('pages.hotspot.profiles', $this->profilesData())->render();

        $this->assertStringContainsString('id="tFilter"', $html);
        $this->assertStringContainsString('href="./?user-profile=add&session=demo"', $html);
        $this->assertStringContainsString('data-sched-profile="1d"', $html);
        $this->assertStringContainsString('Shared<br>Users', $html);
        $this->assertStringContainsString('10.000', $html);
        $this->assertStringContainsString('12.000', $html);
        $this->assertStringContainsString('id="mmTestPager"', $html);
        $this->assertStringContainsString('window.mmHotspotProfilesConfig', $html);
        $this->assertStringContainsString('process/profile_schedulers.php', $html);
    }

    public function testProfilesViewEscapesProfileNames(): void
    {
        $data = $this->profilesData();
        $data['rows'][0]['name'] = '<script>alert(1)</script>';

        $html = view('pages.hotspot.profiles', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testAddProfileViewRendersFormFieldsAndRequiredIds(): void
    {
        $html = view('pages.hotspot.add-profile', $this->addProfileData())->render();

        $this->assertStringContainsString('name="name"', $html);
        $this->assertStringContainsString('name="ppool"', $html);
        $this->assertStringContainsString('name="sharedusers"', $html);
        $this->assertStringContainsString('name="ratelimit"', $html);
        $this->assertStringContainsString('id="expmode"', $html);
        $this->assertStringContainsString('name="expmode"', $html);
        $this->assertStringContainsString('id="validity"', $html);
        $this->assertStringContainsString('id="validi"', $html);
        $this->assertStringContainsString('id="graceperiod"', $html);
        $this->assertStringContainsString('id="gracepi"', $html);
        $this->assertStringContainsString('name="price"', $html);
        $this->assertStringContainsString('name="sprice"', $html);
        $this->assertStringContainsString('id="lockunlock"', $html);
        $this->assertStringContainsString('name="parent"', $html);
        $this->assertStringContainsString('id="loader"', $html);
        $this->assertStringContainsString('<option value="rem">Remove</option>', $html);
        $this->assertStringContainsString('<option>pool-a</option>', $html);
        $this->assertStringContainsString('<option>queue-a</option>', $html);
        $this->assertStringContainsString('RequiredV();', $html);
        $this->assertStringContainsString('remSpace();', $html);
    }

    public function testAddProfileViewEscapesLoadError(): void
    {
        $data = $this->addProfileData();
        $data['load_error'] = '<script>alert(1)</script>';

        $html = view('pages.hotspot.add-profile', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testEditProfileViewRendersCurrentValuesAndSchedulerColor(): void
    {
        $html = view('pages.hotspot.profile', $this->editProfileData())->render();

        $this->assertStringContainsString('id="expmode"', $html);
        $this->assertStringContainsString('<option value="rem">Remove</option>', $html);
        $this->assertStringContainsString('value="1d"', $html);
        $this->assertStringContainsString('value="10.000"', $html);
        $this->assertStringContainsString('value="12.000"', $html);
        $this->assertStringContainsString('fa fa-ci fa-circle text-green', $html);
        $this->assertStringContainsString('<option>pool-a</option>', $html);
        $this->assertStringContainsString('<option>queue-a</option>', $html);
        $this->assertStringContainsString('name="save"', $html);
    }

    public function testEditProfileViewEscapesProfileName(): void
    {
        $data = $this->editProfileData();
        $data['profile']['name'] = '<script>alert(1)</script>';

        $html = view('pages.hotspot.profile', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testEditProfileViewRendersNotFoundAlert(): void
    {
        $data = $this->editProfileData();
        $data['not_found'] = true;

        $html = view('pages.hotspot.profile', $data)->render();

        $this->assertStringContainsString('User Profile not found', $html);
    }

    public function testActiveViewRendersReloadHookAndRows(): void
    {
        $html = view('pages.hotspot.active', $this->activeData())->render();

        $this->assertStringContainsString('id="tFilter"', $html);
        $this->assertStringContainsString('data-active-ok="1"', $html);
        $this->assertStringContainsString('hotspot1', $html);
        $this->assertStringContainsString('user1', $html);
        $this->assertStringContainsString('AA:BB:CC:DD:EE:FF', $html);
        $this->assertStringContainsString('remove-user-active=*9', $html);
        $this->assertStringContainsString('id="mmTestPager"', $html);
    }

    public function testActiveViewRendersOfflineStateAndEscapesComment(): void
    {
        $data = $this->activeData();
        $data['active_ok'] = false;
        $data['load_error'] = 'Gagal memuat hotspot aktif.';
        $data['rows'][0]['comment'] = '<script>alert(1)</script>';

        $html = view('pages.hotspot.active', $data)->render();

        $this->assertStringContainsString('data-active-ok="0"', $html);
        $this->assertStringContainsString('Gagal memuat hotspot aktif.', $html);
        $this->assertStringContainsString('Data terakhir dipertahankan.', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testHostsViewRendersProgressiveListHooks(): void
    {
        $html = view('pages.hotspot.hosts', ['session' => 'demo', 'count' => 0])->render();

        $this->assertStringContainsString('id="filterTable"', $html);
        $this->assertStringContainsString('id="dataTable"', $html);
        $this->assertStringContainsString('id="hostBody"', $html);
        $this->assertStringContainsString('id="hostPager"', $html);
        $this->assertStringContainsString('id="hostCount"', $html);
        $this->assertStringContainsString('href="./?hotspot=hosta&session=demo"', $html);
        $this->assertStringContainsString('js/progressive-hotspot.js', $html);
        $this->assertStringContainsString('MMProgressiveHotspot.start({type:"hosts"', $html);
        $this->assertStringContainsString('bodyId:"hostBody"', $html);
    }

    public function testIpBindingViewRendersProgressiveListAndHelpModal(): void
    {
        $html = view('pages.hotspot.ipbinding', [
            'session' => 'demo',
            'count' => 0,
            'is_indo' => true,
        ])->render();

        $this->assertStringContainsString('id="filterTable"', $html);
        $this->assertStringContainsString('id="dataTable"', $html);
        $this->assertStringContainsString('id="bindingBody"', $html);
        $this->assertStringContainsString('id="bindingPager"', $html);
        $this->assertStringContainsString('id="bindingCount"', $html);
        $this->assertStringContainsString('id="help"', $html);
        $this->assertStringContainsString('Masuk ke menu Hosts.', $html);
        $this->assertStringContainsString('MMProgressiveHotspot.start({type:"ipbinding"', $html);
    }

    public function testIpBindingViewRendersEnglishHelpForOtherCurrencies(): void
    {
        $html = view('pages.hotspot.ipbinding', [
            'session' => 'demo',
            'count' => 0,
            'is_indo' => false,
        ])->render();

        $this->assertStringContainsString('Go to Hosts menu.', $html);
        $this->assertStringNotContainsString('Masuk ke menu Hosts.', $html);
    }

    public function testCookiesViewRendersProgressiveListHooks(): void
    {
        $html = view('pages.hotspot.cookies', ['session' => 'demo', 'count' => 0])->render();

        $this->assertStringContainsString('id="filterTable"', $html);
        $this->assertStringContainsString('id="dataTable"', $html);
        $this->assertStringContainsString('id="cookieBody"', $html);
        $this->assertStringContainsString('id="cookiePager"', $html);
        $this->assertStringContainsString('id="cookieCount"', $html);
        $this->assertStringContainsString('MMProgressiveHotspot.start({type:"cookies"', $html);
    }
}
