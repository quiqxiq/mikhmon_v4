<?php
/* Stream the filtered selling report as CSV. */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['mikhmon'])) {
    http_response_code(401);
    exit('belum login');
}

try {
    require_once __DIR__ . '/../include/bootstrap.php';
    mikhmon_require_schema();
} catch (Throwable $e) {
    http_response_code(500);
    exit($e->getMessage());
}

$token = isset($_GET['token']) ? (string)$_GET['token'] : '';
if (!\Mikhmon\Http\Csrf::check($token)) {
    http_response_code(403);
    exit('token tidak valid');
}

$session = isset($_GET['session']) ? (string)$_GET['session'] : '';
if ($session === '' || preg_match('/^[A-Za-z0-9_.-]+$/', $session) !== 1) {
    http_response_code(400);
    exit('session tidak valid');
}

$filterMeta = \Mikhmon\Support\SalesFilter::fromQuery($_GET);
$filter = $filterMeta['filter'];
$dateKey = $filterMeta['date_key'];
$monthKey = $filterMeta['month_key'];
$q = $filterMeta['q'];
$serverFilter = $filterMeta['server'];

require_once __DIR__ . '/../include/report_fallback.php';
$sessionTimezone = isset($_SESSION['timezone']) ? (string)$_SESSION['timezone'] : '';
session_write_close();
if ($sessionTimezone !== '') {
    require_once __DIR__ . '/../include/timezone.php';
    @date_default_timezone_set(mikhmon_valid_timezone($sessionTimezone));
}
set_time_limit(0);
@ini_set('memory_limit', '256M');

$db = mikhmon_database();
$sales = new \Mikhmon\Storage\SalesRepository($db);
$useLiveFallback = ($sales->count($session) === 0);
$st = $useLiveFallback ? null : $sales->exportStatement($session, $filter);
$liveRows = $useLiveFallback ? mikhmon_live_sales_rows($session, $filter, 300) : array();

$filename = 'selling-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $session) . '-' . ($dateKey !== null ? $dateKey : ($monthKey !== null ? $monthKey : 'filtered')) . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fputcsv($out, array('date', 'time', 'server', 'username', 'profile', 'comment', 'address', 'mac', 'validity', 'price', 'name'), ',', '"', '');
$max = 1000000;
$n = 0;
if ($useLiveFallback) {
    foreach ($liveRows as $row) {
        fputcsv($out, array(
            $row['date_key'] ?? '',
            $row['time_key'] ?? '',
            $row['server_name'] ?? '',
            $row['username'] ?? '',
            $row['profile'] ?? '',
            $row['sale_comment'] ?? '',
            $row['address'] ?? '',
            $row['mac'] ?? '',
            $row['validity'] ?? '',
            $row['price'] ?? 0,
            $row['name'] ?? '',
        ), ',', '"', '');
        $n++;
        if ($n >= $max) {
            break;
        }
    }
} else {
    while (($row = $st->fetch(PDO::FETCH_ASSOC)) !== false) {
        fputcsv($out, array(
            $row['date_key'],
            $row['time_key'],
            $row['server_name'],
            $row['username'],
            $row['profile'],
            $row['sale_comment'],
            $row['address'],
            $row['mac'],
            $row['validity'],
            $row['price'],
            $row['name'],
        ), ',', '"', '');
        $n++;
        if ($n >= $max) {
            break;
        }
    }
}
fclose($out);
