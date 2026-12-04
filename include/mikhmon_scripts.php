<?php
/**
 * Compatibility shim for the hotspot on-login / background service scripts.
 *
 * The script generation lives in App\Services\Legacy\OnloginScriptBuilder; the
 * global functions below keep their original names and signatures because
 * HotspotProfileWriter, legacy profile pages and tests/Unit/OnloginCompactTest
 * still call them.
 */

if (!function_exists('mikhmon_v3_onlogin_script')) {
    /**
     * @param mixed $expmode
     * @param mixed $price
     * @param mixed $validity
     * @param mixed $sprice
     * @param mixed $getlock
     * @param mixed $mode
     * @param mixed $record
     * @param mixed $lock
     */
    function mikhmon_v3_onlogin_script($expmode, $price, $validity, $sprice, $getlock, $mode, $record, $lock)
    {
        return \App\Services\Legacy\OnloginScriptBuilder::onloginScript(
            $expmode,
            $price,
            $validity,
            $sprice,
            $getlock,
            $mode,
            $record,
            $lock
        );
    }
}

if (!function_exists('mikhmon_v3_bgservice_script')) {
    /**
     * @param mixed $name
     * @param mixed $mode
     */
    function mikhmon_v3_bgservice_script($name, $mode)
    {
        return \App\Services\Legacy\OnloginScriptBuilder::bgserviceScript($name, $mode);
    }
}

if (!function_exists('mikhmon_is_ros6')) {
    /**
     * @param mixed $api
     */
    function mikhmon_is_ros6($api): bool
    {
        return \App\Services\Legacy\OnloginScriptBuilder::isRos6($api);
    }
}

if (!function_exists('mikhmon_v3_compact_onlogin')) {
    /**
     * Compact on-login for legacy RouterOS 6, whose profile on-login field
     * rejects the full expiry logic once a webhook is added.
     *
     * @param mixed $price
     * @param mixed $validity
     * @param mixed $profile
     */
    function mikhmon_v3_compact_onlogin(
        $price,
        $validity,
        $profile,
        string $webhookPart,
        string $lock = '',
        string $mode = '',
        string $expmode = 'remc',
        string $sprice = '',
        string $getlock = 'Disable'
    ): string {
        return \App\Services\Legacy\OnloginScriptBuilder::compactOnlogin(
            $price,
            $validity,
            $profile,
            $webhookPart,
            $lock,
            $mode,
            $expmode,
            $sprice,
            $getlock
        );
    }
}
