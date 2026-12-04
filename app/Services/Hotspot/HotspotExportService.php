<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

use RouterosAPI;

/**
 * Rows behind hotspot/exportusers.php (hotspot=export-users).
 *
 * The legacy page renders an HTML table (id="export") and lets the browser
 * turn it into a CSV/script download, so the controller must keep returning
 * that page instead of sending raw CSV headers through the app shell.
 */
final class HotspotExportService
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function build(array $ctx): array
    {
        $api = $ctx['API'] ?? null;
        $api = $api instanceof RouterosAPI ? $api : null;
        $session = (string)($ctx['session'] ?? '');
        $get = (array)($ctx['_GET'] ?? $_GET ?? []);
        $exportType = (string)($get['export'] ?? '');
        $prof = (string)($ctx['prof'] ?? '');
        $comm = (string)($ctx['comm'] ?? '');

        $params = [];
        if ($comm !== '') {
            $params['?comment'] = $comm;
        } elseif ($prof !== '' && $prof !== 'all') {
            $params['?profile'] = $prof;
        }

        $users = [];
        if ($api instanceof RouterosAPI && $api->connected) {
            try {
                $users = $api->comm('/ip/hotspot/user/print', $params);
            } catch (\Throwable $e) {
                $users = [];
            }
        }

        $rows = [];
        foreach ((array)$users as $user) {
            if (!is_array($user)) {
                continue;
            }
            $name = (string)($user['name'] ?? '');
            $password = (string)($user['password'] ?? '');
            $profile = (string)($user['profile'] ?? '');
            $timelimit = (string)($user['limit-uptime'] ?? '');
            $datalimit = (string)($user['limit-bytes-total'] ?? '');
            $comment = (string)($user['comment'] ?? '');
            $rows[] = [
                'name' => $name,
                'password' => $password,
                'profile' => $profile,
                'timelimit' => $timelimit,
                'datalimit' => $datalimit,
                'comment' => $comment,
                'script' => $this->scriptLine($name, $password, $profile, $timelimit, $datalimit, $comment),
            ];
        }

        return [
            'session' => $session,
            'export_type' => $exportType,
            'rows' => $rows,
            'filename' => 'export-user-hotspot-mikhmon-' . date('Y-m-d') . '.' . ($exportType === 'csv' ? 'csv' : 'txt'),
            'table_class' => $exportType === 'csv' ? 'table table-bordered' : '',
        ];
    }

    private function scriptLine(
        string $name,
        string $password,
        string $profile,
        string $timelimit,
        string $datalimit,
        string $comment,
    ): string {
        $line = 'add name="' . $name . '" password="' . $password . '" profile="' . $profile . '"';
        if ($comment !== '') {
            $line .= ' comment="' . $comment . '"';
        }
        if ($timelimit !== '') {
            $line .= ' limit-uptime="' . $timelimit . '"';
        }
        if ($datalimit !== '') {
            $line .= ' limit-bytes-total="' . $datalimit . '"';
        }

        return $line;
    }
}
