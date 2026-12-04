<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Hotspot\QuickPrintService;
use RouterosAPI;

/**
 * Quick Print pages: the preset grid (?hotspot=quick-print) and the
 * add/edit/list page (?hotspot=list-quick-print).
 */
final class HotspotQuickPrintController extends Controller
{
    /** Tile colours of the legacy quick print grid. */
    private const TILE_COLORS = [
        'bg-blue',
        'bg-indigo',
        'bg-purple',
        'bg-pink',
        'bg-red',
        'bg-yellow',
        'bg-green',
        'bg-teal',
        'bg-cyan',
        'bg-grey',
        'bg-light-blue',
    ];

    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        $api = $this->api($ctx);
        $connected = $api instanceof RouterosAPI && $api->connected;
        $session = (string)($ctx['session'] ?? '');
        $currency = (string)($ctx['currency'] ?? 'Rp');
        $cekindo = isset($ctx['cekindo']) && is_array($ctx['cekindo']) ? $ctx['cekindo'] : [];
        $printers = new QuickPrintService();
        $sessionParam = rawurlencode($session);

        $packages = [];
        if ($connected) {
            foreach ($printers->all($api) as $preset) {
                $packages[] = [
                    'name' => $preset['name'],
                    'package' => $preset['package'],
                    'server' => $preset['server'],
                    'timelimit' => $preset['timelimit'],
                    'datalimit' => $printers->bytes($preset['datalimit']),
                    'validity' => $preset['validity'],
                    'price' => $printers->money($preset['price'], $currency, $cekindo),
                    'selling_price' => $printers->money($preset['selling_price'], $currency, $cekindo),
                    'url' => './?hotspot=quick-user&quickprint=' . rawurlencode($preset['name']) . '&session=' . $sessionParam,
                    'color' => self::TILE_COLORS[array_rand(self::TILE_COLORS)],
                ];
            }
        }

