<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';

final class WebhookConfigTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('MIKHMON_PUBLIC_URL');
    }

    public function testUrlComesFromEnvironmentAndIncludesSession(): void
    {
        putenv('MIKHMON_PUBLIC_URL=https://mikhmon.example.com/');
        $this->assertSame('https://mikhmon.example.com', \mikhmon_webhook_public_url());
        $this->assertSame(
            'https://mikhmon.example.com/process/sales_webhook.php?session=router%201',
            \mikhmon_webhook_url('router 1'),
        );
    }

    public function testDotenvStyleEnvFallbackIsRead(): void
    {
        putenv('MIKHMON_PUBLIC_URL');
        $_ENV['MIKHMON_PUBLIC_URL'] = 'https://mikhmon.ghaib.net';
        $_SERVER['MIKHMON_PUBLIC_URL'] = 'https://mikhmon.ghaib.net';
        try {
            $this->assertSame('https://mikhmon.ghaib.net', \mikhmon_webhook_public_url());
        } finally {
            unset($_ENV['MIKHMON_PUBLIC_URL'], $_SERVER['MIKHMON_PUBLIC_URL']);
        }
    }

    public function testInvalidOrMissingPublicUrlProducesNoWebhookUrl(): void
    {
        putenv('MIKHMON_PUBLIC_URL=not-a-url');
        $this->assertSame('', \mikhmon_webhook_public_url());
        $this->assertSame('', \mikhmon_webhook_url('router1'));
    }

    public function testWebhookSnippetAddsNoCertCheckOnlyForHttps(): void
    {
        $db = \mikhmon_database();
        $db->execute("INSERT OR IGNORE INTO mikhmon_sessions (name, ip_host, port_host, user_host, pass_host, webhook_token) VALUES ('wh-test', '127.0.0.1', 8728, 'admin', '', 'tok123')");
        try {
            putenv('MIKHMON_PUBLIC_URL=https://mikhmon.example.com');
            $httpsSnippet = \mikhmon_webhook_snippet('wh-test');
            $this->assertStringContainsString('check-certificate=no', $httpsSnippet);

            putenv('MIKHMON_PUBLIC_URL=http://192.168.122.1:8291');
            $httpSnippet = \mikhmon_webhook_snippet('wh-test');
            $this->assertStringNotContainsString('check-certificate=no', $httpSnippet);
            // The endpoint reads X-Mikhmon-Token; the generated on-login must
            // use exactly that header (X-App-Token was a mismatch).
            $this->assertStringContainsString('X-Mikhmon-Token: $mmwhtoken', $httpSnippet);
            $this->assertStringNotContainsString('X-App-Token', $httpSnippet);
        } finally {
            $db->execute("DELETE FROM mikhmon_sessions WHERE name = 'wh-test'");
        }
    }

    public function testRegisteredSessionWebhookUsesStableIdAcrossRename(): void
    {
        $db = \mikhmon_database();
        (new \App\Database\Migrator($db))->migrateIfNeeded();
        \mikhmon_session_upsert([
            'name' => 'wh-id-orig',
            'ip_host' => '127.0.0.1',
            'port_host' => 8728,
            'user_host' => 'admin',
            'pass_host' => '',
            'webhook_token' => 'tok-stable',
        ]);
        try {
            $row = \mikhmon_session_get('wh-id-orig');
            $this->assertIsArray($row);
            $sid = (int)($row['id'] ?? 0);
            $this->assertGreaterThan(0, $sid);

            putenv('MIKHMON_PUBLIC_URL=https://mikhmon.example.com');
            $urlBefore = \mikhmon_webhook_url('wh-id-orig');
            $this->assertSame('https://mikhmon.example.com/process/sales_webhook.php?sid=' . $sid, $urlBefore);

            // Rename via mikhmon_session_upsert with explicit id keeps id and webhook_token intact.
            \mikhmon_session_upsert([
                'id' => $sid,
                'name' => 'wh-id-renamed',
                'ip_host' => '127.0.0.1',
                'port_host' => 8728,
                'user_host' => 'admin',
                'pass_host' => '',
            ]);
            $renamed = \mikhmon_session_get_by_id($sid);
            $this->assertIsArray($renamed);
            $this->assertSame('wh-id-renamed', $renamed['name']);
            $this->assertSame('tok-stable', $renamed['webhook_token']);
            $this->assertSame($urlBefore, \mikhmon_webhook_url('wh-id-renamed'));
        } finally {
            $db->execute("DELETE FROM mikhmon_sessions WHERE name IN ('wh-id-orig', 'wh-id-renamed')");
        }
    }
}
