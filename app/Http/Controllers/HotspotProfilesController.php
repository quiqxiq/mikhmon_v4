<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Hotspot\HotspotProfileService;
use App\Services\Hotspot\HotspotProfileWriter;
use RouterosAPI;

/**
 * Hotspot user-profile pages.
 *
 * Legacy entry points: hotspot/userprofile.php (index), hotspot/adduserprofile.php
 * (add) and hotspot/userprofilebyname.php (show).
 */
final class HotspotProfilesController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        $service = new HotspotProfileService();

        return $this->render(
            'pages.hotspot.profiles',
            $service->listData($this->api($ctx), $this->session($ctx), $ctx),
        );
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function add(array $ctx): string
    {
        $api = $this->api($ctx);
        $session = $this->session($ctx);
        $service = new HotspotProfileService();
        $writer = new HotspotProfileWriter();
        $formError = '';

        if ($this->isPost($ctx) && isset($ctx['post']['name'])) {
            $result = $writer->create($api, $session, (array)($ctx['post'] ?? []));
            if ($result['redirect'] !== '') {
                return $result['redirect'];
            }
            $formError = $result['error'];
        }

        $data = $service->addData($api, $session, $ctx);
        if ($formError !== '') {
            $data['form_error'] = $formError;
        }

        return $this->render('pages.hotspot.add-profile', $data);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function show(array $ctx): string
    {
        $api = $this->api($ctx);
        $session = $this->session($ctx);
        $service = new HotspotProfileService();
        $writer = new HotspotProfileWriter();
        $data = $service->detailData($api, $session, $this->profileParameter($ctx), $ctx);

        if ($this->isPost($ctx) && isset($ctx['post']['name']) && empty($data['not_found'])) {
            $result = $writer->update($api, $session, (array)($ctx['post'] ?? []), $data);
            if ($result['redirect'] !== '') {
                return $result['redirect'];
            }
            if ($result['error'] !== '') {
                $data['form_error'] = $result['error'];
            }
        }

        return $this->render('pages.hotspot.profile', $data);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function api(array $ctx): ?RouterosAPI
    {
        return isset($ctx['API']) && $ctx['API'] instanceof RouterosAPI ? $ctx['API'] : null;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function session(array $ctx): string
    {
        return isset($ctx['session']) && is_scalar($ctx['session']) ? (string)$ctx['session'] : '';
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function isPost(array $ctx): bool
    {
        return !empty($ctx['is_post']);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function profileParameter(array $ctx): string
    {
        if (isset($ctx['userprofile']) && is_scalar($ctx['userprofile'])) {
            return (string)$ctx['userprofile'];
        }
        if (isset($ctx['_GET']) && is_array($ctx['_GET']) && isset($ctx['_GET']['user-profile'])) {
            return (string)$ctx['_GET']['user-profile'];
        }

        return '';
    }
}
