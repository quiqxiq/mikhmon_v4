<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

/**
 * Formats the RouterOS hotspot user-profile records for the Blade views.
 */
final class HotspotProfilePresenter
{
    /**
     * @param array<string,mixed> $profile
     * @param array<string,mixed> $cekindo
     * @return array<string,string>
     */
    public function row(array $profile, string $currency, array $cekindo): array
    {
        $parts = explode(',', (string)($profile['on-login'] ?? ''));

        return [
            'id' => (string)($profile['.id'] ?? ''),
            'name' => (string)($profile['name'] ?? ''),
            'shared_users' => (string)($profile['shared-users'] ?? ''),
            'rate_limit' => (string)($profile['rate-limit'] ?? ''),
            'expiry_mode' => $this->listExpiryLabel((string)($parts[1] ?? '')),
            'validity' => (string)($parts[3] ?? ''),
            'price' => $this->priceLabel((string)($parts[2] ?? ''), $currency, $cekindo),
            'selling_price' => $this->priceLabel((string)($parts[4] ?? ''), $currency, $cekindo),
            'lock_user' => (string)($parts[6] ?? ''),
        ];
    }

    private function listExpiryLabel(string $mode): string
    {
        switch ($mode) {
            case 'rem':
                return 'Remove';
            case 'ntf':
                return 'Notice';
            case 'remc':
                return 'Remove & Record';
            case 'ntfc':
                return 'Notice & Record';
            default:
                return '';
        }
    }

    private function detailExpiryLabel(string $mode): string
    {
        switch ($mode) {
            case 'rem':
                return 'Remove';
            case 'ntf':
                return 'Notice';
            case 'remc':
                return 'Remove & Record';
            case 'ntfc':
                return 'Notice & Record';
            default:
                return 'None';
        }
    }

    /**
     * Legacy money formatting: Indonesian currencies without decimals.
     *
     * @param array<string,mixed> $cekindo
     */
    private function priceLabel(string $raw, string $currency, array $cekindo): string
    {
        $price = trim($raw);
        if ($price === '' || $price === '0') {
            return '';
        }
        $indo = isset($cekindo['indo']) && is_array($cekindo['indo']) ? $cekindo['indo'] : [];
        if ($currency === '' || in_array($currency, $indo, true)) {
            return number_format((float)$price, 0, ',', '.');
        }

        return number_format((float)$price, 2);
    }

    /**
     * @return array<string,string>
     */
    public function blank(): array
    {
        return [
            'id' => '',
            'name' => '',
            'shared_users' => '1',
            'rate_limit' => '',
            'exp_mode' => '',
            'exp_mode_label' => '',
            'validity' => '',
            'price' => '',
            'selling_price' => '',
            'lock_user' => 'Disable',
            'pool' => 'none',
            'parent' => 'none',
        ];
    }

    /**
     * Profile values shown by the edit form, parsed from the legacy
     * comma separated on-login payload.
     *
     * @param array<string,mixed> $profile
     * @return array<string,string>
     */
    public function detail(array $profile): array
    {
        $parts = explode(',', (string)($profile['on-login'] ?? ''));
        $mode = (string)($parts[1] ?? '');
        $modeLabel = $this->detailExpiryLabel($mode);
        if ($modeLabel === 'None') {
            $mode = '0';
        }
        $price = (string)($parts[2] ?? '');
        if ($price === '0') {
            $price = '';
        }
        $sellingPrice = (string)($parts[4] ?? '');
        if ($sellingPrice === '0') {
            $sellingPrice = '';
        }
        $lockUser = (string)($parts[6] ?? '');
        if ($lockUser === '') {
            $lockUser = 'Disable';
        }
        $pool = (string)($profile['address-pool'] ?? '');
        if ($pool === '') {
            $pool = 'none';
        }
        $parent = (string)($profile['parent-queue'] ?? '');
        if ($parent === '') {
            $parent = 'none';
        }

        return [
            'id' => (string)($profile['.id'] ?? ''),
            'name' => (string)($profile['name'] ?? ''),
            'shared_users' => (string)($profile['shared-users'] ?? ''),
            'rate_limit' => (string)($profile['rate-limit'] ?? ''),
            'exp_mode' => $mode,
            'exp_mode_label' => $modeLabel,
            'validity' => (string)($parts[3] ?? ''),
            'price' => $price,
            'selling_price' => $sellingPrice,
            'lock_user' => $lockUser,
            'pool' => $pool,
            'parent' => $parent,
        ];
    }
}
