<div class="row">
    <div id="reloadHotspotActive">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3><i class="fa fa-wifi"></i> {{ t('_ppp_active') }}</h3>
                </div>
                <div class="card-body overflow">
                    @if (! $active_ok)
                        <div class="alert bg-danger text-white" role="alert"><b><i class="fa fa-exclamation-triangle"></i> Gagal memuat PPP aktif.</b> Data terakhir dipertahankan. Periksa koneksi router.</div>
                    @endif
                    <div class="input-group">
                        <div class="input-group-3 col-box-3">
                            <input id="filterTable" type="text" style="padding:5.8px;" class="group-item group-item-l" placeholder="{{ t('_search') }}">
                        </div>
                    </div>
                    <br>
                    <table id="dataTable" class="table table-bordered table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th style="min-width:50px;" class="text-center">{{ $count }} items</th>
                                <th class=" align-middle">{{ t('_name') }}</th>
                                <th class="align-middle">Service</th>
                                <th class="align-middle">Caller<br>ID</th>
                                <th class="align-middle">Encoding</th>
                                <th class="align-middle">Address</th>
                                <th class="align-middle">Uptime</th>
                            </tr>
                        </thead>
                        <tbody>
                            @include('pages.ppp.partials.active-rows')
                        </tbody>
                    </table>
                    {!! $pager_html !!}
                </div>
            </div>
        </div>
    </div>
</div>
