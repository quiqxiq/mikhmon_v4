<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3><i class="fa fa-users"></i> {{ t('_users') }}
                    <span style="font-size: 14px">
                        &nbsp; | &nbsp; <a href="{{ $add_url }}" title="Add User"><i class="fa fa-user-plus"></i> {{ t('_add') }}</a>
                        &nbsp; | &nbsp; <a href="{{ $generate_url }}" title="Generate User"><i class="fa fa-users"></i> {{ t('_generate') }}</a>
                        &nbsp; | &nbsp; <a href="{{ $export_script_url }}" title="Download User List as Mikrotik Script"><i class="fa fa-download"></i> Script</a>&nbsp; | &nbsp; <a href="{{ $export_csv_url }}" title="Download User List as CSV"><i class="fa fa-download"></i> CSV</a>
                    </span> &nbsp;
                    <small id="loader" style="display: none;"><i><i class="fa fa-circle-o-notch fa-spin"></i> {{ t('_processing') }}</i></small>
                </h3>
            </div>
            <div class="card-body">
                @if ($users_error !== '')
                    <div class="alert bg-danger text-white" style="margin-bottom:10px;">
                        <b><i class="fa fa-exclamation-triangle"></i> Gagal memuat daftar pengguna:</b> {{ $users_error }}
                    </div>
                @endif
                @include('pages.hotspot.partials.users-filters')
                <div class="overflow mr-t-10 box-bordered" style="max-height: 75vh">
                    <table id="dataTable" class="table table-bordered table-hover text-nowrap">
                        <thead>
                            <tr>
                                <th style="min-width:50px;" class="align-middle text-center" id="cuser">{{ $counttuser }}</th>
                                <th style="min-width:50px;" class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Server</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> {{ t('_name') }}</th>
                                <th>Print</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> {{ t('_profile') }}</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> Mac Address</th>
                                <th class="text-right align-middle pointer" title="Click to sort"><i class="fa fa-sort"></i> {{ t('_uptime_user') }}</th>
                                <th class="text-right align-middle pointer" title="Click to sort"><i class="fa fa-sort"></i> Bytes In</th>
                                <th class="text-right align-middle pointer" title="Click to sort"><i class="fa fa-sort"></i> Bytes Out</th>
                                <th class="pointer" title="Click to sort"><i class="fa fa-sort"></i> {{ t('_comment') }}</th>
                            </tr>
                        </thead>
                        <tbody id="mmUsersBody">
                            @include('pages.hotspot.partials.users-table')
                        </tbody>
                    </table>
                </div>
                <div id="mmUsersPager">{!! $pager_html !!}</div>
                @include('pages.hotspot.partials.users-scripts')
            </div>
        </div>
    </div>
</div>