        return $this->render('pages.hotspot.quick-print', [
            'session' => $session,
            'offline' => !$connected,
            'packages' => $packages,
            'list_url' => './?hotspot=list-quick-print&session=' . $sessionParam,
        ]);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function manage(array $ctx): string
    {
        $api = $this->api($ctx);
        $connected = $api instanceof RouterosAPI && $api->connected;
        $session = (string)($ctx['session'] ?? '');
        $currency = (string)($ctx['currency'] ?? 'Rp');
        $cekindo = isset($ctx['cekindo']) && is_array($ctx['cekindo']) ? $ctx['cekindo'] : [];
        $printers = new QuickPrintService();
        $sessionParam = rawurlencode($session);
        $qpid = $this->query($ctx, 'qpid');
        $get = isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : $_GET;

        if ($connected && $qpid !== '' && array_key_exists('remove', $get)) {
            $printers->remove($api, $qpid);
            return '<script>window.location.reload()</script>';
        }
        if ($this->isPost($ctx) && isset($ctx['post']['name'])) {
            if ($connected) {
                $this->savePreset($api, $ctx, $printers);
            }
            $target = './?hotspot=list-quick-print&session=' . rawurlencode($session);
            return '<script>window.location=' . $this->jsString($target) . '</script>';
        }

        $preset = $connected && $qpid !== '' ? $printers->findById($api, $qpid) : [];
        $isEdit = $preset !== [];
        $datalimit = $isEdit ? $printers->datalimitForm($preset['datalimit']) : ['value' => '', 'unit' => 1048576, 'label' => 'MB'];
        $edit = [
            'package' => $isEdit ? $preset['package'] : '',
            'server' => $isEdit ? $preset['server'] : 'all',
            'usermode' => $isEdit ? $preset['usermode'] : 'up',
            'usermode_label' => $isEdit ? $printers->usermodeLabel($preset['usermode']) : '',
            'userlength' => $isEdit ? $preset['userlength'] : '4',
            'prefix' => $isEdit ? $preset['prefix'] : '',
            'char' => $isEdit ? $preset['char'] : 'lower',
            'char_label' => $isEdit ? $printers->charLabel($preset['usermode'], $preset['char']) : '',
            'profile' => $isEdit ? $preset['profile'] : '',
            'timelimit' => $isEdit ? $preset['timelimit'] : '',
            'datalimit' => $isEdit ? (string)$datalimit['value'] : '',
            'datalimit_unit' => (int)$datalimit['unit'],
            'datalimit_label' => (string)$datalimit['label'],
            'comment' => $isEdit ? $preset['comment'] : '',
        ];

        $rows = [];
        if ($connected) {
            foreach ($printers->all($api) as $item) {
                $rows[] = [
                    'id' => $item['id'],
                    'package' => $item['package'],
                    'server' => $item['server'],
                    'usermode' => $item['usermode'],
                    'userlength' => $item['userlength'],
                    'prefix' => $item['prefix'],
                    'profile' => $item['profile'],
                    'timelimit' => $item['timelimit'],
                    'datalimit' => $printers->bytes($item['datalimit']),
                    'validity' => $item['validity'],
                    'price' => $printers->money($item['price'], $currency, $cekindo),
                    'selling_price' => $printers->money($item['selling_price'], $currency, $cekindo),
                    'lock' => $item['lock'],
                    'comment' => $item['comment'],
                    'edit_url' => './?hotspot=list-quick-print&qpid=' . rawurlencode($item['id']) . '&session=' . $sessionParam,
                    'remove_url' => './?hotspot=list-quick-print&remove&qpid=' . rawurlencode($item['id']) . '&session=' . $sessionParam,
                ];
            }
        }

        return $this->render('pages.hotspot.quick-print-list', [
            'session' => $session,
            'offline' => !$connected,
            'is_edit' => $isEdit,
            'edit' => $edit,
            'servers' => $this->names($api, '/ip/hotspot/print'),
            'profiles' => $this->names($api, '/ip/hotspot/user/profile/print'),
            'rows' => $rows,
            'title' => ($isEdit ? t('_edit') : t('_add')) . ' ' . t('_quick_print'),
            'close_url' => $isEdit
                ? './?hotspot=list-quick-print&session=' . $sessionParam
                : './?hotspot=quick-print&session=' . $sessionParam,
            'csrf_field' => function_exists('mikhmon_csrf_field') ? mikhmon_csrf_field() : '',
        ]);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function savePreset(?RouterosAPI $api, array $ctx, QuickPrintService $printers): void
    {
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return;
        }
        $post = isset($ctx['post']) && is_array($ctx['post']) ? $ctx['post'] : [];
        $qpid = $this->query($ctx, 'qpid');
        $timelimit = (string)($post['timelimit'] ?? '');
        $datalimit = (string)($post['datalimit'] ?? '');
        $timelimit = $timelimit === '' ? '0' : $timelimit;
        $datalimit = $datalimit === ''
            ? '0'
            : (string)(int)round((float)$datalimit * (float)($post['mbgb'] ?? 1048576));
        $profile = (string)($post['profile'] ?? '');
        $rows = $api->comm('/ip/hotspot/user/profile/print', ['?name' => $profile]);
        $profileRow = isset($rows[0]) && is_array($rows[0]) ? $rows[0] : [];
        $meta = $printers->profileMeta($profileRow);

        $printers->save($api, $qpid, [
            'package' => (string)($post['name'] ?? ''),
            'server' => (string)($post['server'] ?? 'all'),
            'usermode' => ((string)($post['user'] ?? 'up')) === 'vc' ? 'vc' : 'up',
            'userlength' => (string)($post['userl'] ?? '4'),
            'prefix' => (string)($post['prefix'] ?? ''),
            'char' => (string)($post['char'] ?? 'lower'),
            'profile' => $profile,
            'timelimit' => $timelimit,
            'datalimit' => $datalimit,
            'comment' => (string)($post['adcomment'] ?? ''),
            'validity' => $meta['validity'],
            'price' => $meta['price'],
            'selling_price' => $meta['selling_price'],
            'lock' => $meta['lock'],
        ]);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function api(array $ctx): ?RouterosAPI
    {
        $api = $ctx['API'] ?? null;

        return $api instanceof RouterosAPI ? $api : null;
    }

    /**
     * @return array<int,string>
     */
    private function names(?RouterosAPI $api, string $command): array
    {
        if (!$api instanceof RouterosAPI || !$api->connected) {
            return [];
        }
        $names = [];
        foreach ((array)$api->comm($command) as $row) {
            if (is_array($row) && (string)($row['name'] ?? '') !== '') {
                $names[] = (string)$row['name'];
            }
        }

        return $names;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function query(array $ctx, string $key): string
    {
        if (isset($ctx[$key]) && is_scalar($ctx[$key])) {
            return (string)$ctx[$key];
        }
        $get = isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : $_GET;
        return isset($get[$key]) && is_scalar($get[$key]) ? (string)$get[$key] : '';
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function isPost(array $ctx): bool
    {
        if (isset($ctx['is_post'])) {
            return (bool)$ctx['is_post'];
        }
        return (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST');
    }

    private function jsString(string $value): string
    {
        return (string)json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
