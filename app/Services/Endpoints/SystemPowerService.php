<?php

declare(strict_types=1);

namespace App\Services\Endpoints;

/**
 * Reboot/shutdown confirmation pages (process/reboot.php, process/shutdown.php).
 *
 * The GET request renders the legacy confirmation card; the POST request sends
 * /system/reboot|shutdown, destroys the PHP session and redirects to the admin
 * login page exactly like the legacy scripts.
 */
final class SystemPowerService
{
    /**
     * @param array<string,mixed> $ctx
     */
    public function reboot(array $ctx): string
    {
        return $this->handle($ctx, 'reboot');
    }

    /**
     * @param array<string,mixed> $ctx
     */
    public function shutdown(array $ctx): string
    {
        return $this->handle($ctx, 'shutdown');
    }

    /**
     * @param array<string,mixed> $ctx
     */
    private function handle(array $ctx, string $kind): string
    {
        $post = EndpointContext::post($ctx);
        $session = EndpointContext::sessionName($ctx);
        $labels = isset($ctx['labels']) && is_array($ctx['labels']) ? $ctx['labels'] : [];

        if (!isset($post['submit'])) {
            $title = $kind === 'reboot' ? 'Reboot MikroTik' : 'Shutdown MikroTik';
            $message = $this->label($labels, $kind) . ' ' . $session;

            return $this->form($title, $message, $this->label($labels, 'yes'), $this->label($labels, 'no'), $session);
        }

        $api = LegacyRouterApi::fromContext($ctx);
        if ($api instanceof \RouterosAPI && $api->connected) {
            try {
                $api->write('/system/' . $kind);
                $api->read();
            } catch (\Throwable $ignored) {
                // The router is going down: the redirect below still runs.
            }
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        return MutationRedirect::to('./admin.php?id=login');
    }

    /**
     * @param array<string,mixed> $labels
     */
    private function label(array $labels, string $key): string
    {
        return isset($labels[$key]) && is_scalar($labels[$key]) ? (string)$labels[$key] : '';
    }

    private function form(string $title, string $message, string $yes, string $no, string $session): string
    {
        return '<div style="padding-top:10%;" class="register-box">'
            . "\n" . '  <div class="card">'
            . "\n" . '    <div class="card-header">'
            . "\n" . '        <h3 class="card-title"><i class="fa fa-power-off"></i> ' . $title . '</h3>'
            . "\n" . '    </div>'
            . "\n" . '  ' . "\t" . '<div class="card-body text-center">'
            . "\n" . '  ' . "\t" . "\t" . '<form action="" method="post" enctype="multipart/form-data">'
            . "\n" . '        <div>'
            . "\n" . '          <h3>' . $message . '?</h3>'
            . "\n" . '        </div>'
            . "\n" . '  ' . "\t" . '  <button class="btn bg-warning" type="submit" title="Yes" name="submit">' . $yes . '</button>'
            . "\n" . '      <a class="btn bg-primary" href="./?hotspot=dashboard&session=' . $session . '" title="No"> ' . $no . ' </a>'
            . "\n" . '      '
            . "\n" . '    </form>'
            . "\n" . '  </div>'
            . "\n" . '</div>'
            . "\n" . '</div>';
    }
}
