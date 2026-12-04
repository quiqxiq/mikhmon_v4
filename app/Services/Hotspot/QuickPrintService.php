<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

use App\Support\PriceParser;
use RouterosAPI;

/**
 * Quick Print presets stored as RouterOS scripts with comment "QuickPrintApp".
 *
 * The legacy pages encode a preset into the script source and read it back with
 * explode('#', ...):
 *
 *   #package#server#usermode#userlength#prefix#char#profile#timelimit#datalimit#comment#validity#price_sellingprice#lock
 *
 * Array indexes are preserved exactly so presets created by the legacy page stay
 * readable after the migration.
 */
final class QuickPrintService
{
    public const COMMENT = 'QuickPrintApp';

    /** Fallback currency list when the legacy $cekindo array is not available. */
    private const INDO_CURRENCIES = ['RP', 'Rp', 'rp', 'IDR', 'idr', 'RP.', 'Rp.', 'rp.', 'IDR.', 'idr.'];

    /**
     * All Quick Print presets on the router.
     *
     * @return array<int,array<string,mixed>>
     */
    public function all(RouterosAPI $api): array
    {
        if (!$api->connected) {
            return [];
        }
        $rows = $api->comm('/system/script/print', ['?comment' => self::COMMENT]);
        $presets = [];
        foreach ((array)$rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ((string)($row['comment'] ?? '') !== self::COMMENT) {
                continue;
            }
            $presets[] = $this->parse($row);
        }
        return $presets;
    }

    /**
     * @return array<string,mixed> Empty array when the preset does not exist.
     */
    public function findByName(RouterosAPI $api, string $name): array
    {
        if (!$api->connected || $name === '') {
            return [];
        }
        $rows = $api->comm('/system/script/print', ['?name' => $name]);
        $row = isset($rows[0]) && is_array($rows[0]) ? $rows[0] : [];
        return $row === [] ? [] : $this->parse($row);
    }

    /**
     * @return array<string,mixed> Empty array when the preset does not exist.
     */
    public function findById(RouterosAPI $api, string $id): array
    {
        if (!$api->connected || $id === '') {
            return [];
        }
        $rows = $api->comm('/system/script/print', ['?.id' => $id]);
        $row = isset($rows[0]) && is_array($rows[0]) ? $rows[0] : [];
        return $row === [] ? [] : $this->parse($row);
    }

    public function remove(RouterosAPI $api, string $id): void
    {
        if (!$api->connected || $id === '') {
            return;
        }
        $api->comm('/system/script/remove', ['.id' => $id]);
    }

    /**
     * Create or update a preset. The script name is derived from the package
     * name exactly like the legacy page ("Quick_Print_<name with dashes>").
     *
     * @param array<string,mixed> $values
     */
    public function save(RouterosAPI $api, string $id, array $values): void
    {
        if (!$api->connected) {
            return;
        }
        $package = trim((string)($values['package'] ?? ''));
        $name = 'Quick_Print_' . (string)preg_replace('/\s+/', '-', $package);
        $source = $this->source($package, $values);
        if ($id !== '') {
            $api->comm('/system/script/set', [
                '.id' => $id,
                'name' => $name,
                'source' => $source,
                'comment' => self::COMMENT,
            ]);
            return;
        }
        $api->comm('/system/script/add', [
            'name' => $name,
            'source' => $source,
            'comment' => self::COMMENT,
        ]);
    }

    /**
     * @param array<string,mixed> $values
     */
    public function source(string $package, array $values): string
    {
        return '#'
            . $package . '#'
            . (string)($values['server'] ?? 'all') . '#'
            . (string)($values['usermode'] ?? 'up') . '#'
            . (string)($values['userlength'] ?? '4') . '#'
            . (string)($values['prefix'] ?? '') . '#'
            . (string)($values['char'] ?? 'lower') . '#'
            . (string)($values['profile'] ?? '') . '#'
            . (string)($values['timelimit'] ?? '0') . '#'
            . (string)($values['datalimit'] ?? '0') . '#'
            . (string)($values['comment'] ?? '') . '#'
            . (string)($values['validity'] ?? '') . '#'
            . (string)($values['price'] ?? '0') . '_' . (string)($values['selling_price'] ?? '0') . '#'
            . (string)($values['lock'] ?? '');
    }

