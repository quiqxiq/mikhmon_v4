<div class="mm-kpi-grid">
    <div class="mm-kpi">
        <div class="mm-kpi-icon bg-primary"><i class="fa fa-money"></i></div>
        <div class="mm-kpi-body">
            <div class="mm-kpi-label">Bulan Ini</div>
            <div class="mm-kpi-value" id="mmKpiMonthValue">{{ $stats_month_fmt }}</div>
            <div class="mm-kpi-note" id="mmKpiMonthNote">
                <span class="{{ $delta >= 0 ? 'text-green' : 'text-red' }}"><i class="fa fa-arrow-{{ $delta >= 0 ? 'up' : 'down' }}"></i> {{ number_format(abs($delta_pct), 1, ',', '.') }}%</span>
                ({{ ($delta >= 0 ? '+' : '-') . $delta_abs_fmt }}) dari bulan lalu
            </div>
        </div>
    </div>
    <div class="mm-kpi">
        <div class="mm-kpi-icon bg-green"><i class="fa fa-calendar-check-o"></i></div>
        <div class="mm-kpi-body">
            <div class="mm-kpi-label">Hari Ini</div>
            <div class="mm-kpi-value" id="mmKpiTodayValue">{{ $stats_today_fmt }}</div>
            <div class="mm-kpi-note" id="mmKpiTodayNote">{{ number_format($stats_today_count, 0, ',', '.') }} voucher terjual</div>
        </div>
    </div>
    <div class="mm-kpi">
        <div class="mm-kpi-icon bg-indigo"><i class="fa fa-ticket"></i></div>
        <div class="mm-kpi-body">
            <div class="mm-kpi-label">Voucher Keseluruhan</div>
            <div class="mm-kpi-value" id="mmKpiTotalCount">{{ number_format($stats_total_count, 0, ',', '.') }}</div>
            <div class="mm-kpi-note" id="mmKpiTotalNote">total voucher tercatat</div>
        </div>
    </div>
    <div class="mm-kpi">
        <div class="mm-kpi-icon bg-blue"><i class="fa fa-database"></i></div>
        <div class="mm-kpi-body">
            <div class="mm-kpi-label">Nominal Keseluruhan</div>
            <div class="mm-kpi-value" id="mmKpiTotalSum">{{ $stats_total_sum_fmt }}</div>
            <div class="mm-kpi-note" id="mmKpiTotalSumNote">total penjualan tercatat</div>
        </div>
    </div>
</div>
