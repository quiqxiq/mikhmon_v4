/*
 * PPP non-active live refresh (extracted from the index.php inline script in
 * Phase 5 batch 5). The fragment is re-rendered by PppActiveController::nonActive.
 *
 * Config provided by the shell (index.php wiring):
 *   window.mmPppNonActiveConfig = {
 *       session: "<router session>",
 *       reloadMs: <int>,                       // default 10000
 *       fragmentUrl: "./<fragment endpoint>"   // returns pages/ppp/nonactive
 *   };
 *
 * The fragment endpoint must render only the view (no shell) and keep the
 * data-ppp-nonactive-ok="1" marker when the router is connected.
 */
(function () {
    'use strict';

    var config = window.mmPppNonActiveConfig || {};
    var wrap = document.getElementById('reloadPppNonActive');
    if (!wrap) { return; }

    var session = config.session ? String(config.session) : '';
    var interval = parseInt(config.reloadMs, 10);
    if (!interval || interval < 1000) { interval = 10000; }
    var fragmentBase = config.fragmentUrl ? String(config.fragmentUrl) : './ppp/pppnonactive.php';
    var loading = false;

    function ensureErrorBox() {
        var el = document.getElementById('mmPppNonActiveError');
        if (el) { return el; }
        el = document.createElement('div');
        el.id = 'mmPppNonActiveError';
        el.className = 'alert bg-danger text-white';
        el.style.display = 'none';
        el.style.margin = '8px 0';
        if (wrap.parentNode) {
            wrap.parentNode.insertBefore(el, wrap);
        }
        return el;
    }

    function currentQuery() {
        var qs = location.search || '';
        if (qs.indexOf('ppp=nonactive') === -1) {
            return '?ppp=nonactive&session=' + encodeURIComponent(session);
        }
        return qs;
    }

    function fragmentUrl() {
        var qs = currentQuery();
        if (fragmentBase.indexOf('?') === -1) {
            return fragmentBase + qs;
        }
        return fragmentBase + (qs ? '&' + qs.slice(1) : '');
    }

    function applyFilterAndSort() {
        if (typeof window.makeAllSortable === 'function') {
            try { window.makeAllSortable(); } catch (e) { /* sorting is optional */ }
        }
        var input = document.getElementById('filterTable');
        if (!input) { return; }
        var val = String(input.value || '').toLowerCase();
        var rows = wrap.querySelectorAll('#dataTable tbody tr');
        rows.forEach(function (tr) {
            tr.style.display = (val === '' || tr.textContent.toLowerCase().indexOf(val) > -1) ? '' : 'none';
        });
    }

    function bindSearchInput(savedValue) {
        var input = document.getElementById('filterTable');
        if (!input) { return; }
        if (typeof savedValue === 'string') { input.value = savedValue; }
        input.onkeyup = applyFilterAndSort;
        input.oninput = applyFilterAndSort;
        applyFilterAndSort();
    }

    function showError(message) {
        var el = ensureErrorBox();
        el.style.display = '';
        el.innerHTML = '<b><i class="fa fa-exclamation-triangle"></i> Gagal memperbarui PPP Non-Aktif.</b> '
            + String(message || 'Data terakhir dipertahankan.');
    }

    function clearError() {
        var el = document.getElementById('mmPppNonActiveError');
        if (el) { el.style.display = 'none'; el.innerHTML = ''; }
    }

    function reload() {
        if (loading || document.hidden) { return; }
        loading = true;
        var input = document.getElementById('filterTable');
        var savedSearch = input ? String(input.value || '') : '';

        fetch(fragmentUrl(), {credentials: 'same-origin', headers: {'Accept': 'text/html'}})
            .then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.text();
            })
            .then(function (html) {
                if (html.indexOf('data-ppp-nonactive-ok="1"') === -1) {
                    throw new Error('Router tidak terhubung');
                }
                wrap.innerHTML = html;
                bindSearchInput(savedSearch);
                try { sessionStorage.setItem('mm_live_ppp_nonactive:' + currentQuery(), html); } catch (e) { /* storage may be full */ }
                clearError();
            })
            .catch(function (err) { showError(err.message); })
            .finally(function () { loading = false; });
    }

    wrap.addEventListener('click', function (e) {
        var a = e.target instanceof Element ? e.target.closest('a[href]') : null;
        if (!a) { return; }
        var href = a.getAttribute('href') || '';
        if (href.indexOf('ppp=nonactive') === -1) { return; }
        e.preventDefault();
        if (window.history && window.history.pushState) {
            window.history.pushState(null, '', href);
            try {
                var cachedHtml = sessionStorage.getItem('mm_live_ppp_nonactive:' + currentQuery());
                if (cachedHtml && cachedHtml.indexOf('data-ppp-nonactive-ok="1"') !== -1) {
                    var input = document.getElementById('filterTable');
                    var savedSearch = input ? String(input.value || '') : '';
                    wrap.innerHTML = cachedHtml;
                    bindSearchInput(savedSearch);
                }
            } catch (err) { /* fall through to reload */ }
            reload();
        } else {
            location.assign(href);
        }
    });

    wrap.addEventListener('change', function (e) {
        var sel = e.target instanceof Element ? e.target.closest('select[data-ppp-nav]') : null;
        if (!sel || !sel.value) { return; }
        var href = sel.value;
        if (window.history && window.history.pushState) {
            window.history.pushState(null, '', href);
            reload();
        } else {
            location.assign(href);
        }
    });

    bindSearchInput();
    window.addEventListener('popstate', reload);
    setInterval(reload, interval);
})();
