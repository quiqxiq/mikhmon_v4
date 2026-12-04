@if (! $ppp_ok)
    <div class="alert bg-danger text-white" role="alert"><b><i class="fa fa-exclamation-triangle"></i> Gagal memuat PPP Non-Aktif.</b> Data terakhir dipertahankan. Periksa koneksi router.</div>
@endif
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header align-middle">
                <h3>
                    <i class="fa fa-user-times"></i> {{ t('_ppp_nonactive') }}
                    &nbsp;|&nbsp;
                    <span style="font-size:13px;font-weight:normal;">
                        Non-Aktif: <b>{{ number_format((int) $diff['nonactive_count'], 0, ',', '.') }}</b>
                        &middot; Aktif: <b>{{ number_format((int) $diff['active_count'], 0, ',', '.') }}</b>
                        &middot; Total Secret: <b>{{ number_format((int) $diff['secret_count'], 0, ',', '.') }}</b>
                        @if ($total_filtered !== (int) $diff['nonactive_count'])
                            &middot; Terfilter: <b>{{ number_format($total_filtered, 0, ',', '.') }}</b>
                        @endif
                    </span>
                </h3>
            </div>
            <div class="card-body" data-ppp-nonactive-ok="{{ $ppp_ok ? '1' : '0' }}">
                <div class="row">
                    <div class="col-8 pd-t-5 pd-b-5">
                        <div class="input-group">
                            <div class="input-group-4 col-box-4">
                                <input id="filterTable" type="text" style="padding:5.8px;" class="group-item group-item-l" placeholder="{{ t('_search') }}">
                            </div>
                            <div class="input-group-4 col-box-4">
                                <select style="padding:5px;" class="group-item group-item-m" data-ppp-nav="1" title="Filter by Profile">
                                    @foreach ($profile_options as $option)
                                        <option value="{{ $option['value'] }}" @selected($option['selected'])>{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="input-group-4 col-box-4">
                                <select style="padding:5px;" class="group-item group-item-r" data-ppp-nav="1" title="Filter Status">
                                    @foreach ($status_options as $option)
                                        <option value="{{ $option['value'] }}" @selected($option['selected'])>{{ $option['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="col-4 pd-t-5 pd-b-5 text-right">
                        <a class="btn bg-primary" href="{{ $active_url }}"><i class="fa fa-wifi"></i> {{ t('_ppp_active') }}</a>
                        <a class="btn bg-secondary" href="{{ $secrets_url }}"><i class="fa fa-list"></i> {{ t('_ppp_secrets') }}</a>
                    </div>
                </div>

                <div class="overflow mr-t-10 box-bordered" style="max-height: 75vh">
                    <table id="dataTable" class="table table-bordered table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th style="min-width:50px;" class="text-center">{{ number_format($total_filtered, 0, ',', '.') }}</th>
                                <th class="align-middle pointer"><i class="fa fa-sort"></i> {{ t('_name') }}</th>
                                <th class="align-middle pointer"><i class="fa fa-sort"></i> Status</th>
                                <th class="align-middle pointer"><i class="fa fa-sort"></i> Service</th>
                                <th class="align-middle pointer"><i class="fa fa-sort"></i> Caller Id</th>
                                <th class="align-middle pointer"><i class="fa fa-sort"></i> Profile</th>
                                <th class="align-middle pointer"><i class="fa fa-sort"></i> Local Address</th>
                                <th class="align-middle pointer"><i class="fa fa-sort"></i> Remote Address</th>
                                <th class="align-middle pointer"><i class="fa fa-sort"></i> Last Logged Out</th>
                            </tr>
                        </thead>
                        <tbody>
                            @include('pages.ppp.partials.nonactive-rows')
                        </tbody>
                    </table>
                </div>
                {!! $pager_html !!}
            </div>
        </div>
    </div>
</div>
