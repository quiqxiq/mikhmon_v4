<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

/**
 * Validity/price/lock summary for one hotspot user profile
 * (process/getvalidprice.php).
 *
 * The profile's on-login script carries the voucher metadata as comma separated
 * parts: [2] price, [3] validity, [4] selling price, [6] lock user.
 */
final class ValidPriceService
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function build(array $ctx): string
    {
        $api = LegacyRouterApi::fromContext($ctx);
        $get = EndpointContext::get($ctx);
        $profileName = isset($get['name']) ? (string)$get['name'] : '';
        if ($profileName === '') {
            return '';
        }

        $currency = $this->ctxValue($ctx, 'currency');
        $validityLabel = $this->ctxValue($ctx, 'validity_label');
        $lockLabel = $this->ctxValue($ctx, 'lock_label');
        $priceLabel = $this->ctxValue($ctx, 'price_label');
        $sellingPriceLabel = $this->ctxValue($ctx, 'selling_price_label');

        $profile = LegacyRouterApi::first(
            $api,
            '/ip/hotspot/user/profile/print',
            ['?name' => $profileName],
        );
        $onLogin = isset($profile['on-login']) ? (string)$profile['on-login'] : '';
        $parts = explode(',', $onLogin);
        $validity = isset($parts[3]) ? (string)$parts[3] : '';
        $priceValue = isset($parts[2]) ? (string)$parts[2] : '0';
        $sellingPriceValue = isset($parts[4]) ? (string)$parts[4] : '0';
        $lock = isset($parts[6]) ? (string)$parts[6] : '';
        $indonesian = in_array($currency, ['Rp', 'rp', 'IDR', 'idr'], true);

        $valid = $validityLabel . ' : ' . $validity;
        $lockStr = '| ' . $lockLabel . ' : ' . $lock;
        $price = '';
        if ((float)$priceValue != 0) {
            $price = '| ' . $priceLabel . ' : ' . $currency . ' '
                . ($indonesian
                    ? number_format((float)$priceValue, 0, ',', '.')
                    : number_format((float)$priceValue));
        }
        $sellingPrice = '';
        if ((float)$sellingPriceValue != 0) {
            $sellingPrice = '| ' . $sellingPriceLabel . ' : ' . $currency . ' '
                . ($indonesian
                    ? number_format((float)$sellingPriceValue, 0, ',', '.')
                    : number_format((float)$sellingPriceValue));
        }

        return '<b id="getdata">' . $valid . ' ' . $price . ' ' . $sellingPrice . ' '
            . $lockStr . '</b><span id="validity">' . $validity . '</span> ';
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function ctxValue(array $ctx, string $key): string
    {
        return isset($ctx[$key]) && is_scalar($ctx[$key]) ? (string)$ctx[$key] : '';
    }
}
