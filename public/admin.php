<?php
/*
 *  Copyright (C) 2018 Laksamadi Guko.
 *
 *  This program is free software; you can redistribute it and/or modify
 *  it under the terms of the GNU General Public License as published by
 *  the Free Software Foundation; either version 2 of the License, or
 *  (at your option) any later version.
 *
 *  This program is distributed in the hope that it will be useful,
 *  but WITHOUT ANY WARRANTY; without even the implied warranty of
 *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *  GNU General Public License for more details.
 *
 *  You should have received a copy of the GNU General Public License
 *  along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */
if (session_status() === PHP_SESSION_NONE) session_start();
// hide all error
error_reporting(0);

ob_start("ob_gzhandler");

// check url
$url = $_SERVER['REQUEST_URI'];

// load session MikroTik
$session = isset($_GET['session']) ? $_GET['session'] : '';
$id = isset($_GET['id']) ? $_GET['id'] : '';
$c = isset($_GET['c']) ? $_GET['c'] : '';
$router = isset($_GET['router']) ? $_GET['router'] : '';
$logo = isset($_GET['logo']) ? $_GET['logo'] : '';

$ids = array(
  "editor",
  "uplogo",
  "settings",
);

// lang
include(__DIR__ . '/../resources/lang/isocodelang.php');
include(__DIR__ . '/../bootstrap/legacy/lang.php');
include(__DIR__ . '/../resources/lang/'.$langid.'.php');

// quick bt
include(__DIR__ . '/../bootstrap/legacy/quickbt.php');

// theme
require_once(__DIR__ . '/../bootstrap/legacy/bootstrap.php');
$mmPrefs = new \App\Http\Controllers\PreferencesController();
$mmPrefsOut = $mmPrefs->theme(get_defined_vars());
if ($mmPrefsOut !== '') { while (ob_get_level() > 0) { ob_end_clean(); } echo $mmPrefsOut; exit; }
$mmPrefsOut = $mmPrefs->lang(get_defined_vars());
if ($mmPrefsOut !== '') { while (ob_get_level() > 0) { ob_end_clean(); } echo $mmPrefsOut; exit; }
include(__DIR__ . '/../bootstrap/legacy/theme.php');
if (empty($_SESSION['theme'])) {
    $theme = isset($theme) ? $theme : 'dark';
    $themecolor = isset($themecolor) ? $themecolor : '#3a4149';
  } else {
    $theme = $_SESSION['theme'];
    $themecolor = isset($_SESSION['themecolor']) ? $_SESSION['themecolor'] : '#3a4149';
}


// load config
include(__DIR__ . '/../bootstrap/legacy/config.php');
include(__DIR__ . '/../bootstrap/legacy/readcfg.php');
require_once(__DIR__ . '/../bootstrap/legacy/bootstrap.php');
require_once(__DIR__ . '/../bootstrap/legacy/ui.php');

include_once(__DIR__ . '/../bootstrap/legacy/routeros_api.class.php');
include_once(__DIR__ . '/../bootstrap/legacy/formatbytesbites.php');
ob_start();
$mmAdminContext = get_defined_vars();
$mmAdminContext['is_post'] = (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST');
$mmAdminContext['post'] = $_POST;

require __DIR__ . '/../routes/admin.php';
$contentHtml = ob_get_clean();

$is_login_screen = ($id === 'login' || substr((string)$url, -1) === 'p');
$has_auth_session = !empty($_SESSION['mikhmon']);
$scriptsHtml = '';
if (!$is_login_screen && $has_auth_session) {
    ob_start();
    ?>
<script src="js/mikhmon-ui.<?= $theme; ?>.min.js?t=<?= file_exists("js/mikhmon-ui." . $theme . ".min.js") ? filemtime("js/mikhmon-ui." . $theme . ".min.js") : "1"; ?>"></script>
<script src="js/app.js?t=<?= file_exists("js/app.js") ? filemtime("js/app.js") : "1"; ?>"></script>
<script src="js/mikhmon.js?t=<?= file_exists("js/mikhmon.js") ? filemtime("js/mikhmon.js") : "1"; ?>"></script>
<?php if (file_exists('./bootstrap/legacy/info.php')) { include(__DIR__ . '/../bootstrap/legacy/info.php'); } ?>
    <?php
    $scriptsHtml = ob_get_clean();
}

echo view('layouts.app', array(
    'theme' => isset($theme) ? $theme : 'dark',
    'themecolor' => isset($themecolor) ? $themecolor : '#3a4149',
    'hotspotname' => isset($hotspotname) ? $hotspotname : '',
    'content' => $contentHtml,
    'scripts' => $scriptsHtml,
))->render();
