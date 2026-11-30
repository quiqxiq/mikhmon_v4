<?php
declare(strict_types=1);
namespace Mikhmon\Tests;

use Mikhmon\Support\PppStatus;
use PHPUnit\Framework\TestCase;

final class PppStatusTest extends TestCase
{
    public function testDiffNonActiveComparesActiveAndSecretNames(): void
    {
        $secrets = array(
            array('.id' => '*1', 'name' => 'userA', 'profile' => '10M', 'disabled' => 'false'),
            array('.id' => '*2', 'name' => 'userB', 'profile' => '10M', 'disabled' => 'false'),
            array('.id' => '*3', 'name' => 'userC', 'profile' => '20M', 'disabled' => 'true'),
        );
        $active = array(
            array('.id' => '*A1', 'name' => 'userA'),
            array('.id' => '*A2', 'name' => 'userA'),
        );

        $diff = PppStatus::diffNonActive($secrets, $active);
        $this->assertSame(2, $diff['active_count']);
        $this->assertSame(3, $diff['secret_count']);
        $this->assertSame(2, $diff['nonactive_count']);
        $names = array_column($diff['nonactive_rows'], 'name');
        $this->assertSame(array('userB', 'userC'), $names);
    }

    public function testFilterNonActiveByProfileAndStatus(): void
    {
        $rows = array(
            array('name' => 'u1', 'profile' => '10M', 'disabled' => 'false'),
            array('name' => 'u2', 'profile' => '10M', 'disabled' => 'true'),
            array('name' => 'u3', 'profile' => '20M', 'disabled' => 'false'),
        );

        $only10M = PppStatus::filterNonActive($rows, '10M', 'all');
        $this->assertSame(array('u1', 'u2'), array_column($only10M, 'name'));

        $onlyDisabled = PppStatus::filterNonActive($rows, 'all', 'disabled');
        $this->assertSame(array('u2'), array_column($onlyDisabled, 'name'));

        $onlyEnabled10M = PppStatus::filterNonActive($rows, '10M', 'enabled');
        $this->assertSame(array('u1'), array_column($onlyEnabled10M, 'name'));
    }
}
