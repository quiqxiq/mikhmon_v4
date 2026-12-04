/*
 * Hotspot user edit page (extracted from hotspot/userbyname.php in Phase 5
 * batch 5). Config: window.mmHotspotUserConfig from the Blade view.
 */
(function () {
    'use strict';

    var config = window.mmHotspotUserConfig || {};
    var bt = config.bt || {};

    window.PassUser = function () {
        var input = document.getElementById('passUser');
        if (!input) { return; }
        input.type = input.type === 'password' ? 'text' : 'password';
    };

    window.sendToQuickPrinterChrome = function () {
        var labels = bt.labels || {};
        var lines = '<center><big><bold>' + (bt.hotspotname || '') + '\n'
            + '<center>' + (bt.printedAt || '') + '\n'
            + '<line0>\n';
        if (bt.isVoucher) {
            lines += (labels.voucherCode || 'Voucher') + ' :;; ' + (bt.uname || '') + '\n';
        } else {
            lines += (labels.userName || 'Username') + ' :;; ' + (bt.uname || '') + '\n'
                + (labels.password || 'Password') + ' :;; ' + (bt.upass || '') + '\n';
        }
        if (bt.getvalid !== '') {
            lines += (labels.validity || 'Validity') + ' :;; ' + (bt.validity || '') + '\n';
        }
        if (bt.utimelimit !== '') {
            lines += (labels.timeLimit || 'Time Limit') + ' :;; ' + (bt.timelimit || '') + '\n';
        }
        if (bt.udatalimit !== '') {
            lines += (labels.dataLimit || 'Data Limit') + ' :;; ' + (bt.udatalimit || '') + (bt.unit || '') + '\n';
        }
        if (bt.getprice !== '' && parseFloat(bt.getprice) !== 0) {
            lines += (labels.price || 'Price') + ' :;; ' + (bt.pricebt || '') + '\n';
        }
        lines += '<line0>\n'
            + '<center>Login : http://' + (bt.dnsname || '') + '\n'
            + '\n'
            + '<cut>';
        var textEncoded = encodeURI(lines);
        window.location.href = 'intent://' + textEncoded
            + '#Intent;scheme=quickprinter;package=pe.diegoveloper.printerserverapp;end;';
    };

    document.addEventListener('click', function (event) {
        var target = event.target instanceof Element ? event.target.closest('[data-mm-load]') : null;
        if (target) {
            var url = target.getAttribute('data-mm-url') || '';
            if (!url) { return; }
            var confirmText = target.getAttribute('data-mm-confirm');
            if (confirmText !== null && !window.confirm(confirmText)) { return; }
            event.preventDefault();
            if (typeof window.loadpage === 'function') {
                window.loadpage(url);
            } else {
                window.location.href = url;
            }
            return;
        }
        var printButton = event.target instanceof Element ? event.target.closest('.printBT') : null;
        if (printButton && typeof window.printBT === 'function') {
            window.printBT();
        }
    });
})();
