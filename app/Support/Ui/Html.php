<?php

declare(strict_types=1);

namespace App\Support\Ui;

use App\Http\Csrf;
use App\Support\Pagination;

/**
 * Shared HTML builders used by legacy pages and converted Blade views.
 *
 * Extracted from bootstrap/legacy/ui.php (the include keeps the global mikhmon_* wrapper
 * functions). The output is kept byte-for-byte identical: pages, partials and
 * the shell JavaScript depend on these exact class names and markup.
 */
final class Html
{
    /**
     * @param mixed $value
     */
    public static function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @param mixed $value
     */
    public static function money($value, string $currency = 'Rp', int $decimals = 0): string
    {
        return $currency . ' ' . number_format((float)$value, $decimals, ',', '.');
    }

    /**
     * Merge query parameters into a relative URL, preserving the path.
     *
     * @param array<string,mixed> $params
     */
    public static function url(string $base, array $params = []): string
    {
        $pos = strpos($base, '?');
        if ($pos === false) {
            $path = $base;
            $query = [];
        } else {
            $path = substr($base, 0, $pos);
            $query = [];
            parse_str(substr($base, $pos + 1), $query);
        }
        foreach ($params as $key => $value) {
            if ($value === null) {
                unset($query[$key]);
            } else {
                $query[$key] = $value;
            }
        }
        $qs = http_build_query($query);

        return $path . ($qs !== '' ? '?' . $qs : '');
    }

    public static function pager(int $total, int $page, int $perPage, string $baseUrl): string
    {
        if ($total <= 0) {
            return '';
        }
        $pages = Pagination::pages($total, $perPage);
        $page = min(max(1, $page), $pages);
        $from = (($page - 1) * $perPage) + 1;
        $to = min($total, $page * $perPage);
        $out = '<div class="mm-pagination-wrap">';
        $out .= '<span class="mm-page-info">Menampilkan <b>' . number_format($from, 0, ',', '.') . '–' . number_format($to, 0, ',', '.') . '</b> dari <b>' . number_format($total, 0, ',', '.') . '</b></span>';
        $out .= '<div class="mm-pagination-tools"><label class="mm-per-page">Baris <select onchange="if(this.value){location.href=this.value;}">';
        foreach (Pagination::SIZES as $size) {
            $url = self::url($baseUrl, ['per_page' => $size, 'page' => 1]);
            $out .= '<option value="' . self::e($url) . '"' . ($size === $perPage ? ' selected' : '') . '>' . $size . '</option>';
        }
        $out .= '</select></label><nav class="mm-pagination" aria-label="Pagination">';
        if ($page > 1) {
            $out .= '<a class="mm-page-btn" href="' . self::e(self::url($baseUrl, ['page' => 1, 'per_page' => $perPage])) . '" aria-label="Halaman pertama">&laquo;</a>';
            $out .= '<a class="mm-page-btn" href="' . self::e(self::url($baseUrl, ['page' => $page - 1, 'per_page' => $perPage])) . '" aria-label="Halaman sebelumnya">&lsaquo;</a>';
        } else {
            $out .= '<span class="mm-page-btn is-disabled">&laquo;</span><span class="mm-page-btn is-disabled">&lsaquo;</span>';
        }
        foreach (Pagination::window($page, $pages) as $item) {
            if ($item === '...') {
                $out .= '<span class="mm-page-ellipsis">…</span>';
                continue;
            }
            $number = (int)$item;
            $active = $number === $page;
            $out .= '<a class="mm-page-btn' . ($active ? ' is-active' : '') . '"'
                . ($active ? ' aria-current="page"' : '')
                . ' href="' . self::e(self::url($baseUrl, ['page' => $number, 'per_page' => $perPage])) . '">'
                . $number . '</a>';
        }
        if ($page < $pages) {
            $out .= '<a class="mm-page-btn" href="' . self::e(self::url($baseUrl, ['page' => $page + 1, 'per_page' => $perPage])) . '" aria-label="Halaman berikutnya">&rsaquo;</a>';
            $out .= '<a class="mm-page-btn" href="' . self::e(self::url($baseUrl, ['page' => $pages, 'per_page' => $perPage])) . '" aria-label="Halaman terakhir">&raquo;</a>';
        } else {
            $out .= '<span class="mm-page-btn is-disabled">&rsaquo;</span><span class="mm-page-btn is-disabled">&raquo;</span>';
        }

        return $out . '</nav></div></div>';
    }

