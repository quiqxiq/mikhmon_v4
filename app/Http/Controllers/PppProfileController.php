<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ppp\PppProfileService;
use App\Services\Ppp\PppProfileWriter;
use App\Services\Ppp\PppRouter;

/**
 * PPP profile pages.
 *
 * Legacy entry points: ppp/pppprofile.php (index), ppp/addpppprofile.php
 * (add), ppp/profilebyname.php (show) and process/removepprofile.php (remove).
 */
final class PppProfileController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        return $this->render('pages.ppp.profiles', (new PppProfileService())->listData($ctx));
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function add(array $ctx): string
    {
        $service = new PppProfileService();
        $data = $service->addData($ctx);

        if ($this->isPost($ctx) && isset($this->post($ctx)['name'])) {
            $result = (new PppProfileWriter())->create(
                PppRouter::api($ctx),
                $this->session($ctx),
                $this->post($ctx),
            );
            if ($result['redirect'] !== '') {
                return $result['redirect'];
            }
            $data['form_error'] = $result['error'];
        }

        return $this->render('pages.ppp.add-profile', $data);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function show(array $ctx): string
    {
        $service = new PppProfileService();
        $data = $service->showData($ctx);

        if ($this->isPost($ctx) && isset($this->post($ctx)['name']) && empty($data['not_found'])) {
            $profile = isset($data['profile']) && is_array($data['profile']) ? $data['profile'] : [];
            $result = (new PppProfileWriter())->update(
                PppRouter::api($ctx),
                $this->session($ctx),
                $this->post($ctx),
                (string)($profile['id'] ?? ''),
            );
            if ($result['redirect'] !== '') {
                return $result['redirect'];
            }
            $data['form_error'] = $result['error'];
        }

        return $this->render('pages.ppp.profile', $data);
    }

    /**
     * Remove a profile (process/removepprofile.php).
     *
     * @param array<string,mixed> $ctx
     */
    public function remove(array $ctx): string
    {
        return (new PppProfileWriter())->remove(
            PppRouter::api($ctx),
            $this->session($ctx),
            $this->removeId($ctx),
        );
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function removeId(array $ctx): string
    {
        if (isset($ctx['removepprofile']) && is_scalar($ctx['removepprofile'])) {
            return (string)$ctx['removepprofile'];
        }
        $get = isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : $_GET;

        return isset($get['remove-pprofile']) && is_scalar($get['remove-pprofile'])
            ? (string)$get['remove-pprofile']
            : '';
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
        return !empty($ctx['is_post']) || strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) === 'POST';
    }

    /**
     * @param array<string,mixed> $ctx
     * @return array<string,mixed>
     */
    private function post(array $ctx): array
    {
        return isset($ctx['post']) && is_array($ctx['post']) ? $ctx['post'] : $_POST;
    }
}
