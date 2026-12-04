<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

/**
 * Cached live-vs-database comparison produced by process/live_sales.php
 * (process/live_compare.php).
 */
final class LiveCompareService
{
    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    public function build(array $ctx): array
    {
        $get = EndpointContext::get($ctx);
        $session = isset($get['session']) ? (string)$get['session'] : '';
        if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
            throw new EndpointHttpError(400, ['ok' => false, 'error' => 'session tidak valid']);
        }

        $file = $this->cacheFile($ctx, $session);
        if (!is_file($file)) {
            return ['ok' => false, 'error' => 'belum ada data live'];
        }

        $raw = @file_get_contents($file);
        $data = json_decode(is_string($raw) ? $raw : '', true);
        if (!is_array($data)) {
            return ['ok' => false, 'error' => 'cache tidak valid'];
        }

        $data['ok'] = true;
        $data['cached'] = true;

        return $data;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function cacheFile(array $ctx, string $session): string
    {
        if (isset($ctx['cache_file']) && is_string($ctx['cache_file']) && $ctx['cache_file'] !== '') {
            return $ctx['cache_file'];
        }

        $file = mikhmon_live_compare_cache_file($session);
        if (!is_file($file)) {
            $legacy = mikhmon_cache_dir() . '/live-compare-' . hash('sha256', $session) . '.json';
            if (is_file($legacy)) {
                $file = $legacy;
            }
        }

        return $file;
    }
}
