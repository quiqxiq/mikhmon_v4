<?php
/*
 * PPP Non-Active Users (compares /ppp/secret/print against /ppp/active/print).
 * Supports both direct include from index.php and standalone AJAX auto-refresh.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
error_reporting(0);

if (!isset($_SESSION['mikhmon'])) {
    header('Location:../admin.php?id=login');
    exit;
}

$standalone = !isset($API) || !($API instanceof RouterosAPI);
if ($standalone) {
    $session = isset($_GET['session']) ? (string)$_GET['session'] : '';
    include __DIR__ . '/../include/config.php';
    include __DIR__ . '/../include/readcfg.php';
    include __DIR__ . '/../include/lang.php';
    include __DIR__ . '/../lang/' . $langid . '.php';
    require_once __DIR__ . '/../include/bootstrap.php';
    require_once __DIR__ . '/../include/ui.php';
    include_once __DIR__ . '/../lib/routeros_api.class.php';
    session_write_close();

    $API = new RouterosAPI();
    $API->debug = false;
    $API->timeout = 3;
    $API->attempts = 1;
    $API->connect($iphost, $userhost, decrypt($passwdhost));
} else {
    if (!class_exists('\\Mikhmon\\Support\\PppStatus')) {
        require_once __DIR__ . '/../include/bootstrap.php';
    }
    if (!function_exists('mikhmon_e')) {
        require_once __DIR__ . '/../include/ui.php';
    }
    $_SESSION['ppp_return'] = 'nonactive';
}

$session = isset($session) && $session !== '' ? (string)$session : (isset($_GET['session']) ? (string)$_GET['session'] : '');
$prof = isset($_GET['profile']) ? trim((string)$_GET['profile']) : 'all';
if ($prof === '') {
    $prof = 'all';
}
$statusFilter = isset($_GET['status']) ? strtolower(trim((string)$_GET['status'])) : 'all';
if (!in_array($statusFilter, array('all', 'enabled', 'disabled'), true)) {
    $statusFilter = 'all';
}

$pppOk = $API->connected;
if (!$pppOk) {
    echo '<div class="alert bg-danger text-white" role="alert"><b><i class="fa fa-exclamation-triangle"></i> Gagal memuat PPP Non-Aktif.</b> Data terakhir dipertahankan. Periksa koneksi router.</div>';
}

$allSecrets = array();
$allActive = array();
$getprofile = array();
if ($pppOk) {
    $allSecrets = (array)$API->comm('/ppp/secret/print', array(
        '.proplist' => '.id,name,password,service,caller-id,profile,local-address,remote-address,last-logged-out,disabled',
    ));
    $allActive = (array)$API->comm('/ppp/active/print', array(
        '.proplist' => '.id,name',
    ));
    $getprofile = (array)$API->comm('/ppp/profile/print', array(
        '.proplist' => '.id,name',
    ));
    if ($standalone) {
        $API->disconnect();
    }
}

$diff = \Mikhmon\Support\PppStatus::diffNonActive($allSecrets, $allActive);
$filteredRows = \Mikhmon\Support\PppStatus::filterNonActive($diff['nonactive_rows'], $prof, $statusFilter);
$totalFiltered = count($filteredRows);

$page = \Mikhmon\Support\Pagination::page(isset($_GET['page']) ? $_GET['page'] : 1);
$perPage = \Mikhmon\Support\Pagination::perPage(isset($_GET['per_page']) ? $_GET['per_page'] : 50);
$pages = \Mikhmon\Support\Pagination::pages($totalFiltered, $perPage);
if ($page > $pages) {
    $page = $pages;
}
$pageRows = array_slice($filteredRows, ($page - 1) * $perPage, $perPage);

$baseParams = array('ppp' => 'nonactive', 'session' => $session);
if ($prof !== '' && $prof !== 'all') {
    $baseParams['profile'] = $prof;
}
if ($statusFilter !== 'all') {
    $baseParams['status'] = $statusFilter;
}
$baseUrl = './?' . http_build_query($baseParams);
$titleLabel = isset($_ppp_nonactive) ? (string)$_ppp_nonactive : 'PPP Non-Aktif';
?>
<div class="row">
  <div class="col-12">
    <div class="card">
      <div class="card-header align-middle">
        <h3>
          <i class="fa fa-user-times"></i> <?= mikhmon_e($titleLabel); ?>
          &nbsp;|&nbsp;
          <span style="font-size:13px;font-weight:normal;">
            Non-Aktif: <b><?= number_format((int)$diff['nonactive_count'], 0, ',', '.'); ?></b>
            &middot; Aktif: <b><?= number_format((int)$diff['active_count'], 0, ',', '.'); ?></b>
            &middot; Total Secret: <b><?= number_format((int)$diff['secret_count'], 0, ',', '.'); ?></b>
            <?php if ($totalFiltered !== (int)$diff['nonactive_count']): ?>
              &middot; Terfilter: <b><?= number_format($totalFiltered, 0, ',', '.'); ?></b>
            <?php endif; ?>
          </span>
        </h3>
      </div>
      <div class="card-body" data-ppp-nonactive-ok="<?= $pppOk ? '1' : '0'; ?>">
        <div class="row">
          <div class="col-8 pd-t-5 pd-b-5">
            <div class="input-group">
              <div class="input-group-4 col-box-4">
                <input id="filterTable" type="text" style="padding:5.8px;" class="group-item group-item-l" placeholder="<?= mikhmon_e(isset($_search) ? $_search : 'Cari...'); ?>">
              </div>
              <div class="input-group-4 col-box-4">
                <select style="padding:5px;" class="group-item group-item-m" data-ppp-nav="1" title="Filter by Profile">
                  <?php
                  $allProfParams = array('ppp' => 'nonactive', 'profile' => 'all', 'session' => $session);
                  if ($statusFilter !== 'all') {
                      $allProfParams['status'] = $statusFilter;
                  }
                  ?>
                  <option value="./?<?= mikhmon_e(http_build_query($allProfParams)); ?>" <?= $prof === 'all' ? 'selected' : ''; ?>><?= mikhmon_e(isset($_show_all) ? $_show_all : 'Semua Profil'); ?></option>
                  <?php foreach ($getprofile as $profileRow): ?>
                    <?php
                    $pname = isset($profileRow['name']) ? (string)$profileRow['name'] : '';
                    if ($pname === '') {
                        continue;
                    }
                    $pParams = array('ppp' => 'nonactive', 'profile' => $pname, 'session' => $session);
                    if ($statusFilter !== 'all') {
                        $pParams['status'] = $statusFilter;
                    }
                    ?>
                    <option value="./?<?= mikhmon_e(http_build_query($pParams)); ?>" <?= $prof === $pname ? 'selected' : ''; ?>><?= mikhmon_e($pname); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="input-group-4 col-box-4">
                <select style="padding:5px;" class="group-item group-item-r" data-ppp-nav="1" title="Filter Status">
                  <?php
                  $statusLabels = array(
                      'all' => 'Semua Status',
                      'enabled' => 'Enabled (Offline)',
                      'disabled' => 'Disabled',
                  );
                  foreach ($statusLabels as $stKey => $stLabel):
                      $sParams = array('ppp' => 'nonactive', 'session' => $session);
                      if ($prof !== '' && $prof !== 'all') {
                          $sParams['profile'] = $prof;
                      }
                      if ($stKey !== 'all') {
                          $sParams['status'] = $stKey;
                      }
                      ?>
                    <option value="./?<?= mikhmon_e(http_build_query($sParams)); ?>" <?= $statusFilter === $stKey ? 'selected' : ''; ?>><?= mikhmon_e($stLabel); ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
          </div>
          <div class="col-4 pd-t-5 pd-b-5 text-right">
            <a class="btn bg-primary" href="./?ppp=active&session=<?= urlencode($session); ?>"><i class="fa fa-wifi"></i> <?= mikhmon_e(isset($_ppp_active) ? $_ppp_active : 'PPP Aktif'); ?></a>
            <a class="btn bg-secondary" href="./?ppp=secrets&profile=all&session=<?= urlencode($session); ?>"><i class="fa fa-list"></i> <?= mikhmon_e(isset($_ppp_secrets) ? $_ppp_secrets : 'PPP Secrets'); ?></a>
          </div>
        </div>

        <div class="overflow mr-t-10 box-bordered" style="max-height: 75vh">
          <table id="dataTable" class="table table-bordered table-hover text-nowrap">
            <thead>
              <tr>
                <th style="min-width:50px;" class="text-center"><?= number_format($totalFiltered, 0, ',', '.'); ?></th>
                <th class="align-middle pointer"><i class="fa fa-sort"></i> <?= mikhmon_e(isset($_name) ? $_name : 'Nama'); ?></th>
                <th class="align-middle pointer"><i class="fa fa-sort"></i> Status</th>
                <th class="align-middle pointer"><i class="fa fa-sort"></i> Service</th>
                <th class="align-middle pointer"><i class="fa fa-sort"></i> Caller Id</th>
                <th class="align-middle pointer"><i class="fa fa-sort"></i> Profile</th>
                <th class="align-middle pointer"><i class="fa fa-sort"></i> Local Address</th>
                <th class="align-middle pointer"><i class="fa fa-sort"></i> Remote Address</th>
                <th class="align-middle pointer"><i class="fa fa-sort"></i> Last Logged Out</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($pageRows)): ?>
                <tr>
                  <td colspan="9" class="text-center">Tidak ada PPP secret non-aktif untuk filter ini.</td>
                </tr>
              <?php else: ?>
                <?php foreach ($pageRows as $secret): ?>
                  <?php
                  $sid = isset($secret['.id']) ? (string)$secret['.id'] : '';
                  $sname = isset($secret['name']) ? (string)$secret['name'] : '';
                  $service = isset($secret['service']) ? (string)$secret['service'] : '';
                  $callerid = isset($secret['caller-id']) ? (string)$secret['caller-id'] : '';
                  $profile = isset($secret['profile']) ? (string)$secret['profile'] : '';
                  $localaddr = isset($secret['local-address']) ? (string)$secret['local-address'] : '';
                  $remoteaddr = isset($secret['remote-address']) ? (string)$secret['remote-address'] : '';
                  $lastout = isset($secret['last-logged-out']) ? (string)$secret['last-logged-out'] : '';
                  $disabled = isset($secret['disabled']) && (string)$secret['disabled'] === 'true';
                  $sidEsc = mikhmon_e($sid);
                  $snameEsc = mikhmon_e($sname);
                  $sessEsc = mikhmon_e($session);
                  $delUrl = './?remove-pppsecret=' . urlencode($sid) . '&rempname=' . urlencode($sname) . '&session=' . urlencode($session);
                  $enUrl = './?enable-pppsecret=' . urlencode($sid) . '&secretsheduler=' . urlencode($sname) . '&session=' . urlencode($session);
                  $disUrl = './?disable-pppsecret=' . urlencode($sid) . '&secretsheduler=' . urlencode($sname) . '&session=' . urlencode($session);
                  $delJs = 'if(confirm(' . json_encode('Are you sure to delete secret (' . $sname . ')?') . ')){loadpage(' . json_encode($delUrl) . ')}';
                  $enJs = 'loadpage(' . json_encode($enUrl) . ')';
                  $disJs = 'loadpage(' . json_encode($disUrl) . ')';
                  ?>
                  <tr>
                    <td style="text-align:center;">
                      <i class="fa fa-minus-square text-danger pointer" onclick="<?= mikhmon_e($delJs); ?>" title="Remove <?= $snameEsc; ?>"></i>
                      &nbsp;
                      <a title="Open profile <?= mikhmon_e($profile); ?>" href="./?ppp=profiles&profile=<?= urlencode($profile); ?>&session=<?= urlencode($session); ?>"><i class="fa fa-users"></i></a>
                      &nbsp;
                      <?php if ($disabled): ?>
                        <span class="text-warning pointer" title="Enable User <?= $snameEsc; ?>" onclick="<?= mikhmon_e($enJs); ?>"><i class="fa fa-lock"></i></span>
                      <?php else: ?>
                        <span class="pointer" title="Disable User <?= $snameEsc; ?>" onclick="<?= mikhmon_e($disJs); ?>"><i class="fa fa-unlock"></i></span>
                      <?php endif; ?>
                    </td>
                    <td><a title="Open User secret <?= $snameEsc; ?>" href="./?secret=<?= urlencode($sid); ?>&schedulerbyname=<?= urlencode($sname); ?>&session=<?= urlencode($session); ?>"><i class="fa fa-edit"></i> <?= $snameEsc; ?></a></td>
                    <td>
                      <?php if ($disabled): ?>
                        <span class="badge bg-warning">Disabled</span>
                      <?php else: ?>
                        <span class="badge bg-danger">Offline</span>
                      <?php endif; ?>
                    </td>
                    <td><?= mikhmon_e($service); ?></td>
                    <td><?= mikhmon_e($callerid); ?></td>
                    <td><?= mikhmon_e($profile); ?></td>
                    <td><?= mikhmon_e($localaddr); ?></td>
                    <td><?= mikhmon_e($remoteaddr); ?></td>
                    <td><?= mikhmon_e($lastout); ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?= mikhmon_pager($totalFiltered, $page, $perPage, $baseUrl); ?>
      </div>
    </div>
  </div>
</div>
