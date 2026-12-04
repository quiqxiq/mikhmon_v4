<div id="mmLiveSales" class="mm-live-panel" data-session="{{ $session }}">
    <div class="mm-live-actions">
        <span id="mmLiveInfo" class="mm-muted">Menghubungi router...</span>
    </div>
    <div id="mmLiveWarning" class="mm-alert mm-alert-warning" style="display:none;">
        <span id="mmLiveWarningText"></span>
        <button type="button" class="btn bg-primary" id="mmLiveSyncCta" style="margin-left:8px;"><i class="fa fa-refresh"></i> Sinkronkan</button>
    </div>
    <div class="mm-table-wrap" id="mmLiveWrap" style="display:none;">
        <table class="mm-table">
            <thead><tr><th>No</th><th>Tanggal</th><th>Jam</th><th>Server</th><th>Username</th><th>Profil</th><th>Komentar</th><th class="is-num">Harga</th></tr></thead>
            <tbody id="mmLiveBody"></tbody>
        </table>
    </div>
    <div id="mmLivePager" style="display:none;"></div>
    <p id="mmLiveEmpty" class="mm-muted" style="display:none;">Tidak ada record penjualan di MikroTik untuk filter ini.</p>
</div>
