<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\Config;
use App\Support\Translator;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/bootstrap/app.php';

/**
 * Verifies the standalone Blade integration: escaping, components, translator
 * bridge and compiled-template caching.
 */
final class BladeViewTest extends TestCase
{
    public function testAboutViewEscapesUntrustedData(): void
    {
        $html = view('pages.about', [
            'version' => '<script>alert(1)</script>',
            'branch' => 'main',
            'updated' => 'now',
            'developer' => 'GHAIB.NET',
            'edition' => 'GHAIB.NET',
        ])->render();

        $this->assertStringContainsString('About MIKHMON', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }

    public function testLoginViewRendersFormAndServerError(): void
    {
        $html = view('pages.login', [
            'pleaseLogin' => 'Please login',
            'errorHtml' => '<div class="bg-danger">Invalid username or password.</div>',
        ])->render();

        $this->assertStringContainsString('name="user"', $html);
        $this->assertStringContainsString('name="pass"', $html);
        $this->assertStringContainsString('<div class="bg-danger">Invalid username or password.</div>', $html);
        $this->assertStringNotContainsString('</html>', $html);
    }

    public function testTranslatorLoadsLegacyLanguageFile(): void
    {
        $this->assertNotSame('', t('_please_login', ''));
        $this->assertNotSame('', t('please_login', ''));
        $this->assertTrue(Translator::has('_dashboard'));
        $this->assertArrayHasKey('_save', Translator::all());
    }

    public function testBladeCompilesViewsIntoStorage(): void
    {
        view('pages.login', ['pleaseLogin' => 'x', 'errorHtml' => ''])->render();
        $compiled = glob(Config::viewsDir() . '/*.php') ?: [];
        $this->assertNotEmpty($compiled);
    }
}
