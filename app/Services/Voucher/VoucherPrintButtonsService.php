<?php

declare(strict_types=1);

namespace App\Services\Voucher;

/**
 * The bluetooth/thermal receipt helper fragment of the legacy
 * `voucher/printbt.php`.
 *
 * The legacy file was a PHP template included by the Quick Print page
 * (`HotspotQuickService::printScript()` extracts a variable bag and includes
 * `voucher/printbt.php`). The file is now a thin shim that forwards that
 * variable bag here; the generated JavaScript keeps the legacy function name,
 * `commandsToPrint` payload and QuickPrinter intent URL, so the printed receipt
 * and the `onclick`/`onload` usage stay byte-compatible for normal vouchers.
 */
final class VoucherPrintButtonsService
{
    private const INTENT = '#Intent;scheme=quickprinter;package=pe.diegoveloper.printerserverapp;end;';

    /**
     * @param array<string,mixed> $ctx Legacy include scope (extracted variables).
     */
    public function render(array $ctx): string
    {
        $hotspotname = $this->text($ctx, 'hotspotname');
        $uname = $this->text($ctx, 'uname');
        $upass = $this->text($ctx, 'upass');
        $getvalid = $this->text($ctx, 'getvalid');
        $validity = $this->text($ctx, 'validity');
        $utimelimit = $this->text($ctx, 'utimelimit');
        $timelimit = $this->text($ctx, 'timelimit');
        $udatalimit = $this->text($ctx, 'udatalimit');
        $dataUnit = $this->text($ctx, 'MG');
        $getprice = $this->text($ctx, 'getprice');
        $pricebt = $this->text($ctx, 'pricebt');
        $dnsname = $this->text($ctx, 'dnsname');
        $qrbt = $this->text($ctx, 'qrbt');
        $qrcode = $this->text($ctx, 'qrcode');

        $lines = [];
        $lines[] = '<center><big><bold>' . $hotspotname . "\n";
        $lines[] = '<center>' . date('Y-m-d h:i:sa') . "\n";
        $lines[] = "<line0>\n";
        if ($uname === $upass) {
            $lines[] = $this->label($ctx, '_voucher_code', 'Voucher Code') . ' :;; ' . $uname . "\n";
        } else {
            $lines[] = $this->label($ctx, '_user_name', 'Username') . ' :;; ' . $uname . "\n";
            $lines[] = $this->label($ctx, '_password', 'Password') . ' :;; ' . $upass . "\n";
        }
        if ($getvalid !== '') {
            $lines[] = $this->label($ctx, '_validity', 'Validity') . ' :;; ' . $validity . "\n";
        }
        if ($utimelimit !== '') {
            $lines[] = $this->label($ctx, '_time_limit', 'Time Limit') . ' :;; ' . $timelimit . "\n";
        }
        if ($udatalimit !== '') {
            $lines[] = $this->label($ctx, '_data_limit', 'Data Limit') . ' :;; ' . $udatalimit . $dataUnit . "\n";
        }
        if ($getprice !== '' && (float)$getprice !== 0.0) {
            $lines[] = $this->label($ctx, '_price', 'Price') . ' :;; ' . $pricebt . "\n";
        }
        $lines[] = "<line0>\n";
        $lines[] = '<center>Login : http://' . $dnsname . "\n";
        if ($qrbt === 'enable') {
            $lines[] = '<center><image>' . $qrcode . "\n";
        } else {
            $lines[] = "\n";
        }
        $lines[] = '<cut>';

        $encoded = [];
        foreach ($lines as $line) {
            $encoded[] = (string)json_encode(
                $line,
                JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
            );
        }

        return "<script>\n"
            . "function sendToQuickPrinterChrome(){\n"
            . "    var commandsToPrint =\n"
            . '        ' . implode(" +\n        ", $encoded) . ";\n"
            . "    var textEncoded = encodeURI(commandsToPrint);\n"
            . '    window.location.href="intent://"+textEncoded+"' . self::INTENT . '";' . "\n"
            . "}\n"
            . '</script>';
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function label(array $ctx, string $key, string $fallback): string
    {
        $value = $this->text($ctx, $key);
        if ($value !== '') {
            return $value;
        }
        if (function_exists('t')) {
            $translated = t($key);
            if ($translated !== '') {
                return $translated;
            }
        }

        return $fallback;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function text(array $ctx, string $key): string
    {
        return isset($ctx[$key]) && is_scalar($ctx[$key]) ? (string)$ctx[$key] : '';
    }
}
