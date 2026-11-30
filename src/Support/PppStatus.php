<?php

declare(strict_types=1);

namespace Mikhmon\Support;

/**
 * Compares PPP active sessions against PPP secrets to derive non-active users.
 */
final class PppStatus
{
    /**
     * @param array<int,array<string,mixed>> $secrets
     * @param array<int,array<string,mixed>> $active
     * @return array{
     *   active_count:int,
     *   secret_count:int,
     *   nonactive_count:int,
     *   nonactive_rows:array<int,array<string,mixed>>
     * }
     */
    public static function diffNonActive(array $secrets, array $active): array
    {
        $activeMap = array();
        foreach ($active as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = isset($row['name']) ? trim((string)$row['name']) : '';
            if ($name !== '') {
                $activeMap[$name] = true;
            }
        }

        $nonActiveRows = array();
        foreach ($secrets as $secret) {
            if (!is_array($secret)) {
                continue;
            }
            $name = isset($secret['name']) ? trim((string)$secret['name']) : '';
            if ($name === '' || !isset($activeMap[$name])) {
                $nonActiveRows[] = $secret;
            }
        }

        return array(
            'active_count' => count($active),
            'secret_count' => count($secrets),
            'nonactive_count' => count($nonActiveRows),
            'nonactive_rows' => $nonActiveRows,
        );
    }

    /**
     * Filter non-active secrets by profile and/or enabled/disabled status.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    public static function filterNonActive(array $rows, string $profile = '', string $status = ''): array
    {
        $profile = trim($profile);
        $status = strtolower(trim($status));
        if (($profile === '' || $profile === 'all') && ($status === '' || $status === 'all')) {
            return array_values($rows);
        }

        $out = array();
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($profile !== '' && $profile !== 'all') {
                $rowProfile = isset($row['profile']) ? (string)$row['profile'] : '';
                if ($rowProfile !== $profile) {
                    continue;
                }
            }
            if ($status === 'disabled' || $status === 'enabled') {
                $isDisabled = isset($row['disabled']) && (string)$row['disabled'] === 'true';
                if ($status === 'disabled' && !$isDisabled) {
                    continue;
                }
                if ($status === 'enabled' && $isDisabled) {
                    continue;
                }
            }
            $out[] = $row;
        }
        return $out;
    }
}
