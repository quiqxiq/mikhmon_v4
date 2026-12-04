<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Pagination;
use RouterosAPI;

/**
 * Hotspot active connections (hotspot=active).
 */
final class HotspotActiveController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        $api = $ctx['API'] ?? null;
        $session = isset($ctx['session']) && is_scalar($ctx['session']) ? (string)$ctx['session'] : '';
        $serverActive = isset($ctx['serveractive']) && is_scalar($ctx['serveractive'])
            ? (string)$ctx['serveractive']
            : '';
        $rows = [];
        $total = 0;
        $activeOk = false;
        $loadError = '';
        $page = 1;
        $perPage = Pagination::perPage(null);
        $pagerHtml = '';

        if ($api instanceof RouterosAPI && $api->connected) {
            $activeOk = true;
            try {
                $raw = $serverActive !== ''
                    ? $api->comm('/ip/hotspot/active/print', ['?server' => $serverActive])
                    : $api->comm('/ip/hotspot/active/print');
                $active = is_array($raw) ? array_values(array_filter($raw, 'is_array')) : [];
                $total = count($active);

                $page = Pagination::page($this->pageParameter($ctx));
                $perPage = Pagination::perPage($this->perPageParameter($ctx));
                $pages = Pagination::pages($total, $perPage);
                if ($page > $pages) {
                    $page = $pages;
                }
                foreach (array_slice($active, ($page - 1) * $perPage, $perPage) as $activeRow) {
                    $rows[] = $this->activeRow($activeRow);
                }
                if (function_exists('mikhmon_pager')) {
                    $pagerHtml = (string)mikhmon_pager($total, $page, $perPage, $this->baseUrl($ctx));
                }
            } catch (\Throwable $e) {
                $loadError = $e->getMessage();
            }
        } else {
            $loadError = 'Gagal memuat hotspot aktif.';
        }

        return $this->render('pages.hotspot.active', [
            'session' => $session,
            'serveractive' => $serverActive,
            'count' => $total,
            'rows' => $rows,
            'page' => $page,
            'per_page' => $perPage,
            'pager_html' => $pagerHtml,
            'active_ok' => $activeOk,
            'load_error' => $loadError,
        ]);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function pageParameter(array $ctx): mixed
    {
        if (isset($ctx['page'])) {
            return $ctx['page'];
        }
        if (isset($ctx['_GET']) && is_array($ctx['_GET']) && isset($ctx['_GET']['page'])) {
            return $ctx['_GET']['page'];
        }

        return 1;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function perPageParameter(array $ctx): mixed
    {
        if (isset($ctx['_GET']) && is_array($ctx['_GET']) && isset($ctx['_GET']['per_page'])) {
            return $ctx['_GET']['per_page'];
        }

        return null;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function baseUrl(array $ctx): string
    {
        if (isset($ctx['url']) && is_string($ctx['url']) && $ctx['url'] !== '') {
            return $ctx['url'];
        }

        return './';
    }

    /**
     * @param array<string,mixed> $active
     * @return array<string,string>
     */
    private function activeRow(array $active): array
    {
        $uptime = (string)($active['uptime'] ?? '');
        if (function_exists('formatDTM')) {
            $uptime = (string)formatDTM($uptime);
        }
        $timeLeft = (string)($active['session-time-left'] ?? '');
        if (function_exists('formatDTM')) {
            $timeLeft = (string)formatDTM($timeLeft);
        }
        $bytesIn = (string)($active['bytes-in'] ?? '');
        if (function_exists('formatBytes')) {
            $bytesIn = (string)formatBytes($bytesIn, 2);
        }
        $bytesOut = (string)($active['bytes-out'] ?? '');
        if (function_exists('formatBytes')) {
            $bytesOut = (string)formatBytes($bytesOut, 2);
        }

        return [
            'id' => (string)($active['.id'] ?? ''),
            'server' => (string)($active['server'] ?? ''),
            'user' => (string)($active['user'] ?? ''),
            'address' => (string)($active['address'] ?? ''),
            'mac' => (string)($active['mac-address'] ?? ''),
            'uptime' => $uptime,
            'bytes_in' => $bytesIn,
            'bytes_out' => $bytesOut,
            'time_left' => $timeLeft,
            'login_by' => (string)($active['login-by'] ?? ''),
            'comment' => (string)($active['comment'] ?? ''),
        ];
    }
}
