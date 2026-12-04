<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

/**
 * Formats one RouterOS hotspot user row for the users table.
 *
 * Kept apart from HotspotUsersService so the service stays focused on reading
 * data and the row markup rules stay easy to review.
 */
final class HotspotUserRowFormatter
{
    /**
     * @param array<string,mixed> $userRow
     * @return array<string,mixed>
     */
    public function row(array $userRow, string $session): array
    {
        $id = (string)($userRow['.id'] ?? '');
        $name = (string)($userRow['name'] ?? '');
        $password = (string)($userRow['password'] ?? '');
        $comment = (string)($userRow['comment'] ?? '');
        $disabled = (string)($userRow['disabled'] ?? '') === 'true';
        $timeLimitRaw = (string)($userRow['limit-uptime'] ?? '');
        $dataLimitRaw = (string)($userRow['limit-bytes-total'] ?? '');

        $timeSuffix = $timeLimitRaw === '1s' ? ' expired' : ' ' . $timeLimitRaw;
        $dataSuffix = $dataLimitRaw === '' ? '' : ' ' . $this->bytes($dataLimitRaw);
        $filterComment = strncmp($comment, 'vc-', 3) === 0 || strncmp($comment, 'up-', 3) === 0;
        $expired = $timeLimitRaw === '1s';
        $sessionEncoded = rawurlencode($session);
        $idEncoded = rawurlencode($id);
        $mode = $name === $password ? 'vc' : 'up';
        $printBase = './voucher/print.php?user=' . rawurlencode($mode . '-' . $name) . '&qr=';
        $commentUrl = '';
        if ($filterComment) {
            $commentUrl = './?hotspot=users&comment=' . rawurlencode($comment) . '&session=' . $sessionEncoded;
        } elseif ($expired) {
            $commentUrl = './?hotspot=users&profile=all&exp=1&session=' . $sessionEncoded;
        }

        return [
            'id' => $id,
            'server' => (string)($userRow['server'] ?? ''),
            'name' => $name,
            'profile' => (string)($userRow['profile'] ?? ''),
            'mac' => (string)($userRow['mac-address'] ?? ''),
            'uptime' => $this->dtm((string)($userRow['uptime'] ?? '')),
            'bytes_in' => $this->bytes((string)($userRow['bytes-in'] ?? '')),
            'bytes_out' => $this->bytes((string)($userRow['bytes-out'] ?? '')),
            'comment' => $comment,
            'data_limit' => $dataSuffix,
            'time_limit' => $timeSuffix,
            'is_default_trial' => $name === 'default-trial',
            'filter_comment' => $filterComment,
            'expired' => $expired,
            'comment_url' => $commentUrl,
            'disabled' => $disabled,
            'remove_url' => './?remove-hotspot-user=' . $idEncoded . '&session=' . $sessionEncoded,
            'toggle_url' => './?' . ($disabled ? 'enable' : 'disable') . '-hotspot-user=' . $idEncoded . '&session=' . $sessionEncoded,
            'edit_url' => './?hotspot-user=' . $idEncoded . '&session=' . $sessionEncoded,
            'print_url' => "javascript:window.open('" . $printBase . 'no&session=' . $sessionEncoded . "','_blank','width=320,height=550').print();",
            'print_qr_url' => "javascript:window.open('" . $printBase . 'yes&session=' . $sessionEncoded . "','_blank','width=320,height=550').print();",
        ];
    }

    private function dtm(string $value): string
    {
        return function_exists('formatDTM') ? (string)formatDTM($value) : $value;
    }

    private function bytes(string $value): string
    {
        return function_exists('formatBytes') ? (string)formatBytes($value, 2) : $value;
    }
}
