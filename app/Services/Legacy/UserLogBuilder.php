<?php

declare(strict_types=1);

namespace App\Services\Legacy;

/**
 * User Log page data and markup builder (legacy report page).
 *
 * Extracted from bootstrap/legacy/userlog.php. The include file keeps the page-level
 * session check and exposes the same variables ($idhr, $idbl, $remdata,
 * $ARRAY, $filedownload, $shf, $shd) to the including page while the markup
 * lives in UserLogTemplate.phtml.
 */
final class UserLogBuilder
{
    /**
     * Query /system/script/print for the selected day, month or all records.
     *
     * @param mixed $api
     * @return array{rows:array<int,array<string,mixed>>,filedownload:string,shf:string,shd:string}
     */
    public static function fetch($api, string $iphost, string $userhost, string $passwdhost, string $idhr, string $idbl): array
    {
        $rows = [];
        $filedownload = 'all';
        $shf = 'text';
        $shd = 'hidden';

        if (strlen($idhr) > 0) {
            if (self::connect($api, $iphost, $userhost, $passwdhost)) {
                $api->write('/system/script/print', false);
                $api->write('?=source=' . $idhr . '', false);
                $api->write('=.proplist=name');
                $rows = (array)$api->read();
                $api->disconnect();
            }
            $filedownload = $idhr;
            $shf = 'hidden';
            $shd = 'text';
        } elseif (strlen($idbl) > 0) {
            if (self::connect($api, $iphost, $userhost, $passwdhost)) {
                $api->write('/system/script/print', false);
                $api->write('?=owner=' . $idbl . '', false);
                $api->write('=.proplist=name');
                $rows = (array)$api->read();
                $api->disconnect();
            }
            $filedownload = $idbl;
            $shf = 'hidden';
            $shd = 'text';
        } else {
            // Reachable only when neither the day nor the month filter is set.
            if (self::connect($api, $iphost, $userhost, $passwdhost)) {
                $api->write('/system/script/print', false);
                $api->write('?=comment=mikhmon', false);
                $api->write('=.proplist=name');
                $rows = (array)$api->read();
                $api->disconnect();
            }
            $filedownload = 'all';
            $shf = 'text';
            $shd = 'hidden';
        }

        return [
            'rows' => array_values($rows),
            'filedownload' => $filedownload,
            'shf' => $shf,
            'shd' => $shd,
        ];
    }

    /**
     * Render the legacy User Log markup exactly as bootstrap/legacy/userlog.php did.
     *
     * @param array<int,array<string,mixed>> $rows
     */
    public static function render(string $idhr, string $idbl, string $filedownload, array $rows, string $session): string
    {
        // Variable names are part of the template contract.
        $ARRAY = $rows;

        ob_start();
        include __DIR__ . '/UserLogTemplate.phtml';

        return (string)ob_get_clean();
    }

    /**
     * @param mixed $api
     */
    private static function connect($api, string $iphost, string $userhost, string $passwdhost): bool
    {
        if (!function_exists('decrypt')) {
            require_once dirname(__DIR__, 3) . '/bootstrap/legacy/routeros_api.class.php';
        }

        return (bool)$api->connect($iphost, $userhost, \decrypt($passwdhost));
    }
}
