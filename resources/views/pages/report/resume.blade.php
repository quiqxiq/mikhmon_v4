<div class="card">
    <div class="card-header"><h3><i class="fa fa-area-chart"></i> Resume Report</h3></div>
    <div class="card-body">
        <div class="row">
            <script src="js/highcharts/highcharts.js"></script>
            <script src="js/highcharts/themes/hc.{{ $theme }}.js"></script>
            <div class="col-12" id="container"></div>
            <script type="text/javascript">
                Highcharts.chart('container', {
                    chart: {
                        height: 500,
                        type: 'area'
                    },
                    title: {
                        text: {!! json_encode($title) !!}
                    },
                    subtitle: {
                        text: {!! json_encode($subtitle) !!}
                    },
                    xAxis: {
                        tickInterval: 1
                    },
                    yAxis: {
                        title: {
                            text: 'Total Sales'
                        }
                    },
                    legend: {
                        layout: 'horizontal',
                        align: 'center',
                        verticalAlign: 'bottom'
                    },
                    plotOptions: {
                        series: {
                            label: {
                                connectorAllowed: false
                            },
                            pointStart: 1
                        }
                    },
                    series: [{
                        name: 'Report',
                        data: {!! json_encode($chart_series) !!}
                    }],
                    tooltip: {
                        pointFormat: 'Total sales: <b>{point.y}</b>'
                    },
                    responsive: {
                        rules: [{
                            condition: {maxWidth: 500},
                            chartOptions: {
                                legend: {
                                    layout: 'horizontal',
                                    align: 'center',
                                    verticalAlign: 'bottom'
                                }
                            }
                        }]
                    }
                });
            </script>
            @if (!empty($db_error))
                <div class="mm-alert mm-alert-danger">Database error: {{ $db_error }}</div>
            @endif
        </div>
    </div>
</div>
