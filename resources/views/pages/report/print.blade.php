<div class="toolbar">
    <button class="btn" onclick="window.print()"><i class="fa fa-print"></i> Print</button>
    <a class="btn" href="{{ $csv_url }}"><i class="fa fa-download"></i> CSV semua data</a>
    <a class="btn" href="{{ $back_url }}"><i class="fa fa-arrow-left"></i> Kembali</a>
</div>

<h1>{{ $hotspot_name }} — Laporan Penjualan</h1>
<p class="sub">Periode: <b>{{ $period_label }}</b> &nbsp;|&nbsp; Total: <b>{{ number_format($total, 0, ',', '.') }}</b> transaksi &nbsp;|&nbsp; Nominal: <b>{{ $sum_fmt }}</b></p>

@if ($total > $cap)
    <div class="warning">
        <b>Data terlalu besar untuk dicetak sekaligus.</b>
        Hanya {{ number_format($cap, 0, ',', '.') }} baris pertama yang ditampilkan.
        Gunakan <b>CSV semua data</b> untuk seluruh {{ number_format($total, 0, ',', '.') }} baris.
    </div>
@endif

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Jam</th>
            <th>Server</th>
            <th>Username</th>
            <th>Profil</th>
            <th>Komentar</th>
            <th class="num">Harga</th>
        </tr>
    </thead>
    <tbody>
        @php($n = 0)
        @foreach ($rows as $row)
            @php($n++)
            <tr>
                <td>{{ $n }}</td>
                <td>{{ $row['date_key'] ?? '' }}</td>
                <td>{{ $row['time_key'] ?? '' }}</td>
                <td>{{ $row['server_name'] ?? '' }}</td>
                <td>{{ $row['username'] ?? '' }}</td>
                <td>{{ $row['profile'] ?? '' }}</td>
                <td>{{ $row['sale_comment'] ?? '' }}</td>
                <td class="num">{{ $row['price_fmt'] ?? '' }}</td>
            </tr>
        @endforeach
        @if ($n === 0)
            <tr><td colspan="8" style="text-align:center;">Tidak ada data.</td></tr>
        @endif
    </tbody>
    <tfoot>
        <tr>
            <td colspan="7" style="text-align:right;">Total</td>
            <td class="num">{{ $sum_fmt }}</td>
        </tr>
    </tfoot>
</table>
