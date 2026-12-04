<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Ppp\PppRouter;
use App\Services\Ppp\PppSecretService;
use App\Services\Ppp\PppSecretWriter;

/**
 * PPP secret pages.
 *
 * Legacy entry points: ppp/pppsecrets.php (index), ppp/addsecret.php (add),
 * ppp/secretbyname.php (show) and process/psecret.php (mutate).
 */
final class PppSecretController extends Controller
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function index(array $ctx): string
    {
        $this->syncSession($this->prof($ctx), '');

        return $this->render('pages.ppp.secrets', (new PppSecretService())->listData($ctx));
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function add(array $ctx): string
    {
        $service = new PppSecretService();
        $data = $service->addData($ctx);

        if ($this->isPost($ctx) && isset($this->post($ctx)['name'])) {
            $result = (new PppSecretWriter())->create(
                PppRouter::api($ctx),
                $this->session($ctx),
                $this->post($ctx),
            );
            if ($result['redirect'] !== '') {
                return $result['redirect'];
            }
            $data['form_error'] = $result['error'];
        }

        return $this->render('pages.ppp.add-secret', $data);
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function show(array $ctx): string
    {
        $service = new PppSecretService();
        $data = $service->showData($ctx);

        if ($this->isPost($ctx) && isset($this->post($ctx)['name']) && empty($data['not_found'])) {
            $secret = isset($data['secret']) && is_array($data['secret']) ? $data['secret'] : [];
            $result = (new PppSecretWriter())->update(
                PppRouter::api($ctx),
                $this->session($ctx),
                $this->post($ctx),
                (string)($secret['id'] ?? ''),
                (string)($data['scheduler_id'] ?? ''),
            );
            if ($result['redirect'] !== '') {
                return $result['redirect'];
            }
            $data['form_error'] = $result['error'];
        }

        return $this->render('pages.ppp.secret', $data);
    }

    /**
     * Remove/enable/disable a secret (process/psecret.php).
     *
     * @param array<string,mixed> $ctx
     */
    public function mutate(array $ctx): string
    {
        return (new PppSecretWriter())->mutate(
            PppRouter::api($ctx),
            $this->session($ctx),
            $ctx,
        );
    }

    /**
     * Remember which filter/return page the mutation should redirect to.
     */
    private function syncSession(string $profile, string $return): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION['ppp_profile'] = $profile;
        $_SESSION['ppp_return'] = $return;
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function prof(array $ctx): string
    {
        if (isset($ctx['prof']) && is_scalar($ctx['prof'])) {
            return (string)$ctx['prof'];
        }
        $get = isset($ctx['_GET']) && is_array($ctx['_GET']) ? $ctx['_GET'] : $_GET;

        return isset($get['profile']) && is_scalar($get['profile']) ? (string)$get['profile'] : '';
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
