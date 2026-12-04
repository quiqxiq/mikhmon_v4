/*
 * PPP profile add/edit page (extracted from ppp/addpppprofile.php and
 * ppp/profilebyname.php in Phase 5 batch 5).
 * Config: window.mmPppProfileConfig from pages/ppp/partials/profile-scripts.
 */
(function () {
    'use strict';

    window.mmPppProfileConfig = window.mmPppProfileConfig || {};

    window.remSpace = function () {
        var upName = document.getElementsByName('name')[0];
        if (!upName) { return; }
        var newUpName = upName.value.replace(/\s/g, '-');
        upName.value = newUpName;
        upName.focus();
    };

    function buildScript(isolirProfile, isolirInterval) {
        return ':local pengguna $"user"; :local date [/system clock get date]; :local time [/system clock get time]; :log info "User PPPoE $pengguna login pada $time tanggal $date"; { :if ([/system scheduler find name="exp-$pengguna"]="") do={ /system scheduler add name="exp-$pengguna" interval=' + isolirInterval + ' on-event="/ppp secret set profile=\\"' + isolirProfile + '\\" [find name=\\$pengguna]; /ppp active remove [find name=\\$pengguna]; :log warning \\"User \\$pengguna expired dan dipindah ke profile ' + isolirProfile + '\\"; /system scheduler remove [find name=\\"exp-\\$pengguna\\"]"; :log info "Scheduler auto expiry dibuat untuk user $pengguna (' + isolirInterval + ')"; } }';
    }

    window.toggleIsolirFields = function () {
        var enableCheckbox = document.getElementById('enable_isolir');
        var profileRow = document.getElementById('isolir_profile_row');
        var intervalRow = document.getElementById('isolir_interval_row');
        var scriptField = document.getElementById('profile_script');
        if (!enableCheckbox || !profileRow || !intervalRow) { return; }

        if (enableCheckbox.checked) {
            profileRow.style.display = '';
            intervalRow.style.display = '';
            var profileSelect = document.getElementById('isolir_profile');
            var intervalInput = document.getElementById('isolir_interval');
            if (profileSelect) { profileSelect.required = true; }
            if (intervalInput) { intervalInput.required = true; }

            // Auto-generate the script only while the field is still empty.
            if (scriptField && (!scriptField.value || scriptField.value.trim() === '')) {
                var isolirProfile = profileSelect ? profileSelect.value : '';
                var isolirInterval = intervalInput ? intervalInput.value : '';
                if (isolirProfile && isolirInterval) {
                    scriptField.value = buildScript(isolirProfile, isolirInterval);
                }
            }
        } else {
            profileRow.style.display = 'none';
            intervalRow.style.display = 'none';
            var profileOff = document.getElementById('isolir_profile');
            var intervalOff = document.getElementById('isolir_interval');
            if (profileOff) { profileOff.required = false; }
            if (intervalOff) { intervalOff.required = false; }
        }
    };

    // Keep the generated script in sync while Auto Isolir is enabled.
    document.addEventListener('DOMContentLoaded', function () {
        var isolirProfile = document.getElementById('isolir_profile');
        var isolirInterval = document.getElementById('isolir_interval');
        var enableIsolir = document.getElementById('enable_isolir');
        if (!isolirProfile || !isolirInterval || !enableIsolir) { return; }

        isolirProfile.addEventListener('change', function () {
            if (enableIsolir.checked) { window.toggleIsolirFields(); }
        });
        isolirInterval.addEventListener('input', function () {
            if (enableIsolir.checked) { window.toggleIsolirFields(); }
        });
    });
})();
