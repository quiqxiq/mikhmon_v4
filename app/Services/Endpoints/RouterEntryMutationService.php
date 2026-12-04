<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

/**
 * Remove/enable/disable mutations for the hotspot host/cookie/active tables,
 * PPP active sessions, system schedulers and the selling report scripts.
 *
 * Legacy entry points: removecookie.php, removehost.php, removeuseractive.php,
 * removepactive.php, pscheduler.php, removereport.php.
 */
final class RouterEntryMutationService
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function removeCookie(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $uid = EndpointContext::param($ctx, 'removecookie', 'remove-cookie');

        LegacyRouterApi::rows($api, '/ip/hotspot/cookie/remove', ['.id' => $uid]);

        return MutationRedirect::to('./?hotspot=cookies&session=' . $session);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function removeHost(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $uid = EndpointContext::param($ctx, 'removehost', 'remove-host');

        LegacyRouterApi::rows($api, '/ip/hotspot/host/remove', ['.id' => $uid]);

        return MutationRedirect::to('./?hotspot=hosts&session=' . $session);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function removeUserActive(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $uid = EndpointContext::param($ctx, 'removeuseractive', 'remove-user-active');

        $active = LegacyRouterApi::first($api, '/ip/hotspot/active/print', ['?.id' => $uid]);
        $user = LegacyRouterApi::value($active, 'user');
        $cookie = LegacyRouterApi::first($api, '/ip/hotspot/cookie/print', ['?user' => $user]);
        LegacyRouterApi::rows($api, '/ip/hotspot/cookie/remove', [
            '.id' => LegacyRouterApi::value($cookie, '.id'),
        ]);
        LegacyRouterApi::rows($api, '/ip/hotspot/active/remove', ['.id' => $uid]);

        return MutationRedirect::to('./?hotspot=active&session=' . $session);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function removePppActive(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $uid = EndpointContext::param($ctx, 'removepactive', 'remove-pactive');

        LegacyRouterApi::rows($api, '/ppp/active/remove', ['.id' => $uid]);

        return MutationRedirect::to('./?ppp=active&session=' . $session);
    }

    /**
     * Remove/enable/disable a /system/scheduler entry (pscheduler.php).
     *
     * @param array<string,mixed> $ctx
     */
    public function scheduler(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $remove = EndpointContext::param($ctx, 'removesch', 'remove-scheduler');
        $enable = EndpointContext::param($ctx, 'enablesch', 'enable-scheduler');
        $disable = EndpointContext::param($ctx, 'disablesch', 'disable-scheduler');

        if ($remove !== '') {
            LegacyRouterApi::rows($api, '/system/scheduler/remove', ['.id' => $remove]);
        } elseif ($enable !== '') {
            LegacyRouterApi::rows($api, '/system/scheduler/set', [
                '.id' => $enable,
                'disabled' => 'no',
            ]);
        } elseif ($disable !== '') {
            LegacyRouterApi::rows($api, '/system/scheduler/set', [
                '.id' => $disable,
                'disabled' => 'yes',
            ]);
        } else {
            return '';
        }

        return MutationRedirect::to('./?system=scheduler&session=' . $session);
    }

    /**
     * Delete selected /system/script sales records (removereport.php).
     *
     * @param array<string,mixed> $ctx
     */
    public function removeReport(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $remove = EndpointContext::param($ctx, 'removereport', 'remove-report');

        if ($remove !== '') {
            foreach (explode('~', $remove) as $uid) {
                LegacyRouterApi::rows($api, '/system/script/remove', ['.id' => $uid]);
            }
            $_SESSION[$session . 'idhr'] = '';
        }

        $report = EndpointContext::sessionValue($ctx, 'report');

        return MutationRedirect::to('./?report=selling' . $report . '&session=' . $session);
    }
}
