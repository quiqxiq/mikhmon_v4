<?php

declare(strict_types=1);

namespace App\Services\Router;

use App\Support\Config;
use App\Support\Log;

/**
 * Safely adds the server lookup to Mikhmon-generated hotspot profile
 * on-login scripts. Custom scripts are never touched.
 */
final class OnloginUpgrader
{
    /** @var RouterClientFactory */
    private $factory;

    public function __construct(RouterClientFactory $factory)
    {
        $this->factory = $factory;
    }

    public static function serverLookupSnippet(): string
    {
        return \App\Services\Legacy\OnloginScriptBuilder::serverLookupSnippet('mmsrv');
    }

    private static function serverLookupSnippetFor(string $variable): string
    {
        return \App\Services\Legacy\OnloginScriptBuilder::serverLookupSnippet($variable);
    }

    /**
     * Restore on-login strings from a backup JSON produced by upgrade().
     *
     * @return array{ok:bool,restored:int,errors:array<int,string>}
     */
    public function rollback(string $session, string $file): array
    {
        $result = ['ok' => true, 'restored' => 0, 'errors' => []];
        $data = json_decode((string)@file_get_contents($file), true);
        if (!is_array($data)) {
            return ['ok' => false, 'restored' => 0, 'errors' => ['backup file tidak valid']];
        }
        $client = $this->factory->forSession($session);
        $client->connect();
        try {
            foreach ($data as $row) {
                if (!is_array($row) || !isset($row['name']) || !isset($row['on-login'])) {
                    continue;
                }
                $found = $client->command('/ip/hotspot/user/profile/print', ['?name' => (string)$row['name'], '.proplist' => '.id']);
                if (!is_array($found) || !isset($found[0]['.id'])) {
                    $result['errors'][] = 'profile not found: ' . $row['name'];
                    continue;
                }
                $client->command('/ip/hotspot/user/profile/set', [
                    '.id' => (string)$found[0]['.id'],
                    'on-login' => (string)$row['on-login'],
                ]);
                $result['restored']++;
            }
        } catch (\Throwable $e) {
            $result['ok'] = false;
            $result['errors'][] = $e->getMessage();
        } finally {
            $client->close();
        }
        return $result;
    }

    /**
     * Return the upgraded on-login string, or null when the script is already
     * upgraded or is not a recognised Mikhmon-generated script.
     */
    public static function upgradeScript(string $onlogin): ?string
    {
        if ($onlogin === '') {
            return null;
        }

        // Compact generator v1..v5.0.14: an interface-only lookup. It can
        // attribute the record to the wrong/empty hotspot server, so repair it
        // even though the script already contains the |#MMSRV1#| marker.
        $interfaceOnly = ':local sv ""; :foreach h in=[/ip hotspot find where interface=$interface] do={:set sv ([/ip hotspot get $h name] . "")};';
        if (strpos($onlogin, $interfaceOnly) !== false) {
            $repaired = str_replace(
                $interfaceOnly,
                self::serverLookupSnippetFor('sv'),
                $onlogin,
            );

            return $repaired === $onlogin ? null : $repaired;
        }

        if (strpos($onlogin, '|#MMSRV1#|') !== false) {
            return null;
        }

        // Newer generator: :local sname "..."; /system script add ...
        if (strpos($onlogin, ':local sname') !== false) {
            $pattern = '/:local sname\s+"([^"]*)"\s*;/';
            if (preg_match($pattern, $onlogin, $m) === 1) {
                $oldRecord = ':local sname "' . $m[1] . '";';
                $newRecord = self::serverLookupSnippet()
                    . ':local sname "' . $m[1] . '|#MMSRV1#|$mmsrv";';
                $new = str_replace($oldRecord, $newRecord, $onlogin);
                return $new === $onlogin ? null : $new;
            }
            return null;
        }

        // Older Mikhmon generator: inline /system script add name="..." ... comment=mikhmon
        $pattern = '/\/system script add\s+name="([^"]*)"([^}\r\n]*?comment="?mikhmon"?)/';
        if (preg_match($pattern, $onlogin, $m) === 1) {
            $newRecord = self::serverLookupSnippet()
                . '/system script add name="' . $m[1] . '|#MMSRV1#|$mmsrv"' . $m[2];
            return preg_replace($pattern, $newRecord, $onlogin, 1);
        }
        return null;
    }

    /**
     * @return array{ok:bool,profiles:int,upgraded:int,skipped:int,errors:array<int,string>,backup:string}
     */
    public function upgrade(string $session, bool $apply = false): array
    {
        $client = $this->factory->forSession($session);
        $client->connect();
        $result = [
            'ok' => true,
            'profiles' => 0,
            'upgraded' => 0,
            'skipped' => 0,
            'errors' => [],
            'backup' => '',
        ];
        $backup = [];
        try {
            $profiles = $client->command('/ip/hotspot/user/profile/print', ['.proplist' => '.id,name,on-login']);
            foreach ((array)$profiles as $profile) {
                if (!is_array($profile) || !isset($profile['name'])) {
                    continue;
                }
                $result['profiles']++;
                $name = (string)$profile['name'];
                $onlogin = isset($profile['on-login']) ? (string)$profile['on-login'] : '';
                if ($onlogin === '') {
                    $result['skipped']++;
                    continue;
                }

                $newOnlogin = self::upgradeScript($onlogin);
                if (!is_string($newOnlogin) || $newOnlogin === $onlogin) {
                    $result['skipped']++;
                    continue;
                }
                $backup[] = ['name' => $name, 'on-login' => $onlogin];
                if (!$apply) {
                    $result['upgraded']++;
                    continue;
                }
                $params = [];
                if (!empty($profile['.id'])) {
                    $params['.id'] = (string)$profile['.id'];
                } else {
                    $result['skipped']++;
                    continue;
                }
                $params['on-login'] = $newOnlogin;
                $client->command('/ip/hotspot/user/profile/set', $params);
                $result['upgraded']++;
            }

            if ($apply && $backup) {
                $dir = Config::backupDir();
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                $path = $dir . '/onlogin-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $session) . '-' . date('Ymd-His') . '.json';
                file_put_contents($path, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
                $result['backup'] = $path;
            }
        } catch (\Throwable $e) {
            Log::error('on-login upgrade failed', ['session' => $session, 'error' => $e->getMessage()]);
            $result['ok'] = false;
            $result['errors'][] = $e->getMessage();
        } finally {
            $client->close();
        }
        return $result;
    }
}
