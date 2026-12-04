<?php

declare(strict_types=1);

namespace Mikhmon\Tests;

use Mikhmon\Support\PppStatus;
use PHPUnit\Framework\TestCase;

final class PppStatusTest extends TestCase
{
    public function testDiffNonActiveComparesActiveAndSecretNames(): void
    {
        $secrets = [
            ['.id' => '*1', 'name' => 'userA', 'profile' => '10M', 'disabled' => 'false'],
            ['.id' => '*2', 'name' => 'userB', 'profile' => '10M', 'disabled' => 'false'],
            ['.id' => '*3', 'name' => 'userC', 'profile' => '20M', 'disabled' => 'true'],
        ];
        $active = [
            ['.id' => '*A1', 'name' => 'userA'],
            ['.id' => '*A2', 'name' => 'userA'],
        ];

        $diff = PppStatus::diffNonActive($secrets, $active);
        $this->assertSame(2, $diff['active_count']);
        $this->assertSame(3, $diff['secret_count']);
        $this->assertSame(2, $diff['nonactive_count']);
        $names = array_column($diff['nonactive_rows'], 'name');
        $this->assertSame(['userB', 'userC'], $names);
    }

    public function testFilterNonActiveByProfileAndStatus(): void
    {
        $rows = [
            ['name' => 'u1', 'profile' => '10M', 'disabled' => 'false'],
            ['name' => 'u2', 'profile' => '10M', 'disabled' => 'true'],
            ['name' => 'u3', 'profile' => '20M', 'disabled' => 'false'],
        ];

        $only10M = PppStatus::filterNonActive($rows, '10M', 'all');
        $this->assertSame(['u1', 'u2'], array_column($only10M, 'name'));

        $onlyDisabled = PppStatus::filterNonActive($rows, 'all', 'disabled');
        $this->assertSame(['u2'], array_column($onlyDisabled, 'name'));

        $onlyEnabled10M = PppStatus::filterNonActive($rows, '10M', 'enabled');
        $this->assertSame(['u1'], array_column($onlyEnabled10M, 'name'));
    }
}
