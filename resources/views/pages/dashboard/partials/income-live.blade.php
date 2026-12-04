<div id="r_4" class="row">
    @if ($disabled)
        <div style="display:none;" class="box bmh-75 box-bordered">
            <div class="box-group">
                <div class="box-group-icon"><i class="fa fa-money"></i></div>
                <div class="box-group-area">
                    <span>
                        <div id="reloadLreport">
                            <b>{{ t('_income') }}</b><br><span class="mm-muted">Live report dinonaktifkan.</span>
                        </div>
                    </span>
                </div>
            </div>
        </div>
    @else
        <div style="display:block;" class="box bmh-75 box-bordered">
            <div class="box-group">
                <div class="box-group-icon"><i class="fa fa-money"></i></div>
                <div class="box-group-area">
                    <span>
                        <div id="reloadLreport">
                            <a href="./?report=selling&session={{ urlencode($session) }}" style="color:inherit;text-decoration:none;" title="Lihat Laporan Penjualan">
                                <b>{{ t('_income') }}</b><br>
                                {{ t('_today') }} : <b>{{ $currency }} {{ $today }}</b>
                                <small class="mm-muted">({{ $today_count }} voucher)</small><br>
                                {{ t('_this_month') }} : <b>{{ $currency }} {{ $month }}</b>
                                <small class="mm-muted">({{ $month_count }} voucher)</small>
                                @if (!empty($empty))
                                    <br><small class="mm-muted">Database kosong</small>
                                @endif
                            </a>
                        </div>
                    </span>
                </div>
            </div>
        </div>
    @endif
</div>
