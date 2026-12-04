<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Hotspot\HotspotUserAddService;
use App\Services\Hotspot\HotspotUserEditService;
use App\Services\Hotspot\HotspotUsersByProfileService;
use App\Services\Hotspot\HotspotUsersService;

/**
 * Hotspot user pages: list, edit, add and the profile card overview.
 */
final class HotspotUsersController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        return $this->render('pages.hotspot.users', (new HotspotUsersService())->index($ctx));
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function show(array $ctx): string
    {
        $data = (new HotspotUserEditService())->show($ctx);
        if (isset($data['redirect_html'])) {
            return (string)$data['redirect_html'];
        }

        return $this->render('pages.hotspot.user', $data);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function add(array $ctx): string
    {
        $data = (new HotspotUserAddService())->add($ctx);
        if (isset($data['redirect_html']) && $data['redirect_html'] !== '') {
            return (string)$data['redirect_html'];
        }

        return $this->render('pages.hotspot.add-user', $data);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function byProfile(array $ctx): string
    {
        return $this->render('pages.hotspot.userbyprofile', (new HotspotUsersByProfileService())->build($ctx));
    }
}
