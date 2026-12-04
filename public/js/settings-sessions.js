/* Extracted from settings/sessions.php (Phase 5 batch 5). */
(function () {
    "use strict";

    // Legacy global used by the "Show/Hide Password" checkbox.
    window.Pass = function (id) {
        var field = document.getElementById(id);
        if (!field) { return; }
        field.type = field.type === 'password' ? 'text' : 'password';
    };

    function dateKey(value) {
        var parts = String(value || '').split('-');
        var key = parseInt((parts[2] || '') + (parts[0] || '') + (parts[1] || ''), 10);
        return isNaN(key) ? 0 : key;
    }

    function versionCheck() {
        if (typeof window.jQuery === 'undefined') { return; }
        var $ = window.jQuery;
        var newVer = document.getElementById('newVer');
        if (!newVer) { return; }

        var hostname = window.location.hostname || '';
        var parts = hostname.split('.');
        var domain = parts[1] + '.' + parts[2];
        var hosted = ['mikhmon.online', 'xban.xyz', 'logam.id', 'minis.id'];
        var hostIndex = hosted.indexOf(hostname);
        var domainIndex = hosted.indexOf(domain);
        var checkUrl = 'https://raw.githubusercontent.com/laksa19/mikhmonv3/master/verson.txt?t=';

        if (domain === 'mikhmon.online') {
            $(newVer).html('<span ><i class="text-white fa fa-info-circle"></i> <a class="text-blue" href="./admin.php?id=about">Check Update</a></span>');
            return;
        }
        if (hostIndex > 0 || domainIndex > 0) { return; }

        $.getJSON(checkUrl + (Math.floor((Math.random() * 999999999) + 1)) * 128, function (payload) {
            if (!payload || !payload.version) { return; }
            var latestVersion = parseInt(String(payload.version).split('v')[1].replace('.', ''), 10);
            var loadV = document.getElementById('loadV');
            var currentText = loadV ? loadV.innerHTML : '';
            var currentVersion = parseInt(String(currentText.split(' ')[0] || '').split('v')[1].replace('.', ''), 10);
            var latestDate = dateKey(String(payload.updated || '').split(' ')[0]);
            var currentDate = dateKey(String(currentText.split(' ')[1] || ''));
            if (latestVersion > currentVersion || latestDate > currentDate) {
                $(newVer).html('New Version ' + payload.version + ' ' + payload.updated
                    + '<br><span ><i class="text-white fa fa-info-circle"></i> <a class="text-blue" href="./admin.php?id=about">Check Update</a></span>');
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', versionCheck);
    } else {
        versionCheck();
    }
})();
