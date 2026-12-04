<!-- Sync modal -->
<div class="modal-window" id="mmSyncModal" aria-hidden="true">
    <div class="mm-modal-card">
        <header>
            <h1><i class="fa fa-refresh"></i> Sinkronisasi Penjualan</h1>
            <a class="modal-close" href="#" title="Tutup" aria-label="Tutup"><i class="fa fa-times"></i></a>
        </header>
        <div id="mmSyncInfo" class="mm-sync-summary">Memuat status...</div>
        <div class="mm-sync-meta">
            <span id="mmSyncPhase" class="mm-muted">Siap sinkronisasi</span>
            <b id="mmSyncPercent">0%</b>
        </div>
        <div class="mm-progress"><span id="mmSyncBar"></span></div>
        <p class="mm-muted mm-sync-hint">
            Sinkronisasi membaca <b>semua</b> script MikroTik (bukan hanya satu halaman), lalu mengimpor per batch.
            Proses manual ini dapat dilanjutkan per batch.
        </p>
        <label class="mm-sync-option">
            <input type="checkbox" id="mmDeleteAfterImport" name="delete_after_import" value="1">
            <span>Setelah semua record penjualan berhasil diimpor, hapus <b>script record penjualan</b> dari MikroTik.</span>
        </label>
        <p class="mm-muted mm-sync-subhint">
            Hanya script record penjualan yang dihapus; script MikroTik lain tidak disentuh.
        </p>
        <div class="mm-modal-footer">
            <div class="mm-page-actions">
                <button type="button" class="btn bg-primary" id="mmSyncStart"><i class="fa fa-play"></i> Mulai Sinkronisasi</button>
                <button type="button" class="btn bg-warning" id="mmSyncCancel" style="display:none;"><i class="fa fa-stop"></i> Batalkan</button>
                <button type="button" class="btn bg-danger" id="mmSyncDeleteInvalid" style="display:none;"><i class="fa fa-trash"></i> Hapus Script Invalid</button>
                <button type="button" class="btn bg-secondary" id="mmSyncProbe"><i class="fa fa-plug"></i> Tes Koneksi</button>
                <a class="btn bg-secondary" href="#" data-modal-close title="Tutup"><i class="fa fa-times"></i> Tutup</a>
            </div>
            <div class="mm-sync-badge-row"><span id="mmSyncBadge">{!! $source_badge !!}</span></div>
        </div>
    </div>
</div>

<!-- Delete modal -->
<div class="modal-window" id="deleteModal" aria-hidden="true">
    <div class="mm-modal-card">
        <header>
            <h1><i class="fa fa-trash"></i> Hapus Data</h1>
            <a class="modal-close" href="#" title="Tutup" aria-label="Tutup"><i class="fa fa-times"></i></a>
        </header>
        <form method="post" action="{{ $base_url }}">
            {!! $csrf_field !!}
            <input type="hidden" name="delete_data" value="1">
            <p class="mm-muted">Filter aktif: <b id="mmDeleteFilterLabel">{{ $period_label }}</b>@if ($q !== '') · pencarian: {{ $q }}@endif</p>
            <label class="mm-sync-option"><input type="checkbox" name="del_db" value="1" checked> <span>Hapus dari <b>database</b></span></label>
            <label class="mm-sync-option"><input type="checkbox" name="del_router" value="1"> <span>Hapus <b>script di MikroTik</b> (lambat, mengikuti filter tanggal/bulan/server)</span></label>
            <hr style="border:none;border-top:1px solid var(--mm-border);margin:10px 0;">
            <label class="mm-sync-option"><input type="radio" name="del_scope" value="view" checked> <span>Hanya data yang sedang terfilter</span></label>
            <label class="mm-sync-option"><input type="radio" name="del_scope" value="all"> <span>Semua data sesi ini</span></label>
            <div class="mm-modal-footer">
                <div class="mm-page-actions">
                    <button type="submit" class="btn bg-danger"><i class="fa fa-trash"></i> Hapus</button>
                    <a class="btn bg-secondary" href="#" data-modal-close title="Tutup"><i class="fa fa-times"></i> Batal</a>
                </div>
            </div>
        </form>
    </div>
</div>
