<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Verifies the Blade shell used by index.php/admin.php.
 */
final class LayoutTest extends TestCase
{
    public function testLayoutWrapsContentAndScripts(): void
    {
        $html = view('layouts.app', [
            'theme' => 'dark',
            'themecolor' => '#3a4149',
            'hotspotname' => 'demo-router',
            'content' => '<div id="page-content">page</div>',
            'scripts' => '<script>var mmTest = 1;</script>',
        ])->render();

        $this->assertStringContainsString('<!DOCTYPE html>', $html);
        $this->assertStringContainsString('mm-theme-dark', $html);
        $this->assertStringContainsString('content="#3a4149"', $html);
        $this->assertStringContainsString('<div id="page-content">page</div>', $html);
        $this->assertStringContainsString('<script>var mmTest = 1;</script>', $html);
        $this->assertStringContainsString('MIKHMON demo-router', $html);
        $this->assertStringEndsWith("</html>\n", $html);
    }

    public function testLayoutEscapesRouterName(): void
    {
        $html = view('layouts.app', [
            'theme' => 'light',
            'themecolor' => '#fff',
            'hotspotname' => '<script>alert(1)</script>',
            'content' => '',
            'scripts' => '',
        ])->render();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testRouterOfflinePartialIncludesSettingsLink(): void
    {
        $html = view('partials.router-offline', ['session' => 'demo router'])->render();

        $this->assertStringContainsString('MikroTik tidak terhubung', $html);
        $this->assertStringContainsString('session=demo+router', $html);
    }
}
