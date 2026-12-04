/*
 * Traffic monitor chart (extracted from traffic/trafficmonitor.php in Phase 5
 * batch 5). Config is provided by resources/views/pages/traffic/monitor.blade.php
 * as window.mmTrafficMonitorConfig.
 *
 * The selected interface is persisted per router session in sessionStorage
 * (key Interface_<session>), exactly like the legacy page, so switching the
 * selector survives the page reload.
 */
var mmTrafficMonitorChart = null;

(function () {
    'use strict';

    var config = window.mmTrafficMonitorConfig || {};
    var session = String(config.session || '');
    var reloadMs = parseInt(config.reloadMs, 10) || 10000;
    var interfaceLabel = String(config.interfaceLabel || 'Interface');
    var storageKey = 'Interface_' + session;
    var inFlight = false;

    function selectElement() {
        return document.getElementById('d_interface');
    }

    function storedInterface() {
        try {
            return sessionStorage.getItem(storageKey) || '';
        } catch (e) {
            return '';
        }
    }

    function currentInterface() {
        var stored = storedInterface();
        if (stored) {
            return stored;
        }
        var select = selectElement();
        return select && select.value ? select.value : '';
    }

    function setTitle(iface) {
        if (mmTrafficMonitorChart && iface) {
            mmTrafficMonitorChart.setTitle({ text: interfaceLabel + ' ' + iface });
        }
    }

    function requestData(sessionName, iface) {
        if (inFlight || !iface) {
            return;
        }
        inFlight = true;
        $.ajax({
            url: './traffic/traffic.php?session=' + encodeURIComponent(sessionName) + '&iface=' + encodeURIComponent(iface),
            dataType: 'json',
            success: function (data) {
                var midata = typeof data === 'string' ? JSON.parse(data) : data;
                if (Array.isArray(midata) && midata.length > 1 && midata[0].data && midata[1].data) {
                    var tx = parseInt(midata[0].data, 10) || 0;
                    var rx = parseInt(midata[1].data, 10) || 0;
                    var x = (new Date()).getTime();
                    var shift = mmTrafficMonitorChart.series[0].data.length > 19;
                    mmTrafficMonitorChart.series[0].addPoint([x, tx], true, shift);
                    mmTrafficMonitorChart.series[1].addPoint([x, rx], true, shift);
                }
            },
            error: function (XMLHttpRequest, textStatus, errorThrown) {
                console.error('Status: ' + textStatus + ' error: ' + errorThrown);
            },
            complete: function () {
                inFlight = false;
            }
        });
    }

    function seriesColor(point) {
        return point.series.color;
    }

    function seriesSymbol(point) {
        return point.series.symbolUnicode;
    }

    function seriesName(point) {
        return point.series.name;
    }

    function formatRate(value) {
        var sizes = ['bps', 'kbps', 'Mbps', 'Gbps', 'Tbps'];
        if (!value) {
            return '0 bps';
        }
        var index = parseInt(Math.floor(Math.log(value) / Math.log(1024)), 10);
        return parseFloat((value / Math.pow(1024, index)).toFixed(2)) + ' ' + sizes[index];
    }

    function tooltipFormatter() {
        var lines = [];
        $.each(this.points, function (i, point) {
            lines.push(
                '<span style="color:' + seriesColor(point) + '; font-size: 1.5em;">' + seriesSymbol(point) + '</span>' +
                '<b>' + seriesName(point) + ':</b> ' + formatRate(point.y)
            );
        });
        return '<b>Mikhmon Traffic Monitor</b><br /><b>Time: </b>' +
            Highcharts.dateFormat('%H:%M:%S', new Date(this.x)) + '<br />' +
            ' <br/> ' + lines.join('<br />');
    }

    function yAxisLabelFormatter() {
        var bytes = this.value;
        var sizes = ['bps', 'kbps', 'Mbps', 'Gbps', 'Tbps'];
        if (bytes === 0) {
            return '0 bps';
        }
        var index = parseInt(Math.floor(Math.log(bytes) / Math.log(1024)), 10);
        return parseFloat((bytes / Math.pow(1024, index)).toFixed(2)) + ' ' + sizes[index];
    }

    function buildChart() {
        Highcharts.setOptions({
            global: {
                useUTC: false
            },
            chart: {
                height: 500
            }
        });

        Highcharts.addEvent(Highcharts.Series, 'afterInit', function () {
            this.symbolUnicode = {
                circle: '●',
                diamond: '♦',
                square: '■',
                triangle: '▲',
                'triangle-down': '▼'
            }[this.symbol] || '●';
        });

        mmTrafficMonitorChart = new Highcharts.Chart({
            chart: {
                renderTo: 'trafficMonitor',
                animation: Highcharts.svg,
                type: 'areaspline'
            },
            title: {
                text: String(config.loadingLabel || 'Loading Interface') + '...'
            },
            xAxis: {
                type: 'datetime',
                tickPixelInterval: 150,
                maxZoom: 20 * 1000
            },
            yAxis: {
                minPadding: 0.2,
                maxPadding: 0.2,
                title: {
                    text: null
                },
                labels: {
                    formatter: yAxisLabelFormatter
                }
            },
            series: [
                {
                    name: 'Tx',
                    data: [],
                    marker: {
                        symbol: 'circle'
                    }
                },
                {
                    name: 'Rx',
                    data: [],
                    marker: {
                        symbol: 'circle'
                    }
                }
            ],
            tooltip: {
                formatter: tooltipFormatter,
                shared: true
            }
        });
    }

    $(document).ready(function () {
        var select = selectElement();
        if (select) {
            select.addEventListener('change', function () {
                var value = this.value;
                if (!value) {
                    return;
                }
                try {
                    sessionStorage.setItem(storageKey, value);
                } catch (e) {
                    // Private mode: the selection still applies for this page view.
                }
                window.location.reload();
            });
        }

        buildChart();

        window.mmTrafficTimer = setInterval(function () {
            if (document.hidden) {
                return;
            }
            var iface = currentInterface();
            requestData(session, iface);
            setTitle(iface);
        }, reloadMs);
    });
})();
