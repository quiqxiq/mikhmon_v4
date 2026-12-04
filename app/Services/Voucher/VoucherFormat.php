<?php

declare(strict_types=1);

namespace App\Services\Voucher;

/**
 * Currency, data-size and escaping helpers shared by the voucher print pages.
 *
 * The formatting mirrors the inline code of the legacy `voucher/print.php` and
 * `voucher/vpreview.php` so existing prints keep looking exactly the same:
 * Indonesian currencies use "." as thousands separator and no decimals, other
 * currencies use two decimals.
 */
final class VoucherFormat
{
    /** Fallback when the legacy $cekindo array is not in the context. */
    private const INDO_CURRENCIES = ['RP', 'Rp', 'rp', 'IDR', 'idr', 'RP.', 'Rp.', 'rp.', 'IDR.', 'idr.'];

    /** Binary units used by the legacy formatBytes() include. */
    private const BYTE_UNITS = ['Byte', 'KiB', 'MiB', 'GiB', 'TiB', 'PiB', 'EiB', 'ZiB', 'YiB'];

    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Legacy test: `$currency == in_array($currency, $cekindo['indo'])`.
     *
     * Under PHP 8 a string compared with a bool is judged as a bool, so the
     * legacy expression sent Indonesian currencies *and* an empty currency to
     * the Rupiah branch. Reproduce that result explicitly instead of relying on
     * the loose comparison.
     *
     * @param array<string,mixed> $cekindo
     */
    public static function isIndo(string $currency, array $cekindo = []): bool
    {
        if ($currency === '') {
            return true;
        }
        $currencies = isset($cekindo['indo']) && is_array($cekindo['indo'])
            ? $cekindo['indo']
            : self::INDO_CURRENCIES;

        return in_array($currency, $currencies, true);
    }

    /**
     * "Rp 5.000" / "USD 10.00" exactly like the legacy voucher pages.
     *
     * @param array<string,mixed> $cekindo
     */
    public static function money(string $rawPrice, string $currency, array $cekindo = []): string
    {
        $price = (float)$rawPrice;
        $formatted = self::isIndo($currency, $cekindo)
            ? number_format($price, 0, ',', '.')
            : number_format($price, 2);

        return $currency . ' ' . $formatted;
    }

    /**
     * Human readable data limit (legacy formatBytes(): binary units, 2 decimals).
     */
    public static function bytes(string $rawBytes): string
    {
        $size = (float)$rawBytes;
        $index = 0;
        $last = count(self::BYTE_UNITS) - 1;
        while ($size >= 1024 && $index < $last) {
            $size /= 1024;
            $index++;
        }

        return round($size, 2) . ' ' . self::BYTE_UNITS[$index];
    }

    /**
     * Legacy: `if ($getdatalimit == 0) { $datalimit = ""; }`. Under PHP 8 the
     * empty string is not numeric and therefore not equal to 0, so only a
     * numeric zero hides the data limit.
     */
    public static function dataLimit(string $rawBytes): string
    {
        if ($rawBytes !== '' && is_numeric($rawBytes) && (float)$rawBytes === 0.0) {
            return '';
        }

        return self::bytes($rawBytes);
    }
}
