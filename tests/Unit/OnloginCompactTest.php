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
        // The universal generator resolves these from the on-login context:
        // $comment/$server/$profile are empty on ROS 7.22/7.24, so the comment
        // is looked up from the user row and the server from $interface.
        $this->assertStringContainsString(':local c [/ip hotspot user get [find where name=$user] comment]', $onlogin);
        $this->assertStringContainsString('/ip hotspot user find where name="$user"', $onlogin);
        $this->assertStringContainsString('/ip hotspot active find where user="$user"', $onlogin);
        $this->assertStringContainsString('where interface="$mmif"', $onlogin);
        $this->assertStringContainsString(':local sv ""', $onlogin);
        $this->assertStringContainsString(':local mac $"mac-address"', $onlogin);
        $this->assertStringContainsString('-|-$c|#MMSRV1#|$sv', $onlogin);
        $this->assertStringContainsString(':local mmhs ([/ip hotspot get $mmh name] . "")', $onlogin);
        $this->assertStringContainsString(':set sv $mmhs', $onlogin);
        $this->assertStringContainsString('start-date=$dt', $onlogin);
        // Regression: user comment must carry the real scheduler next-run, not
        // the login time; legacy expiry monitors parse date-like comments.
        $this->assertStringContainsString(':local ex [/system scheduler get [find where name=$user] next-run];', $onlogin);
        $this->assertStringContainsString('/ip hotspot user set comment=$ex [find where name=$user];', $onlogin);
        $this->assertStringNotContainsString('comment="$dt $tm"', $onlogin);
        $this->assertStringContainsString(':if ([:pick $c 0 2] = "vc"', $onlogin);
        // RouterOS scripting compatibility: :pick (never :pic) and the textual
        // and/or operators (older v6 rejects &&/||); command paths use spaces.
        $this->assertStringContainsString(':pick $c 0 2', $onlogin);
        $this->assertStringNotContainsString(':pic ', $onlogin);
        $this->assertStringNotContainsString('&&', $onlogin);
        $this->assertStringNotContainsString('||', $onlogin);
        $this->assertStringNotContainsString('/system/scheduler', $onlogin);
        $this->assertLessThan(1900, strlen($onlogin));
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

    public function testUniversalOnloginNotificationModeUsesLimitUptime(): void
    {
        $onlogin = \mikhmon_v3_compact_onlogin(
            1000,
            '1d',
            'mikhmon-ntf6',
            '',
            '',
            'set limit-uptime=1s',
            'ntf',
        );
        $this->assertStringContainsString('/ip hotspot user set [find name=" . $user . "] limit-uptime=1s', $onlogin);
        $this->assertStringNotContainsString('/system script add', $onlogin);
    }

    public function testCompactOnloginCommentIsExpiryNotLoginTimestamp(): void
    {
        $onlogin = \mikhmon_v3_compact_onlogin(
            1000,
            '30d',
            'mikhmon-monthly',
            '',
            '',
            'remove',
        );
        $this->assertStringContainsString(':local ex [/system scheduler get [find where name=$user] next-run];', $onlogin);
        $this->assertStringContainsString('/ip hotspot user set comment=$ex [find where name=$user];', $onlogin);
        $this->assertStringNotContainsString('/ip hotspot user set comment="$dt $tm"', $onlogin);
    }

    public function testCompactServerLookupUsesUserAndActiveBeforeInterface(): void
    {
        $onlogin = \mikhmon_v3_compact_onlogin(1000, '1d', 'p', '', '', 'remove');

        $this->assertLessThan(
            strpos($onlogin, '/ip hotspot active find where user="$user"'),
            strpos($onlogin, '/ip hotspot user find where name="$user"'),
        );
        $this->assertLessThan(
            strpos($onlogin, '/ip hotspot find where interface="$mmif"'),
            strpos($onlogin, '/ip hotspot active find where user="$user"'),
        );
        $this->assertStringContainsString('|#MMSRV1#|$sv', $onlogin);
        $this->assertStringNotContainsString(':set $', $onlogin);
        $this->assertStringNotContainsString(':local $', $onlogin);
    }
}
