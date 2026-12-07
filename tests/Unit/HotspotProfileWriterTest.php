<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Hotspot\HotspotProfileWriter;
use PHPUnit\Framework\TestCase;
use RouterosAPI;

require_once __DIR__ . '/../../bootstrap/app.php';

/**
 * Profile writer: universal on-login generation and RouterOS trap handling.
 */
final class HotspotProfileWriterTest extends TestCase
{
    protected function tearDown(): void
    {
        if (function_exists('mikhmon_session_delete')) {
            \mikhmon_session_delete('__unit_writer__');
        }
        parent::tearDown();
    }

    /**
     * @param array<int,array<int,string>> $calls
     */
    private function fakeApi(array &$calls, ?array $profileAddTrap = null): RouterosAPI
    {
        $api = new class ($calls, $profileAddTrap) extends RouterosAPI {
            /** @var array<int,array<int,string>> */
            private $calls;
            /** @var array<string,mixed>|null */
            private $trap;

            public function __construct(array &$calls, ?array $trap)
            {
                $this->calls = &$calls;
                $this->trap = $trap;
                $this->connected = true;
            }

            public function comm($command, $parameters = [], $callback = null)
            {
                $this->calls[] = [(string)$command, is_array($parameters) ? $parameters : []];
                if ((string)$command === '/ip/hotspot/user/profile/add' && $this->trap !== null) {
                    return $this->trap;
                }
                if ((string)$command === '/ip/hotspot/user/profile/print') {
                    return [['.id' => '*1']];
                }
                return [];
            }
        };

        return $api;
    }

    private function post(): array
    {
        return [
            'name' => 'Unit Test Profile',
            'sharedusers' => '1',
            'ratelimit' => '',
            'expmode' => 'remc',
            'validity' => '1d',
            'ppool' => '',
            'parent' => '',
            'lockunlock' => 'Disable',
            'price' => '1000',
            'sprice' => '1500',
        ];
    }

    public function testCreateStoresUniversalOnLoginAndOmitsEmptyOptionalFields(): void
    {
        $calls = [];
        $writer = new HotspotProfileWriter();
        $result = $writer->create($this->fakeApi($calls), '__unit_writer__', $this->post());

        $this->assertSame('', $result['error']);
        $profileAdd = null;
        $schedulerAdd = null;
        foreach ($calls as [$command, $params]) {
            if ($command === '/ip/hotspot/user/profile/add') {
                $profileAdd = $params;
            }
            if ($command === '/system/scheduler/add') {
                $schedulerAdd = $params;
            }
        }
        $this->assertIsArray($profileAdd);
        $this->assertArrayNotHasKey('address-pool', $profileAdd);
        $this->assertArrayNotHasKey('rate-limit', $profileAdd);
        $this->assertArrayNotHasKey('parent-queue', $profileAdd);
        $onLogin = (string)($profileAdd['on-login'] ?? '');
        $this->assertStringContainsString('#MMSRV1#', $onLogin);
        $this->assertStringContainsString('/ip hotspot user find where name="$user"', $onLogin);
        $this->assertStringContainsString('/ip hotspot active find where user="$user"', $onLogin);
        $this->assertStringContainsString('where interface="$mmif"', $onLogin);
        $this->assertStringContainsString('/system scheduler add', $onLogin);
        $this->assertStringNotContainsString('/system/scheduler', $onLogin);
        $this->assertStringNotContainsString(':pic ', $onLogin);
        $this->assertStringNotContainsString('&&', $onLogin);
        $this->assertStringNotContainsString('||', $onLogin);
        $this->assertStringContainsString(':pick $c 0 2', $onLogin);
        $this->assertIsArray($schedulerAdd);
        $this->assertSame('Unit-Test-Profile', $schedulerAdd['name'] ?? '');
    }

    public function testCreateReportsRouterOsTrapInsteadOfSilentlySucceeding(): void
    {
        $calls = [];
        $api = $this->fakeApi($calls, ['!trap' => [['message' => 'ambiguous value of address-pool']]]);
        $writer = new HotspotProfileWriter();

        $result = $writer->create($api, '__unit_writer__', $this->post());

        $this->assertStringContainsString('ambiguous value of address-pool', $result['error']);
    }
}
