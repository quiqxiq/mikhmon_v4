<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\PreferencesController;
use App\Http\Controllers\SystemController;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Settings/system pages (Phase 5 batch 5).
 *
 * Views are rendered directly with sample data: the controllers read the
 * session store/SQLite and the filesystem, which the unit test run does not
 * provide. Redirect strings are covered where they have no side effects.
 */
final class SettingsViewTest extends TestCase
{
    /**
     * @return array<string,mixed>
     */
    private function sessionsData(): array
    {
        return [
            'sessions' => [[
                'name' => 'demo',
                'hotspot_name' => '<script>alert(1)</script>',
                'ip_host' => '1.2.3.4',
                'color' => 'bg-blue',
            ]],
            'useradm' => 'admin"x',
            'passadm' => '<b>pass</b>',
            'qrbt' => 'disable',
            'version' => '5.0.0',
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function routerData(bool $liveReport = true): array
    {
        return [
            'session' => 'demo',
            'sessname_value' => 'demo',
            'iphost' => '1.2.3.4:8728',
            'userhost' => 'admin',
            'passwd' => '<b>secret</b>',
            'hotspotname' => '<script>alert(1)</script>',
            'dnsname' => 'hotspot.local',
            'currency' => 'Rp',
            'areload' => '10',
            'iface' => '1',
            'idleto' => '10',
            'livereport' => 'enable',
            'show_livereport' => $liveReport,
            'connect_html' => '<b class="text-green">Connected</b>',
            'is_new_router' => false,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function logoData(): array
    {
        return [
            'session' => 'demo',
            'currency' => 'Rp',
            'notice' => ['type' => 'danger', 'text' => 'File tidak diupload. Nama file harus logo-demo.png'],
            'logos' => ['logo-demo.png', 'logo-<script>alert(1)</script>.png'],
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function editorData(): array
    {
        return [
            'session' => 'demo',
            'session_json' => '"demo"',
            'template_key' => 'default',
            'template_label' => 'Default',
            'editor_content' => '<script>alert(1)</script><?php echo "x"; ?>',
            'variables_content' => 'var content',
            'preview_url' => "javascript:window.open('./voucher/vpreview.php?usermode=up&qr=no&session=demo','_blank','width=310,height=310')",
            'preview_qr_url' => "javascript:window.open('./voucher/vpreview.php?usermode=up&qr=yes&session=demo','_blank','width=310,height=310')",
            'template_options' => [
                ['value' => './admin.php?id=editor&template=default', 'label' => 'Default'],
                ['value' => './admin.php?id=editor&template=thermal', 'label' => 'Thermal'],
            ],
            'reset_options' => [
                ['value' => './admin.php?id=editor&template=rdefault', 'label' => 'Default'],
            ],
            'save_error' => '',
        ];
    }

    public function testSessionsViewRendersRouterListAndAdminForm(): void
    {
        $html = view('pages.settings.sessions', $this->sessionsData())->render();

        $this->assertStringContainsString('id="useradm"', $html);
        $this->assertStringContainsString('id="passadm"', $html);
        $this->assertStringContainsString('name="qrbt"', $html);
        $this->assertStringContainsString('name="save"', $html);
        $this->assertStringContainsString('id="loadV"', $html);
        $this->assertStringContainsString('id="newVer"', $html);
        $this->assertStringContainsString('js/settings-sessions.js', $html);
        $this->assertStringContainsString('class="connect pointer" id="demo"', $html);
        $this->assertStringContainsString('admin.php?id=settings&session=demo', $html);
        $this->assertStringContainsString('data-mm-session="demo"', $html);
        $this->assertStringContainsString('id=remove-session', $html);
        $this->assertStringContainsString('value="admin&quot;x"', $html);
    }

    public function testSessionsViewEscapesUntrustedValues(): void
    {
        $html = view('pages.settings.sessions', $this->sessionsData())->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('value="&lt;b&gt;pass&lt;/b&gt;"', $html);
    }

    public function testRouterViewRendersEverySettingsField(): void
    {
        $html = view('pages.settings.router', $this->routerData())->render();

        $this->assertStringContainsString('id="sessname"', $html);
        $this->assertStringContainsString('name="ipmik"', $html);
        $this->assertStringContainsString('id="usermk"', $html);
        $this->assertStringContainsString('id="passmk"', $html);
        $this->assertStringContainsString('id="connectAfterSave"', $html);
        $this->assertStringContainsString('name="connect_after_save"', $html);
        $this->assertStringContainsString('id="ping_test"', $html);
        $this->assertStringContainsString('name="hotspotname"', $html);
        $this->assertStringContainsString('name="dnsname"', $html);
        $this->assertStringContainsString('name="currency"', $html);
        $this->assertStringContainsString('name="areload"', $html);
        $this->assertStringContainsString('name="idleto"', $html);
        $this->assertStringContainsString('name="iface"', $html);
        $this->assertStringContainsString('name="livereport"', $html);
        $this->assertStringContainsString('name="settings"', $html);
        $this->assertStringContainsString('window.mmSettingsRouterConfig', $html);
        $this->assertStringContainsString('js/settings-router.js', $html);
    }

    public function testRouterViewEscapesValuesAndPreservesConnectBadge(): void
    {
        $html = view('pages.settings.router', $this->routerData())->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('value="&lt;b&gt;secret&lt;/b&gt;"', $html);
        $this->assertStringContainsString('<b class="text-green">Connected</b>', $html);

        $withoutLive = view('pages.settings.router', $this->routerData(false))->render();
        $this->assertStringNotContainsString('name="livereport"', $withoutLive);
    }

    public function testUplogoViewRendersUploadFormAndLogoList(): void
    {
        $html = view('pages.settings.uplogo', $this->logoData())->render();

        $this->assertStringContainsString('enctype="multipart/form-data"', $html);
        $this->assertStringContainsString('name="UploadLogo"', $html);
        $this->assertStringContainsString('name="submit"', $html);
        $this->assertStringContainsString('logo-demo.png', $html);
        $this->assertStringContainsString('data-mm-logo="logo-demo.png"', $html);
        $this->assertStringContainsString('id=remove-logo', $html);
        $this->assertStringContainsString('class="box bg-danger"', $html);
        $this->assertStringContainsString('File tidak diupload', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testVoucherEditorViewRendersEditorAndTemplateSwitchers(): void
    {
        $html = view('pages.settings.vouchereditor', $this->editorData())->render();

        $this->assertStringContainsString('id="editorApp"', $html);
        $this->assertStringContainsString('name="editor"', $html);
        $this->assertStringContainsString('id="var"', $html);
        $this->assertStringContainsString('name="save"', $html);
        $this->assertStringContainsString('css/editor.min.css', $html);
        $this->assertStringContainsString('js/editor.min.js', $html);
        $this->assertStringContainsString('js/settings-vouchereditor.js', $html);
        $this->assertStringContainsString('template=default', $html);
        $this->assertStringContainsString('template=thermal', $html);
        $this->assertStringContainsString('template=rdefault', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringContainsString('&lt;?php echo &quot;x&quot;; ?&gt;', $html);
    }

    public function testPreferencesViewRendersLoadingDocumentAndRedirect(): void
    {
        $html = view('pages.settings.preferences', [
            'message' => 'Load <script>alert(1)</script> theme...',
            'redirect_url' => './admin.php?id=sessions',
            'redirect_json' => (string)json_encode('./admin.php?id=sessions', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES),
            'theme' => 'dark',
            'themecolor' => '#3a4149',
            'hotspotname' => 'Hotspot A',
        ])->render();

        $this->assertStringContainsString('fa-circle-o-notch', $html);
        $this->assertStringContainsString('window.location="./admin.php?id=sessions";', $html);
        $this->assertStringContainsString('mm-theme-dark', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testPreferencesControllerReturnsEmptyStringWhenNotSwitching(): void
    {
        $controller = new PreferencesController();

        $this->assertSame('', $controller->theme(['_GET' => []]));
        $this->assertSame('', $controller->lang(['_GET' => []]));
    }

    public function testSystemIndexControllerRendersLegacyMetaRefresh(): void
    {
        $html = (new SystemController())->index([]);

        $this->assertStringContainsString('http-equiv="refresh"', $html);
        $this->assertStringContainsString('content="0;url=../"', $html);
    }
}
