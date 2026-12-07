<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Router\OnloginUpgrader;
use PHPUnit\Framework\TestCase;

final class OnloginUpgraderTest extends TestCase
{
    public function testUpgradesLegacyInlineRecord(): void
    {
        $old = ':local mac $"mac-address"; /system script add name="$date-|-$time-|-$user-|-1000-|-$address-|-$mac-|-1d-|-p-|-$comment" source="$date" comment="mikhmon"';
        $new = OnloginUpgrader::upgradeScript($old);
        $this->assertNotNull($new);
        $this->assertStringContainsString('|#MMSRV1#|$mmsrv', $new);
        $this->assertStringContainsString('/ip hotspot user find where name="$user"', $new);
        $this->assertStringContainsString('/ip hotspot active find where user="$user"', $new);
        $this->assertStringContainsString('where interface="$mmif"', $new);
        $this->assertStringNotContainsString('where interface=$interface', $new);
        $this->assertStringContainsString('$mmus != "all"', $new);
        $this->assertLessThan(
            strpos($new, '/ip hotspot active find'),
            strpos($new, '/ip hotspot user find'),
        );
        $this->assertStringContainsString('/system script add name="$date-|-$time-', $new);
    }

    public function testUpgradesLegacyInlineRecordWithOwnerAndUnquotedComment(): void
    {
        $old = ':local mac $"mac-address"; /system script add name="$date-|-$time-|-$user-|-1000-|-$address-|-$mac-|-1d-|-p-|-$comment" owner="$month$year" source="$date" comment=mikhmon';
        $new = OnloginUpgrader::upgradeScript($old);
        $this->assertNotNull($new);
        $this->assertStringContainsString('|#MMSRV1#|$mmsrv"', $new);
        $this->assertStringContainsString('owner="$month$year"', $new);
    }

    public function testUpgradesSnameRecord(): void
    {
        $old = ':local sname "$legacy-|-$time-|-$user-|-1000-|-$address-|-$mac-|-1d-|-p-|-$comment"; /system script add name=$sname comment=mikhmon';
        $new = OnloginUpgrader::upgradeScript($old);
        $this->assertNotNull($new);
        $this->assertStringContainsString(':local mmsrv', $new);
        $this->assertStringContainsString('|#MMSRV1#|$mmsrv";', $new);
    }

    public function testAlreadyUpgradedAndCustomScriptsAreSkipped(): void
    {
        $this->assertNull(OnloginUpgrader::upgradeScript(':local sname "x|#MMSRV1#|$mmsrv";'));
        $this->assertNull(OnloginUpgrader::upgradeScript(':put "custom";'));
    }

    public function testRepairsCompactInterfaceOnlyServerLookup(): void
    {
        $old = ':local sv ""; :foreach h in=[/ip hotspot find where interface=$interface] do={:set sv ([/ip hotspot get $h name] . "")}; '
            . ':local sname "$date-|-$time-|-$user-|-$price-|-$address-|-$mac-|-$validity-|-$profile-|-$comment|#MMSRV1#|$sv"; /system script add name=$sname comment=mikhmon';
        $new = OnloginUpgrader::upgradeScript($old);

        $this->assertNotNull($new);
        $this->assertStringNotContainsString('where interface=$interface', $new);
        $this->assertStringContainsString('/ip hotspot user find where name="$user"', $new);
        $this->assertStringContainsString('/ip hotspot active find where user="$user"', $new);
        $this->assertStringContainsString('where interface="$mmif"', $new);
        $this->assertStringContainsString('|#MMSRV1#|$sv', $new);
        $this->assertStringNotContainsString(':set $', $new);
    }
}
