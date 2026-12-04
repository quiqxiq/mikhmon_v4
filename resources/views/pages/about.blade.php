<div class="row">
    <div class="col-12">
        @component('components.card', ['title' => 'About MIKHMON', 'icon' => 'fa fa-info-circle'])
            <h3>MIKHMON {{ $version }} — {{ $edition }} Edition</h3>
            <p>
                Aplikasi manajemen hotspot MikroTik untuk pengusaha hotspot.
                Edisi ini dikembangkan dan dipelihara oleh <b>GHAIB.NET</b>.
            </p>
            <ul>
                <li><b>Modified and maintained by:</b> GHAIB.NET</li>
                <li><b>Developer:</b> {{ $developer }}</li>
                <li><b>Branch:</b> {{ $branch !== '' ? $branch : 'main' }}</li>
                <li><b>Version:</b> {{ $version }} ({{ $updated }})</li>
                <li><b>Original author:</b> Laksamadi Guko</li>
                <li><b>License:</b> <a href="https://github.com/laksa19/mikhmonv3/blob/master/LICENSE" target="_blank" rel="noopener">GPLv2</a></li>
                <li><b>GHAIB.NET:</b> <a href="https://www.ghaib.net/" target="_blank" rel="noopener">www.ghaib.net</a></li>
            </ul>
            <p>
                <b>Tentang GHAIB.NET</b><br>
                GHAIB.NET menyediakan solusi
                IT, administrasi jaringan, konfigurasi MikroTik, pemasangan internet
                dan CCTV, penarikan kabel fiber optik, serta pengembangan web.
                Berdiri sejak 2018 dan berbasis di Karduluk, Pragaan, Sumenep,
                Jawa Timur.
            </p>
            <p>
                <i>Copyright &copy; 2018 Laksamadi Guko. Modifikasi &copy; 2026 GHAIB.NET. Developer: {{ $developer }}.</i>
            </p>
        @endcomponent
    </div>
    <div class="col-12">
        @component('components.card', ['title' => 'Changelog ' . $version, 'icon' => 'fa fa-list-alt'])
            <ul>
                <li>Laporan penjualan SQLite: filter tanggal/bulan/tahun/server, total transaksi dan nominal, CSV/print.</li>
                <li>Pencatatan server hotspot pada penjualan baru, filter per-server, dan dashboard server.</li>
                <li>On-login server-aware, upgrade profile lama, backup dan rollback.</li>
                <li>UI responsif, ukuran button konsisten, modal dan tabel mobile-friendly.</li>
                <li>Optimasi performa: cache pendek, async dashboard server cards, pengurangan panggilan API.</li>
                <li>Branch <b>{{ $branch !== '' ? $branch : 'main' }}</b> menyatukan fitur PPP/auto-isolir dan voucher Print New di atas edisi base.</li>
            </ul>
            <p>
                Changelog lengkap: <a href="../CHANGELOG.md" target="_blank" rel="noopener">CHANGELOG.md</a>
                &nbsp;|&nbsp; Atribusi: <a href="../NOTICE.md" target="_blank" rel="noopener">NOTICE.md</a>
                &nbsp;|&nbsp; <a href="https://laksa19.github.io/mikhmonv3" target="_blank" rel="noopener">Changelog Mikhmon asli</a>
            </p>
        @endcomponent
    </div>
</div>
