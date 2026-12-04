/*
 * Dashboard per-server sales cards loader (extracted from dashboard/home.php
 * in Phase 5 batch 3). Config is provided by
 * resources/views/pages/dashboard/partials/server-cards.blade.php.
 */
(function () {
  var mmSession = window.mmServerCardsConfig.session;
  var initialRefresh = window.mmServerCardsConfig.initialRefresh;
  var inFlight = false;
  function loadServerCards(withRefresh) {
    var el = document.getElementById('mmServerCards');
    if (!el || inFlight) { return; }
    inFlight = true;
    var qs = '?load=servers&session=' + encodeURIComponent(mmSession) + (withRefresh ? '&refresh=1' : '');
    fetch('./dashboard/aload.php' + qs, {credentials: 'same-origin'})
      .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.text(); })
      .then(function (html) {
        var cur = document.getElementById('mmServerCards');
        if (cur) { cur.outerHTML = html; }
      })
      .catch(function () {
        var cur = document.getElementById('mmServerCards');
        if (cur) {
          cur.innerHTML = '<div class="card-header"><h3><i class="fa fa-server"></i> Penjualan Voucher Per-Server</h3></div><div class="card-body"><span class="text-red">Data server gagal dimuat. <a href="?session=' + encodeURIComponent(mmSession) + '&refresh=1">Coba lagi</a></span></div>';
        }
      })
      .finally(function () { inFlight = false; });
  }
  window.mmServerCardsTimer = window.setInterval(function () {
    if (document.hidden) { return; }
    loadServerCards(false);
  }, Math.max(15000, window.mmServerCardsConfig.reloadMs * 2));
  window.setTimeout(function () { loadServerCards(initialRefresh); }, 700);
})();
