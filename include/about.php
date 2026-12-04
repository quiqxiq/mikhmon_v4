<?php

declare(strict_types=1);

/*
 * About page.
 *
 * The legacy include path and URL (hotspot=about / admin id=about) are kept
 * until Phase 5 converts the route to a controller. The markup now lives in
 * resources/views/pages/about.blade.php.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['mikhmon'])) {
    header('Location:../admin.php?id=login');
    exit;
}

require_once dirname(__DIR__) . '/include/bootstrap.php';

$versionFile = dirname(__DIR__) . '/verson.txt';
$versionData = json_decode((string)@file_get_contents($versionFile), true);
if (!is_array($versionData)) {
    $versionData = array();
}

echo view('pages.about', array(
    'version' => (string)($versionData['version'] ?? ($_SESSION['v'] ?? 'v5.0.0')),
    'branch' => (string)($versionData['branch'] ?? ($_SESSION['vbranch'] ?? '')),
    'updated' => (string)($versionData['updated'] ?? '2026-12-04'),
    'developer' => (string)($versionData['developer'] ?? 'quiqxiq'),
    'edition' => (string)($versionData['edition'] ?? 'GHAIB.NET'),
))->render();
