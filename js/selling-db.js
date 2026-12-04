/* Extracted from report/selling.php (Phase 5 batch 4c). Config: window.mmSellingConfig. */
(function () {
          var autoReloadMs = window.mmSellingConfig.autoReloadMs;
          var sessionName = window.mmSellingConfig.session;
          var currency = window.mmSellingConfig.currency;
          var decimals = window.mmSellingConfig.decimals;
          var timer = 0;
          var inFlight = false;

          function money(value) {
            return currency + ' ' + Number(value || 0).toLocaleString('id-ID', {maximumFractionDigits: decimals});
          }

          function setText(id, value) {
            var el = document.getElementById(id);
            if (el) { el.textContent = value; }
          }

          function updateCompareBanner(c) {
            window.MM_LIVE_COMPARE = c;
            var box = document.getElementById('mmSyncAlert');
            var text = document.getElementById('mmSyncAlertText');
            if (box && text) {
              var missing = Number(c && c.missing ? c.missing : 0);
              var routerTotal = Number(c && c.router_total ? c.router_total : 0);
              var invalidTotal = Number(c && c.invalid ? c.invalid : 0);
              if (c && c.complete && missing > 0) {
                var pct = Number(c.unsynced_percent || 0).toLocaleString('id-ID', {maximumFractionDigits: 1});
                text.innerHTML = '<i class="fa fa-exclamation-triangle"></i> <b>' + missing.toLocaleString('id-ID')
                  + ' record penjualan di script MikroTik belum masuk database</b> (' + pct + '% · MikroTik: '
                  + routerTotal.toLocaleString('id-ID') + ', DB: '
                  + Number(c.db_total || 0).toLocaleString('id-ID') + ')'
                  + (invalidTotal > 0 ? ' · <b>' + invalidTotal.toLocaleString('id-ID') + '</b> script gagal format (invalid)' : '') + '.';
                box.className = 'mm-alert mm-alert-warning';
                box.style.display = 'flex';
              } else if (c && (routerTotal > 0 || invalidTotal > 0)) {
                var parts = [];
                if (routerTotal > 0) {
                  parts.push('Masih terdapat <b>' + routerTotal.toLocaleString('id-ID') + ' script penjualan</b> di MikroTik');
                }
                if (invalidTotal > 0) {
                  parts.push('<b>' + invalidTotal.toLocaleString('id-ID') + ' script gagal format (invalid)</b>');
                }
                text.innerHTML = '<i class="fa fa-info-circle"></i> ' + parts.join(' · ') + '.';
                box.className = 'mm-alert ' + (invalidTotal > 0 ? 'mm-alert-warning' : 'mm-alert-info');
                box.style.display = 'flex';
              } else {
                box.style.display = 'none';
              }
            }
            document.dispatchEvent(new CustomEvent('mm-live-compare', {detail: c}));
          }

          function renderDbSnapshot(d) {
            if (!d || !d.ok) { return; }
            var body = document.getElementById('mmDbBody');
            if (body) {
              body.innerHTML = '';
              var rowsList = d.rows || [];
              if (!rowsList.length) {
                var emptyTr = document.createElement('tr');
                var emptyTd = document.createElement('td');
                emptyTd.colSpan = 8;
                emptyTd.className = 'mm-muted';
                emptyTd.textContent = 'Tidak ada data penjualan untuk filter ini.';
                emptyTr.appendChild(emptyTd);
                body.appendChild(emptyTr);
              }
              var offset = ((Number(d.page || 1) - 1) * Number(d.perPage || 50));
              rowsList.forEach(function (row, idx) {
                var tr = document.createElement('tr');
                var cols = [
                  String(offset + idx + 1),
                  row.date_key || '',
                  row.time_key || '',
                  row.server_name || '',
                  row.username || '',
                  row.profile || '',
                  row.sale_comment || '',
                  money(row.price || 0)
                ];
                cols.forEach(function (val, cIdx) {
                  var td = document.createElement('td');
                  if (cIdx === 6) { td.className = 'is-wrap'; }
                  if (cIdx === 7) { td.className = 'is-num'; }
                  td.textContent = val;
                  tr.appendChild(td);
                });
                body.appendChild(tr);
              });
            }
            var pagerWrap = document.getElementById('mmDbPager');
            if (pagerWrap && typeof d.pager_html === 'string') {
              pagerWrap.innerHTML = d.pager_html;
            }
            var totalHtml = '<b>' + Number(d.total || 0).toLocaleString('id-ID') + '</b> transaksi · <b>' + money(d.sum || 0) + '</b>';
            var headSummary = document.getElementById('mmHeaderSummary');
            if (headSummary) { headSummary.innerHTML = totalHtml; }
            var repTotal = document.getElementById('mmReportTotal');
            if (repTotal) { repTotal.innerHTML = 'Total: ' + totalHtml; }
            if (typeof d.period_label === 'string') {
              setText('mmPeriodLabel', d.period_label);
              var cardLbl = document.querySelector('#mmCardPeriodLabel span');
              if (cardLbl) { cardLbl.textContent = d.period_label; }
              setText('mmDeleteFilterLabel', d.period_label);
            }
            if (Array.isArray(d.server_options) && window.mmSyncServerSelect) {
              window.mmSyncServerSelect(d.server_options);
            }
            var qsNow = location.search.replace(/^\?/, '');
            ['mmBtnCsv', 'mmBtnPrint'].forEach(function (id) {
              var link = document.getElementById(id);
              if (!link) { return; }
              try {
                var u = new URL(link.getAttribute('href'), location.href);
                var tok = u.searchParams.get('token');
                var nextParams = new URLSearchParams(qsNow);
                nextParams.delete('report');
                if (tok) { nextParams.set('token', tok); }
                link.setAttribute('href', u.pathname + '?' + nextParams.toString());
              } catch (e) {}
            });

            var st = d.stats || {};
            var monthSum = Number(st.month_sum || 0);
            var prevSum = Number(st.prev_sum || 0);
            var delta = monthSum - prevSum;
            var deltaPct = prevSum > 0 ? (delta / prevSum * 100) : (monthSum > 0 ? 100 : 0);
            setText('mmKpiMonthValue', money(monthSum));
            var monthNote = document.getElementById('mmKpiMonthNote');
            if (monthNote) {
              monthNote.innerHTML = '<span class="' + (delta >= 0 ? 'text-green' : 'text-red') + '"><i class="fa fa-arrow-' + (delta >= 0 ? 'up' : 'down') + '"></i> '
                + Math.abs(deltaPct).toLocaleString('id-ID', {minimumFractionDigits: 1, maximumFractionDigits: 1}) + '%</span> ('
                + (delta >= 0 ? '+' : '-') + money(Math.abs(delta)) + ') dari bulan lalu';
            }
            setText('mmKpiTodayValue', money(st.today_sum || 0));
            setText('mmKpiTodayNote', Number(st.today_count || 0).toLocaleString('id-ID') + ' voucher terjual');
            setText('mmKpiTotalCount', Number(st.total_count || 0).toLocaleString('id-ID'));
            setText('mmKpiTotalSum', money(st.total_sum || 0));
          }

          function fetchDbOnly() {
            var qs = location.search.replace(/^\?/, '');
            var reportUrl = './process/sales_report_data.php?' + (qs ? qs : ('session=' + encodeURIComponent(sessionName)));
            return fetch(reportUrl, {credentials: 'same-origin'})
              .then(function (r) { return r.json().then(function (d) { return {status: r.status, data: d}; }); })
              .then(function (res) {
                if (res.data && res.data.db_error) {
                  location.reload();
                  return;
                }
                if (res.data && res.data.ok) {
                  renderDbSnapshot(res.data);
                }
              })
              .catch(function () { /* keep current DB snapshot */ });
          }

          var firstRun = true;
          function runCycle() {
            if (inFlight || document.hidden || window.MM_SYNC_BUSY) {
              scheduleNext();
              return;
            }
            inFlight = true;
            var pDb = fetchDbOnly();
            var pCmp = Promise.resolve();
            if (firstRun) {
              firstRun = false;
              pCmp = fetch('./process/live_compare.php?session=' + encodeURIComponent(sessionName), {credentials: 'same-origin'})
                .then(function (r) { return r.json(); })
                .then(function (cached) {
                  var fresh = false;
                  if (cached && cached.ok && cached.checked_at) {
                    updateCompareBanner(cached);
                    var ts = Date.parse(String(cached.checked_at).replace(' ', 'T'));
                    if (!isNaN(ts) && (Date.now() - ts) < 60000) { fresh = true; }
                  }
                  if (fresh) { return null; }
                  var compareUrl = './process/live_sales.php?session=' + encodeURIComponent(sessionName) + '&summary=1&compare=1';
                  return fetch(compareUrl, {credentials: 'same-origin'})
                    .then(function (r) { return r.json(); })
                    .then(function (d) { if (d && d.ok && d.compare) { updateCompareBanner(d.compare); } });
                })
                .catch(function () { /* keep last compare state */ });
            }

            Promise.all([pDb, pCmp]).then(function () {
              inFlight = false;
              scheduleNext();
            }, function () {
              inFlight = false;
              scheduleNext();
            });
          }

          function syncFormFromSearch() {
            var form = document.getElementById('mmFilterForm');
            if (!form) { return; }
            var params = new URLSearchParams(location.search);
            ['date_from', 'date_to', 'month_name', 'year', 'month_key', 'server', 'q'].forEach(function (name) {
              var el = form.elements[name];
              if (el) { el.value = params.get(name) || ''; }
            });
          }

          function navigateDb(nextUrl) {
            if (window.history && window.history.pushState) {
              window.history.pushState(null, '', nextUrl);
              syncFormFromSearch();
              fetchDbOnly();
            } else {
              location.assign(nextUrl);
            }
          }

          var filterForm = document.getElementById('mmFilterForm');
          if (filterForm) {
            filterForm.addEventListener('submit', function (e) {
              e.preventDefault();
              var fd = new FormData(filterForm);
              var qs = new URLSearchParams();
              fd.forEach(function (v, k) { if (String(v) !== '') { qs.set(k, String(v)); } });
              navigateDb('./?' + qs.toString());
            });
          }
          var resetBtn = document.getElementById('mmFilterReset');
          if (resetBtn) {
            resetBtn.addEventListener('click', function (e) {
              e.preventDefault();
              navigateDb(resetBtn.getAttribute('href'));
            });
          }
          var pagerEl = document.getElementById('mmDbPager');
          if (pagerEl) {
            pagerEl.addEventListener('click', function (e) {
              var a = e.target instanceof Element ? e.target.closest('a[href]') : null;
              if (!a) { return; }
              e.preventDefault();
              navigateDb(a.getAttribute('href'));
            });
          }
          window.addEventListener('popstate', function () {
            syncFormFromSearch();
            fetchDbOnly();
          });

          function scheduleNext() {
            if (timer) { clearTimeout(timer); }
            timer = window.setTimeout(runCycle, autoReloadMs);
          }

          var alertBtn = document.getElementById('mmSyncAlertBtn');
          if (alertBtn) {
            alertBtn.addEventListener('click', function () {
              document.dispatchEvent(new CustomEvent('mm-start-sync'));
            });
          }

          window.setTimeout(runCycle, 400);
        })();
