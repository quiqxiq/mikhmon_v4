<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../bootstrap/legacy/mikhmon_scripts.php';

final class OnloginCompactTest extends TestCase
{
    public function testCompactRos6OnloginContainsServerWebhookAndFallback(): void
    {
        $onlogin = \mikhmon_v3_compact_onlogin(
            1000,
            '1d',
            'mikhmon-test6',
            ':local mmwhurl "http://example.test/hook"; :local mmwhtoken "token"; ',
            '',
            'remove',
        );
        $this->assertStringContainsString('#MMSRV1#', $onlogin);
        $this->assertStringContainsString('mmwhurl', $onlogin);
        $this->assertStringContainsString('/system script add', $onlogin);
        $this->assertStringContainsString('/ip hotspot user find where name="$user"', $onlogin);
        $this->assertStringContainsString('/ip hotspot active find where user="$user"', $onlogin);
        $this->assertStringContainsString('where interface="$si"', $onlogin);
        $this->assertStringNotContainsString('where interface=$interface', $onlogin);
        $this->assertLessThan(
            strpos($onlogin, '/ip hotspot active find'),
            strpos($onlogin, '/ip hotspot user find'),
        );
        $this->assertStringContainsString(':local mc $"mac-address"', $onlogin);
        $this->assertStringContainsString('-|-$mc-|-', $onlogin);
        $this->assertStringContainsString('-|-$c|#MMSRV1#|$sv', $onlogin);
        $this->assertStringContainsString('$sv = "all"', $onlogin);
        $this->assertStringContainsString('start-date=$dt', $onlogin);
        $this->assertStringContainsString(':if ($uc = "vc" or $uc = "up" or $c = "")', $onlogin);
        // RouterOS v6 scripting fixes: :pick (not the invalid :pic) and the
        // textual and/or operators (&&/|| are not accepted by older v6).
        $this->assertStringContainsString(':local uc [:pick $c 0 2];', $onlogin);
        $this->assertStringNotContainsString(':pic ', $onlogin);
        $this->assertStringNotContainsString('&&', $onlogin);
        $this->assertStringNotContainsString('||', $onlogin);
        $this->assertLessThan(1800, strlen($onlogin));
    }

    public function testCompactRos6NonRecordModeSkipsScriptAndWebhook(): void
    {
        $onlogin = \mikhmon_v3_compact_onlogin(
            1000,
            '1d',
            'mikhmon-rem6',
            ':local mmwhurl "http://example.test/hook"; ',
            '',
            'remove',
            'rem',
        );
        $this->assertStringContainsString(':put (",rem,1000,1d,,,Disable,")', $onlogin);
        $this->assertStringNotContainsString('/system script add', $onlogin);
        $this->assertStringNotContainsString('mmwhurl', $onlogin);
        $this->assertStringContainsString('/system scheduler add', $onlogin);
    }

    public function testRos7OnloginUsesDefinedDateVariableForScheduler(): void
    {
        $onlogin = \mikhmon_v3_onlogin_script(
            'remc',
            '2000',
            '12h',
            '2000',
            'Disable',
            'remove',
            '; :local sname "x"; /system script add name=$sname;',
            '',
        );
        $this->assertStringContainsString('start-date=$date', $onlogin);
        $this->assertStringNotContainsString('start-date=$dt', $onlogin);
    }
}
