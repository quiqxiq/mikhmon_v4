<div class="card">
    <div class="card-header"><h3><i class="fa fa-area-chart"></i> {{ $traffic_monitor_label }}</h3></div>
    <div class="card-body">
        <div class="row">
            <div class="col-12">
                <select id="d_interface" class="dropd pd-5">
                    <option value="">{{ $select_interface_label }}</option>
                    @foreach ($interfaces as $index => $name)
                        <option value="{{ $name }}"{{ $name === $selected ? ' selected' : '' }}>[{{ $index + 1 }}] {{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <script>
                window.mmTrafficMonitorConfig = {
                    session: {!! json_encode($session) !!},
                    reloadMs: {{ (int)$auto_reload_ms }},
                    interfaceLabel: {!! json_encode($interface_label) !!},
                    loadingLabel: {!! json_encode($loading_interface_label) !!}
                };
            </script>
            @php $monitorJs = dirname(__DIR__, 4) . '/public/js/traffic-monitor.js'; @endphp
            <script src="js/traffic-monitor.js?v={{ is_file($monitorJs) ? filemtime($monitorJs) : '1' }}"></script>
            <div class="col-12" id="trafficMonitor"></div>
        </div>
    </div>
</div>
