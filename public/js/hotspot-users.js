/*
 * Hotspot user list (extracted from hotspot/users.php in Phase 5 batch 5).
 * Config is provided by resources/views/pages/hotspot/partials/users-scripts.blade.php
 * as window.mmHotspotUsersConfig.
 */
(function () {
    'use strict';

    var config = window.mmHotspotUsersConfig || {};

    window.printV = function (a, b) {
        var commentEl = document.getElementById('comment');
        var comment = commentEl ? commentEl.value : '';
        var url = './voucher/print.php?id=' + encodeURIComponent(comment)
            + '&' + a + '=' + b + '&session=' + encodeURIComponent(config.session || '');
        if (comment === '') {
            alert(config.printAlert || 'Please choose one of the Comments first!');
        } else {
            var win = window.open(url, '_blank');
            if (win) { win.focus(); }
        }
    };

    function loadAction(url) {
        if (typeof window.loadpage === 'function') {
            window.loadpage(url);
        } else {
            window.location.href = url;
        }
    }

    document.addEventListener('click', function (event) {
        var target = event.target instanceof Element ? event.target.closest('[data-mm-load]') : null;
        if (!target) { return; }
        var url = target.getAttribute('data-mm-url') || '';
        if (!url) { return; }
        var confirmText = target.getAttribute('data-mm-confirm');
        if (confirmText !== null && !window.confirm(confirmText)) { return; }
        event.preventDefault();
        loadAction(url);
        if (target.hasAttribute('data-mm-loader') && typeof window.loader === 'function') {
            window.loader();
        }
    });

    function commentTarget(value) {
        if (value) {
            return './?hotspot=users&comment=' + encodeURIComponent(value)
                + '&session=' + encodeURIComponent(config.session || '');
        }
        return './?hotspot=users&profile=all&session=' + encodeURIComponent(config.session || '');
    }

    if (!config.progressive) {
        var legacyComment = document.getElementById('comment');
        if (legacyComment) {
            legacyComment.onchange = function () {
                window.location = './?hotspot=users&comment=' + this.value
                    + '&session=' + (config.session || '');
            };
        }
        return;
    }

    var body = document.getElementById('mmUsersBody');
    var pager = document.getElementById('mmUsersPager');
    var countEl = document.getElementById('cuser');
    var loader = document.getElementById('loader');
    if (!body) { return; }

    var cacheKey = 'mm_live_users_all:' + config.session;
    var rows = [];
    var page = 1;
    var perPage = 50;
    var pending = 0;
    var comments = {};
    var hadCached = false;
    var activeFetchController = null;

    function readUsersCache() {
        try {
            var raw = sessionStorage.getItem(cacheKey);
            if (!raw) { return null; }
            var parsed = JSON.parse(raw);
            return parsed && Array.isArray(parsed.rows) ? parsed : null;
        } catch (e) {
            return null;
        }
    }

    function writeUsersCache(allRows, profilesData) {
        try {
            sessionStorage.setItem(cacheKey, JSON.stringify({ts: Date.now(), rows: allRows, profiles: profilesData || {}}));
        } catch (e) {}
    }

    function filterCachedRows(allRows, params) {
        var prof = params.get('profile') || '';
        var comm = params.get('comment') || '';
        var exp = params.get('exp') || '';
        return allRows.filter(function (r) {
            if (prof && prof !== 'all' && String(r.profile || '') !== prof) { return false; }
            if (comm && String(r.comment || '') !== comm) { return false; }
            if (exp && String(r.limit_uptime || '').indexOf('expired') === -1) { return false; }
            return true;
        });
    }

    function updateCommentSelect(commentMap) {
        var cs = document.getElementById('comment');
        if (!cs) { return; }
        var currentVal = new URLSearchParams(location.search).get('comment') || '';
        while (cs.options.length > 1) { cs.remove(1); }
        Object.keys(commentMap).forEach(function (k) {
            var parts = k.split('\u0000');
            var o = document.createElement('option');
            o.value = parts[0];
            o.textContent = parts[0] + ' ' + parts[1] + ' [' + commentMap[k] + ']';
            if (currentVal && currentVal === parts[0]) { o.selected = true; }
            cs.appendChild(o);
        });
    }

    function updateProfileSelect(profData) {
        var sel = document.querySelector('select[title="Filter by Profile"]');
        if (!sel || !profData) { return; }
        Object.keys(profData).forEach(function (name) {
            var opt = sel.querySelector('option[data-profile-name="' + String(name).replace(/"/g, '\\"') + '"]');
            if (!opt) {
                opt = document.createElement('option');
                opt.value = './?hotspot=users&profile=' + encodeURIComponent(name) + '&session=' + encodeURIComponent(config.session);
                opt.setAttribute('data-profile-name', name);
                sel.appendChild(opt);
            }
            opt.textContent = name + '(' + Number(profData[name]).toLocaleString('id-ID') + ')';
        });
    }

    function textCell(value) {
        var td = document.createElement('td');
        td.textContent = value == null ? '' : String(value);
        return td;
    }

    function addLink(td, href, icon, title, onclick) {
        var a = document.createElement('a');
        a.href = href || '#';
        a.title = title || '';
        if (onclick) { a.setAttribute('onclick', onclick); }
        var i = document.createElement('i');
        i.className = icon;
        a.appendChild(i);
        td.appendChild(a);
        return a;
    }

    function renderPage() {
        body.innerHTML = '';
        var start = (page - 1) * perPage;
        var end = Math.min(rows.length, start + perPage);
        for (var i = start; i < end; i++) {
            var r = rows[i], tr = document.createElement('tr'), td;
            td = document.createElement('td');
            td.style.textAlign = 'center';
            addLink(td, './?remove-hotspot-user=' + encodeURIComponent(r.id) + '&session=' + encodeURIComponent(config.session), 'fa fa-minus-square text-danger', 'Remove ' + r.name, "return confirm('Hapus user " + String(r.name).replace(/'/g, "\\'") + "?')");
            td.appendChild(document.createTextNode(' '));
            var disabled = String(r.disabled) === 'true';
            addLink(td, './?' + (disabled ? 'enable' : 'disable') + '-hotspot-user=' + encodeURIComponent(r.id) + '&session=' + encodeURIComponent(config.session), disabled ? 'fa fa-lock text-warning' : 'fa fa-unlock', (disabled ? 'Enable ' : 'Disable ') + r.name);
            tr.appendChild(td);
            tr.appendChild(textCell(r.server));
            td = document.createElement('td');
            var edit = document.createElement('a');
            edit.href = './?hotspot-user=' + encodeURIComponent(r.id) + '&session=' + encodeURIComponent(config.session);
            edit.title = 'Open User ' + r.name;
            edit.innerHTML = '<i class="fa fa-edit"></i> ';
            edit.appendChild(document.createTextNode(r.name));
            td.appendChild(edit);
            tr.appendChild(td);
            td = document.createElement('td');
            var mode = r.user_mode || 'up';
            addLink(td, './voucher/print.php?user=' + encodeURIComponent(mode + '-' + r.name) + '&qr=no&session=' + encodeURIComponent(config.session), 'fa fa-print', 'Print');
            td.appendChild(document.createTextNode(' '));
            addLink(td, './voucher/print.php?user=' + encodeURIComponent(mode + '-' + r.name) + '&qr=yes&session=' + encodeURIComponent(config.session), 'fa fa-qrcode', 'Print QR');
            tr.appendChild(td);
            tr.appendChild(textCell(r.profile));
            tr.appendChild(textCell(r.mac));
            tr.appendChild(textCell(r.uptime));
            tr.appendChild(textCell(r.bytes_in));
            tr.appendChild(textCell(r.bytes_out));
            td = document.createElement('td');
            var comment = String(r.comment || '');
            if (comment.indexOf('vc-') === 0 || comment.indexOf('up-') === 0) {
                var ca = document.createElement('a');
                ca.href = './?hotspot=users&comment=' + encodeURIComponent(comment) + '&session=' + encodeURIComponent(config.session);
                ca.title = 'Filter by ' + comment;
                ca.innerHTML = '<i class="fa fa-search"></i> ';
                ca.appendChild(document.createTextNode(comment + (r.limit_data || '') + (r.limit_uptime || '')));
                td.appendChild(ca);
            } else {
                td.textContent = comment + (r.limit_data || '') + (r.limit_uptime || '');
            }
            tr.appendChild(td);
            body.appendChild(tr);
        }
        if (countEl) { countEl.textContent = rows.length.toLocaleString('id-ID'); }
        if (loader) { loader.style.display = 'none'; }
        if (pager) {
            if (!rows.length) {
                pager.innerHTML = '';
            } else {
                window.MMPagination.mount(pager, {
                    total: rows.length,
                    page: page,
                    perPage: perPage,
                    onPage: function (next) { page = next; renderPage(); },
                    onPerPage: function (size) { perPage = size; page = 1; renderPage(); }
                });
            }
        }
    }

    function schedule() {
        if (pending) { return; }
        pending = setTimeout(function () { pending = 0; renderPage(); }, 150);
    }

    function applyCachedUsers() {
        var cached = readUsersCache();
        if (!cached) { return false; }
        var params = new URLSearchParams(location.search);
        rows = filterCachedRows(cached.rows, params);
        comments = {};
        cached.rows.forEach(function (r) {
            var c = String(r.comment || '');
            if (c.indexOf('vc-') === 0 || c.indexOf('up-') === 0) {
                var ck = c + '\u0000' + String(r.profile || '');
                comments[ck] = (comments[ck] || 0) + 1;
            }
        });
        updateProfileSelect(cached.profiles);
        updateCommentSelect(comments);
        page = 1;
        hadCached = true;
        renderPage();
        return true;
    }

    if (!applyCachedUsers()) {
        body.innerHTML = '<tr id="mmUsersLoading"><td colspan="10" class="mm-muted"><i class="fa fa-circle-o-notch fa-spin"></i> Memuat data pengguna dari MikroTik...</td></tr>';
    }

    function fetchLiveUsers() {
        if (activeFetchController) {
            try { activeFetchController.abort(); } catch (e) {}
        }
        activeFetchController = new AbortController();
        var nextRows = [];
        var nextComments = {};
        var nextProfiles = null;
        var params = new URLSearchParams(location.search);
        var isAll = (!params.get('profile') || params.get('profile') === 'all') && !params.get('comment') && !params.get('exp');
        fetch('./process/live_users.php?' + location.search.replace(/^\?/, ''), {
            credentials: 'same-origin',
            signal: activeFetchController.signal,
            headers: {'Accept': 'application/x-ndjson'}
        })
            .then(function (res) {
                if (!res.ok || !res.body) { throw new Error('HTTP ' + res.status); }
                var reader = res.body.getReader(), decoder = new TextDecoder(), buf = '';
                function pump() {
                    return reader.read().then(function (part) {
                        if (part.done) { return; }
                        buf += decoder.decode(part.value, {stream: true});
                        var lines = buf.split('\n');
                        buf = lines.pop();
                        lines.forEach(function (line) {
                            if (!line.trim()) { return; }
                            var e;
                            try { e = JSON.parse(line); } catch (x) { return; }
                            if (e.type === 'row') {
                                nextRows.push(e.data);
                                var c = String(e.data.comment || '');
                                if (c.indexOf('vc-') === 0 || c.indexOf('up-') === 0) {
                                    var ck = c + '\u0000' + String(e.data.profile || '');
                                    nextComments[ck] = (nextComments[ck] || 0) + 1;
                                }
                                if (!hadCached) {
                                    rows.push(e.data);
                                    comments = nextComments;
                                    schedule();
                                }
                            }
                            if (e.type === 'profiles') {
                                nextProfiles = e.data || {};
                                updateProfileSelect(nextProfiles);
                            }
                            if (e.type === 'done') {
                                rows = nextRows;
                                comments = nextComments;
                                hadCached = true;
                                if (isAll) { writeUsersCache(nextRows, nextProfiles); }
                                if (loader) { loader.style.display = 'none'; }
                                if (e.rows === 0) {
                                    body.innerHTML = '<tr><td colspan="10" class="mm-muted">Tidak ada user.</td></tr>';
                                }
                                updateCommentSelect(nextComments);
                                renderPage();
                            }
                            if (e.type === 'error') {
                                if (String(e.error || '') === 'unauthorized') {
                                    window.location.href = './admin.php?id=login';
                                    return;
                                }
                                if (!hadCached) {
                                    body.innerHTML = '<tr><td colspan="10" class="text-red">Gagal memuat user: ' + String(e.error) + '</td></tr>';
                                }
                            }
                        });
                        return pump();
                    });
                }
                return pump();
            })
            .catch(function (err) {
                if (err && err.name === 'AbortError') { return; }
                if (!hadCached) {
                    body.innerHTML = '<tr><td colspan="10" class="text-red">Gagal memuat user: ' + String(err.message) + '</td></tr>';
                }
            });
    }

    function navigateUsers(nextUrl) {
        if (window.history && window.history.pushState) {
            window.history.pushState(null, '', nextUrl);
            if (!applyCachedUsers()) {
                hadCached = false;
                rows = [];
                body.innerHTML = '<tr id="mmUsersLoading"><td colspan="10" class="mm-muted"><i class="fa fa-circle-o-notch fa-spin"></i> Memuat data pengguna dari MikroTik...</td></tr>';
            }
            fetchLiveUsers();
        } else {
            location.assign(nextUrl);
        }
    }

    var profSel = document.querySelector('select[title="Filter by Profile"]');
    if (profSel) {
        profSel.onchange = function () { if (this.value) { navigateUsers(this.value); } };
    }
    var commSel = document.getElementById('comment');
    if (commSel) {
        commSel.onchange = function () { navigateUsers(commentTarget(this.value)); };
    }
    window.addEventListener('popstate', function () {
        applyCachedUsers();
        fetchLiveUsers();
    });
    fetchLiveUsers();
})();
