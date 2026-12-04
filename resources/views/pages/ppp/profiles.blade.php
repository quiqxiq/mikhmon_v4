<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header align-middle">
                <h3><i class=" fa fa-pie-chart"></i> {{ t('_ppp_profiles') }}
                    &nbsp; | &nbsp; <a href="{{ $add_url }}" title="Add Profile"><i class="fa fa-user-plus"></i> {{ t('_add') }}</a>
                </h3>
            </div>
            <div class="card-body">
                @if ($profiles_error !== '')
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Gagal memuat PPP Profile:</b> {{ $profiles_error }}
                    </div>
                @endif
                <div class="input-group">
                    <div class="input-group-3 col-box-3">
                        <input id="filterTable" type="text" style="padding:5.8px;" class="group-item group-item-l" placeholder="{{ t('_search') }}">
                    </div>
                </div>
                <br>
                <div class="overflow box-bordered" style="max-height: 75vh">
                    <table id="dataTable" class="table table-bordered table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th style="min-width:50px;" class="text-center">
                                    @if ($total < 2)
                                        {{ $total }} item
                                    @elseif ($total > 1)
                                        {{ $total }} items
                                    @endif
                                </th>
                                <th class="align-middle">{{ t('_name') }}</th>
                                <th class="align-middle">Local<br>Address</th>
                                <th class="align-middle">Remote<br>Address</th>
                                <th class="align-middle">Bridge</th>
                                <th class="align-middle">Rate<br>Limit</th>
                                <th class="align-middle">Only<br>One</th>
                            </tr>
                        </thead>
                        <tbody>
                            @include('pages.ppp.partials.profiles-rows')
                        </tbody>
                    </table>
                </div>
                {!! $pager_html !!}
            </div>
        </div>
    </div>
</div>
