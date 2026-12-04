<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

/**
 * Reproduces the raw `<script>window.location='…'</script>` fragments the
 * legacy process/ mutation scripts echoed (values were concatenated raw, not
 * URL-encoded, so the fragments stay byte-for-byte compatible).
 */
final class MutationRedirect
{
    public static function to(string $url): string
    {
        return "<script>window.location='" . $url . "'</script>";
    }

    /**
     * The hotspot user list, filtered by profile or comment like the legacy
     * remove/enable/disable scripts.
     *
     * @param array<string,mixed> $ctx
     */
    public static function hotspotUsers(array $ctx, string $session): string
    {
        $profile = EndpointContext::sessionValue($ctx, 'ubp');
        if ($profile !== '') {
            return self::to('./?hotspot=users&profile=' . $profile . '&session=' . $session);
        }
        $comment = EndpointContext::sessionValue($ctx, 'ubc');
        if ($comment !== '') {
            return self::to('./?hotspot=users&comment=' . $comment . '&session=' . $session);
        }

        return self::to('./?hotspot=users&profile=all&session=' . $session);
    }

    /**
     * The hotspot user list after a bulk delete: only the profile filter is
     * checked, otherwise the "all" list is used.
     *
     * @param array<string,mixed> $ctx
     */
    public static function hotspotUsersByProfile(array $ctx, string $session): string
    {
        $profile = EndpointContext::sessionValue($ctx, 'ubp');
        $target = $profile !== '' ? 'profile=' . $profile : 'profile=all';

        return self::to('./?hotspot=users&' . $target . '&session=' . $session);
    }
}
