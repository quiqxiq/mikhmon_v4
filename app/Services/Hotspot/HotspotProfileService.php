<?php

declare(strict_types=1);

namespace App\Services\Hotspot;

use App\Support\Pagination;
use RouterosAPI;

/**
 * Read-side data for the hotspot user-profile pages (hotspot/userprofile.php,
 * hotspot/adduserprofile.php and hotspot/userprofilebyname.php).
 */
final class HotspotProfileService
{
    private const PROFILE_TTL = 60;

    private HotspotProfilePresenter $presenter;

    public function __construct()
    {
        $this->presenter = new HotspotProfilePresenter();
    }

    /**
     * Data for the profile list page (hotspot=user-profiles).
     *
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function listData(?RouterosAPI $api, string $session, array $context): array
    {
        $currency = $this->currency($context);
        $cekindo = $this->cekindo($context);
        $rows = [];
        $total = 0;
        $error = '';
        $page = 1;
        $perPage = Pagination::perPage(null);
        $pagerHtml = '';

        if ($api instanceof RouterosAPI && $api->connected) {
            try {
                $read = mikhmon_router_cached(
                    $api,
                    $session,
                    '/ip/hotspot/user/profile/print',
                    [],
                    self::PROFILE_TTL,
                );
                $profiles = isset($read['data']) && is_array($read['data']) ? $read['data'] : [];
                $profiles = array_values(array_filter($profiles, 'is_array'));
                $total = count($profiles);

                $page = Pagination::page($this->pageParameter($context));
                $perPage = Pagination::perPage($this->perPageParameter($context));
                $pages = Pagination::pages($total, $perPage);
                if ($page > $pages) {
                    $page = $pages;
                }
                $slice = array_slice($profiles, ($page - 1) * $perPage, $perPage);
                foreach ($slice as $profile) {
                    $rows[] = $this->presenter->row($profile, $currency, $cekindo);
                }
                if (function_exists('mikhmon_pager')) {
                    $pagerHtml = (string)mikhmon_pager($total, $page, $perPage, $this->baseUrl($context));
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        } else {
            $error = 'Router tidak terhubung';
        }

        return [
            'session' => $session,
            'count' => $total,
            'total' => $total,
            'rows' => $rows,
            'page' => $page,
            'per_page' => $perPage,
            'pager_html' => $pagerHtml,
            'profile_error' => $error,
            'currency' => $currency,
        ];
    }

    /**
     * Data for the "add profile" form (user-profile=add).
     *
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function addData(?RouterosAPI $api, string $session, array $context): array
    {
        $pools = [];
        $queues = [];
        $loadError = '';

        if ($api instanceof RouterosAPI && $api->connected) {
            try {
                $poolRead = $api->comm('/ip/pool/print');
                $pools = $this->namesFromRows($poolRead);
                $queueRead = $api->comm('/queue/simple/print', ['?dynamic' => 'false']);
                $queues = $this->namesFromRows($queueRead);
            } catch (\Throwable $e) {
                $loadError = $e->getMessage();
            }
        } else {
            $loadError = 'Router tidak terhubung';
        }

        return [
            'session' => $session,
            'pools' => $pools,
            'queues' => $queues,
            'currency' => $this->currency($context),
            'is_edit' => false,
            'profile' => $this->presenter->blank(),
            'mon_color' => 'text-muted',
            'load_error' => $loadError,
            'form_error' => '',
        ];
    }

    /**
     * Data for the edit profile page (user-profile=<id|name>).
     *
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public function detailData(?RouterosAPI $api, string $session, string $requested, array $context): array
    {
        $data = [
            'session' => $session,
            'currency' => $this->currency($context),
            'is_edit' => true,
            'not_found' => false,
            'load_error' => '',
            'pools' => [],
            'queues' => [],
            'profile' => $this->presenter->blank(),
            'mon_color' => 'text-muted',
            'scheduler_id' => '',
            'form_error' => '',
        ];

        if (!$api instanceof RouterosAPI || !$api->connected) {
            $data['load_error'] = 'Router tidak terhubung';
            return $data;
        }

        try {
            $profileId = $requested;
            if ($profileId !== '' && substr($profileId, 0, 1) !== '*') {
                $lookup = mikhmon_router_cached(
                    $api,
                    $session,
                    '/ip/hotspot/user/profile/print',
                    ['?name' => $profileId, '.proplist' => '.id'],
                    self::PROFILE_TTL,
                );
                $found = isset($lookup['data']) && is_array($lookup['data']) ? array_values($lookup['data']) : [];
                $profileId = isset($found[0]['.id']) ? (string)$found[0]['.id'] : '';
            }

            $poolRead = mikhmon_router_cached(
                $api,
                $session,
                '/ip/pool/print',
                ['.proplist' => 'name'],
                self::PROFILE_TTL,
            );
            $data['pools'] = $this->namesFromRows(isset($poolRead['data']) ? $poolRead['data'] : []);

            if ($profileId === '') {
                $data['not_found'] = true;
                return $data;
            }

            $profileRead = mikhmon_router_cached(
                $api,
                $session,
                '/ip/hotspot/user/profile/print',
                ['?.id' => $profileId],
                self::PROFILE_TTL,
            );
            $profileRows = isset($profileRead['data']) && is_array($profileRead['data'])
                ? array_values($profileRead['data'])
                : [];
            $profile = isset($profileRows[0]) && is_array($profileRows[0]) ? $profileRows[0] : [];

            $queueRead = mikhmon_router_cached(
                $api,
                $session,
                '/queue/simple/print',
                ['?dynamic' => 'false', '.proplist' => 'name'],
                self::PROFILE_TTL,
            );
            $data['queues'] = $this->namesFromRows(isset($queueRead['data']) ? $queueRead['data'] : []);

            $profileName = (string)($profile['name'] ?? '');
            $schedulerRead = mikhmon_router_cached(
                $api,
                $session,
                '/system/scheduler/print',
                ['?name' => $profileName, '.proplist' => '.id,name,disabled'],
                self::PROFILE_TTL,
            );
            $schedulers = isset($schedulerRead['data']) && is_array($schedulerRead['data'])
                ? array_values($schedulerRead['data'])
                : [];
            $scheduler = isset($schedulers[0]) && is_array($schedulers[0]) ? $schedulers[0] : [];
            $schedulerName = (string)($scheduler['name'] ?? '');
            $schedulerDisabled = (string)($scheduler['disabled'] ?? '');
            $data['scheduler_id'] = (string)($scheduler['.id'] ?? '');
            $data['mon_color'] = ($schedulerName === '' || $schedulerDisabled === 'true')
                ? 'text-orange'
                : 'text-green';

            $data['profile'] = $this->presenter->detail($profile);
        } catch (\Throwable $e) {
            $data['load_error'] = $e->getMessage();
        }

        return $data;
    }

    /**
     * @param mixed $rows
     * @return array<int,string>
     */
    private function namesFromRows($rows): array
    {
        $names = [];
        if (!is_array($rows)) {
            return $names;
        }
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = isset($row['name']) ? (string)$row['name'] : '';
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * @param array<string,mixed> $context
     */
    private function pageParameter(array $context): mixed
    {
        if (isset($context['page'])) {
            return $context['page'];
        }
        if (isset($context['_GET']) && is_array($context['_GET']) && isset($context['_GET']['page'])) {
            return $context['_GET']['page'];
        }

        return 1;
    }

    /**
     * @param array<string,mixed> $context
     */
    private function perPageParameter(array $context): mixed
    {
        if (isset($context['_GET']) && is_array($context['_GET']) && isset($context['_GET']['per_page'])) {
            return $context['_GET']['per_page'];
        }

        return null;
    }

    /**
     * @param array<string,mixed> $context
     */
    private function baseUrl(array $context): string
    {
        if (isset($context['url']) && is_string($context['url']) && $context['url'] !== '') {
            return $context['url'];
        }
        if (isset($context['_SERVER']) && is_array($context['_SERVER']) && isset($context['_SERVER']['REQUEST_URI'])) {
            return (string)$context['_SERVER']['REQUEST_URI'];
        }

        return './';
    }

    /**
     * @param array<string,mixed> $context
     */
    private function currency(array $context): string
    {
        return isset($context['currency']) && is_scalar($context['currency'])
            ? (string)$context['currency']
            : 'Rp';
    }

    /**
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    private function cekindo(array $context): array
    {
        return isset($context['cekindo']) && is_array($context['cekindo']) ? $context['cekindo'] : [];
    }
}
