<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Traffic\TrafficService;
use RouterosAPI;

/**
 * Traffic pages (Phase 5 batch 5).
 *
 * - monitor(): the chart page behind index.php?interface=traffic-monitor.
 * - data(): the JSON payload consumed by the dashboard and traffic charts
 *   (legacy direct endpoint traffic/traffic.php?session=&iface=).
 */
final class TrafficController extends Controller
{
    /**
     * Traffic monitor page: selector + Highcharts area chart.
     *
     * Context keys: session, iface (1-based interface setting), areload.
     *
     * @param array<string,mixed> $ctx
     */
    public function monitor(array $ctx): string
    {
        $service = new TrafficService();
        $api = $ctx['API'] ?? null;
        $api = $api instanceof RouterosAPI ? $api : null;

        $interfaces = $service->interfaces($api);
        $selected = $service->selectedInterface($interfaces, $this->queryValue($ctx, 'iface'));

        return $this->render('pages.traffic.monitor', [
            'session' => $this->queryValue($ctx, 'session'),
            'interfaces' => $interfaces,
            'selected' => $selected,
            'auto_reload_ms' => $service->autoReloadMs($this->queryValue($ctx, 'areload')),
            'traffic_monitor_label' => t('_traffic_monitor'),
            'interface_label' => t('_interface'),
            'loading_interface_label' => t('_loading_interface'),
            'select_interface_label' => t('_select_interface'),
        ]);
    }

    /**
     * JSON traffic sample for one interface.
     *
     * Context keys: session (router session) and iface (interface *name*, the
     * legacy traffic.php query argument). When the context carries a live
     * RouterosAPI that instance is reused; a disconnected/absent one makes the
     * endpoint open its own short-lived connection (legacy behaviour).
     *
     * Returns the JSON string (the entry shim echoes it) and sends the
     * application/json header, exactly like the legacy endpoint.
     *
     * @param array<string,mixed> $ctx
     */
    public function data(array $ctx): string
    {
        $service = new TrafficService();
        $session = $this->queryValue($ctx, 'session');
        $interface = $this->queryValue($ctx, 'iface');

        $api = $ctx['API'] ?? null;
        $api = $api instanceof RouterosAPI ? $api : null;
        $ownApi = false;
        if ($api === null) {
            $api = $service->connect($session);
            $ownApi = $api !== null;
        }

        $payload = $service->payload($api, $interface);
        if ($ownApi && $api !== null) {
            $api->disconnect();
        }

        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
        }

        return (string)json_encode($payload);
    }

    /**
     * Read a scalar context value with a $_GET fallback (thin entry support).
     *
     * @param array<string,mixed> $ctx
     */
    private function queryValue(array $ctx, string $key): string
    {
        $value = $ctx[$key] ?? ($_GET[$key] ?? '');

        return is_scalar($value) ? (string)$value : '';
    }
}
