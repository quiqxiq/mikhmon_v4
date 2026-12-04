<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Dashboard\DashboardService;
use RouterosAPI;

/**
 * Dashboard home page (hotspot=dashboard and the bare ?session= URL).
 */
final class DashboardController extends Controller
{
    /**
     * @param array<string,mixed> $context
     */
    public function home(RouterosAPI $api, string $session, array $context = []): string
    {
        $service = new DashboardService();

        return $this->render('pages.dashboard.home', $service->home($api, $session, $context));
    }
}
