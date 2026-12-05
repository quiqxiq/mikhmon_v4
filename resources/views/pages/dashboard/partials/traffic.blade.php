<div class="card">
    <div class="card-header"><h3><i class="fa fa-area-chart"></i> {{ t('_traffic') }}</h3></div>
    <div class="card-body">
        <div class="row">
            <div class="col-12">
                <select id="d_interface" class="dropd pd-5">
                    <option value="">— {{ t('_interface') }} —</option>
                    @foreach ($interfaces ?? [] as $name)
                        <option value="{{ $name }}" @selected(($interface ?? '') === $name)>[{{ $loop->iteration }}] {{ $name }}</option>
                    @endforeach
                    @if (!empty($interface) && !in_array($interface, $interfaces ?? [], true))
                        <option value="{{ $interface }}" selected>[1] {{ $interface }}</option>
                    @endif
                </select>
            </div>
            <div class="col-12" id="trafficMonitor"></div>
        </div>
        <script>
            window.mmTrafficConfig = {
                session: {!! json_encode($session) !!},
                interface: {!! json_encode($interface ?? '') !!},
                title: {!! json_encode(t('_interface')) !!},
                reloadMs: {{ (int)$auto_reload_ms }}
            };
        </script>
        @php $trafficJs = dirname(__DIR__, 5) . '/public/js/dashboard-traffic.js'; @endphp
        <script src="js/dashboard-traffic.js?v={{ is_file($trafficJs) ? filemtime($trafficJs) : '1' }}"></script>
    </div>
</div>
