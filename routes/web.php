<?php

declare(strict_types=1);

use App\Http\Controllers\AboutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DhcpController;
use App\Http\Controllers\HotspotController;
use App\Http\Controllers\HotspotActiveController;
use App\Http\Controllers\HotspotBindingController;
use App\Http\Controllers\HotspotCookiesController;
use App\Http\Controllers\HotspotExportController;
use App\Http\Controllers\HotspotGenerateController;
use App\Http\Controllers\HotspotHostsController;
use App\Http\Controllers\HotspotProfilesController;
use App\Http\Controllers\HotspotQuickPrintController;
use App\Http\Controllers\HotspotUsersController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\PppActiveController;
use App\Http\Controllers\PppProfileController;
use App\Http\Controllers\PppSecretController;
use App\Http\Controllers\LogoController;
use App\Http\Controllers\VoucherEditorController;
use App\Http\Controllers\SellingController;
use App\Http\Controllers\SystemController;
use App\Http\Controllers\TrafficController;
use App\Http\Controllers\Endpoints\MutationEndpointController;

/* Legacy index route table (transitional). Included in index.php scope. */
// logout
if ($hotspot == 'logout') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Logout...</b>";

    session_destroy();
    echo '<script>sessionStorage.clear();</script>';
    echo "<script>window.location='./admin.php?id=login'</script>";
}
// redirect to home
elseif (substr(explode('=', $url)[0], -9) == '/?session') {

    echo (new DashboardController())->home($API, (string)$session, $mmDashboardContext);
    $_SESSION['ubn'] = '';
}

// redirect to home
elseif ($hotspot == 'dashboard') {
    echo (new DashboardController())->home($API, (string)$session, $mmDashboardContext);
    $_SESSION['ubn'] = '';

}

// hotspot log
elseif ($hotspot == 'log') {
    echo (new HotspotController())->log($API);
}

// hotspot log
elseif ($report == 'userlog') {
    echo (new ReportController())->userlog((string)$session, $_GET);
}

// about
elseif ($hotspot == 'about') {
    echo (new AboutController())->show();
}

// bad request
elseif ($session === '' && substr($url, -1) == '=') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Bad request! redirect to Home......</b>";

    echo "<script>window.location='./'</script>";
}

// hotspot add users
elseif ($hotspot == 'add-user') {
    $_SESSION['hua'] = '';
    echo (new HotspotUsersController())->add($mmPageContext);
}

// hotspot users
elseif ($hotspot == 'users' && $prof == 'all') {
    $_SESSION['ubp'] = '';
    $_SESSION['hua'] = '';
    $_SESSION['ubc'] = '';
    $_SESSION['vcr'] = '';
    echo (new HotspotUsersController())->index($mmPageContext);
}

// hotspot users filter by profile
elseif ($hotspot == 'users' && $prof != '') {
    $_SESSION['ubp'] = $prof;
    $_SESSION['hua'] = '';
    $_SESSION['ubc'] = '';
    $_SESSION['vcr'] = '';
    echo (new HotspotUsersController())->index($mmPageContext);
}

// hotspot users filter by comment
elseif ($hotspot == 'users' && $comm != '') {
    $_SESSION['ubc'] = $comm;
    $_SESSION['hua'] = '';
    $_SESSION['ubp'] = '';
    $_SESSION['vcr'] = '';
    echo (new HotspotUsersController())->index($mmPageContext);
}

// hotspot by profile
elseif ($hotspot == 'users-by-profile') {
    $_SESSION['ubp'] = '';
    $_SESSION['hua'] = '';
    $_SESSION['ubc'] = '';
    $_SESSION['vcr'] = 'active';
    echo (new HotspotUsersController())->byProfile($mmPageContext);
}
// export hotspot users
elseif ($hotspot == 'export-users') {
    echo (new HotspotExportController())->export($mmPageContext);
}

// quick print
elseif ($hotspot == 'quick-print') {
    echo (new HotspotQuickPrintController())->index($mmPageContext);
}

// quick print
elseif ($hotspot == 'list-quick-print') {
    echo (new HotspotQuickPrintController())->manage($mmPageContext);
}

// add hotspot user
elseif ($hotspotuser == 'add') {
    echo (new HotspotUsersController())->add($mmPageContext);
}

// add hotspot user
elseif ($hotspotuser == 'generate') {
    echo (new HotspotGenerateController())->index($mmPageContext);
    echo $disable_sci;
}

// hotspot users filter by name
elseif (substr($hotspotuser, 0, 1) == '*') {
    $_SESSION['ubn'] = $hotspotuser;
    $_SESSION['hua'] = '';
    echo (new HotspotUsersController())->show($mmPageContext);
} elseif ($hotspotuser != '') {
    $_SESSION['ubn'] = $hotspotuser;
    echo (new HotspotUsersController())->show($mmPageContext);
}

// remove hotspot user
elseif ($removehotspotuser != '' || $removehotspotusers != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->removeHotspotUser($mmPageContext);
}

// remove hotspot user by comment
elseif ($removehotspotuserbycomment != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->removeHotspotUserByComment($mmPageContext);
}

// remove expired hotspot user
elseif ($removeexpiredhotspotuser != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->removeExpiredHotspotUser($mmPageContext);
}

// reset hotspot user
elseif ($resethotspotuser != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->resetHotspotUser($mmPageContext);
}

