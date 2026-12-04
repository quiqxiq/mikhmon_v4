<div class="card">
    <div class="card-header"><h3><i class="fa fa-area-chart"></i> {{ t('_traffic') }}</h3></div>
    <div class="card-body">
        <div id="trafficMonitor"></div>
        <script>
            window.mmTrafficConfig = {
                session: {!! json_encode($session) !!},
                interface: {!! json_encode($interface) !!},
                title: {!! json_encode(t('_interface')) !!},
                reloadMs: {{ (int)$auto_reload_ms }}
            };
        </script>
        <script src="js/dashboard-traffic.js"></script>
    </div>
</div>
