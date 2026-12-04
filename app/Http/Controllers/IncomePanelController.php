<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Dashboard\IncomePanelService;

/**
 * Homepage "income" AJAX partial (report/livereport.php keeps the URL).
 */
final class IncomePanelController extends Controller
{
    public function show(string $session): string
    {
        $service = new IncomePanelService();
        $data = $service->build($session);
        if (isset($data['error'])) {
            return (string)$data['error'];
        }

        return $this->render('pages.dashboard.partials.income-live', $data);
    }
}
