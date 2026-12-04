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
use App\Http\Controllers\SellingController;
use App\Http\Controllers\SystemController;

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

    include_once('./process/removehotspotuser.php');
}

// remove hotspot user by comment
elseif ($removehotspotuserbycomment != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/removehotspotuserbycomment.php');
}

// remove expired hotspot user
elseif ($removeexpiredhotspotuser != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/removeexpiredhotspotuser.php');
}

// reset hotspot user
elseif ($resethotspotuser != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/resethotspotuser.php');
}

// enable hotspot user
elseif ($enablehotspotuser != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/enablehotspotuser.php');
}

// disable hotspot user
elseif ($disablehotspotuser != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/disablehotspotuser.php');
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

    include_once('./process/removeuserprofile.php');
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
    include_once('./traffic/trafficmonitor.php');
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
    include_once('./settings/vouchereditor.php');
}

// upload logo
elseif ($hotspot == 'uplogo') {
    include_once('./settings/uplogo.php');
}

// hotspot Cookies
elseif ($hotspot == 'cookies') {
    echo (new HotspotCookiesController())->index($mmPageContext);
}

// remove hotspot Cookies
elseif ($removecookie != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/removecookie.php');
}

// hotspot Ip Bindings
elseif ($hotspot == 'ipbinding') {
    echo (new HotspotBindingController())->index($mmPageContext);
}

// remove enable disable ipbinding
elseif ($removeipbinding != '' || $enableipbinding != '' || $disableipbinding != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/pipbinding.php');
}


// remove user active
elseif ($removeuseractive != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/removeuseractive.php');
}

// remove host
elseif ($removehost != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/removehost.php');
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

    include_once('./process/removereport.php');
}

// ppp secret
elseif ($ppp == 'secrets') {
    include_once('./ppp/pppsecrets.php');
}

// ppp addsecret
elseif ($ppp == 'addsecret') {
    include_once('./ppp/addsecret.php');
}

// ppp secretbyname
elseif ($secretbyname != '') {
    include_once('./ppp/secretbyname.php');
}

// remove enable disable secret
elseif ($removesecr != '' || $enablesecr != '' || $disablesecr != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/psecret.php');
}


// ppp profile
elseif ($ppp == 'profiles') {
    include_once('./ppp/pppprofile.php');
}

// add ppp profile
elseif ($ppp == 'add-profile') {
    include_once('./ppp/addpppprofile.php');
}

// add ppp profile
elseif ($ppp == 'edit-profile') {
    include_once('./ppp/profilebyname.php');
}
// remove enable disable profile
elseif ($removepprofile != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/removepprofile.php');
}

// ppp active connection
elseif ($ppp == 'active') {
    include_once('./ppp/pppactive.php');
}

// ppp non-active connection
elseif ($ppp == 'nonactive') {
    echo '<div id="reloadPppNonActive">';
    include_once('./ppp/pppnonactive.php');
    echo '</div>';
}

// remove ppp active connection
elseif ($removepactive != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/removepactive.php');
}

// sys scheduler
elseif ($sys == 'scheduler') {
    echo (new SystemController())->scheduler($API, (string)$session);
}
// remove enable disable scheduler
elseif ($removesch != '' || $enablesch != '' || $disablesch != '') {
    echo "<b class='cl-w'><i class='fa fa-circle-o-notch fa-spin' style='font-size:24px'></i> Processing...</b>";

    include_once('./process/pscheduler.php');
}
