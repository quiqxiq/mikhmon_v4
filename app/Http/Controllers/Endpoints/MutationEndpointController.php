<?php

declare(strict_types=1);

namespace App\Http\Controllers\Endpoints;

use App\Services\Endpoints\HotspotUserMutationService;
use App\Services\Endpoints\IpBindingMutationService;
use App\Services\Endpoints\RouterEntryMutationService;
use App\Services\Endpoints\SystemPowerService;
use App\Services\Sync\SalesSyncService;

/**
 * Legacy process/ mutation endpoints (remove/enable/disable/reset/reboot/...).
 *
 * Each method returns the same `<script>window.location=…</script>` redirect or
 * HTML fragment the legacy script echoed. RouterOS/DB work lives in the
 * App\Services\Endpoints mutation services.
 */
final class MutationEndpointController extends EndpointController
{
    /**
     * process/removehotspotuser.php (single and "~" separated bulk ids).
     *
     * @param array<string,mixed> $ctx
     */
    public function removeHotspotUser(array $ctx): string
    {
        return (new HotspotUserMutationService())->remove($ctx);
    }

    /**
     * process/removehotspotuserbycomment.php
     *
     * @param array<string,mixed> $ctx
     */
    public function removeHotspotUserByComment(array $ctx): string
    {
        return (new HotspotUserMutationService())->removeByComment($ctx);
    }

    /**
     * process/removeexpiredhotspotuser.php
     *
     * @param array<string,mixed> $ctx
     */
    public function removeExpiredHotspotUser(array $ctx): string
    {
        return (new HotspotUserMutationService())->removeExpired($ctx);
    }

    /**
     * process/resethotspotuser.php
     *
     * @param array<string,mixed> $ctx
     */
    public function resetHotspotUser(array $ctx): string
    {
        return (new HotspotUserMutationService())->reset($ctx);
    }

    /**
     * process/enablehotspotuser.php
     *
     * @param array<string,mixed> $ctx
     */
    public function enableHotspotUser(array $ctx): string
    {
        return (new HotspotUserMutationService())->enable($ctx);
    }

    /**
     * process/disablehotspotuser.php
     *
     * @param array<string,mixed> $ctx
     */
    public function disableHotspotUser(array $ctx): string
    {
        return (new HotspotUserMutationService())->disable($ctx);
    }

    /**
     * process/removeuserprofile.php
     *
     * @param array<string,mixed> $ctx
     */
    public function removeUserProfile(array $ctx): string
    {
        return (new HotspotUserMutationService())->removeUserProfile($ctx);
    }

    /**
     * process/removecookie.php
     *
     * @param array<string,mixed> $ctx
     */
    public function removeCookie(array $ctx): string
    {
        return (new RouterEntryMutationService())->removeCookie($ctx);
    }

    /**
     * process/removehost.php
     *
     * @param array<string,mixed> $ctx
     */
    public function removeHost(array $ctx): string
    {
        return (new RouterEntryMutationService())->removeHost($ctx);
    }

    /**
     * process/removeuseractive.php
     *
     * @param array<string,mixed> $ctx
     */
    public function removeUserActive(array $ctx): string
    {
        return (new RouterEntryMutationService())->removeUserActive($ctx);
    }

    /**
     * process/removepactive.php
     *
     * @param array<string,mixed> $ctx
     */
    public function removePppActive(array $ctx): string
    {
        return (new RouterEntryMutationService())->removePppActive($ctx);
    }

    /**
     * process/pipbinding.php (remove/enable/disable ip binding).
     *
     * @param array<string,mixed> $ctx
     */
    public function ipBinding(array $ctx): string
    {
        return (new IpBindingMutationService())->mutate($ctx);
    }

    /**
     * process/pscheduler.php (remove/enable/disable scheduler).
     *
     * @param array<string,mixed> $ctx
     */
    public function scheduler(array $ctx): string
    {
        return (new RouterEntryMutationService())->scheduler($ctx);
    }

    /**
     * process/removereport.php (delete selected sales scripts).
     *
     * @param array<string,mixed> $ctx
     */
    public function removeReport(array $ctx): string
    {
        return (new RouterEntryMutationService())->removeReport($ctx);
    }

    /**
     * process/reboot.php
     *
     * @param array<string,mixed> $ctx
     */
    public function reboot(array $ctx): string
    {
        return (new SystemPowerService())->reboot($ctx);
    }

    /**
     * process/shutdown.php
     *
     * @param array<string,mixed> $ctx
     */
    public function shutdown(array $ctx): string
    {
        return (new SystemPowerService())->shutdown($ctx);
    }

    /**
     * process/importsales.php: backwards-compatible shim for the old import
     * modal (status/prepare/chunk). New UI uses process/sales_sync.php.
     *
     * @param array<string,mixed> $ctx
     */
    public function legacyImport(array $ctx): string
    {
        $post = $this->post($ctx);
        $session = isset($post['session']) ? (string)$post['session'] : '';
        $action = isset($post['action']) ? (string)$post['action'] : '';
        $runId = isset($post['run_id']) ? (int)$post['run_id'] : 0;

        $this->releaseSessionLock();
        set_time_limit(0);

        try {
            $service = new SalesSyncService($this->database($ctx));
            if ($action === 'status') {
                return (string)json_encode($service->status($session), JSON_UNESCAPED_SLASHES);
            }
            if ($action === 'prepare') {
                return (string)json_encode($service->start($session), JSON_UNESCAPED_SLASHES);
            }
            if ($action === 'chunk' && $runId > 0) {
                return (string)json_encode($service->importChunk($session, $runId), JSON_UNESCAPED_SLASHES);
            }

            return (string)json_encode(['ok' => false, 'error' => 'gunakan process/sales_sync.php']);
        } catch (\Throwable $e) {
            return (string)json_encode(['ok' => false, 'error' => $e->getMessage()]);
        }
    }
}
