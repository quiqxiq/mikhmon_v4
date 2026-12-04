<div class="mm-page">
    {!! $notice_html !!}
    {!! $page_header !!}

    @include('pages.report.partials.kpi')

    <section class="mm-card">
        <div class="mm-card-head">
            <h2 id="mmCardPeriodLabel"><i class="fa fa-list"></i> <span>{{ $period_label }}</span></h2>
            <div class="mm-page-actions">
                <span class="mm-muted" id="mmReportTotal">Total: <b>{{ number_format($filter_total, 0, ',', '.') }}</b> transaksi · <b>{{ $filter_sum_fmt }}</b></span>
            </div>
        </div>
        <div class="mm-card-body">
            @include('pages.report.partials.filters')

            @if ($use_live_fallback)
                @include('pages.report.partials.live-panel')
            @else
                @include('pages.report.partials.db-table')
            @endif
        </div>
    </section>
</div>

@include('pages.report.partials.modals')
@include('pages.report.partials.scripts')
