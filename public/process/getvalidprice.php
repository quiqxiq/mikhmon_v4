<?php

declare(strict_types=1);

/*
 * Validity/price/lock summary for one hotspot user profile (thin shim).
 *
 * The profile lookup and formatting live in
 * App\Services\Endpoints\ValidPriceService.
 */
session_start();
error_reporting(0);
if (!isset($_SESSION['mikhmon'])) {
    header('Location:../admin.php?id=login');
} else {
    $session = isset($_GET['session']) ? (string)$_GET['session'] : '';

    require_once __DIR__ . '/../../bootstrap/legacy/bootstrap.php';
    include __DIR__ . '/../../bootstrap/legacy/config.php';
    include __DIR__ . '/../../bootstrap/legacy/readcfg.php';

    include __DIR__ . '/../../bootstrap/legacy/lang.php';
    include __DIR__ . '/../../resources/lang/' . $langid . '.php';

    require_once __DIR__ . '/../../bootstrap/legacy/routeros_api.class.php';

    echo (new \App\Http\Controllers\Endpoints\DataEndpointController())->validPrice(array(
        'router' => array(
            'ip' => isset($iphost) ? $iphost : '',
            'user' => isset($userhost) ? $userhost : '',
            'pass' => isset($passwdhost) ? $passwdhost : '',
        ),
        'session' => $session,
        'currency' => isset($currency) ? $currency : '',
        'validity_label' => isset($_validity) ? $_validity : '',
        'lock_label' => isset($_lock_user) ? $_lock_user : '',
        'price_label' => isset($_price) ? $_price : '',
        'selling_price_label' => isset($_selling_price) ? $_selling_price : '',
        '_GET' => $_GET,
    ));
}
