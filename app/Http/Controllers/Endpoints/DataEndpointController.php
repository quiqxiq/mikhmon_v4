<?php

declare(strict_types=1);

namespace App\Http\Controllers\Endpoints;

use App\Http\Csrf;
use App\Services\Endpoints\EndpointHttpError;
use App\Services\Endpoints\HotspotServersService;
use App\Services\Endpoints\ProfileSchedulersService;
use App\Services\Endpoints\SalesReportDataService;
use App\Services\Endpoints\ValidPriceService;
use App\Services\Sales\SalesExportService;
use App\Support\SalesFilter;

/**
 * Read-only data endpoints: process/hotspot_servers.php,
 * process/getvalidprice.php, process/sales_report_data.php,
 * process/export_sales.php and process/profile_schedulers.php.
 */
final class DataEndpointController extends EndpointController
{
    /**
     * process/hotspot_servers.php
     *
     * @param array<string,mixed> $ctx
     */
    public function hotspotServers(array $ctx): string
    {
        try {
            return $this->json((new HotspotServersService())->build($ctx));
        } catch (EndpointHttpError $e) {
            return $this->json($e->payload(), $e->status(), 0);
        } catch (\Throwable $e) {
            return $this->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * process/getvalidprice.php (HTML fragment, no response headers).
     *
     * @param array<string,mixed> $ctx
     */
    public function validPrice(array $ctx): string
    {
        return (new ValidPriceService())->build($ctx);
    }

    /**
     * process/sales_report_data.php
     *
     * @param array<string,mixed> $ctx
     */
    public function salesReportData(array $ctx): string
    {
        $session = $this->sessionName($ctx);
        if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
            return $this->json(['ok' => false, 'error' => 'session tidak valid'], 400);
        }

        try {
            return $this->json((new SalesReportDataService())->build($ctx, $session));
        } catch (EndpointHttpError $e) {
            return $this->json($e->payload(), $e->status());
        } catch (\Throwable $e) {
            return $this->json([
                'ok' => false,
                'db_error' => true,
                'error' => $e->getMessage(),
            ], 503);
        }
    }

    /**
     * process/export_sales.php (streamed CSV attachment).
     *
     * @param array<string,mixed> $ctx
     */
    public function exportSales(array $ctx): string
    {
        try {
            $db = $this->database($ctx);
        } catch (\Throwable $e) {
            $this->setStatus(500);

            return $e->getMessage();
        }

        $get = $this->get($ctx);
        $token = isset($get['token']) ? (string)$get['token'] : '';
        if (!Csrf::check($token)) {
            $this->setStatus(403);

            return 'token tidak valid';
        }

        $session = $this->sessionName($ctx);
        if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
            $this->setStatus(400);

            return 'session tidak valid';
        }

        $filterMeta = SalesFilter::fromQuery($get);
        $filename = SalesExportService::filename($session, $filterMeta);
        $this->addHeader('Content-Type: text/csv; charset=utf-8');
        $this->addHeader('Content-Disposition: attachment; filename="' . $filename . '"');
        $this->addHeader('Cache-Control: no-store');

        (new SalesExportService($db))->stream(
            $session,
            $filterMeta,
            $this->outputStream($ctx),
            $ctx,
        );

        return '';
    }

    /**
     * process/profile_schedulers.php
     *
     * @param array<string,mixed> $ctx
     */
    public function profileSchedulers(array $ctx): string
    {
        $session = $this->sessionName($ctx);
        $this->releaseSessionLock();

        try {
            return $this->jsonBasic((new ProfileSchedulersService())->build($ctx, $session));
        } catch (EndpointHttpError $e) {
            return $this->jsonBasic($e->payload(), $e->status());
        } catch (\Throwable $e) {
            return $this->jsonBasic(['ok' => false, 'error' => $e->getMessage()], 502);
        }
    }
}
