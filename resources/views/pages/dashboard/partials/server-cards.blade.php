<div id="mmServerCards" class="card" style="margin-top:10px;">
    <div class="card-header"><h3><i class="fa fa-server"></i> Penjualan Voucher Per-Server</h3></div>
    <div class="card-body"><span class="mm-muted"><i class="fa fa-circle-o-notch fa-spin"></i> Memuat data server...</span></div>
</div>
<script>
    window.mmServerCardsConfig = {
        session: {!! json_encode($session) !!},
        initialRefresh: {{ $refresh ? 'true' : 'false' }},
        reloadMs: {{ (int)$auto_reload_ms }}
    };
</script>
<script src="js/dashboard-server-cards.js"></script>