    public static function perPage(int $perPage, string $baseUrl): string
    {
        $out = '<label class="mm-per-page">Baris <select onchange="if(this.value){location.href=this.value;}">';
        foreach (Pagination::SIZES as $size) {
            $url = self::url($baseUrl, ['per_page' => $size, 'page' => 1]);
            $out .= '<option value="' . self::e($url) . '"' . ($size === $perPage ? ' selected' : '') . '>' . $size . '</option>';
        }

        return $out . '</select></label>';
    }

    /**
     * @param array<string,mixed> $status
     */
    public static function sourceBadge(array $status): string
    {
        if (!empty($status['empty'])) {
            return '<span class="mm-badge bg-grey text-white">Belum ada data</span>';
        }
        $invalidCount = isset($status['db']['invalid']) ? (int)$status['db']['invalid'] : 0;
        if (!empty($status['in_sync'])) {
            $label = '100% Sinkron' . ($invalidCount > 0 ? ' · ' . number_format($invalidCount, 0, ',', '.') . ' invalid' : '');

            return '<span class="mm-badge bg-green text-white"><i class="fa fa-check"></i> ' . self::e($label) . '</span>';
        }
        $unsynced = isset($status['unsynced']) ? (int)$status['unsynced'] : (int)($status['db']['missing'] ?? 0);
        $unsyncedPct = array_key_exists('unsynced_percent', $status) ? $status['unsynced_percent'] : null;
        $extra = isset($status['archive_extra']) ? $status['archive_extra'] : ($status['db']['extra'] ?? null);
        $verified = !empty($status['verified']) || !empty($status['router']['complete']);
        $parts = [];
        if ($unsyncedPct !== null) {
            $parts[] = 'Belum tersinkron ' . number_format($unsynced, 0, ',', '.')
                . ' (' . number_format((float)$unsyncedPct, 1, ',', '.') . '%)';
        } else {
            $parts[] = 'Belum diverifikasi';
        }
        if ($extra !== null && $extra > 0) {
            $parts[] = number_format((int)$extra, 0, ',', '.') . ' arsip DB';
        }
        $class = 'bg-yellow text-dark';
        if ($unsyncedPct !== null && $unsynced === 0) {
            $class = 'bg-blue text-white';
        } elseif ($unsynced > 0) {
            $class = 'bg-orange text-white';
        }

        return '<span class="mm-badge ' . $class . '"><i class="fa fa-refresh"></i> ' . self::e(implode(' · ', $parts)) . '</span>';
    }

    public static function pageHeader(string $title, string $icon = 'fa-money', string $actions = '', string $subtitle = ''): string
    {
        $out = '<header class="mm-page-head"><div class="mm-page-title"><h1><i class="fa ' . self::e($icon) . '"></i> ' . self::e($title) . '</h1>';
        if ($subtitle !== '') {
            $out .= '<p class="mm-page-sub">' . $subtitle . '</p>';
        }
        $out .= '</div><div class="mm-page-actions">' . $actions . '</div></header>';

        return $out;
    }

    public static function emptyState(string $title, string $message, string $action = ''): string
    {
        return '<div class="mm-empty"><i class="fa fa-database"></i><h3>' . self::e($title) . '</h3>'
            . '<p>' . self::e($message) . '</p>' . $action . '</div>';
    }

    public static function alert(string $type, string $message): string
    {
        $class = $type === 'danger' ? 'mm-alert-danger' : ($type === 'warning' ? 'mm-alert-warning' : 'mm-alert-info');

        return '<div class="mm-alert ' . $class . '">' . $message . '</div>';
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf" value="' . self::e(Csrf::token()) . '">';
    }
}
