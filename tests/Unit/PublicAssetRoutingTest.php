<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The root .htaccess fallback must serve public/ assets when the application
 * lives in a subfolder of the domain document root (i.e. not at the docroot).
 */
final class PublicAssetRoutingTest extends TestCase
{
    public function testRootHtaccessServesPublicAssetsFromSubdirectories(): void
    {
        $root = dirname(__DIR__, 2);
        $htaccess = (string)file_get_contents($root . '/.htaccess');

        $this->assertStringNotContainsString('%{DOCUMENT_ROOT}/public%{REQUEST_URI}', $htaccess);
        $this->assertStringContainsString('RewriteCond %{REQUEST_URI} !/public/', $htaccess);
        $this->assertStringContainsString('RewriteCond %{REQUEST_FILENAME} !-f', $htaccess);
        $this->assertStringContainsString('RewriteCond %{REQUEST_FILENAME} !-d', $htaccess);
        $this->assertStringContainsString('RewriteRule ^(.*)$ public/$1 [L]', $htaccess);
    }
}
