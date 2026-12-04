<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

/**
 * Remove/enable/disable a hotspot IP binding and the side records the legacy
 * page cleaned up together with it (process/pipbinding.php).
 *
 * Removing an entry also deletes the simple queue and expiry scheduler named
 * after the MAC binding plus the ARP entry and DHCP lease for the address.
 */
final class IpBindingMutationService
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function mutate(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $remove = EndpointContext::param($ctx, 'removeipbinding', 'remove-ip-binding');
        $enable = EndpointContext::param($ctx, 'enableipbinding', 'enable-ip-binding');
        $disable = EndpointContext::param($ctx, 'disableipbinding', 'disable-ip-binding');

        if ($remove !== '') {
            $mac = EndpointContext::param($ctx, 'macbinding', 'mac');
            $ip = EndpointContext::param($ctx, 'ipbinding', 'addr');

            LegacyRouterApi::rows($api, '/ip/hotspot/ip-binding/remove', ['.id' => $remove]);

            $queue = LegacyRouterApi::first($api, '/queue/simple/print', ['?name' => $mac]);
            LegacyRouterApi::rows($api, '/queue/simple/remove', [
                '.id' => LegacyRouterApi::value($queue, '.id'),
            ]);

            $scheduler = LegacyRouterApi::first($api, '/system/scheduler/print', ['?name' => $mac]);
            LegacyRouterApi::rows($api, '/system/scheduler/remove', [
                '.id' => LegacyRouterApi::value($scheduler, '.id'),
            ]);

            $arp = LegacyRouterApi::first($api, '/ip/arp/print', ['?address' => $ip]);
            LegacyRouterApi::rows($api, '/ip/arp/remove', [
                '.id' => LegacyRouterApi::value($arp, '.id'),
            ]);

            $lease = LegacyRouterApi::first($api, '/ip/dhcp-server/lease/print', ['?address' => $ip]);
            LegacyRouterApi::rows($api, '/ip/dhcp-server/lease/remove', [
                '.id' => LegacyRouterApi::value($lease, '.id'),
            ]);

            return MutationRedirect::to('./?hotspot=ipbinding&session=' . $session);
        }

        if ($enable !== '') {
            LegacyRouterApi::rows($api, '/ip/hotspot/ip-binding/set', [
                '.id' => $enable,
                'disabled' => 'no',
            ]);

            return MutationRedirect::to('./?hotspot=ipbinding&session=' . $session);
        }

        if ($disable !== '') {
            LegacyRouterApi::rows($api, '/ip/hotspot/ip-binding/set', [
                '.id' => $disable,
                'disabled' => 'yes',
            ]);

            return MutationRedirect::to('./?hotspot=ipbinding&session=' . $session);
        }

        return '';
    }
}
