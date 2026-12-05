<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\MenuBuilder;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Shell menu (Phase 5): App\Support\MenuBuilder + partials/menu/*.
 *
 * The legacy bootstrap/legacy/menu.php printed the topbar, sidenav and the opening
 * <div id="main"> wrapper. These tests render the Blade replacement with
 * sample builder data (no router/DB access).
 */
final class MenuViewTest extends TestCase
{
    /**
     * Build the sample page context and run it through the real builder.
     *
     * @param array<string,mixed> $overrides
     * @return array<string,mixed>
     */
    private function data(array $overrides = []): array
    {
        $ctx = array_merge([
            'session' => 'demo',
            'identity' => 'Demo Router',
            'hotspotname' => 'demo-hotspot',
            'url' => '/index.php?hotspot=dashboard&session=demo',
            'theme' => 'dark',
            'themecolor' => '#3a4149',
            'language' => 'Bahasa',
            'idleto' => '5',
            '_GET' => [],
            'sessions' => ['demo', 'office', 'mikhmon'],
            'isocodelang' => ['id' => 'Indonesian', 'en' => 'English'],
        ], $overrides);
        return (new MenuBuilder())->build($ctx);
    }

    public function testPublicMenuRendersTopbarSidenavAndMainWrapper(): void
    {
        $data = $this->data(['hotspot' => 'users', 'url' => '/index.php?hotspot=users&profile=all&session=demo']);
        $html = view('partials.menu', $data)->render();

        // Topbar.
        $this->assertStringContainsString('<div id="navbar" class="navbar">', $html);
        $this->assertStringContainsString('id="brand"', $html);
        $this->assertStringContainsString('id="openNav"', $html);
        $this->assertStringContainsString('id="closeNav"', $html);
        $this->assertStringContainsString('id="cpage"', $html);
        $this->assertStringContainsString('id="logout"', $html);
        $this->assertStringContainsString('href="./?session=demo"', $html);
        $this->assertStringContainsString('href="./?hotspot=logout&amp;session=demo"', $html);

        // Theme dropdown (admin-only language dropdown is absent here).
        $this->assertStringContainsString('class="stheme ses text-right mr-t-10 pd-5"', $html);
        $this->assertStringContainsString('set-theme=dark', $html);
        $this->assertStringNotContainsString('class="slang ses text-right mr-t-10 pd-5"', $html);

        // Session dropdown: current session gets the diamond, "mikhmon" is hidden.
        $this->assertStringContainsString('<option id="AppSession" value="demo">demo-hotspot</option>', $html);
        $this->assertStringContainsString('<option value="demo">demo &#x2666;</option>', $html);
        $this->assertStringContainsString('<option value="office">office</option>', $html);
        $this->assertStringNotContainsString('value="mikhmon"', $html);

        // Timer + idle placeholder.
        $this->assertStringContainsString('id="timer"', $html);
        $this->assertStringContainsString('<span style="display:none;" id="idto">5</span>', $html);

        // Sidenav and the open main container.
        $this->assertStringContainsString('<div id="sidenav" class="sidenav">', $html);
        $this->assertStringContainsString('<h3>Demo Router</h3>', $html);
        $this->assertStringContainsString('href="./?hotspot=users&profile=all&session=demo"', $html);
        $this->assertStringContainsString('href="./?hotspot=active&session=demo"', $html);
        $this->assertStringContainsString('href="./?ppp=secrets&profile=all&session=demo"', $html);
        $this->assertStringContainsString('href="./?report=selling&idbl=', $html);
        $this->assertStringContainsString('id="notify"', $html);
        $this->assertStringContainsString('id="temp"', $html);
        $this->assertStringContainsString('<div id="main">', $html);
        $this->assertStringContainsString('<div id="loading" class="lds-dual-ring"></div>', $html);
        $this->assertStringContainsString('<div class="main-container" style="display:none">', $html);
    }

    public function testActiveClassesAndOpenDropdowns(): void
    {
        $data = $this->data(['hotspot' => 'users', 'url' => '/index.php?hotspot=users&profile=all&session=demo']);
        $html = view('partials.menu', $data)->render();

        $this->assertSame('active', $data['active']['susers']);
        $this->assertSame('active', $data['active']['susersl']);
        $this->assertSame('menu-open', $data['open']['umenu']);
        $this->assertStringContainsString('class="active"> &nbsp;&nbsp;&nbsp;<i class="fa fa-list "></i>', $html);
        $this->assertStringContainsString('class="dropdown-container menu-open"', $html);
        $this->assertStringContainsString('<div class="dropdown-btn active"><i class="fa fa-users"></i>', $html);

        // Page title comes from the legacy language file.
        $this->assertSame(t('_users'), $data['mpage']);
        $this->assertStringContainsString('href="javascript:void(0)">' . t('_users') . '</a>', $html);
    }

