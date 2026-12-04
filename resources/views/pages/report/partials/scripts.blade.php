<script>
    window.mmSellingConfig = {
        session: {!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
        csrf: {!! json_encode($csrf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
        autoReloadMs: {{ (int)$auto_reload_ms }},
        serverToday: {!! json_encode(date('Y-m-d')) !!},
        serverMonth: {!! json_encode(date('Y-m')) !!},
        currency: {!! json_encode($currency) !!},
        decimals: {{ (int)$decimals }},
        syncServers: {{ $sync_servers ? 'true' : 'false' }}
    };
    window.MM_SYNC = {
        session: {!! json_encode($session, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
        csrf: {!! json_encode($csrf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!},
        endpoint: './process/sales_sync.php',
        streamEndpoint: './process/sales_sync_stream.php'
    };
</script>
<script src="js/selling-filter.js"></script>
@if ($use_live_fallback)
    <script src="js/mm-pagination.js"></script>
    <script src="js/selling-live.js"></script>
@else
    <script src="js/selling-db.js"></script>
@endif
<script src="js/sales-sync.js?t={{ $sales_sync_ver }}"></script>
