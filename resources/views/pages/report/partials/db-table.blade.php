<div id="mmSyncAlert" class="mm-alert mm-alert-warning" style="display:none;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
    <span id="mmSyncAlertText"></span>
    <span style="display:inline-flex;gap:8px;align-items:center;">
        <button type="button" class="btn bg-primary" id="mmSyncAlertBtn"><i class="fa fa-refresh"></i> Sinkronkan</button>
    </span>
</div>
<div class="mm-table-wrap">
    <table class="mm-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Jam</th>
                <th>Server</th>
                <th>Username</th>
                <th>Profil</th>
                <th class="is-wrap">Komentar</th>
                <th class="is-num">Harga</th>
            </tr>
        </thead>
        <tbody id="mmDbBody">
            @if (empty($rows))
                <tr><td colspan="8" class="mm-muted">Tidak ada data penjualan untuk filter ini.</td></tr>
            @else
                @foreach ($rows as $i => $row)
                    <tr>
                        <td>{{ (int)(($page - 1) * $per_page + $i + 1) }}</td>
                        <td>{{ $row['date_key'] ?? '' }}</td>
                        <td>{{ $row['time_key'] ?? '' }}</td>
                        <td>{{ $row['server_name'] ?? '' }}</td>
                        <td>{{ $row['username'] ?? '' }}</td>
                        <td>{{ $row['profile'] ?? '' }}</td>
                        <td class="is-wrap">{{ $row['sale_comment'] ?? '' }}</td>
                        <td class="is-num">{{ $row['price_fmt'] ?? '' }}</td>
                    </tr>
                @endforeach
            @endif
        </tbody>
    </table>
</div>
<div id="mmDbPager">{!! $pager_html !!}</div>
