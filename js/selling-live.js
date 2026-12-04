/* Extracted from report/selling.php (Phase 5 batch 4c). Config: window.mmSellingConfig. */
(function () {
          var panel = document.getElementById('mmLiveSales');
          if (!panel) { return; }
          var info = document.getElementById('mmLiveInfo');
          var body = document.getElementById('mmLiveBody');
          var wrap = document.getElementById('mmLiveWrap');
          var empty = document.getElementById('mmLiveEmpty');
          var pager = document.getElementById('mmLivePager');
          var controller = null;
          var refreshTimer = 0;
          var inFlight = false;
          var allRows = [];
          var page = 1;
          var perPage = 50;
          var pendingRender = 0;
          var autoReloadMs = window.mmSellingConfig.autoReloadMs;
          var serverToday = window.mmSellingConfig.serverToday;
          var serverMonth = window.mmSellingConfig.serverMonth;
          var currency = window.mmSellingConfig.currency;
          var decimals = window.mmSellingConfig.decimals;
          function money(value) {
            return currency + ' ' + Number(value || 0).toLocaleString('id-ID', {maximumFractionDigits: decimals});
          }
          function setInfo(text) { if (info) { info.textContent = text; } }
          function showCompare(c) {
            window.MM_LIVE_COMPARE = c;
            var warn = document.getElementById('mmLiveWarning');
            var text = document.getElementById('mmLiveWarningText');
            if (warn && text) {
              if (c && c.complete && Number(c.missing || 0) > 0) {
                text.innerHTML = '<b>' + Number(c.missing).toLocaleString('id-ID') + ' record live belum masuk database</b> (' + Number(c.unsynced_percent || 0).toLocaleString('id-ID', {maximumFractionDigits: 1}) + '%). Kemungkinan webhook gagal atau belum disinkronkan.';
                warn.style.display = '';
              } else {
                warn.style.display = 'none';
              }
            }
            document.dispatchEvent(new CustomEvent('mm-live-compare', {detail: c}));
          }
          function renderPager() {
            if (!pager) { return; }
            if (!allRows.length) { pager.style.display = 'none'; pager.innerHTML = ''; return; }
            MMPagination.mount(pager, {
              total: allRows.length,
              page: page,
              perPage: perPage,
              onPage: function (next) { page = next; renderPage(); },
              onPerPage: function (size) { perPage = size; page = 1; renderPage(); }
            });
          }
          function updateKpis(withKpiCards) {
            var filteredTotal = 0, filteredCount = allRows.length;
            allRows.forEach(function (row) {
              filteredTotal += Number(row.price || 0);
            });
            var totalHtml = '<b>' + filteredCount.toLocaleString('id-ID') + '</b> transaksi · <b>' + money(filteredTotal) + '</b>';
            var headSummary = document.getElementById('mmHeaderSummary');
            if (headSummary) { headSummary.innerHTML = totalHtml; }
            var totalEl = document.getElementById('mmReportTotal');
            if (totalEl) { totalEl.innerHTML = 'Total: ' + totalHtml; }
            if (!withKpiCards) { return; }

            var params = new URLSearchParams(location.search);
            var srv = params.get('server') || '';
            var cachedAll = readLiveCache();
            var kpiRows = allRows;
            if (cachedAll && cachedAll.length) {
              kpiRows = srv
                ? cachedAll.filter(function (row) {
                    var rs = String(row.server_name || '');
                    return srv === '__none__' ? rs === '' : rs === srv;
                  })
                : cachedAll;
            }
            var total = 0, today = 0, month = 0, prevMonthSum = 0, totalCount = kpiRows.length;
            var todayCount = 0, monthCount = 0;
            var curYear = Number(serverMonth.slice(0, 4));
            var curMon = Number(serverMonth.slice(5, 7));
            var prevDate = new Date(curYear, curMon - 2, 1);
            var prevMonth = prevDate.getFullYear() + '-' + String(prevDate.getMonth() + 1).padStart(2, '0');
            kpiRows.forEach(function (row) {
              var price = Number(row.price || 0); total += price;
              var dk = String(row.date_key || '');
              var mk = dk.slice(0, 7);
              if (dk === serverToday) { today += price; todayCount++; }
              if (mk === serverMonth) { month += price; monthCount++; }
              if (mk === prevMonth) { prevMonthSum += price; }
            });
            var set = function (id, value) { var el = document.getElementById(id); if (el) { el.textContent = value; } };
            var delta = month - prevMonthSum;
            var deltaPct = prevMonthSum > 0 ? (delta / prevMonthSum * 100) : (month > 0 ? 100 : 0);
            set('mmKpiMonthValue', money(month));
            var monthNote = document.getElementById('mmKpiMonthNote');
            if (monthNote) {
              monthNote.innerHTML = '<span class="' + (delta >= 0 ? 'text-green' : 'text-red') + '"><i class="fa fa-arrow-' + (delta >= 0 ? 'up' : 'down') + '"></i> '
                + Math.abs(deltaPct).toLocaleString('id-ID', {minimumFractionDigits: 1, maximumFractionDigits: 1}) + '%</span> ('
                + (delta >= 0 ? '+' : '-') + money(Math.abs(delta)) + ') dari bulan lalu (live)';
            }
            set('mmKpiTodayValue', money(today)); set('mmKpiTodayNote', todayCount.toLocaleString('id-ID') + ' voucher terjual (live)');
            set('mmKpiTotalCount', totalCount.toLocaleString('id-ID')); set('mmKpiTotalNote', 'total voucher (live)');
            set('mmKpiTotalSum', money(total)); set('mmKpiTotalSumNote', 'total penjualan (live)');
          }
          function syncLiveMeta() {
            var params = new URLSearchParams(location.search);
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
            var parts = [];
            var df = params.get('date_from') || '';
            var dt = params.get('date_to') || '';
            if (df || dt) { parts.push(df === dt ? df : (df || 'awal') + ' – ' + (dt || 'sekarang')); }
            var mn = params.get('month_name') || '';
            var yr = params.get('year') || '';
            if (mn) { parts.push('Bulan ' + mn + (yr ? ' ' + yr : '')); }
            else if (yr) { parts.push('Tahun ' + yr); }
            var mk = params.get('month_key') || '';
            if (mk) { parts.push(mk); }
            var srv = params.get('server') || '';
            if (srv) { parts.push('Server: ' + (srv === '__none__' ? 'Tanpa server' : srv)); }
            var labelText = parts.length ? parts.join(' · ') : 'Semua data';
            setText('mmPeriodLabel', labelText);
            var cardLbl = document.querySelector('#mmCardPeriodLabel span');
            if (cardLbl) { cardLbl.textContent = labelText; }
            var delLbl = document.getElementById('mmDeleteFilterLabel');
            if (delLbl) { delLbl.textContent = labelText; }
          }
          function setText(id, value) { var el = document.getElementById(id); if (el) { el.textContent = value; } }
          function renderPage(withKpiCards) {
            if (!body) { return; }
            body.innerHTML = '';
            var start = (page - 1) * perPage;
            var end = Math.min(allRows.length, start + perPage);
            for (var i = start; i < end; i++) {
              var row = allRows[i];
              var tr = document.createElement('tr');
              [String(i + 1), row.date_key, row.time_key, row.server_name, row.username, row.profile, row.sale_comment, money(row.price)].forEach(function (value, cIdx) {
                var td = document.createElement('td');
                if (cIdx === 6) { td.className = 'is-wrap'; }
                if (cIdx === 7) { td.className = 'is-num'; }
                td.textContent = value || '';
                tr.appendChild(td);
              });
              body.appendChild(tr);
            }
            if (wrap) { wrap.style.display = allRows.length ? '' : 'none'; }
            if (empty) { empty.style.display = allRows.length ? 'none' : ''; }
            updateKpis(!!withKpiCards);
            renderPager();
          }
          function scheduleRender() {
            if (pendingRender) { return; }
            pendingRender = window.setTimeout(function () { pendingRender = 0; renderPage(false); }, 120);
          }
          function scheduleRefresh() {
            if (refreshTimer) { clearTimeout(refreshTimer); }
            refreshTimer = window.setTimeout(loadLive, autoReloadMs);
          }
          function matchLiveRow(row, params) {
            var d = String(row.date_key || '');
            var df = params.get('date_from') || '';
            var dt = params.get('date_to') || '';
            var mn = params.get('month_name') || '';
            var yr = params.get('year') || '';
            var mk = params.get('month_key') || '';
            var srv = params.get('server') || '';
            var q = (params.get('q') || '').trim().toLowerCase();
            if (df && d < df) { return false; }
            if (dt && d > dt) { return false; }
            if (mk && d.slice(0, 7) !== mk) { return false; }
            if (mn && d.slice(5, 7) !== mn) { return false; }
            if (yr && d.slice(0, 4) !== yr) { return false; }
            if (srv) {
              var rs = String(row.server_name || '');
              if (srv === '__none__' ? rs !== '' : rs !== srv) { return false; }
            }
            if (q) {
              var hay = (String(row.username || '') + ' ' + String(row.sale_comment || '') + ' ' + String(row.profile || '')).toLowerCase();
              if (hay.indexOf(q) === -1) { return false; }
            }
            return true;
          }
          function isUnfiltered(params) {
            return !(params.get('date_from') || params.get('date_to') || params.get('month_name') || params.get('year') || params.get('month_key') || params.get('server') || (params.get('q') || '').trim());
          }
          var sessionKey = window.mmSellingConfig.session;
          var masterKey = 'mm_live_sales_all:' + sessionKey;
          function readLiveCache() {
            try {
              var raw = sessionStorage.getItem(masterKey);
              if (!raw) { return null; }
              var parsed = JSON.parse(raw);
              return parsed && Array.isArray(parsed.rows) ? parsed.rows : null;
            } catch (e) { return null; }
          }
          function writeLiveCache(rows) {
            try { sessionStorage.setItem(masterKey, JSON.stringify({ts: Date.now(), rows: rows})); } catch (e) {}
          }
          function applyInstantCache() {
            var cached = readLiveCache();
            if (!cached) { return false; }
            var params = new URLSearchParams(location.search);
            allRows = cached.filter(function (r) { return matchLiveRow(r, params); });
            page = 1;
            renderPage(true);
            setInfo('Menampilkan ' + allRows.length.toLocaleString('id-ID') + ' record cache · memperbarui live…');
            return true;
          }
          function loadLive() {
            if (inFlight || document.hidden || window.MM_SYNC_BUSY) {
              scheduleRefresh();
              return;
            }
            if (controller) { try { controller.abort(); } catch (e) {} }
            controller = new AbortController();
            inFlight = true;
            var nextRows = [];
            var hadRows = allRows.length > 0;
            var params = new URLSearchParams(location.search);
            if (!hadRows) { setInfo('Memperbarui data MikroTik...'); }
            var search = location.search.replace(/^\?/, '');
            var url = './process/live_sales.php?' + (search ? search + '&' : '') + 'compare=1';
            fetch(url, {credentials: 'same-origin', signal: controller.signal, headers: {'Accept': 'application/x-ndjson'}})
              .then(function (response) {
                if (!response.ok || !response.body) { throw new Error('HTTP ' + response.status); }
                var reader = response.body.getReader();
                var decoder = new TextDecoder();
                var buffer = '';
                function pump() {
                  return reader.read().then(function (part) {
                    if (part.done) { return; }
                    buffer += decoder.decode(part.value, {stream: true});
                    var lines = buffer.split('\n'); buffer = lines.pop();
                    lines.forEach(function (line) {
                      if (!line.trim()) { return; }
                      var event; try { event = JSON.parse(line); } catch (e) { return; }
                      if (event.type === 'row') {
                        nextRows.push(event.data);
                        if (!hadRows) { allRows.push(event.data); scheduleRender(); }
                      }
                      if (event.type === 'compare') { showCompare(event); }
                      if (event.type === 'progress' && !hadRows) { setInfo('Membaca ' + Number(event.rows).toLocaleString('id-ID') + ' record...'); }
                      if (event.type === 'done') {
                        allRows = nextRows;
                        if (isUnfiltered(params)) { writeLiveCache(nextRows); }
                        var maxPage = Math.max(1, Math.ceil(allRows.length / perPage));
                        if (page > maxPage) { page = maxPage; }
                        renderPage(true);
                        setInfo('Selesai: ' + Number(event.rows).toLocaleString('id-ID') + ' record dari MikroTik.');
                        window.MM_LIVE_COUNT = Number(event.rows) || 0;
                        document.dispatchEvent(new CustomEvent('mm-live-sales-loaded', {detail: {count: window.MM_LIVE_COUNT}}));
                        inFlight = false;
                        scheduleRefresh();
                      }
                      if (event.type === 'error') {
                        setInfo('Gagal membaca MikroTik: ' + event.error);
                        inFlight = false;
                        scheduleRefresh();
                      }
                    });
                    return pump();
                  });
                }
                return pump();
              })
              .catch(function (err) {
                inFlight = false;
                if (err && err.name === 'AbortError') { scheduleRefresh(); return; }
                setInfo('Gagal membaca MikroTik: ' + err.message + '. Data terakhir dipertahankan.');
                scheduleRefresh();
              });
          }
          var filterForm = document.getElementById('mmFilterForm');
          var resetBtn = document.getElementById('mmFilterReset');
          function syncLiveForm() {
            if (!filterForm) { return; }
            var params = new URLSearchParams(location.search);
            ['date_from', 'date_to', 'month_name', 'year', 'month_key', 'server', 'q'].forEach(function (name) {
              var el = filterForm.elements[name];
              if (el) { el.value = params.get(name) || ''; }
            });
          }
          function navigateLive(nextUrl) {
            if (window.history && window.history.pushState) {
              window.history.pushState(null, '', nextUrl);
              page = 1;
              syncLiveForm();
              syncLiveMeta();
              if (!applyInstantCache()) {
                allRows = [];
                renderPage(true);
              }
              loadLive();
            } else {
              location.assign(nextUrl);
            }
          }
          if (filterForm) {
            filterForm.addEventListener('submit', function (e) {
              e.preventDefault();
              var fd = new FormData(filterForm);
              var qs = new URLSearchParams();
              fd.forEach(function (v, k) { if (String(v) !== '') { qs.set(k, String(v)); } });
              navigateLive('./?' + qs.toString());
            });
          }
          if (resetBtn) {
            resetBtn.addEventListener('click', function (e) {
              e.preventDefault();
              if (filterForm) { filterForm.reset(); }
              navigateLive(resetBtn.getAttribute('href'));
            });
          }
          window.addEventListener('popstate', function () {
            page = 1;
            syncLiveForm();
            syncLiveMeta();
            if (!applyInstantCache()) { allRows = []; renderPage(true); }
            loadLive();
          });
          var cta = document.getElementById('mmLiveSyncCta');
          if (cta) { cta.addEventListener('click', function () { document.dispatchEvent(new CustomEvent('mm-start-sync')); }); }
          applyInstantCache();
          loadLive();
        })();