// enable hotspot user
elseif ($enablehotspotuser != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->enableHotspotUser($mmPageContext);
}

// disable hotspot user
elseif ($disablehotspotuser != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->disableHotspotUser($mmPageContext);
}

// user profile
elseif ($hotspot == 'user-profiles') {
    echo (new HotspotProfilesController())->index($mmPageContext);
}

// add  user profile
elseif ($userprofile == 'add') {
    echo (new HotspotProfilesController())->add($mmPageContext);
}

// User profile by name
elseif (substr($userprofile, 0, 1) == '*') {
    echo (new HotspotProfilesController())->show($mmPageContext);
} elseif ($userprofile != '') {
    echo (new HotspotProfilesController())->show($mmPageContext);
}


// remove user profile
elseif ($removeuserprofile != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->removeUserProfile($mmPageContext);
}

// hotspot active
elseif ($hotspot == 'active') {
    $_SESSION['ubp'] = '';
    $_SESSION['hua'] = 'hotspotactive';
    $_SESSION['ubc'] = '';
    echo '<div id="reloadHotspotActive">';
    echo (new HotspotActiveController())->index($mmPageContext);
    echo '</div>';
}

// dhcp leases
elseif ($hotspot == 'dhcp-leases') {
    echo (new DhcpController())->leases($API);
}

// traffic monitor
elseif ($minterface == 'traffic-monitor') {
    echo (new TrafficController())->monitor($mmPageContext);
}

// hotspot hosts
elseif ($hotspot == 'hosts' || $hotspot == 'hostp' || $hotspot == 'hosta') {
    echo (new HotspotHostsController())->index($mmPageContext);
}

// hotspot bindings
elseif ($hotspot == 'binding') {
    include_once('./hotspot/binding.php');
}

// template editor
elseif ($hotspot == 'template-editor') {
    echo (new VoucherEditorController())->index($mmPageContext);
}

// upload logo
elseif ($hotspot == 'uplogo') {
    echo (new LogoController())->index($mmPageContext);
}

// hotspot Cookies
elseif ($hotspot == 'cookies') {
    echo (new HotspotCookiesController())->index($mmPageContext);
}

// remove hotspot Cookies
elseif ($removecookie != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->removeCookie($mmPageContext);
}

// hotspot Ip Bindings
elseif ($hotspot == 'ipbinding') {
    echo (new HotspotBindingController())->index($mmPageContext);
}

// remove enable disable ipbinding
elseif ($removeipbinding != '' || $enableipbinding != '' || $disableipbinding != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->ipBinding($mmPageContext);
}


// remove user active
elseif ($removeuseractive != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->removeUserActive($mmPageContext);
}

// remove host
elseif ($removehost != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->removeHost($mmPageContext);
}


// makebinding
elseif ($macbinding != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/makebinding.php');
}

// selling
elseif ($report == 'selling') {
    echo (new SellingController())->show((string)$session, $_GET, $_POST, array(
        'currency' => isset($currency) ? $currency : '',
        'areload' => isset($areload) ? $areload : '10',
    ));
}

// selling
elseif ($report == 'resume-report') {
    echo (new ReportController())->resume((string)$session, array_merge($_GET, array(
        'currency' => isset($currency) ? $currency : 'Rp',
        'cekindo' => isset($cekindo) && is_array($cekindo) ? $cekindo : array(),
        'theme' => isset($theme) ? $theme : 'dark',
    )));
}

// selling
elseif ($report == 'export') {
    include_once('./report/export.php');
}

// selling
elseif ($removereport != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->removeReport($mmPageContext);
}

// ppp secret
elseif ($ppp == 'secrets') {
    echo (new PppSecretController())->index($mmPageContext);
}

// ppp addsecret
elseif ($ppp == 'addsecret') {
    echo (new PppSecretController())->add($mmPageContext);
}

// ppp secretbyname
elseif ($secretbyname != '') {
    echo (new PppSecretController())->show($mmPageContext);
}

// remove enable disable secret
elseif ($removesecr != '' || $enablesecr != '' || $disablesecr != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new PppSecretController())->mutate($mmPageContext);
}


// ppp profile
elseif ($ppp == 'profiles') {
    echo (new PppProfileController())->index($mmPageContext);
}

// add ppp profile
elseif ($ppp == 'add-profile') {
    echo (new PppProfileController())->add($mmPageContext);
}

// add ppp profile
elseif ($ppp == 'edit-profile') {
    echo (new PppProfileController())->show($mmPageContext);
}
// remove enable disable profile
elseif ($removepprofile != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new PppProfileController())->remove($mmPageContext);
}

// ppp active connection
elseif ($ppp == 'active') {
    echo (new PppActiveController())->index($mmPageContext);
}

// ppp non-active connection
elseif ($ppp == 'nonactive') {
    echo '<div id="reloadPppNonActive">';
    echo (new PppActiveController())->nonActive($mmPageContext);
    echo '</div>';
}

// remove ppp active connection
elseif ($removepactive != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->removePppActive($mmPageContext);
}

// sys scheduler
elseif ($sys == 'scheduler') {
    echo (new SystemController())->scheduler($API, (string)$session);
}
// remove enable disable scheduler
elseif ($removesch != '' || $enablesch != '' || $disablesch != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    echo (new MutationEndpointController())->scheduler($mmPageContext);
}
