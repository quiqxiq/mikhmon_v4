<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Report\PrintReportService;

/**
 * Printable selling report (standalone page opened in a new tab).
 */
final class PrintReportController extends Controller
{
    /**
     * @param array<string,mixed> $query
     */
    public function show(string $session, array $query = []): string
    {
        $service = new PrintReportService();
        $data = $service->build($session, $query);
        if (isset($data['error'])) {
            return (string)$data['error'];
        }

        $content = $this->render('pages.report.print', $data);

        return $this->render('layouts.print', [
            'title' => 'Laporan Penjualan - ' . (string)$data['hotspot_name'],
            'content' => $content,
        ]);
    }
}