    public function testAdminMenuShowsSessionLanguageAndAdminSidenav(): void
    {
        $data = $this->data([
            'id' => 'settings',
            'session' => 'demo',
            'url' => '/admin.php?id=settings&session=demo',
            '_GET' => ['id' => 'settings', 'session' => 'demo'],
        ]);
        $html = view('partials.menu', $data)->render();

        $this->assertTrue($data['is_admin']);
        $this->assertStringContainsString('href="./admin.php?id=logout"', $html);
        $this->assertStringContainsString('class="slang ses text-right mr-t-10 pd-5"', $html);
        $this->assertStringContainsString('setlang=en', $html);
        $this->assertStringContainsString('<option> Bahasa</option>', $html);
        $this->assertStringContainsString('<h3 id="AppSession">demo</h3>', $html);
        $this->assertStringContainsString('href="./admin.php?id=settings&session=demo"', $html);
        $this->assertStringContainsString('href="./admin.php?id=uplogo&session=demo"', $html);
        $this->assertStringContainsString('href="./admin.php?id=editor&template=default&session=demo"', $html);
        $this->assertStringContainsString('id="demo&c=settings"', $html);
        $this->assertStringContainsString('href="./admin.php?id=sessions"', $html);
        $this->assertStringContainsString('href="./admin.php?id=settings&router=new"', $html);
        $this->assertStringContainsString('href="./admin.php?id=about"', $html);
        // Admin branch uses the click handler; public uses the select change handler.
        $this->assertStringContainsString('$(".connect").click(function(){', $html);
        $this->assertStringContainsString('connect(this.id)', $html);
        // No public session <select> in the admin topbar.
        $this->assertStringNotContainsString('class="connect optfa ses text-right mr-t-10 pd-5"', $html);
    }

    public function testNewRouterSettingsModeHidesSessionBlock(): void
    {
        $data = $this->data([
            'id' => 'settings',
            'router' => 'new',
            'session' => '',
            'url' => '/admin.php?id=settings&router=new',
            '_GET' => ['id' => 'settings', 'router' => 'new'],
        ]);
        $this->assertTrue($data['is_admin']);
        $this->assertSame('new', $data['sidenav_mode']);
        $this->assertSame('active', $data['active']['ssesslist']);
        $this->assertSame(t('_admin_settings'), $data['mpage']);

        $html = view('partials.menu', $data)->render();
        $this->assertStringNotContainsString('id="AppSession"', $html);
        $this->assertStringNotContainsString('id="demo&c=settings"', $html);
        $this->assertStringContainsString('href="./admin.php?id=settings&router=new"', $html);
        $this->assertStringContainsString('href="./admin.php?id=about"', $html);
    }

    public function testTemplateEditorNeedsVisibleMainContainer(): void
    {
        $data = $this->data([
            'hotspot' => 'template-editor',
            'url' => '/index.php?hotspot=template-editor&template=default&session=demo',
        ]);
        $html = view('partials.menu', $data)->render();

        $this->assertSame('', $data['main_container_style']);
        $this->assertStringContainsString('<div class="main-container">', $html);
        $this->assertStringNotContainsString('<div class="main-container" style="display:none">', $html);
    }

    public function testIdleTimeoutDisableHidesTimerAnchor(): void
    {
        $data = $this->data(['idleto' => 'disable']);
        $html = view('partials.menu', $data)->render();

        $this->assertSame('display:none;', $data['idle_style']);
        $this->assertStringContainsString('<span style="display:none;" id="idto">disable</span>', $html);
        $this->assertStringContainsString('title="Idle Timeout" style="display:none;"', $html);
    }

    public function testMenuEscapesRouterAndSessionData(): void
    {
        $data = $this->data([
            'identity' => '<script>alert(1)</script>',
            'hotspotname' => '<img src=x onerror=alert(2)>',
            'session' => 'demo" onmouseover="alert(3)',
            'url' => '/index.php?session=demo',
        ]);
        $html = view('partials.menu', $data)->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<img src=x onerror=alert(2)>', $html);
        $this->assertStringNotContainsString('onmouseover="alert(3)"', $html);
        $this->assertStringContainsString('&quot; onmouseover=&quot;', $html);
    }

    public function testInfoHtmlIsAppendedRawInsideMenuWrapper(): void
    {
        // bootstrap/legacy/info.php is a user file; the builder captures it as app HTML.
        $data = $this->data();
        $data['info_html'] = '<div id="mm-info-marker">custom info</div>';
        $html = view('partials.menu', $data)->render();

        $this->assertStringContainsString('<div id="mm-info-marker">custom info</div>', $html);
        // ...and it is placed after the notify/temp placeholders, before #main.
        $this->assertLessThan(
            strpos($html, '<div id="main">'),
            strpos($html, 'id="mm-info-marker"'),
        );
    }

    public function testBuilderContractAndGetFallback(): void
    {
        // No `id`/`router` keys: the builder falls back to $_GET like the legacy file.
        $data = $this->data([
            'id' => null,
            'router' => null,
            'url' => '/admin.php?id=settings&router=new',
            '_GET' => ['id' => 'settings', 'router' => 'new'],
        ]);

        $this->assertTrue($data['is_admin']);
        $this->assertSame('new', $data['sidenav_mode']);
        foreach (['is_admin', 'session', 'identity', 'hotspotname', 'url', 'idleto', 'idle_style',
            'mpage', 'active', 'open', 'themes', 'languages', 'sessions', 'idbl', 'brand_href',
            'logout_url', 'sidenav_mode', 'main_container_style', 'btn_menu_active', 't',
            'info_html'] as $key) {
            $this->assertArrayHasKey($key, $data);
        }
        $this->assertCount(5, $data['themes']);
        $this->assertSame(['dark', 'light', 'blue', 'green', 'pink'], array_column($data['themes'], 'value'));
        $codes = array_column($data['languages'], 'code');
        $this->assertContains('en', $codes);
        $this->assertContains('id', $codes);
        $this->assertNotContains('isocodelang', $codes);
        $this->assertSame('', $data['open']['pppmenu']);
        $this->assertArrayHasKey('susers', $data['active']);
        $this->assertArrayHasKey('pppmenu', $data['open']);
    }
}
