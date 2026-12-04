<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../tools/url-contract.php';

/**
 * Guards the legacy URL contract documented in tests/fixtures/url-contract.php.
 *
 * Every page/query-parameter combination and every direct AJAX/webhook endpoint
 * must keep working while the application is migrated to controllers.
 */
final class UrlContractTest extends TestCase
{
    /** @var array<string,mixed> */
    private array $contract = [];

    protected function setUp(): void
    {
        $contract = require __DIR__ . '/../fixtures/url-contract.php';
        $this->assertIsArray($contract);
        $this->contract = $contract;
    }

    public function testContractCoversLegacyEntryScripts(): void
    {
        $this->assertSame(
            ['index' => 'index.php', 'admin' => 'admin.php'],
            $this->contract['entry_scripts'],
        );
    }

    public function testContractHasPagesAndEndpoints(): void
    {
        $this->assertNotEmpty($this->contract['pages']);
        $this->assertNotEmpty($this->contract['endpoints']);
    }

    public function testContractEntriesAreUnique(): void
    {
        $seen = [];
        foreach ($this->contract['pages'] as $page) {
            $key = $page['script'] . '|' . $page['param'] . '|' . (string)($page['value'] ?? '');
            $this->assertArrayNotHasKey($key, $seen, 'duplicate URL contract entry: ' . $key);
            $seen[$key] = true;
        }
    }

    public function testLegacyUrlsStillResolve(): void
    {
        $errors = mikhmon_url_contract_errors(dirname(__DIR__, 2));
        $this->assertSame(
            [],
            $errors,
            "Legacy URL contract is broken:\n - " . implode("\n - ", $errors),
        );
    }
}
