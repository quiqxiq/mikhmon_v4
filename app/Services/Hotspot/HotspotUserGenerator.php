<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

use RouterosAPI;

/**
 * Creates hotspot users/vouchers with the same username/password rules as the
 * legacy generateuser.php and quickuser.php pages.
 *
 * The legacy implementation lived in bootstrap/legacy/routeros_api.class.php (randLC(),
 * randUC(), ...); the charsets are reproduced here so the service no longer
 * depends on those global helpers.
 */
final class HotspotUserGenerator
{
    private const DIGITS = '23456789';
    private const LOWER = 'abcdefghijkmnprstuvwxyz';
    private const UPPER = 'ABCDEFGHJKLMNPRSTUVWXYZ';
    private const UPPER_LOWER = 'ABCDEFGHJKLMNPRSTUVWXYZabcdefghijkmnprstuvwxyz';
    private const NUM_LOWER = '23456789abcdefghijkmnprstuvwxyz';
    private const NUM_UPPER = '23456789ABCDEFGHJKLMNPRSTUVWXYZ';
    private const NUM_UPPER_LOWER = '23456789ABCDEFGHJKLMNPRSTUVWXYZabcdefghijkmnprstuvwxyz';

    /** Maximum users per generate request (legacy form max). */
    public const MAX_QTY = 500;

    /**
     * @param array<string,mixed> $options qty, mode, userlength, prefix, char,
     *                                    server, profile, comment, timelimit, datalimit
     * @return array{usernames:array<int,string>,created:int}
     */
    public function generate(RouterosAPI $api, array $options): array
    {
        $qty = (int)($options['qty'] ?? 1);
        if ($qty < 1) {
            $qty = 1;
        }
        if ($qty > self::MAX_QTY) {
            $qty = self::MAX_QTY;
        }
        $mode = ((string)($options['mode'] ?? 'up')) === 'vc' ? 'vc' : 'up';
        $length = (int)($options['userlength'] ?? 4);
        if ($length < 1) {
            $length = 4;
        }
        $prefix = (string)($options['prefix'] ?? '');
        $char = (string)($options['char'] ?? 'lower');
        $server = (string)($options['server'] ?? 'all');
        $profile = (string)($options['profile'] ?? '');
        $comment = (string)($options['comment'] ?? '');
        $timelimit = (string)($options['timelimit'] ?? '0');
        $datalimit = (string)($options['datalimit'] ?? '0');

        $usernames = [];
        if (!$api->connected) {
            return ['usernames' => [], 'created' => 0];
        }
        for ($i = 0; $i < $qty; $i++) {
            [$username, $password] = $this->credentials($mode, $length, $prefix, $char);
            $data = [
                'server' => $server,
                'name' => $username,
                'password' => $password,
                'profile' => $profile,
                'comment' => $comment,
            ];
            if ($timelimit !== '' && $timelimit !== '0') {
                $data['limit-uptime'] = $timelimit;
            }
            if ($datalimit !== '' && $datalimit !== '0') {
                $data['limit-bytes-total'] = $datalimit;
            }
            $api->comm('/ip/hotspot/user/add', $data);
            $usernames[] = $username;
        }

        return ['usernames' => $usernames, 'created' => count($usernames)];
    }

    /**
     * @return array{0:string,1:string} username, password
     */
    public function credentials(string $mode, int $length, string $prefix, string $char): array
    {
        if ($mode === 'vc') {
            $letters = max(1, (int)ceil($length / 2));
            $digits = max(1, (int)floor($length / 2));
            switch ($char) {
                case 'num':
                    $name = $prefix . $this->random(self::DIGITS, $length);
                    break;
                case 'mix':
                    $name = $prefix . $this->random(self::NUM_LOWER, $length);
                    break;
                case 'mix1':
                    $name = $prefix . $this->random(self::NUM_UPPER, $length);
                    break;
                case 'mix2':
                    $name = $prefix . $this->random(self::NUM_UPPER_LOWER, $length);
                    break;
                default:
                    $name = $prefix . $this->random($this->charset($char), $letters)
                        . $this->random(self::DIGITS, $digits);
                    break;
            }
            return [$name, $name];
        }

        $name = $prefix . $this->random($this->charset($char), $length);
        $password = $this->random(self::DIGITS, $length);
        return [$name, $password];
    }

    private function charset(string $char): string
    {
        switch ($char) {
            case 'upper':
                return self::UPPER;
            case 'upplow':
                return self::UPPER_LOWER;
            case 'mix':
                return self::NUM_LOWER;
            case 'mix1':
                return self::NUM_UPPER;
            case 'mix2':
                return self::NUM_UPPER_LOWER;
            case 'num':
                return self::DIGITS;
            default:
                return self::LOWER;
        }
    }

    private function random(string $charset, int $length): string
    {
        $result = '';
        $max = strlen($charset) - 1;
        for ($i = 0; $i < $length; $i++) {
            $result .= $charset[random_int(0, $max)];
        }
        return $result;
    }
}
