<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header align-middle">
                <h3><i class=" fa fa-pie-chart"></i> {{ t('_ppp_secrets') }}
                    &nbsp; | &nbsp; <a href="{{ $add_url }}" title="Add Secrets"><i class="fa fa-user-plus"></i> {{ t('_add') }}</a>
                </h3>
                @if ($offline_filter)
                    <div class="alert alert-info" style="margin-top: 10px; padding: 5px 10px;">
                        <i class="fa fa-info-circle"></i> Menampilkan hanya user PPP yang sedang offline
                    </div>
                @endif
            </div>
            <div class="card-body">
                @if ($users_error !== '')
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Gagal memuat PPP Secrets:</b> {{ $users_error }}
                    </div>
                @endif
                @include('pages.ppp.partials.secrets-filters')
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
                                <th class="align-middle">Password</th>
                                <th class="align-middle">Service</th>
                                <th class="align-middle">Caller Id</th>
                                <th class="align-middle">Profile</th>
                                <th class="align-middle">Local Address</th>
                                <th class="align-middle">Remote Address</th>
                                <th class="align-middle">Last<br>Logged<br>Out</th>
                            </tr>
                        </thead>
                        <tbody>
                            @include('pages.ppp.partials.secrets-rows')
                        </tbody>
                    </table>
                </div>
                {!! $pager_html !!}
            </div>
        </div>
    </div>
</div>
