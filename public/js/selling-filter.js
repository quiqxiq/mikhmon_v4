/* Extracted from report/selling.php (Phase 5 batch 4c). Config: window.mmSellingConfig. */
(function () {
        var form = document.getElementById('mmFilterForm');
        var monthKeyInput = document.getElementById('f-month-key');
        if (form && monthKeyInput) {
          ['f-date-from', 'f-date-to', 'f-month-name', 'f-year'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) {
              el.addEventListener('change', function () { monthKeyInput.value = ''; });
            }
          });
        }
        window.mmSyncServerSelect = function (options) {
          var sel = document.getElementById('f-server');
          if (!sel || !Array.isArray(options)) { return; }
          var current = sel.value || (new URLSearchParams(location.search).get('server') || '');
          while (sel.options.length > 1) { sel.remove(1); }
          var seen = {};
          options.forEach(function (opt) {
            if (!opt || !opt.value || seen[opt.value]) { return; }
            seen[opt.value] = true;
            var o = document.createElement('option');
            o.value = opt.value;
            o.textContent = opt.label || opt.value;
            if (current === opt.value) { o.selected = true; }
            sel.appendChild(o);
          });
          if (current && !seen[current]) {
            var extra = document.createElement('option');
            extra.value = current;
            extra.textContent = current === '__none__' ? 'Tanpa server (data lama)' : current;
            extra.selected = true;
            sel.appendChild(extra);
          }
        };
        if (window.mmSellingConfig.syncServers) {
        fetch('./process/hotspot_servers.php?session=' + encodeURIComponent(window.mmSellingConfig.session), {credentials: 'same-origin'})
          .then(function (r) { return r.json(); })
          .then(function (d) {
            if (d && d.ok && Array.isArray(d.options)) { window.mmSyncServerSelect(d.options); }
          })
          .catch(function () {});
        }
      })();
