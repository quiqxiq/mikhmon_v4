@if (!empty($income['visible']))
    <div class="box bmh-75 box-bordered" style="display:block;">
        <div class="box-group">
            <div class="box-group-icon"><i class="fa fa-money"></i></div>
            <div class="box-group-area">
                <span>
                    <div id="reloadLreport">
                        <a href="./?report=selling&session={{ urlencode($session) }}" style="color:inherit; text-decoration:none;" title="Lihat Laporan Penjualan">
                            <b>{{ t('_income') }}</b><br>
                            {{ t('_today') }} : <b>{{ $income['currency'] }} {{ $income['today'] }}</b>
                            <small style="color:#555;">({{ $income['today_count'] }} voucher)</small><br>
                            {{ t('_this_month') }} : <b>{{ $income['currency'] }} {{ $income['month'] }}</b>
                            <small style="color:#555;">({{ $income['month_count'] }} voucher)</small>
                            @if (!empty($income['empty']))
                                <br><small class="mm-muted">Database kosong</small>
                            @endif
                        </a>
                    </div>
                </span>
            </div>
        </div>
    </div>
@endif
