<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

use RouterosAPI;

/**
 * Hotspot user mutations behind the legacy process/ pages: remove (single and
 * bulk), remove by comment, remove expired, reset, enable and disable.
 *
 * Every legacy script removed the matching /system/script and
 * /system/scheduler entries together with the user; the same calls are kept
 * here (best effort, like the legacy error_reporting(0) pages).
 */
final class HotspotUserMutationService
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function remove(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $batch = EndpointContext::param($ctx, 'removehotspotusers', 'remove-hotspot-users');
        $single = EndpointContext::param($ctx, 'removehotspotuser', 'remove-hotspot-user');

        if ($batch !== '') {
            foreach (explode('~', $batch) as $uid) {
                $this->removeOne($api, $uid);
            }
        } else {
            $this->removeOne($api, $single);
        }

        return MutationRedirect::hotspotUsers($ctx, $session);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function removeByComment(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $comment = EndpointContext::param($ctx, 'removehotspotuserbycomment', 'remove-hotspot-user-by-comment');

        $users = LegacyRouterApi::rows($api, '/ip/hotspot/user/print', [
            '?comment' => $comment,
            '?uptime' => '00:00:00',
        ]);
        $_SESSION['ubp'] = isset($users[0]['profile']) ? (string)$users[0]['profile'] : '';
        $_SESSION['ubc'] = '';

        foreach ($users as $user) {
            if (!is_array($user)) {
                continue;
            }
            LegacyRouterApi::rows($api, '/ip/hotspot/user/remove', [
                '.id' => LegacyRouterApi::value($user, '.id'),
            ]);
        }

        return MutationRedirect::hotspotUsersByProfile($ctx, $session);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function removeExpired(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);

        $users = LegacyRouterApi::rows($api, '/ip/hotspot/user/print', ['?limit-uptime' => '1s']);
        $_SESSION['ubp'] = isset($users[0]['profile']) ? (string)$users[0]['profile'] : '';
        $_SESSION['ubc'] = '';

        foreach ($users as $user) {
            if (!is_array($user)) {
                continue;
            }
            LegacyRouterApi::rows($api, '/ip/hotspot/user/remove', [
                '.id' => LegacyRouterApi::value($user, '.id'),
            ]);
        }

        return MutationRedirect::hotspotUsersByProfile($ctx, $session);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function reset(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $uid = EndpointContext::param($ctx, 'resethotspotuser', 'reset-hotspot-user');

        LegacyRouterApi::rows($api, '/ip/hotspot/user/set', [
            '.id' => $uid,
            'limit-uptime' => '0',
            'comment' => '',
        ]);
        LegacyRouterApi::rows($api, '/ip/hotspot/user/reset-counters', ['.id' => $uid]);

        $user = LegacyRouterApi::first($api, '/ip/hotspot/user/print', ['?.id' => $uid]);
        $name = LegacyRouterApi::value($user, 'name');
        $scheduler = LegacyRouterApi::first($api, '/system/scheduler/print', ['?name' => $name]);
        LegacyRouterApi::rows($api, '/system/scheduler/remove', [
            '.id' => LegacyRouterApi::value($scheduler, '.id'),
        ]);

        return MutationRedirect::to('./?hotspot-user=' . $uid . '&session=' . $session);
    }

    /**
     * Remove a hotspot user profile and its expiry scheduler
     * (removeuserprofile.php; the scheduler is named after the profile).
     *
     * @param array<string,mixed> $ctx
     */
    public function removeUserProfile(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $profileId = EndpointContext::param($ctx, 'removeuserprofile', 'remove-user-profile');
        $get = EndpointContext::get($ctx);
        $profileName = isset($get['pname']) ? (string)$get['pname'] : '';

        $scheduler = LegacyRouterApi::first($api, '/system/scheduler/print', ['?name' => $profileName]);
        $schedulerId = LegacyRouterApi::value($scheduler, '.id');
        LegacyRouterApi::rows($api, '/ip/hotspot/user/profile/remove', ['.id' => $profileId]);
        LegacyRouterApi::rows($api, '/system/scheduler/remove', ['.id' => $schedulerId]);

        return MutationRedirect::to('./?hotspot=user-profiles&session=' . $session);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function enable(array $ctx): string
    {
        return $this->setEnabled($ctx, true);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function disable(array $ctx): string
    {
        return $this->setEnabled($ctx, false);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function setEnabled(array $ctx, bool $enabled): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $session = EndpointContext::sessionName($ctx);
        $uid = $enabled
            ? EndpointContext::param($ctx, 'enablehotspotuser', 'enable-hotspot-user')
            : EndpointContext::param($ctx, 'disablehotspotuser', 'disable-hotspot-user');

        LegacyRouterApi::rows($api, '/ip/hotspot/user/set', [
            '.id' => $uid,
            'disabled' => $enabled ? 'no' : 'yes',
        ]);

        return MutationRedirect::hotspotUsers($ctx, $session);
    }

    private function removeOne(?RouterosAPI $api, string $uid): void
    {
        $user = LegacyRouterApi::first($api, '/ip/hotspot/user/print', ['?.id' => $uid]);
        $name = LegacyRouterApi::value($user, 'name');

        $script = LegacyRouterApi::first($api, '/system/script/print', ['?name' => $name]);
        $scheduler = LegacyRouterApi::first($api, '/system/scheduler/print', ['?name' => $name]);

        LegacyRouterApi::rows($api, '/system/script/remove', [
            '.id' => LegacyRouterApi::value($script, '.id'),
        ]);
        LegacyRouterApi::rows($api, '/system/scheduler/remove', [
            '.id' => LegacyRouterApi::value($scheduler, '.id'),
        ]);
        LegacyRouterApi::rows($api, '/ip/hotspot/user/remove', ['.id' => $uid]);
    }
}
