<?php

declare(strict_types=1);

/**
 * Shared view helper shim. The HTML builders live in App\Support\Ui\Html.
 *
 * Output stays byte-for-byte identical because legacy pages, converted Blade
 * partials and tests call these global functions directly.
 */

if (!function_exists('mikhmon_e')) {
    /**
     * @param mixed $value
     */
    function mikhmon_e($value): string
    {
        return \App\Support\Ui\Html::e($value);
    }
}

if (!function_exists('mikhmon_money')) {
    /**
     * @param mixed $value
     */
    function mikhmon_money($value, string $currency = 'Rp', int $decimals = 0): string
    {
        return \App\Support\Ui\Html::money($value, $currency, $decimals);
    }
}

if (!function_exists('mikhmon_url')) {
    /**
     * @param array<string,mixed> $params
     */
    function mikhmon_url(string $base, array $params = array()): string
    {
        return \App\Support\Ui\Html::url($base, $params);
    }
}

if (!function_exists('mikhmon_pager')) {
    function mikhmon_pager(int $total, int $page, int $perPage, string $baseUrl): string
    {
        return \App\Support\Ui\Html::pager($total, $page, $perPage, $baseUrl);
    }
}

if (!function_exists('mikhmon_per_page')) {
    function mikhmon_per_page(int $perPage, string $baseUrl): string
    {
        return \App\Support\Ui\Html::perPage($perPage, $baseUrl);
    }
}

if (!function_exists('mikhmon_source_badge')) {
    /**
     * @param array<string,mixed> $status
     */
    function mikhmon_source_badge(array $status): string
    {
        return \App\Support\Ui\Html::sourceBadge($status);
    }
}

if (!function_exists('mikhmon_page_header')) {
    function mikhmon_page_header(string $title, string $icon = 'fa-money', string $actions = '', string $subtitle = ''): string
    {
        return \App\Support\Ui\Html::pageHeader($title, $icon, $actions, $subtitle);
    }
}

if (!function_exists('mikhmon_empty_state')) {
    function mikhmon_empty_state(string $title, string $message, string $action = ''): string
    {
        return \App\Support\Ui\Html::emptyState($title, $message, $action);
    }
}

if (!function_exists('mikhmon_alert')) {
    function mikhmon_alert(string $type, string $message): string
    {
        return \App\Support\Ui\Html::alert($type, $message);
    }
}

if (!function_exists('mikhmon_csrf_field')) {
    function mikhmon_csrf_field(): string
    {
        return \App\Support\Ui\Html::csrfField();
    }
}
