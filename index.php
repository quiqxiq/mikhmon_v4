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
// check url

ob_start("ob_gzhandler");


$url = $_SERVER['REQUEST_URI'];

// load session MikroTik

$session = $_GET['session'];

if (!isset($_SESSION["mikhmon"])) {
  header("Location:./admin.php?id=login");
} elseif (empty($session)) {
  echo "<script>window.location='./admin.php?id=sessions'</script>";
} else {
  $_SESSION["$session"] = $session;
  $setsession = $_SESSION["$session"];

  $_SESSION["connect"] = "";

// time zone
  include_once('./include/timezone.php');
  date_default_timezone_set(mikhmon_valid_timezone(isset($_SESSION['timezone']) ? $_SESSION['timezone'] : ''));

// lang
  include('./include/lang.php');
  include('./lang/'.$langid.'.php');

// quick bt
  include('./include/quickbt.php');

// load config
  include('./include/config.php');
  include('./include/readcfg.php');

  // New core (Composer autoload + shared UI helpers).
  require_once(__DIR__ . '/include/bootstrap.php');
  require_once(__DIR__ . '/include/ui.php');

// theme  
  include('./include/theme.php');
  include('./settings/settheme.php');
  if (empty($_SESSION['theme'])) {
    $theme = isset($theme) ? $theme : 'dark';
    $themecolor = isset($themecolor) ? $themecolor : '#3a4149';
  } else {
    $theme = $_SESSION['theme'];
    $themecolor = isset($_SESSION['themecolor']) ? $_SESSION['themecolor'] : '#3a4149';
  }

// routeros api
  include_once('./lib/routeros_api.class.php');
  include_once('./lib/router.php');
  include_once('./lib/formatbytesbites.php');

  $request_hotspot = isset($_GET['hotspot']) ? (string)$_GET['hotspot'] : '';
  $request_report = isset($_GET['report']) ? (string)$_GET['report'] : '';
  $request_id = isset($_GET['id']) ? (string)$_GET['id'] : '';
  $request_userprofile = isset($_GET['user-profile']) ? (string)$_GET['user-profile'] : '';

  // Pages that only read SQLite/API-free data must not wait for the router.
  $no_router_pages = in_array($request_report, array('selling', 'userlog', 'resume-report', 'export'), true)
    || in_array($request_id, array('sessions', 'settings'), true)
    || in_array($request_hotspot, array('about', 'uplogo', 'template-editor'), true);

  // Release the PHP session lock before slow RouterOS I/O on read-heavy routes
  // that never write to $_SESSION afterwards (prevents cross-tab stalls).
  if ($request_hotspot === 'user-profiles' || $request_userprofile !== '') {
    if (session_status() === PHP_SESSION_ACTIVE) {
      session_write_close();
    }
  }

  $router_offline = false;
  $identity = '';
  $API = new RouterosAPI();
  $API->debug = false;

  if (!$no_router_pages) {
    $connected_api = mikhmon_router_connect($session, array(
      'attempts' => 1,
      'delay' => 0,
      'timeout' => 2,
      'read_timeout' => 60,
    ));
    if ($connected_api instanceof RouterosAPI) {
      $API = $connected_api;
    } else {
      $router_offline = true;
    }
  }

  if (!$router_offline && $API->connected) {
    try {
      $identityRead = mikhmon_router_cached($API, $session, '/system/identity/print', array('.proplist' => 'name'), 120);
      $getidentity = (array)$identityRead['data'];
      $identity = isset($getidentity[0]['name']) ? (string)$getidentity[0]['name'] : '';
    } catch (Throwable $e) {
      $identity = '';
    }
  }
  if ($identity === '') {
    $identity = isset($hotspotname) && $hotspotname !== '' ? $hotspotname : (string)$session;
  }
  

// get variable
  $hotspot = $_GET['hotspot'];
  $hotspotuser = $_GET['hotspot-user'];
  $userbyname = $_GET['hotspot-user'];
  $removeuseractive = $_GET['remove-user-active'];
  $removehost = $_GET['remove-host'];
  $removecookie = $_GET['remove-cookie'];
  $removeipbinding = $_GET['remove-ip-binding'];
  $removehotspotuser = $_GET['remove-hotspot-user'];
  $removehotspotusers = $_GET['remove-hotspot-users'];
  $removeuserprofile = $_GET['remove-user-profile'];
  $resethotspotuser = $_GET['reset-hotspot-user'];
  $removehotspotuserbycomment = $_GET['remove-hotspot-user-by-comment'];
  $removeexpiredhotspotuser = $_GET['remove-hotspot-user-expired'];
  $enablehotspotuser = $_GET['enable-hotspot-user'];
  $disablehotspotuser = $_GET['disable-hotspot-user'];
  $enableipbinding = $_GET['enable-ip-binding'];
  $disableipbinding = $_GET['disable-ip-binding'];
  $userprofile = $_GET['user-profile'];
  $userprofilebyname = $_GET['user-profile'];
  $sys = $_GET['system'];
  $enablesch = $_GET['enable-scheduler'];
  $disablesch = $_GET['disable-scheduler'];
  $removesch = $_GET['remove-scheduler'];
  $macbinding = $_GET['mac'];
  $ipbinding = $_GET['addr'];
  $ppp = $_GET['ppp'];
  $page = isset($page) ? $page : (isset($_GET['page']) ? (int)$_GET['page'] : 1);
  if ($page < 1) {
    $page = 1;
  }
  $secretbyname = $_GET['secret'];
  $enablesecr = $_GET['enable-pppsecret'];
  $disablesecr = $_GET['disable-pppsecret'];
  $removesecr = $_GET['remove-pppsecret'];
  $removepprofile = $_GET['remove-pprofile'];
  $removepactive = $_GET['remove-pactive'];
  $srv = $_GET['srv'];
  $prof = $_GET['profile'];
  $comm = $_GET['comment'];
  $serveractive = $_GET['server'];
  $report = $_GET['report'];
  $removereport = $_GET['remove-report'];
  $minterface = $_GET['interface'];


  $pagehotspot = array('users','hosts','ipbinding','cookies','log','dhcp-leases');
  $pageppp = array('secrets','profiles','active','nonactive');
  $pagereport = array('userlog','selling');

  ob_start();

  include_once('./include/menu.php');

  if (!empty($router_offline)) {
    echo view('partials.router-offline', array('session' => $session))->render();
  }

  $disable_sci = '<script>
  document.getElementById("comment").onkeypress = function(e) {
    var chr = String.fromCharCode(e.which);
    if (" _!@#$%^&*()+=;|?,.~".indexOf(chr) >= 0)
        return false;
};
</script>';


  $mmDashboardContext = array(
      'identity' => isset($identity) ? (string)$identity : '',
      'hotspotname' => isset($hotspotname) ? (string)$hotspotname : '',
      'livereport' => isset($livereport) ? (string)$livereport : '',
      'areload' => isset($areload) ? (string)$areload : '',
      'iface' => isset($iface) ? (string)$iface : '',
      'currency' => isset($currency) ? (string)$currency : 'Rp',
      'cekindo' => isset($cekindo) && is_array($cekindo) ? $cekindo : array(),
      'refresh' => isset($_GET['refresh']) && (string)$_GET['refresh'] === '1',
  );

  $mmPageContext = get_defined_vars();
  $mmPageContext['is_post'] = (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST');
  $mmPageContext['post'] = $_POST;

  // AJAX fragment used by the quick-print grid; served without the shell.
  if (($hotspot ?? '') === 'quick-user') {
      while (ob_get_level() > 0) { ob_end_clean(); }
      echo (new \App\Http\Controllers\HotspotQuickController())->index($mmPageContext);
      exit;
  }

  require __DIR__ . '/routes/web.php';

  $contentHtml = ob_get_clean();

  ob_start();

  ?>

</div>
</div>
</div>
<?php
  $hc_parts = explode('/', (string)$url);
  $hc_last = end($hc_parts);
  $need_highcharts = ($hotspot == 'dashboard' || substr((string)$hc_last, 0, 8) == '?session' || $minterface == 'traffic-monitor' || $report == 'resume-report');
?>
<?php if ($need_highcharts): ?>
<script src="./js/highcharts/highcharts.js"></script>
<script src="./js/highcharts/themes/hc.<?= $theme; ?>.js"></script>
<?php endif; ?>
<script src="./js/mikhmon-ui.<?= $theme; ?>.min.js?t=<?= file_exists("./js/mikhmon-ui." . $theme . ".min.js") ? filemtime("./js/mikhmon-ui." . $theme . ".min.js") : "1"; ?>"></script>
<script src="./js/app.js?t=<?= file_exists("./js/app.js") ? filemtime("./js/app.js") : "1"; ?>"></script>
<script src="./js/mikhmon.js?t=<?= file_exists("./js/mikhmon.js") ? filemtime("./js/mikhmon.js") : "1"; ?>"></script>

<?php
$url_parts = explode("/", $url);
$last_url_part = end($url_parts);
$reload_interval = ((int)$areload > 0 ? (int)$areload : 10) * 1000;
if ($hotspot == "dashboard" || substr($last_url_part, 0, 8) == "?session") {
  echo '<script>
    var mmDashInFlight = false;
    var mmDashUrlBase = "./dashboard/aload.php?session=' . urlencode((string)$session) . '&load=";
    function mmLoadDashSection(targetId, loadName) {
      if (mmDashInFlight) { return; }
      mmDashInFlight = true;
      $("#" + targetId).load(mmDashUrlBase + encodeURIComponent(loadName) + " #" + targetId, function () {
        mmDashInFlight = false;
      });
    }
    setTimeout(function() {
      mmLoadDashSection("r_3", "logs");
    }, 1200);
    var interval1 = "' . $reload_interval . '";
    var mmDashSections = [["r_1", "sysresource"], ["r_2", "hotspot"], ["r_3", "logs"]].filter(function (s) {
      return !!document.getElementById(s[0]);
    });
    var mmDashIndex = 0;
    var dashboard = setInterval(function() {
      if (document.hidden || mmDashInFlight || !mmDashSections.length) { return; }
      var section = mmDashSections[mmDashIndex++ % mmDashSections.length];
      mmLoadDashSection(section[0], section[1]);
    }, interval1);
    var mmPppTimer = 0;
    if (document.getElementById("r_ppp")) {
      mmPppTimer = setInterval(function () {
        if (document.hidden) { return; }
        $("#r_ppp").load("./dashboard/aload.php?session=' . $session . '&load=ppp #r_ppp");
      }, interval1);
    }

';
if ($livereport == "enable" || $livereport == "") {
  echo '
    var mmIncomeInFlight = false;
    function mmRefreshIncome() {
      if (document.hidden || mmIncomeInFlight) { return; }
      mmIncomeInFlight = true;
      $("#r_4").load("./report/livereport.php?session=' . urlencode((string)$session) . ' #r_4", function () {
        mmIncomeInFlight = false;
      });
    }
  ';
  if($_SESSION[$session.'sdate'] != $_SESSION[$session.'idhr']){
    $_SESSION[$session.'totalHr'] = "0";
    echo 'mmRefreshIncome();';
    }else if ($_SESSION[$session.'sdate'] == $_SESSION[$session.'idhr']){  
    }else{
      echo 'mmRefreshIncome();';
    }
  echo  '
    var interval2 = "' . $reload_interval . '";
    var livereport = setInterval(function() {
      mmRefreshIncome();
  }, interval2);
 ';}
  echo ' 
  function cancelPage(){
    window.stop();
    clearInterval(dashboard);
    if (mmPppTimer) { clearInterval(mmPppTimer); }
    if (window.mmServerCardsTimer) { clearInterval(window.mmServerCardsTimer); }
    if (window.mmTrafficTimer) { clearInterval(window.mmTrafficTimer); }';
    if ($livereport == "enable" || $livereport == "") {
    echo '
    clearInterval(livereport);';
    }
  echo '
    }
</script>';

} elseif ($hotspot == "active") {
  echo '<style>#mmActiveReloadError{display:none;margin:8px 0;}</style>
  <div id="mmActiveReloadError" class="alert bg-danger text-white"></div>
  <script>
  (function () {
    var wrap = document.getElementById("reloadHotspotActive");
    if (!wrap) { return; }
    var loading = false;
    var interval = "' . $reload_interval . '";
    function showError(message) {
      var el = document.getElementById("mmActiveReloadError");
      if (el) { el.style.display = ""; el.innerHTML = "<b><i class=\"fa fa-exclamation-triangle\"></i> Gagal memperbarui hotspot aktif.</b> " + String(message || "Data terakhir dipertahankan."); }
    }
    function reload() {
      if (loading || document.hidden) { return; }
      loading = true;
      fetch("./hotspot/hotspotactive.php" + location.search, {credentials: "same-origin", headers: {"Accept": "text/html"}})
        .then(function (response) {
          if (!response.ok) { throw new Error("HTTP " + response.status); }
          return response.text();
        })
        .then(function (html) {
          if (html.indexOf("data-active-ok=\"1\"") === -1) { throw new Error("Router tidak terhubung"); }
          wrap.innerHTML = html;
          try { sessionStorage.setItem("mm_live_active:" + location.search, html); } catch (e) {}
          var el = document.getElementById("mmActiveReloadError");
          if (el) { el.style.display = "none"; el.innerHTML = ""; }
        })
        .catch(function (err) { showError(err.message); })
        .finally(function () { loading = false; });
    }
    wrap.addEventListener("click", function (e) {
      var a = e.target instanceof Element ? e.target.closest("a[href]") : null;
      if (!a) { return; }
      var href = a.getAttribute("href") || "";
      if (href.indexOf("hotspot=active") === -1) { return; }
      e.preventDefault();
      if (window.history && window.history.pushState) {
        window.history.pushState(null, "", href);
        try {
          var cachedHtml = sessionStorage.getItem("mm_live_active:" + location.search);
          if (cachedHtml && cachedHtml.indexOf("data-active-ok=\"1\"") !== -1) { wrap.innerHTML = cachedHtml; }
        } catch (err) {}
        reload();
      } else {
        location.assign(href);
      }
    });
    window.addEventListener("popstate", function () { reload(); });
    setInterval(reload, interval);
  })();
  </script>';
} elseif ($ppp == "nonactive") {
  echo '<style>#mmPppNonActiveError{display:none;margin:8px 0;}</style>
  <div id="mmPppNonActiveError" class="alert bg-danger text-white"></div>
  <script>
  (function () {
    var wrap = document.getElementById("reloadPppNonActive");
    if (!wrap) { return; }
    var loading = false;
    var interval = ' . (int)$reload_interval . ';
    function currentQuery() {
      var qs = location.search || "";
      if (qs.indexOf("ppp=nonactive") === -1) {
        return "?ppp=nonactive&session=" + encodeURIComponent(' . json_encode((string)$session) . ');
      }
      return qs;
    }
    function applyFilterAndSort() {
      if (typeof makeAllSortable === "function") { try { makeAllSortable(); } catch (e) {} }
      var input = document.getElementById("filterTable");
      if (!input) { return; }
      var val = String(input.value || "").toLowerCase();
      var rows = wrap.querySelectorAll("#dataTable tbody tr");
      rows.forEach(function (tr) {
        tr.style.display = (val === "" || tr.textContent.toLowerCase().indexOf(val) > -1) ? "" : "none";
      });
    }
    function bindSearchInput(savedValue) {
      var input = document.getElementById("filterTable");
      if (!input) { return; }
      if (typeof savedValue === "string") { input.value = savedValue; }
      input.onkeyup = applyFilterAndSort;
      input.oninput = applyFilterAndSort;
      applyFilterAndSort();
    }
    function showError(message) {
      var el = document.getElementById("mmPppNonActiveError");
      if (el) { el.style.display = ""; el.innerHTML = "<b><i class=\"fa fa-exclamation-triangle\"></i> Gagal memperbarui PPP Non-Aktif.</b> " + String(message || "Data terakhir dipertahankan."); }
    }
    function reload() {
      if (loading || document.hidden) { return; }
      loading = true;
      var input = document.getElementById("filterTable");
      var savedSearch = input ? String(input.value || "") : "";
      fetch("./ppp/pppnonactive.php" + currentQuery(), {credentials: "same-origin", headers: {"Accept": "text/html"}})
        .then(function (response) {
          if (!response.ok) { throw new Error("HTTP " + response.status); }
          return response.text();
        })
        .then(function (html) {
          if (html.indexOf("data-ppp-nonactive-ok=\"1\"") === -1) { throw new Error("Router tidak terhubung"); }
          wrap.innerHTML = html;
          bindSearchInput(savedSearch);
          try { sessionStorage.setItem("mm_live_ppp_nonactive:" + currentQuery(), html); } catch (e) {}
          var el = document.getElementById("mmPppNonActiveError");
          if (el) { el.style.display = "none"; el.innerHTML = ""; }
        })
        .catch(function (err) { showError(err.message); })
        .finally(function () { loading = false; });
    }
    wrap.addEventListener("click", function (e) {
      var a = e.target instanceof Element ? e.target.closest("a[href]") : null;
      if (!a) { return; }
      var href = a.getAttribute("href") || "";
      if (href.indexOf("ppp=nonactive") === -1) { return; }
      e.preventDefault();
      if (window.history && window.history.pushState) {
        window.history.pushState(null, "", href);
        try {
          var cachedHtml = sessionStorage.getItem("mm_live_ppp_nonactive:" + currentQuery());
          if (cachedHtml && cachedHtml.indexOf("data-ppp-nonactive-ok=\"1\"") !== -1) {
            var input = document.getElementById("filterTable");
            var savedSearch = input ? String(input.value || "") : "";
            wrap.innerHTML = cachedHtml;
            bindSearchInput(savedSearch);
          }
        } catch (err) {}
        reload();
      } else {
        location.assign(href);
      }
    });
    wrap.addEventListener("change", function (e) {
      var sel = e.target instanceof Element ? e.target.closest("select[data-ppp-nav]") : null;
      if (!sel || !sel.value) { return; }
      var href = sel.value;
      if (window.history && window.history.pushState) {
        window.history.pushState(null, "", href);
        reload();
      } else {
        location.assign(href);
      }
    });
    bindSearchInput();
    window.addEventListener("popstate", function () { reload(); });
    setInterval(reload, interval);
  })();
  </script>';
} elseif ($userprofile == "add" || substr($userprofile, 0, 1) == "*" || $userprofile != "") {
  echo "<script>
  //enable disable input on ready
$(document).ready(function(){
    var exp = document.getElementById('expmode').value;
    var val = document.getElementById('validity').style;
    var vali = document.getElementById('validi');
    if (exp === 'rem' || exp === 'remc') {
      val.display= 'table-row';
      vali.type = 'text';
      $('#validi').focus();
    } else if (exp === 'ntf' || exp === 'ntfc') {
      val.display = 'table-row';
      vali.type = 'text';
      $('#validi').focus();
    } else {
      val.display = 'none';
      vali.type = 'hidden';
    }
});
</script>";

} elseif (in_array($hotspot, $pagehotspot) || in_array($ppp, $pageppp) || in_array($report, $pagereport) || $sys == "scheduler") {
echo '
<script>
$(document).ready(function(){
  makeAllSortable();
  $("#filterTable").on("keyup", function() {
    var value = $(this).val().toLowerCase();
    $("#dataTable tbody tr").filter(function() {
      $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
    });
  });
});

</script>
';
}
}
if (isset($contentHtml)) {
  $scriptsHtml = ob_get_clean();

  echo view('layouts.app', array(
      'theme' => isset($theme) ? $theme : 'dark',
      'themecolor' => isset($themecolor) ? $themecolor : '#3a4149',
      'hotspotname' => isset($hotspotname) ? $hotspotname : '',
      'content' => $contentHtml,
      'scripts' => $scriptsHtml,
  ))->render();
} else {
  echo "</body>\n</html>";
}

