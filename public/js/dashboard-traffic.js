/*
 * Dashboard traffic chart with interface selector.
 *
 * Config comes from resources/views/pages/dashboard/partials/traffic.blade.php
 * as window.mmTrafficConfig: { session, interface, title, reloadMs }.
 * The selected interface is persisted per session in sessionStorage and the
 * chart polls ./traffic/traffic.php for that interface.
 */
(function () {
    'use strict';

    var cfg = window.mmTrafficConfig || {};
    var sessionName = cfg.session || '';
    var storageKey = 'DashboardTrafficInterface_' + sessionName;
    var interfaceName = cfg.interface || '';
    var chart = null;
    var inFlight = false;

    try {
        var stored = window.sessionStorage.getItem(storageKey);
        if (stored) {
            interfaceName = stored;
        }
    } catch (e) {
        // sessionStorage unavailable; keep the server-side default.
    }

    function selectElement() {
        return document.getElementById('d_interface');
    }

    function hasOption(select, value) {
        for (var i = 0; i < select.options.length; i++) {
            if (select.options[i].value === value) {
                return true;
            }
        }
        return false;
    }

    function syncSelect() {
        var select = selectElement();
        if (select && interfaceName && hasOption(select, interfaceName)) {
            select.value = interfaceName;
        }
    }

    function setTitle() {
        if (chart && interfaceName) {
            chart.setTitle({ text: (cfg.title || 'Interface') + ' ' + interfaceName });
        }
    }

    function resetSeries() {
        if (!chart) {
            return;
        }
        chart.series[0].setData([], false);
        chart.series[1].setData([], false);
        chart.redraw();
    }

    function requestData() {
        if (inFlight || document.hidden || !interfaceName) {
            return;
        }
        inFlight = true;
        $.ajax({
            url: './traffic/traffic.php?session=' + encodeURIComponent(sessionName)
                + '&iface=' + encodeURIComponent(interfaceName),
            dataType: 'json',
            success: function (data) {
                var midata = (typeof data === 'string') ? JSON.parse(data) : data;
                if (Array.isArray(midata) && midata.length > 1 && midata[0].data && midata[1].data) {
                    var tx = parseInt(midata[0].data, 10) || 0;
                    var rx = parseInt(midata[1].data, 10) || 0;
                    var x = (new Date()).getTime();
                    var shift = chart.series[0].data.length > 19;
                    chart.series[0].addPoint([x, tx], true, shift);
                    chart.series[1].addPoint([x, rx], true, shift);
                }
            },
            error: function (xhr, textStatus, errorThrown) {
                console.error('Traffic request failed: ' + textStatus + ' ' + errorThrown);
            },
            complete: function () {
                inFlight = false;
            }
        });
    }

    function formatTraffic(value) {
        var units = ['bps', 'kbps', 'Mbps', 'Gbps', 'Tbps'];
        if (!value) {
            return '0 bps';
        }
        var i = parseInt(Math.floor(Math.log(value) / Math.log(1024)), 10);
        return parseFloat((value / Math.pow(1024, i)).toFixed(2)) + ' ' + units[i];
    }

    $(document).ready(function () {
        Highcharts.setOptions({ global: { useUTC: false } });

        chart = new Highcharts.Chart({
            chart: {
                renderTo: 'trafficMonitor',
                animation: Highcharts.svg,
                type: 'areaspline'
            },
            title: {
                text: (cfg.title || 'Interface') + ' ' + interfaceName
            },
            xAxis: {
                type: 'datetime',
                tickPixelInterval: 150,
                maxZoom: 20 * 1000
            },
            yAxis: {
                minPadding: 0.2,
                maxPadding: 0.2,
                title: { text: null },
                labels: {
                    formatter: function () {
                        return formatTraffic(this.value);
                    }
                }
            },
            series: [{
                name: 'Tx',
                data: [],
                marker: { symbol: 'circle' }
            }, {
                name: 'Rx',
                data: [],
                marker: { symbol: 'circle' }
            }],
            tooltip: {
                shared: true,
                formatter: function () {
                    var rows = [];
                    $.each(this.points, function (i, point) {
                        rows.push('<span style="color:' + point.series.color + '; font-size: 1.5em;">'
                            + '●</span><b>' + point.series.name + ':</b> '
                            + formatTraffic(point.y));
                    });
                    return '<b>Mikhmon Traffic Monitor</b><br/>'
                        + '<b>Time: </b>' + Highcharts.dateFormat('%H:%M:%S', this.x)
                        + '<br/>' + rows.join(' <br/> ');
                }
            }
        });

        var select = selectElement();
        if (select) {
            syncSelect();
            select.addEventListener('change', function () {
                interfaceName = select.value || '';
                try {
                    window.sessionStorage.setItem(storageKey, interfaceName);
                } catch (e) {
                    // ignore storage errors
                }
                resetSeries();
                setTitle();
                requestData();
            });
        }

        setTitle();
        requestData();
        window.mmTrafficTimer = window.setInterval(requestData, cfg.reloadMs || 10000);
    });
})();
