<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Config;

/**
 * About page (hotspot=about / admin id=about).
 */
final class AboutController extends Controller
{
    public function show(): string
    {
        $path = Config::baseDir() . '/verson.txt';
        $data = is_file($path) ? json_decode((string)@file_get_contents($path), true) : null;
        if (!is_array($data)) {
            $data = [];
        }

        return $this->render('pages.about', [
            'version' => (string)($data['version'] ?? ($_SESSION['v'] ?? 'v5.0.0')),
            'branch' => (string)($data['branch'] ?? ($_SESSION['vbranch'] ?? '')),
            'updated' => (string)($data['updated'] ?? '2026-12-04'),
            'developer' => (string)($data['developer'] ?? 'quiqxiq'),
            'edition' => (string)($data['edition'] ?? 'GHAIB.NET'),
        ]);
    }
}