    /**
     * @param array<string,mixed> $row Raw /system/script/print row.
     * @return array<string,mixed>
     */
    public function parse(array $row): array
    {
        $parts = explode('#', (string)($row['source'] ?? ''));
        $prices = isset($parts[12]) ? explode('_', (string)$parts[12]) : [];
        return [
            'id' => (string)($row['.id'] ?? ''),
            'name' => (string)($row['name'] ?? ''),
            'package' => (string)($parts[1] ?? ''),
            'server' => (string)($parts[2] ?? 'all'),
            'usermode' => (string)($parts[3] ?? 'up'),
            'userlength' => (string)($parts[4] ?? '4'),
            'prefix' => (string)($parts[5] ?? ''),
            'char' => (string)($parts[6] ?? 'lower'),
            'profile' => (string)($parts[7] ?? ''),
            'timelimit' => (string)($parts[8] ?? '0'),
            'datalimit' => (string)($parts[9] ?? '0'),
            'comment' => (string)($parts[10] ?? ''),
            'validity' => (string)($parts[11] ?? ''),
            'price' => (string)($prices[0] ?? '0'),
            'selling_price' => (string)($prices[1] ?? '0'),
            'lock' => (string)($parts[13] ?? ''),
        ];
    }

    /**
     * Validity/price/selling price/lock stored in a user profile on-login script.
     *
     * @param array<string,mixed> $profileRow Raw /ip/hotspot/user/profile/print row.
     * @return array<string,string>
     */
    public function profileMeta(array $profileRow): array
    {
        $parts = explode(',', (string)($profileRow['on-login'] ?? ''));
        return [
            'validity' => (string)($parts[3] ?? ''),
            'price' => (string)($parts[2] ?? '0'),
            'selling_price' => (string)($parts[4] ?? '0'),
            'lock' => (string)($parts[6] ?? ''),
        ];
    }

    /**
     * Currency formatting used by the legacy pages ("Rp 5.000" / "USD 5000").
     *
     * @param array<string,mixed> $cekindo
     */
    public function money(string $raw, string $currency, array $cekindo = []): string
    {
        $value = PriceParser::toFloat($raw);
        $format = $this->isIndo($currency, $cekindo)
            ? number_format($value, 0, ',', '.')
            : number_format($value);
        return $currency . ' ' . $format;
    }

    /**
     * Human readable data limit (legacy formatBytes(): binary units).
     */
    public function bytes(string $raw): string
    {
        $units = ['Byte', 'KiB', 'MiB', 'GiB', 'TiB', 'PiB', 'EiB', 'ZiB', 'YiB'];
        $size = (float)$raw;
        $index = 0;
        while ($size >= 1024 && $index < count($units) - 1) {
            $size /= 1024;
            $index++;
        }
        return round($size, 2) . ' ' . $units[$index];
    }

    /**
     * Split a stored byte count into the edit-form number + unit pair (legacy
     * formatBytes2() decides between MB and GB).
     *
     * @return array{value:string,unit:int,label:string}
     */
    public function datalimitForm(string $raw): array
    {
        $bytes = (float)$raw;
        $display = $this->bytesDecimal($bytes);
        if (substr($display, -2) === 'MB') {
            return ['value' => $this->numberString($bytes / 1048576), 'unit' => 1048576, 'label' => 'MB'];
        }
        if (substr($display, -2) === 'GB') {
            return ['value' => $this->numberString($bytes / 1073741824), 'unit' => 1073741824, 'label' => 'GB'];
        }
        return ['value' => '', 'unit' => 1048576, 'label' => 'MB'];
    }

    /**
     * Legacy translated user-mode label.
     */
    public function usermodeLabel(string $mode): string
    {
        return $mode === 'vc' ? t('_user_user') : t('_user_pass');
    }

    /**
     * Legacy character-set label used by the preset edit form.
     */
    public function charLabel(string $mode, string $char): string
    {
        $up = [
            'lower' => 'abcd',
            'upper' => ' ABCD',
            'upplow' => ' aBcD',
            'mix' => ' 5ab2c34d',
            'mix1' => ' 5AB2C34D',
            'mix2' => '5aB2c34D',
        ];
        $vc = [
            'lower' => ' abcd2345',
            'upper' => ' ABCD2345',
            'upplow' => ' aBcD2345',
            'num' => ' 1234',
        ];
        $map = $mode === 'vc' ? $vc : $up;
        return (string)($map[$char] ?? '');
    }

    /**
     * @param array<string,mixed> $cekindo
     */
    public function isIndo(string $currency, array $cekindo = []): bool
    {
        $list = isset($cekindo['indo']) && is_array($cekindo['indo'])
            ? $cekindo['indo']
            : self::INDO_CURRENCIES;
        return in_array($currency, $list, true);
    }

    private function bytesDecimal(float $bytes): string
    {
        $units = ['Byte', 'KB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB', 'YB'];
        $index = 0;
        while ($bytes >= 1000 && $index < count($units) - 1) {
            $bytes /= 1000;
            $index++;
        }
        return round($bytes, 2) . $units[$index];
    }

    private function numberString(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
        return $text === '' ? '0' : $text;
    }
}
