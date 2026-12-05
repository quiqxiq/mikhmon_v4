<div id="mmServerCards" class="card" style="margin-top:10px;">
    <div class="card-header"><h3><i class="fa fa-server"></i> Penjualan Voucher Per-Server</h3></div>
    <div class="card-body">
        @if (!empty($error))
            <span class="text-red">Data server gagal dimuat: {{ $error }}.
                <a href="?session={{ urlencode($session) }}&refresh=1">Coba lagi</a></span>
        @else
            <div class="row" style="display:flex;flex-wrap:wrap;">
                @foreach ($rows as $srv)
                    <div class="col-3 col-box-6" style="display:flex;flex-grow:1;">
                        <div class="box bg-blue bmh-75" style="width:100%;">
                            <a onclick="cancelPage()" href="./?report=selling&session={{ urlencode($session) }}&server={{ urlencode($srv['name']) }}" style="text-decoration:none;color:inherit;">
                                <div style="font-size:13px;font-weight:bold;margin-bottom:6px;"><i class="fa fa-server"></i> {{ $srv['name'] }}</div>
                                <div style="font-size:12px;margin-top:4px;">Today: <b>{{ $srv['today_sum_fmt'] }}</b> ({{ number_format($srv['today_count'], 0, ',', '.') }})</div>
                                <div style="font-size:12px;">Month: <b>{{ $srv['month_sum_fmt'] }}</b> ({{ number_format($srv['month_count'], 0, ',', '.') }})</div>
                                <div style="font-size:12px;margin-top:6px;padding-top:5px;border-top:1px solid rgba(255,255,255,.35);">
                                    <i class="fa fa-users"></i> Total User: <b>{{ number_format($srv['total_users'], 0, ',', '.') }}</b>
                                    <span style="opacity:.85;">({{ number_format($srv['specific_users'], 0, ',', '.') }} server + {{ number_format($srv['all_users'], 0, ',', '.') }} semua server)</span>
                                </div>
                                <div style="font-size:12px;"><i class="fa fa-laptop"></i> Active User: <b>{{ number_format($srv['active_users'], 0, ',', '.') }}</b></div>
                            </a>
                        </div>
                    </div>
                @endforeach
                @if (empty($rows))
                    <div class="col-12 pd-10">-</div>
                @endif
            </div>
        @endif
    </div>
</div>
