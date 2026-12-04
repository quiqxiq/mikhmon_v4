/* Extracted from settings/settings.php (Phase 5 batch 5). Config: window.mmSettingsRouterConfig. */
(function () {
    "use strict";

    window.saveAndConnect = function () {
        var form = document.forms['settings'];
        if (!form) { return; }
        if (form.reportValidity && !form.reportValidity()) { return; }
        var connectAfterSave = document.getElementById('connectAfterSave');
        if (connectAfterSave) { connectAfterSave.value = '1'; }
        form.submit();
    };

    window.PassMk = function () {
        var field = document.getElementById('passmk');
        if (!field) { return; }
        field.type = field.type === 'password' ? 'text' : 'password';
    };

    window.PassAdm = function () {
        var field = document.getElementById('passadm');
        if (!field) { return; }
        field.type = field.type === 'password' ? 'text' : 'password';
    };

    var config = window.mmSettingsRouterConfig || { session: '' };

    if (typeof window.closeX !== 'function') {
        window.closeX = function () {
            var box = document.getElementById('pingX');
            if (box) { box.style.display = 'none'; }
        };
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (character) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[character];
        });
    }

    function showPing(html) {
        var box = document.getElementById('ping');
        if (box) { box.innerHTML = html; }
    }

    function showPingError(message) {
        showPing(
            '<div id="pingX" class="col-12"><div class="card">'
            + '<div class="card-header"><h3 class="card-title">Ping Test</h3></div>'
            + '<div class="card-body"><b class="text-red">' + escapeHtml(message) + '</b><br>'
            + '<span class="pointer btn bg-grey" onclick="closeX()"><i class="fa fa-close text-red "></i> Close</span>'
            + '</div></div></div>'
        );
    }

    var pingButton = document.getElementById('ping_test');
    if (!pingButton) { return; }

    pingButton.onclick = function () {
        var ipField = document.querySelector('input[name="ipmik"]');
        var ip = ipField ? ipField.value.replace(/^\s+|\s+$/g, '') : '';
        if (ip === '') {
            showPingError('IP MikroTik belum diisi. Isi kolom IP MikroTik terlebih dahulu, lalu klik Ping.');
            if (ipField) { ipField.focus(); }
            return;
        }

        showPing(
            '<div id="pingX" class="col-12"><div class="card">'
            + '<div class="card-header"><h3 class="card-title">Ping Test</h3></div>'
            + '<div class="card-body">Menghubungi <b>' + escapeHtml(ip) + '</b> ...</div>'
            + '</div></div>'
        );

        var xhr = new XMLHttpRequest();
        xhr.open('POST', './status/ping-test.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onreadystatechange = function () {
            if (xhr.readyState !== 4) { return; }
            if (xhr.responseText) {
                showPing(xhr.responseText);
            } else {
                showPingError('Tidak ada respons dari server (HTTP ' + xhr.status + ').');
            }
        };
        xhr.onerror = function () {
            showPingError('Gagal menghubungi server. Periksa koneksi lalu coba lagi.');
        };
        xhr.send('ping=1&ip=' + encodeURIComponent(ip) + '&session=' + encodeURIComponent(config.session));
    };
})();
